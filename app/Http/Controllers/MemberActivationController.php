<?php

namespace App\Http\Controllers;

use App\Enums\MemberStatus;
use App\Models\ManagementMember;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class MemberActivationController extends Controller
{
    public function deactivate(Request $request, int $memberId): RedirectResponse
    {
        $member = $this->scopedMember($request, $memberId);

        if ($member->user_id === $request->user()->id) {
            throw ValidationException::withMessages([
                'member' => 'Anda tidak dapat menonaktifkan akun sendiri.',
            ]);
        }

        DB::transaction(function () use ($member) {
            $member->update(['status' => MemberStatus::Deactivated]);

            $user = $member->user;
            if (! $user->managementMembers()->active()->exists()) {
                $user->forceFill(['deactivated_at' => now()])->save();
            }

            // Cabut seluruh sesi pengguna tersebut.
            DB::table('sessions')->where('user_id', $user->id)->delete();
        });

        return back()->with('status', "Akun {$member->user->name} sudah dinonaktifkan dan seluruh sesinya dicabut.");
    }

    public function reactivate(Request $request, int $memberId): RedirectResponse
    {
        $member = $this->scopedMember($request, $memberId);

        DB::transaction(function () use ($member) {
            $member->update([
                'status' => MemberStatus::Active,
                'approved_by' => $member->approved_by ?? request()->user()->id,
                'approved_at' => $member->approved_at ?? now(),
            ]);
            $member->user->forceFill(['deactivated_at' => null])->save();
        });

        return back()->with('status', "Akun {$member->user->name} sudah diaktifkan kembali.");
    }

    private function scopedMember(Request $request, int $memberId): ManagementMember
    {
        $manager = $request->attributes->get('member');

        return ManagementMember::forManagement($manager->management_id)
            ->with('user')
            ->findOrFail($memberId);
    }
}
