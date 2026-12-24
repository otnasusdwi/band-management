<?php

namespace App\Http\Controllers;

use App\Enums\InvitationStatus;
use App\Enums\MemberStatus;
use App\Models\BandMember;
use App\Models\Invitation;
use App\Models\ManagementMember;
use App\Notifications\ApprovalDecisionNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ApprovalController extends Controller
{
    public function approve(Request $request, int $memberId): RedirectResponse
    {
        $member = $this->pendingMember($request, $memberId);

        DB::transaction(function () use ($request, $member) {
            $member->update([
                'status' => MemberStatus::Active,
                'approved_by' => $request->user()->id,
                'approved_at' => now(),
            ]);

            $invitation = Invitation::forManagement($member->management_id)
                ->where('email', $member->user->email)
                ->where('status', InvitationStatus::Accepted)
                ->latest('accepted_at')
                ->first();

            foreach ($invitation?->invitationBands ?? [] as $row) {
                BandMember::updateOrCreate(
                    ['band_id' => $row->band_id, 'management_member_id' => $member->id],
                    ['position' => $row->position],
                );
            }
        });

        $member->user->notify(new ApprovalDecisionNotification($member->load('management'), true));

        return back()->with('status', "{$member->user->name} sudah disetujui dan dapat masuk ke uturn.");
    }

    public function reject(Request $request, int $memberId): RedirectResponse
    {
        $member = $this->pendingMember($request, $memberId);
        $member->update(['status' => MemberStatus::Rejected]);

        $member->user->notify(new ApprovalDecisionNotification($member->load('management'), false));

        return back()->with('status', "Permintaan {$member->user->name} sudah ditolak.");
    }

    private function pendingMember(Request $request, int $memberId): ManagementMember
    {
        $manager = $request->attributes->get('member');

        // Ter-scope ke manajemen manajer: data manajemen lain menghasilkan 404.
        return ManagementMember::forManagement($manager->management_id)
            ->where('status', MemberStatus::PendingApproval)
            ->with('user')
            ->findOrFail($memberId);
    }
}
