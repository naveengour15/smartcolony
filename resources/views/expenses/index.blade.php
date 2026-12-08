@extends('layouts.app')

@section('title', 'Expenses')
@section('back', route('dashboard'))

@section('content')
    <div class="space-y-5">
        <!-- Header Box -->
        @include('partials.page-header', [
            'title' => 'Society Expenses',
            'subtitle' => 'COLONY SPENDING & RECORDS',
            'actionUrl' => route('expenses.create'),
            'actionLabel' => 'Add Expense',
            'actionIcon' => 'add',
            'actionPermission' => auth()->user()->canManageExpenses(),
        ])

        <div
            class="glass-card rounded-3xl p-5 border border-white/15 bg-gradient-to-br from-emerald-400/10 via-transparent to-primary/10">
            <span class="font-mono text-[10px] font-bold uppercase tracking-widest text-emerald-300">TOTAL EXPENSES</span>
            <div class="font-mono text-3xl font-black text-emerald-200 mt-1">₹{{ number_format((float) $total, 2) }}</div>
            <p class="text-xs text-white/50 mt-1">Based on the current search and date filters</p>
        </div>

        <form method="GET" action="{{ route('expenses.index') }}"
            class="glass-card rounded-2xl p-4 border border-white/15 space-y-3">
            <h2 class="font-display font-bold text-xs uppercase tracking-wider text-[#e8ddff]">Filter expenses</h2>
            <label class="block">
                <span class="font-mono text-[10px] font-bold text-white/60 uppercase">Search</span>
                <input type="search" name="search" value="{{ $filters['search'] ?? '' }}"
                    placeholder="Task name, bill number or description"
                    class="mt-1 w-full bg-[#1e1638] border border-white/15 focus:border-primary rounded-xl px-3 py-2.5 text-sm text-[#e8ddff] placeholder:text-white/30 focus:outline-none">
            </label>
            <div class="grid grid-cols-2 gap-3">
                <label class="block">
                    <span class="font-mono text-[10px] font-bold text-white/60 uppercase">From</span>
                    <input type="date" name="from" value="{{ $filters['from'] ?? '' }}"
                        class="mt-1 w-full bg-[#1e1638] border border-white/15 focus:border-primary rounded-xl px-2 py-2.5 text-xs text-[#e8ddff] focus:outline-none">
                </label>
                <label class="block">
                    <span class="font-mono text-[10px] font-bold text-white/60 uppercase">To</span>
                    <input type="date" name="to" value="{{ $filters['to'] ?? '' }}"
                        class="mt-1 w-full bg-[#1e1638] border border-white/15 focus:border-primary rounded-xl px-2 py-2.5 text-xs text-[#e8ddff] focus:outline-none">
                </label>
            </div>
            <div class="flex gap-2">
                <button type="submit"
                    class="flex-1 rounded-xl bg-primary/20 border border-primary/30 px-3 py-2.5 text-xs font-bold text-primary">Apply
                    filters</button>
                @if (count(array_filter($filters)) > 0)
                    <a href="{{ route('expenses.index') }}"
                        class="rounded-xl bg-white/5 border border-white/15 px-3 py-2.5 text-xs font-bold text-white/70">Reset</a>
                @endif
            </div>
        </form>

        <div class="space-y-3">
            <div class="flex items-center justify-between px-1">
                <h2 class="font-display font-bold text-sm text-[#e8ddff]">Expense records</h2>
                <span class="font-mono text-[10px] text-white/50">{{ $expenses->total() }} total</span>
            </div>

            @forelse($expenses as $expense)
                <article class="glass-card rounded-2xl p-4 border border-white/10 space-y-3">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <h3 class="font-display font-bold text-sm text-[#e8ddff] break-words">{{ $expense->title }}</h3>
                            @if ($expense->bill_no)
                                <span
                                    class="inline-block mt-1 rounded-full bg-primary/10 border border-primary/20 px-2 py-0.5 text-[10px] text-primary">Bill
                                    #{{ $expense->bill_no }}</span>
                            @endif
                        </div>
                        <span
                            class="font-mono font-bold text-emerald-200 whitespace-nowrap">₹{{ number_format((float) $expense->amount, 2) }}</span>
                    </div>
                    <div class="flex items-center justify-between gap-2 text-[11px] text-white/50">
                        <span>{{ $expense->expense_date->format('d M Y') }}</span>
                        <span class="truncate">{{ $expense->creator?->name ?? '—' }}</span>
                    </div>
                    @if ($expense->description)
                        <p class="text-xs text-white/70 whitespace-pre-line break-words">{{ $expense->description }}</p>
                    @endif
                    @if ($expense->items_detail)
                        <div class="overflow-x-auto rounded-xl border border-white/10">
                            <table class="w-full text-left text-[10px]">
                                <thead class="bg-white/5 text-white/50">
                                    <tr>
                                        <th class="px-2 py-1.5 font-semibold">Item</th>
                                        <th class="px-2 py-1.5 text-right font-semibold">Qty</th>
                                        <th class="px-2 py-1.5 text-right font-semibold">Price</th>
                                        <th class="px-2 py-1.5 text-right font-semibold">Total</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-white/5">
                                    @foreach ($expense->items_detail as $item)
                                        <tr>
                                            <td class="px-2 py-1.5 text-white/80">{{ $item['name'] }}</td>
                                            <td class="px-2 py-1.5 text-right text-white/60">{{ $item['quantity'] }}</td>
                                            <td class="px-2 py-1.5 text-right text-white/60">
                                                ₹{{ number_format((float) $item['price'], 2) }}</td>
                                            <td class="px-2 py-1.5 text-right text-emerald-200">
                                                ₹{{ number_format((float) $item['total_price'], 2) }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                    @if ($expense->bill_photo)
                        <a href="{{ asset('storage/' . $expense->bill_photo) }}" target="_blank" rel="noopener noreferrer"
                            class="inline-flex items-center gap-2 text-xs font-semibold text-primary">
                            <img src="{{ asset('storage/' . $expense->bill_photo) }}" alt="Bill for {{ $expense->title }}"
                                class="h-12 w-12 rounded-lg object-cover">
                            View bill photo
                        </a>
                    @endif
                    @if (auth()->user()->canManageExpenses() || auth()->user()->canDeleteExpenses())
                        <div class="flex gap-2 border-t border-white/10 pt-3">
                            @if (auth()->user()->canManageExpenses())
                                <a href="{{ route('expenses.edit', $expense) }}"
                                    class="flex-1 text-center rounded-xl bg-primary/10 border border-primary/20 px-3 py-2 text-xs font-bold text-primary">Edit</a>
                            @endif
                            @if (auth()->user()->canDeleteExpenses())
                                <form method="POST" action="{{ route('expenses.destroy', $expense) }}" class="flex-1"
                                    onsubmit="return confirm('Delete this expense record?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit"
                                        class="w-full rounded-xl bg-rose-500/10 border border-rose-500/20 px-3 py-2 text-xs font-bold text-rose-300">Delete</button>
                                </form>
                            @endif
                        </div>
                    @endif
                </article>
            @empty
                <div class="glass-card rounded-2xl p-8 border border-white/10 text-center">
                    <span class="material-symbols-outlined text-3xl text-white/30">payments</span>
                    <p class="mt-2 text-sm font-semibold text-white/70">No expenses found</p>
                    <p class="mt-1 text-xs text-white/40">Try changing the filters or add the first expense.</p>
                </div>
            @endforelse

            @if ($expenses->hasPages())
                <div class="pt-2">{{ $expenses->links() }}</div>
            @endif
        </div>
    </div>
@endsection
