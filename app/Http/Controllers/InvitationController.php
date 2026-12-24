<?php

namespace App\Http\Controllers;

use App\Enums\InvitationStatus;
use App\Enums\MemberRole;
use App\Enums\MemberStatus;
use App\Models\Invitation;
use App\Models\InvitationBand;
use App\Models\ManagementMember;
use App\Models\User;
use App\Notifications\InvitationNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class InvitationController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $member = $request->attributes->get('member');

        $data = $request->validate([
            'email' => ['required', 'string', 'email', 'max:255'],
            'role' => ['required', Rule::in([MemberRole::Personnel->value, MemberRole::Finance->value])],
            'bands' => ['array'],
            'bands.*' => ['integer'],
            'positions' => ['array'],
            'positions.*' => ['nullable', 'string', 'max:255'],
        ], [
            'email.email' => 'Masukkan alamat email yang valid.',
        ]);

        $email = strtolower(trim($data['email']));
        $role = MemberRole::from($data['role']);
        $bandIds = array_map('intval', $data['bands'] ?? []);

        if ($role === MemberRole::Personnel && $bandIds === []) {
            throw ValidationException::withMessages([
                'bands' => 'Pilih minimal satu band untuk personel.',
            ]);
        }

        $bands = $member->management->bands()->whereIn('id', $bandIds)->get();
        if ($bands->count() !== count(array_unique($bandIds))) {
            throw ValidationException::withMessages([
                'bands' => 'Band yang dipilih tidak ditemukan di manajemen Anda.',
            ]);
        }

        $positions = [];
        foreach ($bands as $band) {
            $position = trim((string) ($data['positions'][$band->id] ?? ''));
            if ($position === '') {
                throw ValidationException::withMessages([
                    'bands' => "Posisi di {$band->name} wajib diisi.",
                ]);
            }
            $positions[$band->id] = $position;
        }

        $existingMember = ManagementMember::forManagement($member->management_id)
            ->whereHas('user', fn ($query) => $query->where('email', $email))
            ->whereIn('status', [MemberStatus::Active, MemberStatus::PendingApproval])
            ->exists();

        if ($existingMember) {
            throw ValidationException::withMessages([
                'email' => 'Email ini sudah menjadi anggota atau sedang menunggu persetujuan di manajemen Anda.',
            ]);
        }

        $invitation = $this->createInvitation($request, $email, $role, $positions);

        return back()->with('status', "Undangan untuk {$email} sudah dikirim dan berlaku 48 jam.");
    }

    public function resend(Request $request, int $invitationId): RedirectResponse
    {
        $member = $request->attributes->get('member');
        $old = Invitation::forManagement($member->management_id)->findOrFail($invitationId);

        $positions = $old->invitationBands->mapWithKeys(
            fn (InvitationBand $row) => [$row->band_id => $row->position]
        )->all();

        $this->createInvitation($request, $old->email, $old->role, $positions);

        return back()->with('status', "Undangan baru untuk {$old->email} sudah dikirim. Tautan lama tidak berlaku lagi.");
    }

    public function revoke(Request $request, int $invitationId): RedirectResponse
    {
        $member = $request->attributes->get('member');
        $invitation = Invitation::forManagement($member->management_id)->findOrFail($invitationId);
        $invitation->update(['status' => InvitationStatus::Revoked]);

        return back()->with('status', "Undangan untuk {$invitation->email} sudah dicabut.");
    }

    public function show(string $token): View
    {
        $invitation = $this->findUsable($token);

        if ($invitation === null) {
            return view('invitations.invalid');
        }

        return view('invitations.accept', [
            'invitation' => $invitation->load(['management', 'invitationBands.band']),
            'token' => $token,
        ]);
    }

    public function accept(Request $request, string $token): RedirectResponse|View
    {
        $invitation = $this->findUsable($token);

        if ($invitation === null) {
            return view('invitations.invalid');
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'password' => ['required', 'string', Password::min(15)->max(128), 'confirmed'],
        ], [
            'name.required' => 'Nama lengkap wajib diisi.',
            'password.min' => 'Kata sandi minimal 15 karakter.',
            'password.max' => 'Kata sandi maksimal 128 karakter.',
            'password.confirmed' => 'Konfirmasi kata sandi tidak sama.',
        ]);

        if (User::where('email', $invitation->email)->exists()) {
            throw ValidationException::withMessages([
                'name' => 'Email ini sudah memiliki akun uturn. Hubungi manajer untuk ditambahkan ke manajemen ini.',
            ]);
        }

        DB::transaction(function () use ($invitation, $data) {
            $user = User::create([
                'name' => trim($data['name']),
                'email' => $invitation->email,
                'password' => Hash::make($data['password']),
            ]);
            // Tautan undangan membuktikan kepemilikan email.
            $user->forceFill(['email_verified_at' => now()])->save();

            ManagementMember::create([
                'management_id' => $invitation->management_id,
                'user_id' => $user->id,
                'role' => $invitation->role,
                'status' => MemberStatus::PendingApproval,
            ]);

            $invitation->update([
                'status' => InvitationStatus::Accepted,
                'accepted_at' => now(),
            ]);
        });

        return redirect()->route('invitations.pending')
            ->with('management', $invitation->management->name);
    }

    public function pending(Request $request): View
    {
        return view('invitations.pending', [
            'management' => $request->session()->get('management'),
        ]);
    }

    private function findUsable(string $token): ?Invitation
    {
        $invitation = Invitation::where('token_hash', Invitation::hashToken($token))->first();

        return $invitation !== null && $invitation->isUsable() ? $invitation : null;
    }

    private function createInvitation(Request $request, string $email, MemberRole $role, array $positions): Invitation
    {
        $member = $request->attributes->get('member');
        $token = Invitation::generateToken();

        $invitation = DB::transaction(function () use ($member, $email, $role, $positions, $token, $request) {
            // Undangan pending lama untuk email yang sama gugur.
            Invitation::forManagement($member->management_id)
                ->where('email', $email)
                ->where('status', InvitationStatus::Pending)
                ->update(['status' => InvitationStatus::Revoked]);

            $invitation = Invitation::create([
                'management_id' => $member->management_id,
                'email' => $email,
                'role' => $role,
                'token_hash' => Invitation::hashToken($token),
                'status' => InvitationStatus::Pending,
                'invited_by' => $request->user()->id,
                'expires_at' => now()->addHours(48),
            ]);

            foreach ($positions as $bandId => $position) {
                InvitationBand::create([
                    'invitation_id' => $invitation->id,
                    'band_id' => $bandId,
                    'position' => $position,
                ]);
            }

            return $invitation;
        });

        Notification::route('mail', $email)
            ->notify(new InvitationNotification($invitation->load('management'), $token));

        return $invitation;
    }
}
