<?php

namespace App\Http\Controllers;

use App\Models\Expense;
use App\Support\ExpenseData;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class ExpenseController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', ...($request->filled('from') ? ['after_or_equal:from'] : [])],
        ]);

        $query = Expense::with('creator')
            ->when($filters['search'] ?? null, fn ($query, $term) => $query->where(function ($query) use ($term) {
                $query->where('title', 'like', "%{$term}%")
                    ->orWhere('bill_no', 'like', "%{$term}%")
                    ->orWhere('description', 'like', "%{$term}%");
            }))
            ->when($filters['from'] ?? null, fn ($query, $from) => $query->whereDate('expense_date', '>=', $from))
            ->when($filters['to'] ?? null, fn ($query, $to) => $query->whereDate('expense_date', '<=', $to));

        $total = (clone $query)->sum('amount');
        $expenses = $query->orderByDesc('id')->paginate(20)->withQueryString();

        return view('expenses.index', compact('expenses', 'total', 'filters'));
    }

    public function create()
    {
        $this->authorizeExpenseManagement();

        return view('expenses.create');
    }

    public function store(Request $request)
    {
        $this->authorizeExpenseManagement();
        $validated = ExpenseData::validate($request);
        $validated['created_by'] = Auth::id();
        $validated['bill_photo'] = $request->file('bill_photo')
            ? $request->file('bill_photo')->store('expense-bills', 'public')
            : null;

        Expense::create($validated);

        return redirect()->route('expenses.index')->with('toast', 'Expense added successfully.');
    }

    public function edit(Expense $expense)
    {
        $this->authorizeExpenseManagement();

        return view('expenses.edit', compact('expense'));
    }

    public function update(Request $request, Expense $expense)
    {
        $this->authorizeExpenseManagement();
        $validated = ExpenseData::validate($request);
        $previousBillPhoto = $expense->bill_photo;

        if ($request->hasFile('bill_photo')) {
            $validated['bill_photo'] = $request->file('bill_photo')->store('expense-bills', 'public');
        }

        if ($request->boolean('remove_bill_photo') && ! $request->hasFile('bill_photo')) {
            $validated['bill_photo'] = null;
        }

        $expense->update($validated);

        if ($previousBillPhoto && $expense->bill_photo !== $previousBillPhoto) {
            Storage::disk('public')->delete($previousBillPhoto);
        }

        return redirect()->route('expenses.index')->with('toast', 'Expense updated successfully.');
    }

    public function destroy(Expense $expense)
    {
        abort_unless(Auth::user()->canDeleteExpenses(), 403);
        $expense->delete();

        return redirect()->route('expenses.index')->with('toast', 'Expense deleted successfully.');
    }

    private function authorizeExpenseManagement(): void
    {
        abort_unless(Auth::user()->canManageExpenses(), 403);
    }
}
