<?php

namespace App\Http\Controllers;

use App\Models\MaintenanceBill;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class MaintenanceController extends Controller
{
    public function index(Request $request)
    {
        $user = Auth::user();
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'name' => ['nullable', 'string', 'max:100'],
            'mobile' => ['nullable', 'string', 'max:20'],
            'period' => ['nullable', 'string', 'max:30'],
            'month' => ['nullable', 'string', 'max:30'],
            'status' => ['nullable', 'in:pending,paid,overdue,trashed'],
        ]);

        $query = MaintenanceBill::with('user');

        if (! $user->canPermission('Manage bills')) {
            $query->where('user_id', $user->id);
        }

        // Single search for Resident Name, House No, or Mobile Number
        if (filled($filters['search'] ?? null) || filled($filters['name'] ?? null) || filled($filters['mobile'] ?? null)) {
            $term = trim($filters['search'] ?? ($filters['name'] ?? $filters['mobile']));
            $query->whereHas('user', function ($q) use ($term) {
                $q->where(function ($sub) use ($term) {
                    $sub->where('name', 'like', "%{$term}%")
                        ->orWhere('house_no', 'like', "%{$term}%")
                        ->orWhere('mobile', 'like', "%{$term}%");
                });
            });
        }

        $currentPeriod = now()->format('F Y');
        $selectedPeriod = null;

        // Unified Month / Period filtering (supports typing, dropdown, YYYY-MM, or period names)
        if (array_key_exists('period', $filters) || array_key_exists('month', $filters)) {
            $periodInput = trim(($filters['period'] ?? '') ?: ($filters['month'] ?? ''));

            if ($periodInput === 'all' || strtolower($periodInput) === 'all months') {
                $selectedPeriod = 'all';
                // no period filter applied -> shows all
            } elseif (! empty($periodInput)) {
                // If input is YYYY-MM (e.g. 2026-10)
                if (preg_match('/^\d{4}-\d{2}$/', $periodInput)) {
                    try {
                        $formattedPeriod = Carbon::createFromFormat('Y-m', $periodInput)->format('F Y');
                        $query->where(function ($q) use ($periodInput, $formattedPeriod) {
                            [$year, $month] = explode('-', $periodInput);
                            $start = "{$year}-{$month}-01";
                            $end = Carbon::createFromFormat('Y-m-d', $start)->endOfMonth()->format('Y-m-d');
                            $q->where('period', 'like', "%{$formattedPeriod}%")
                                ->orWhereBetween('due_date', [$start, $end]);
                        });
                        $selectedPeriod = $formattedPeriod;
                    } catch (\Exception $e) {
                        $query->where('period', 'like', "%{$periodInput}%");
                        $selectedPeriod = $periodInput;
                    }
                } else {
                    $query->where('period', 'like', "%{$periodInput}%");
                    $selectedPeriod = $periodInput;
                }
            } else {
                $selectedPeriod = 'all';
            }
        } else {
            // Default: show current month data only
            $selectedPeriod = $currentPeriod;
            $query->where('period', $selectedPeriod);
        }

        // Filter by status (including trashed for admin)
        if (($filters['status'] ?? null) === 'trashed') {
            if ($user->canPermission('Manage bills')) {
                $query->onlyTrashed();
            }
        } elseif (filled($filters['status'] ?? null)) {
            $query->where('status', $filters['status']);
        }

        $totalPending = (clone $query)->where('status', '!=', 'paid')->sum('amount');

        $bills = $query->latest('due_date')->paginate(30)->withQueryString();

        $groupedBills = $bills->getCollection()->groupBy(function ($bill) {
            return $bill->period ?: ($bill->due_date ? $bill->due_date->format('F Y') : 'Other');
        });

        // Distinct periods available in the database for dropdown
        $periodsQuery = MaintenanceBill::query();
        if (! $user->canPermission('Manage bills')) {
            $periodsQuery->where('user_id', $user->id);
        }
        $availablePeriods = $periodsQuery->whereNotNull('period')
            ->orderByDesc('due_date')
            ->pluck('period')
            ->unique()
            ->values();
        if (! $availablePeriods->contains($currentPeriod)) {
            $availablePeriods->prepend($currentPeriod);
        }

        return view('maintenance.index', compact('bills', 'groupedBills', 'totalPending', 'availablePeriods', 'currentPeriod', 'selectedPeriod'));
    }

    public function create()
    {
        $this->authorizeAdmin();
        $residents = User::where('role', 'resident')->where('status', 'approved')->orderBy('house_no')->get();

        return view('maintenance.create', compact('residents'));
    }

    public function store(Request $request)
    {
        $this->authorizeAdmin();

        $validated = $request->validate([
            'user_id' => [
                'required',
                function ($attribute, $value, $fail) {
                    if ($value !== 'all' && ! User::where('id', $value)->where('status', 'approved')->exists()) {
                        $fail('The selected resident is invalid.');
                    }
                },
            ],
            'period' => ['required', 'string', 'max:30'],
            'amount' => ['required', 'numeric', 'min:1'],
            'due_date' => ['required', 'date'],
        ]);

        if ($validated['user_id'] === 'all') {
            $residents = User::where('role', 'resident')->where('status', 'approved')->get();

            if ($residents->isEmpty()) {
                return back()->with('error', 'No approved residents found.')->withInput();
            }

            $createdCount = 0;
            $skippedCount = 0;

            foreach ($residents as $resident) {
                $exists = MaintenanceBill::where('user_id', $resident->id)
                    ->where('period', $validated['period'])
                    ->exists();

                if (! $exists) {
                    MaintenanceBill::create([
                        'user_id' => $resident->id,
                        'period' => $validated['period'],
                        'amount' => $validated['amount'],
                        'due_date' => $validated['due_date'],
                        'status' => 'pending',
                    ]);
                    $createdCount++;
                } else {
                    $skippedCount++;
                }
            }

            if ($createdCount === 0) {
                return redirect()->route('maintenance.index')
                    ->with('warning', "Maintenance bills for {$validated['period']} already exist for all {$skippedCount} residents.");
            }

            $message = "Generated {$createdCount} maintenance bill(s) for {$validated['period']}.";
            if ($skippedCount > 0) {
                $message .= " ({$skippedCount} resident(s) already had a bill and were skipped).";
            }

            return redirect()->route('maintenance.index')->with('toast', $message);
        }

        $exists = MaintenanceBill::where('user_id', $validated['user_id'])
            ->where('period', $validated['period'])
            ->exists();

        if ($exists) {
            return back()->with('error', "A maintenance bill for this resident and period ({$validated['period']}) already exists.")->withInput();
        }

        $validated['status'] = 'pending';
        MaintenanceBill::create($validated);

        return redirect()->route('maintenance.index')->with('toast', 'Bill generated successfully');
    }

    public function pay(MaintenanceBill $bill)
    {
        $this->authorizeAdmin();

        $bill->update([
            'status' => 'paid',
            'paid_at' => now(),
            'receipt_no' => 'RCPT-'.now()->format('ymd').'-'.$bill->id,
        ]);

        return back()->with('toast', 'Payment recorded — receipt '.$bill->receipt_no);
    }

    public function destroy(MaintenanceBill $bill)
    {
        $this->authorizeAdmin();

        $residentName = $bill->user ? $bill->user->name : 'Resident';
        $period = $bill->period;

        $bill->delete();

        return back()->with('toast', "Maintenance bill for {$residentName} ({$period}) soft-deleted.");
    }

    public function bulkDestroy(Request $request)
    {
        $this->authorizeAdmin();

        $validated = $request->validate([
            'bill_ids' => ['required', 'array', 'min:1'],
            'bill_ids.*' => ['required', 'integer', 'exists:maintenance_bills,id'],
        ]);

        $count = MaintenanceBill::whereIn('id', $validated['bill_ids'])->delete();

        return back()->with('toast', "Successfully soft-deleted {$count} maintenance bill(s).");
    }

    public function restore($id)
    {
        $this->authorizeAdmin();

        $bill = MaintenanceBill::onlyTrashed()->findOrFail($id);
        $residentName = $bill->user ? $bill->user->name : 'Resident';
        $period = $bill->period;

        $bill->restore();

        return back()->with('toast', "Maintenance bill for {$residentName} ({$period}) restored successfully.");
    }

    public function bulkRestore(Request $request)
    {
        $this->authorizeAdmin();

        $validated = $request->validate([
            'bill_ids' => ['required', 'array', 'min:1'],
        ]);

        $count = MaintenanceBill::onlyTrashed()->whereIn('id', $validated['bill_ids'])->restore();

        return back()->with('toast', "Successfully restored {$count} maintenance bill(s).");
    }

    protected function authorizeAdmin(): void
    {
        abort_unless(Auth::user()->canPermission('Manage bills'), 403);
    }
}
