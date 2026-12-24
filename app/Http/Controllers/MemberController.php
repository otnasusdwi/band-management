<?php

namespace App\Http\Controllers;

use App\Enums\InvitationStatus;
use App\Enums\MemberStatus;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MemberController extends Controller
{
    public function index(Request $request): View
    {
        $member = $request->attributes->get('member');
        $management = $member->management;

        return view('members.index', [
            'member' => $member,
            'management' => $management,
            'bands' => $management->bands()->orderBy('name')->get(),
            'members' => $management->members()
                ->with(['user', 'bandMembers.band'])
                ->where('status', '!=', MemberStatus::PendingApproval)
                ->orderBy('role')->get(),
            'pendingMembers' => $management->members()
                ->with('user')
                ->where('status', MemberStatus::PendingApproval)
                ->oldest()->get(),
            'invitations' => $management->invitations()
                ->with('invitationBands.band')
                ->where('status', InvitationStatus::Pending)
                ->latest()->get(),
        ]);
    }
}
