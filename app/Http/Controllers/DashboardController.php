<?php

namespace App\Http\Controllers;

use App\Models\CommunityPost;
use App\Models\Complaint;
use App\Models\Event;
use App\Models\MaintenanceBill;
use App\Models\Notice;
use App\Models\TenantModule;
use App\Models\User;
use Illuminate\Support\Facades\Auth;

class DashboardController extends Controller
{
    public function index()
    {
        $user = Auth::user();

        $householdCount = User::where('role', 'resident')->where('status', 'approved')->count();

        $collectedThisMonth = MaintenanceBill::where('status', 'paid')
            ->whereMonth('paid_at', now()->month)
            ->whereYear('paid_at', now()->year)
            ->sum('amount');

        $openComplaints = Complaint::where('status', '!=', 'resolved')->count();

        $pendingApprovals = $user->canPermission('Manage residents')
            ? User::where('status', 'pending')->latest()->get()
            : collect();

        $tenantId = $user->tenant_id ? (int) $user->tenant_id : null;

        $notices = TenantModule::isEnabledForTenant($tenantId, 'notices')
            ? Notice::with('poster')->latest()->get()
            : collect();
        $announcements = TenantModule::isEnabledForTenant($tenantId, 'community-posts')
            ? CommunityPost::with('user')->latest()->get()
            : collect();
        $events = TenantModule::isEnabledForTenant($tenantId, 'events')
            ? Event::withCount('rsvps')
                ->whereDate('event_date', '>=', now()->toDateString())
                ->orderBy('event_date')
                ->get()
            : collect();

        return view('dashboard', [
            'user' => $user,
            'householdCount' => $householdCount,
            'collectedThisMonth' => $collectedThisMonth,
            'openComplaints' => $openComplaints,
            'pendingApprovals' => $pendingApprovals,
            'notices' => $notices,
            'announcements' => $announcements,
            'events' => $events,
            'qrCode' => $user->getMemberIdQrCode(),
            'qrPayload' => $user->getMemberIdQrPayload(),
        ]);
    }

    public function approve(User $resident)
    {
        $this->authorizeAdmin();
        $resident->update([
            'status' => 'approved',
            'card_no' => 'AE-'.str_pad($resident->id, 4, '0', STR_PAD_LEFT).'-'.now()->format('y'),
            'member_since' => now(),
        ]);
        return back()->with('toast', $resident->name.' approved as resident');
    }

    public function reject(User $resident)
    {
        $this->authorizeAdmin();
        $resident->update(['status' => 'rejected']);
        return back()->with('toast', $resident->name.' registration rejected');
    }

    protected function authorizeAdmin(): void
    {
        abort_unless(Auth::user()->canPermission('Manage residents'), 403);
    }
}
