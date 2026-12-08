<?php

namespace App\Http\Controllers;

use App\Models\Concerns\TenantContext;
use App\Models\MaintenanceBill;
use App\Models\Tenant;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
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

        $totalPending = 0;
        $statusFilter = $filters['status'] ?? null;

        // Fetch eligible approved residents (including president)
        $residentsQuery = User::query()
            ->whereIn('role', ['resident', 'president'])
            ->where('status', 'approved')
            ->when(! $user->canPermission('Manage bills'), fn ($q) => $q->where('id', $user->id))
            ->when(filled($filters['search'] ?? null) || filled($filters['name'] ?? null) || filled($filters['mobile'] ?? null), function ($q) use ($filters) {
                $term = trim($filters['search'] ?? ($filters['name'] ?? $filters['mobile']));
                $q->where(function ($sub) use ($term) {
                    $sub->where('name', 'like', "%{$term}%")
                        ->orWhere('house_no', 'like', "%{$term}%")
                        ->orWhere('mobile', 'like', "%{$term}%");
                });
            })
            ->orderBy('house_no')
            ->orderBy('name');

        $eligibleResidents = $residentsQuery->get();

        // Build list of months from earliest resident registration up to current month (newest first)
        $currentMonthStart = now()->startOfMonth();
        $earliestDate = $eligibleResidents
            ->map(fn (User $r) => $r->member_since ?? $r->created_at)
            ->filter()
            ->min();
        $earliestMonthStart = $earliestDate
            ? Carbon::parse($earliestDate)->startOfMonth()
            : $currentMonthStart->copy();
        if ($earliestMonthStart->gt($currentMonthStart)) {
            $earliestMonthStart = $currentMonthStart->copy();
        }
        $minAllowedStart = $currentMonthStart->copy()->subMonths(35);
        if ($earliestMonthStart->lt($minAllowedStart)) {
            $earliestMonthStart = $minAllowedStart;
        }

        $monthsSinceRegistration = collect();
        $cursor = $currentMonthStart->copy();
        while ($cursor->gte($earliestMonthStart)) {
            $monthsSinceRegistration->push($cursor->copy());
            $cursor->subMonth();
        }

        if ($statusFilter !== 'trashed') {
            $dbBills = $query->latest('due_date')->get();

            $targetMonths = collect();
            if ($selectedPeriod === 'all') {
                $targetMonths = $monthsSinceRegistration;
            } else {
                $parsedTarget = $this->parseMonthDate($selectedPeriod);
                if ($parsedTarget) {
                    $targetMonths->push($parsedTarget);
                }
            }

            $virtualBills = collect();
            if ((! $statusFilter || $statusFilter === 'pending') && $targetMonths->isNotEmpty() && $eligibleResidents->isNotEmpty()) {
                // Fetch all existing DB bills across the target months (ignoring status filter) to avoid duplicating paid/overdue bills
                $existingBillsIndex = MaintenanceBill::query()
                    ->when(! $user->canPermission('Manage bills'), fn ($q) => $q->where('user_id', $user->id))
                    ->get(['user_id', 'period', 'due_date']);

                foreach ($targetMonths as $monthDate) {
                    $targetPeriodLabel = $monthDate->format('F Y');
                    $targetYm = $monthDate->format('Y-m');
                    $periodEnd = $monthDate->copy()->endOfMonth();
                    $defaultAmount = $this->defaultMonthlyAmount($monthDate);
                    $dueDate = $monthDate->copy()->day(min(15, $monthDate->daysInMonth));

                    $existingUserIdsForMonth = $existingBillsIndex
                        ->filter(fn ($b) => strcasecmp((string) $b->period, $targetPeriodLabel) === 0
                            || ($b->due_date && $b->due_date->format('Y-m') === $targetYm))
                        ->pluck('user_id')
                        ->all();

                    foreach ($eligibleResidents as $resident) {
                        if (in_array($resident->id, $existingUserIdsForMonth, true)) {
                            continue;
                        }

                        $joinedAt = $resident->member_since ?? $resident->created_at;
                        if ($joinedAt && Carbon::parse($joinedAt)->gt($periodEnd)) {
                            continue;
                        }

                        $bill = new MaintenanceBill([
                            'user_id' => $resident->id,
                            'period' => $targetPeriodLabel,
                            'amount' => $defaultAmount,
                            'due_date' => $dueDate,
                            'status' => 'pending',
                        ]);
                        $bill->setRelation('user', $resident);
                        $virtualBills->push($bill);
                    }
                }
            }

            $merged = $dbBills->concat($virtualBills)
                ->sortByDesc(fn ($b) => $b->due_date ? $b->due_date->format('Y-m-d') : '0000-00-00')
                ->values();

            $totalPending = $merged->where('status', '!=', 'paid')->sum('amount');

            $perPage = 30;
            $page = LengthAwarePaginator::resolveCurrentPage();
            $bills = new LengthAwarePaginator(
                $merged->forPage($page, $perPage)->values(),
                $merged->count(),
                $perPage,
                $page,
                ['path' => $request->url(), 'query' => $request->query()]
            );
        } else {
            $totalPending = (clone $query)->where('status', '!=', 'paid')->sum('amount');
            $bills = $query->latest('due_date')->paginate(30)->withQueryString();
        }

        $groupedBills = $bills->getCollection()->groupBy(function ($bill) {
            return $bill->period ?: ($bill->due_date ? $bill->due_date->format('F Y') : 'Other');
        });

        // Distinct periods available (months since registration + any DB periods)
        $periodsQuery = MaintenanceBill::query();
        if (! $user->canPermission('Manage bills')) {
            $periodsQuery->where('user_id', $user->id);
        }
        $dbPeriods = $periodsQuery->whereNotNull('period')
            ->orderByDesc('due_date')
            ->pluck('period');

        $availablePeriods = $monthsSinceRegistration
            ->map(fn (Carbon $m) => $m->format('F Y'))
            ->concat($dbPeriods)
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
        $residents = User::whereIn('role', ['resident', 'president'])->where('status', 'approved')->orderBy('house_no')->get();
        $tenantId = TenantContext::id() ?? Auth::user()?->tenant_id;
        $tenant = $tenantId ? Tenant::query()->find($tenantId) : null;
        $currentDefaultAmount = $this->defaultMonthlyAmount(now());
        $nextMonthAmount = $tenant?->next_maintenance_amount !== null ? (float) $tenant->next_maintenance_amount : null;
        $nextEffectiveMonth = $tenant?->next_maintenance_effective_month;
        $nextMonthLabel = now()->addMonth()->format('F Y');
        $canConfigureDefaultAmount = $this->canConfigureDefaultAmount();

        return view('maintenance.create', compact(
            'residents',
            'currentDefaultAmount',
            'nextMonthAmount',
            'nextEffectiveMonth',
            'nextMonthLabel',
            'canConfigureDefaultAmount'
        ));
    }

    public function updateDefaultAmount(Request $request)
    {
        abort_unless($this->canConfigureDefaultAmount(), 403);

        $validated = $request->validate([
            'amount' => ['required', 'numeric', 'min:1', 'max:1000000'],
        ]);

        $tenantId = TenantContext::id() ?? Auth::user()?->tenant_id;
        $tenant = Tenant::query()->findOrFail($tenantId);
        $effectiveDate = now()->addMonth();

        $tenant->update([
            'next_maintenance_amount' => $validated['amount'],
            'next_maintenance_effective_month' => $effectiveDate->format('Y-m'),
        ]);

        return back()->with('toast', 'Monthly maintenance amount set to ₹'.number_format((float) $validated['amount']).' starting '.$effectiveDate->format('F Y'));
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
            $residents = User::whereIn('role', ['resident', 'president'])->where('status', 'approved')->get();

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

    public function payResident(Request $request)
    {
        $this->authorizeAdmin();

        $validated = $request->validate([
            'user_id' => ['required', 'integer', 'exists:users,id'],
            'period' => ['required', 'string', 'max:30'],
            'amount' => ['nullable', 'numeric', 'min:1'],
        ]);

        $resident = User::query()
            ->where('id', $validated['user_id'])
            ->whereIn('role', ['resident', 'president'])
            ->where('status', 'approved')
            ->firstOrFail();

        $existing = MaintenanceBill::query()
            ->where('user_id', $resident->id)
            ->where('period', $validated['period'])
            ->first();

        if ($existing) {
            if ($existing->status === 'paid') {
                return back()->with('toast', 'Already paid — receipt '.$existing->receipt_no);
            }

            $existing->update([
                'status' => 'paid',
                'paid_at' => now(),
                'receipt_no' => 'RCPT-'.now()->format('ymd').'-'.$existing->id,
            ]);

            return back()->with('toast', 'Payment recorded — receipt '.$existing->receipt_no);
        }

        $parsedDate = $this->parseMonthDate($validated['period']) ?? now();

        $bill = MaintenanceBill::create([
            'user_id' => $resident->id,
            'period' => $validated['period'],
            'amount' => $validated['amount'] ?? $this->defaultMonthlyAmount($parsedDate),
            'due_date' => $parsedDate->copy()->day(min(15, $parsedDate->daysInMonth))->toDateString(),
            'status' => 'paid',
            'paid_at' => now(),
        ]);

        $bill->update([
            'receipt_no' => 'RCPT-'.now()->format('ymd').'-'.$bill->id,
        ]);

        return back()->with('toast', 'Payment recorded — receipt '.$bill->receipt_no);
    }

    protected function parseMonthDate(?string $period): ?Carbon
    {
        if (! $period || $period === 'all') {
            return null;
        }

        try {
            if (preg_match('/^\d{4}-\d{2}$/', $period)) {
                return Carbon::createFromFormat('Y-m', $period)->startOfMonth();
            }

            return Carbon::parse($period)->startOfMonth();
        } catch (\Throwable) {
            return null;
        }
    }

    protected function defaultMonthlyAmount(?Carbon $targetDate = null): float
    {
        $tenantId = TenantContext::id() ?? Auth::user()?->tenant_id;
        $tenant = $tenantId ? Tenant::query()->find($tenantId) : null;

        if (! $tenant) {
            return 500.0;
        }

        $targetMonth = ($targetDate ?? now())->format('Y-m');
        if ($tenant->next_maintenance_amount !== null
            && $tenant->next_maintenance_effective_month
            && $targetMonth >= $tenant->next_maintenance_effective_month) {
            return (float) $tenant->next_maintenance_amount;
        }

        return (float) ($tenant->default_maintenance_amount ?? 500.0);
    }

    protected function canConfigureDefaultAmount(): bool
    {
        $user = Auth::user();
        if (! $user) {
            return false;
        }

        if ($user->isAdmin()) {
            return true;
        }

        return strtolower(trim($user->assignedRole?->name ?? '')) === 'president';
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
