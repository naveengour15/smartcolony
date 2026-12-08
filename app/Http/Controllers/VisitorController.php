<?php

namespace App\Http\Controllers;

use App\Models\Visitor;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class VisitorController extends Controller
{
    public function index(Request $request)
    {
        $user = Auth::user();
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', 'in:expected,checked_in,checked_out'],
            'date' => ['nullable', 'date'],
        ]);

        $searchTerm = trim((string) ($filters['q'] ?? ''));

        $visitors = Visitor::with('resident')
            ->when(! $user->canPermission('Manage residents'), fn ($q) => $q->where('resident_id', $user->id))
            ->when($searchTerm !== '', fn ($q) => $q->where(function ($qq) use ($searchTerm) {
                $qq->where('visitor_name', 'like', "%{$searchTerm}%")
                    ->orWhere('phone', 'like', "%{$searchTerm}%")
                    ->orWhere('vehicle_no', 'like', "%{$searchTerm}%")
                    ->orWhereHas('resident', fn ($resident) => $resident->where('name', 'like', "%{$searchTerm}%")
                        ->orWhere('house_no', 'like', "%{$searchTerm}%"));
            }))
            ->when($filters['status'] ?? null, fn ($q, $status) => $q->where('status', $status))
            ->when($filters['date'] ?? null, fn ($q, $date) => $q->whereDate('created_at', $date))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('visitors.index', compact('visitors', 'filters'));
    }

    public function create()
    {
        return view('visitors.create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'visitor_name' => ['required', 'string', 'max:100'],
            'phone' => ['nullable', 'string', 'max:20'],
            'purpose' => ['nullable', 'string', 'max:150'],
            'vehicle_no' => ['nullable', 'string', 'max:30'],
        ]);
        $validated['resident_id'] = Auth::id();
        $validated['status'] = 'expected';

        Visitor::create($validated);

        return redirect()->route('visitors.index')->with('toast', 'Visitor entry added');
    }

    public function checkIn(Visitor $visitor)
    {
        abort_unless(Auth::user()->canPermission('Manage residents') || Auth::user()->role === 'security', 403);
        $visitor->update(['status' => 'checked_in', 'entry_time' => now()]);

        return back()->with('toast', $visitor->visitor_name.' checked in');
    }

    public function checkOut(Visitor $visitor)
    {
        abort_unless(Auth::user()->canPermission('Manage residents') || Auth::user()->role === 'security', 403);
        $visitor->update(['status' => 'checked_out', 'exit_time' => now()]);

        return back()->with('toast', $visitor->visitor_name.' checked out');
    }
}
