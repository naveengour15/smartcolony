<?php

namespace App\Http\Controllers;

use App\Models\Complaint;
use App\Models\MaintenanceBill;
use App\Models\User;
use App\Models\Visitor;
use Illuminate\Support\Facades\Auth;

class ReportController extends Controller
{
    public function index()
    {
        abort_unless(Auth::user()->canPermission('View reports'), 403);

        $collectionByMonth = MaintenanceBill::selectRaw("DATE_FORMAT(paid_at, '%b %Y') as label, SUM(amount) as total")
            ->where('status', 'paid')
            ->whereNotNull('paid_at')
            ->groupBy('label')
            ->orderByRaw('MAX(paid_at) DESC')
            ->limit(6)
            ->pluck('total', 'label');

        $complaintsByCategory = Complaint::selectRaw('category, count(*) as total')->groupBy('category')->pluck('total', 'category');
        $residentCount = User::where('role', 'resident')->where('status', 'approved')->count();
        $visitorCountThisMonth = Visitor::whereMonth('created_at', now()->month)->count();
        $outstandingDues = MaintenanceBill::where('status', '!=', 'paid')->sum('amount');

        return view('reports.index', compact(
            'collectionByMonth', 'complaintsByCategory', 'residentCount', 'visitorCountThisMonth', 'outstandingDues'
        ));
    }
}
