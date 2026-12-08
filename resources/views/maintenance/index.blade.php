@extends('layouts.app')

@section('back', route('dashboard'))
@section('appbar_title', 'Maintenance & Bills')
@section('appbar_sub', 'SOCIETY DUES & PAYMENTS')

@section('content')
    <div class="space-y-5">
        <!-- Header Box -->
        @include('partials.page-header', [
            'title' => 'Maintenance & Bills',
            'subtitle' => 'SOCIETY DUES & PAYMENTS',
            'actionUrl' => route('maintenance.create'),
            'actionLabel' => 'Add Bill',
            'actionIcon' => 'add',
            'actionPermission' => auth()->user()->canPermission('Manage bills'),
        ])

        <!-- Outstanding Summary Card -->
        <div
            class="glass-card rounded-3xl p-5 border border-white/15 relative overflow-hidden bg-gradient-to-br from-[#ffd76a]/10 via-transparent to-[#7c3aed]/10">
            <div class="flex justify-between items-start">
                <div>
                    <span class="font-mono text-[10px] font-bold uppercase tracking-widest text-[#ffd76a]">
                        {{ auth()->user()->canPermission('Manage bills') ? 'TOTAL SOCIETY OUTSTANDING' : 'YOUR OUTSTANDING DUES' }}
                    </span>
                    <div class="font-mono text-3xl font-black text-[#ffd76a] mt-1 tracking-tight">
                        ₹{{ number_format($totalPending) }}
                    </div>
                    <p class="text-xs text-white/50 mt-1">
                        {{ auth()->user()->canPermission('Manage bills') ? 'Pending across active invoices' : 'Please clear overdue bills promptly' }}
                    </p>
                </div>


            </div>
        </div>

        <!-- Filter Card -->
        @php
            $activeFilters = array_filter(request()->only(['search', 'name', 'mobile', 'period', 'month', 'status']));
            $activeFilterCount = count($activeFilters);
            $isViewingTrash = request('status') === 'trashed';
        @endphp
        <div class="glass-card rounded-2xl p-4 border border-white/15 space-y-3">
            <div class="flex items-center justify-between">
                <div class="flex items-center gap-2 flex-wrap">
                    <span class="material-symbols-outlined text-primary text-base">tune</span>
                    <h3 class="font-display font-bold text-xs uppercase tracking-wider text-[#e8ddff]">Filter Bills</h3>
                    @if ($selectedPeriod && $selectedPeriod !== 'all')
                        <span
                            class="font-mono text-[10px] px-2 py-0.5 rounded-full bg-[#ffd76a]/15 text-[#ffd76a] border border-[#ffd76a]/30 font-bold">
                            {{ $selectedPeriod }} {{ $selectedPeriod === $currentPeriod ? '(Current Month)' : '' }}
                        </span>
                    @elseif($selectedPeriod === 'all')
                        <span
                            class="font-mono text-[10px] px-2 py-0.5 rounded-full bg-white/10 text-white/80 border border-white/20 font-bold">
                            All Months
                        </span>
                    @endif
                    @if ($activeFilterCount > 0)
                        <span
                            class="font-mono text-[10px] px-2 py-0.5 rounded-full bg-primary/20 text-primary border border-primary/30 font-bold">
                            {{ $activeFilterCount }} active
                        </span>
                    @endif
                    @if ($isViewingTrash)
                        <span
                            class="font-mono text-[10px] px-2 py-0.5 rounded-full bg-purple-500/20 text-purple-300 border border-purple-500/40 font-bold flex items-center gap-1">
                            <span class="material-symbols-outlined text-[11px]">delete_outline</span>
                            Trash View (Soft Deleted)
                        </span>
                    @endif
                </div>

                @if ($activeFilterCount > 0)
                    <a href="{{ route('maintenance.index') }}"
                        class="font-mono text-[11px] text-rose-300 hover:text-white flex items-center gap-1 transition">
                        <span class="material-symbols-outlined text-xs">close</span>
                        <span>Reset</span>
                    </a>
                @endif
            </div>

            <form method="GET" action="{{ route('maintenance.index') }}" class="space-y-3">
                <!-- Unified Resident / Mobile Search -->
                <div>
                    <label class="font-mono text-[10px] font-bold text-[#ffd76a] tracking-wider uppercase block mb-1">Search
                        Resident / Mobile / House</label>
                    <div class="relative">
                        <span
                            class="material-symbols-outlined absolute left-3 top-2.5 text-white/40 text-base">search</span>
                        <input type="text" name="search"
                            value="{{ request('search', request('name', request('mobile'))) }}"
                            placeholder="Search by resident name, mobile number, or house no..."
                            class="w-full bg-[#1e1638] border border-white/15 focus:border-primary focus:ring-1 focus:ring-primary rounded-xl pl-9 pr-3 py-2 text-xs text-[#e8ddff] placeholder:text-white/30 focus:outline-none transition">
                    </div>
                </div>

                <!-- Unified Month / Period Selector -->
                <div id="month-combobox-container" class="space-y-1.5">
                    <div class="flex items-center justify-between">
                        <label for="month-combobox-input"
                            class="font-mono text-[10px] font-bold text-[#ffd76a] tracking-wider uppercase flex items-center gap-1.5">
                            <span class="material-symbols-outlined text-[13px] text-[#ffd76a]">calendar_month</span>
                            <span>Month / Period (Select or Type)</span>
                        </label>
                        <span class="font-mono text-[9px] text-white/40">Select or type any month</span>
                    </div>

                    <!-- Input Box Container -->
                    <div id="month-input-wrapper"
                        class="relative flex items-center bg-[#191131] border border-white/15 focus-within:border-[#ffd76a] focus-within:ring-2 focus-within:ring-[#ffd76a]/20 rounded-xl transition-all shadow-inner">
                        <span
                            class="material-symbols-outlined text-[#ffd76a] text-base pl-3 pr-1 pointer-events-none shrink-0">calendar_month</span>

                        <input type="text" name="period" id="month-combobox-input" autocomplete="off"
                            value="{{ $selectedPeriod === 'all' ? 'All Months' : ($selectedPeriod ?: '') }}"
                            placeholder="Search or pick month (e.g. {{ $currentPeriod }})..."
                            class="w-full bg-transparent border-0 focus:ring-0 py-2.5 text-xs text-[#e8ddff] placeholder:text-white/30 focus:outline-none">

                        <div class="flex items-center gap-0.5 pr-2 shrink-0">
                            <!-- Clear Button -->
                            <button type="button" id="month-combobox-clear" title="Clear selection"
                                class="w-6 h-6 rounded-lg text-white/30 hover:text-white hover:bg-white/10 flex items-center justify-center transition cursor-pointer {{ empty($selectedPeriod) ? 'hidden' : '' }}">
                                <span class="material-symbols-outlined text-sm">close</span>
                            </button>

                            <!-- Toggle Arrow -->
                            <button type="button" id="month-combobox-arrow" title="Toggle month list"
                                class="w-7 h-7 rounded-lg text-[#ffd76a] hover:bg-[#ffd76a]/15 flex items-center justify-center transition cursor-pointer">
                                <span id="combobox-arrow-icon"
                                    class="material-symbols-outlined text-lg transition-transform duration-200">expand_more</span>
                            </button>
                        </div>
                    </div>

                    <!-- Sleek Expandable 2-Column Options Grid -->
                    <div id="month-combobox-menu"
                        class="hidden rounded-2xl bg-[#140b2b]/95 border border-[#ffd76a]/25 p-2.5 space-y-2 shadow-[0_15px_35px_rgba(0,0,0,0.6)] backdrop-blur-xl transition-all">

                        <div class="px-1 flex items-center justify-between text-[9px] font-mono text-white/40">
                            <span class="uppercase tracking-wider">Available Periods:</span>
                            <span>1-Tap to select</span>
                        </div>

                        <!-- 2-Column Responsive Card Grid -->
                        <div class="grid grid-cols-2 gap-1.5 max-h-52 overflow-y-auto pr-0.5 scrollbar-thin"
                            id="month-options-grid">
                            <!-- Current Month Option -->
                            <button type="button" data-val="{{ $currentPeriod }}"
                                class="month-option-btn text-left p-2 rounded-xl text-xs flex flex-col justify-between transition-all cursor-pointer border active:scale-95 {{ $selectedPeriod === $currentPeriod ? 'bg-[#ffd76a]/20 border-[#ffd76a] text-[#ffd76a] shadow-[0_0_12px_rgba(255,215,106,0.25)]' : 'bg-white/5 border-white/10 hover:border-[#ffd76a]/40 text-[#e8ddff]' }}">
                                <div class="flex items-center justify-between w-full mb-1">
                                    <span
                                        class="font-mono text-[8.5px] px-1.5 py-0.2 rounded font-black {{ $selectedPeriod === $currentPeriod ? 'bg-[#ffd76a] text-[#140b2b]' : 'bg-[#ffd76a]/20 text-[#ffd76a]' }}">CURRENT</span>
                                    <span
                                        class="material-symbols-outlined text-xs {{ $selectedPeriod === $currentPeriod ? 'text-[#ffd76a]' : 'text-white/20' }}">star</span>
                                </div>
                                <div class="font-display font-bold text-[11.5px] truncate">{{ $currentPeriod }}</div>
                            </button>

                            <!-- All Months Option -->
                            <button type="button" data-val="all"
                                class="month-option-btn text-left p-2 rounded-xl text-xs flex flex-col justify-between transition-all cursor-pointer border active:scale-95 {{ $selectedPeriod === 'all' ? 'bg-primary/25 border-primary text-white shadow-[0_0_12px_rgba(210,187,255,0.25)]' : 'bg-white/5 border-white/10 hover:border-primary/40 text-white/80' }}">
                                <div class="flex items-center justify-between w-full mb-1">
                                    <span
                                        class="font-mono text-[8.5px] px-1.5 py-0.2 rounded font-black {{ $selectedPeriod === 'all' ? 'bg-primary text-[#140b2b]' : 'bg-white/10 text-white/70' }}">ALL</span>
                                    <span
                                        class="material-symbols-outlined text-xs {{ $selectedPeriod === 'all' ? 'text-primary' : 'text-white/20' }}">all_inclusive</span>
                                </div>
                                <div class="font-display font-bold text-[11.5px] truncate">All Months</div>
                            </button>

                            <!-- Previous Months Options (Chronological) -->
                            @foreach ($availablePeriods as $p)
                                @if ($p !== $currentPeriod)
                                    <button type="button" data-val="{{ $p }}"
                                        class="month-option-btn text-left p-2 rounded-xl text-xs flex flex-col justify-between transition-all cursor-pointer border active:scale-95 {{ $selectedPeriod === $p ? 'bg-primary/20 border-primary text-primary shadow-[0_0_10px_rgba(210,187,255,0.2)]' : 'bg-white/5 border-white/10 hover:border-white/20 text-[#e8ddff]' }}">
                                        <div class="flex items-center justify-between w-full mb-1">
                                            <span
                                                class="font-mono text-[8.5px] px-1 py-0.2 rounded bg-white/5 text-white/40">PAST</span>
                                            <span
                                                class="material-symbols-outlined text-xs {{ $selectedPeriod === $p ? 'text-primary' : 'text-white/20' }}">calendar_today</span>
                                        </div>
                                        <div class="font-display font-medium text-[11.5px] truncate">{{ $p }}
                                        </div>
                                    </button>
                                @endif
                            @endforeach
                        </div>

                        <div id="no-month-matches" class="hidden p-2 text-center text-white/40 text-xs">
                            <span class="material-symbols-outlined text-base block mb-0.5 text-white/30">search_off</span>
                            <span>No match in presets. You can apply filter to search typed text.</span>
                        </div>

                        <!-- Footer Helper / Close Action -->
                        <div
                            class="pt-1.5 px-1 border-t border-white/10 flex items-center justify-between text-[9.5px] font-mono text-white/40">
                            <span class="flex items-center gap-1">
                                <span class="material-symbols-outlined text-xs text-[#ffd76a]">info</span>
                                <span>Type to search or pick above</span>
                            </span>
                            <button type="button" id="month-dropdown-close-btn"
                                class="px-2 py-0.5 rounded bg-white/10 text-white/70 hover:text-white hover:bg-white/20 transition cursor-pointer">
                                Done
                            </button>
                        </div>

                    </div>
                </div>

                <!-- Status Chips & Submit -->
                <div class="flex flex-wrap items-center justify-between gap-3 pt-2 border-t border-white/10">
                    <div class="flex items-center gap-1.5 overflow-x-auto pb-1 scrollbar-hide">
                        <span class="font-mono text-[10px] text-white/50 uppercase mr-1">Status:</span>
                        <label class="cursor-pointer">
                            <input type="radio" name="status" value="" class="hidden peer"
                                {{ !request('status') ? 'checked' : '' }}>
                            <span
                                class="px-2.5 py-1 rounded-lg text-[10px] font-semibold border peer-checked:bg-primary/20 peer-checked:border-primary peer-checked:text-primary border-white/10 text-white/60 hover:text-white transition">All</span>
                        </label>
                        <label class="cursor-pointer">
                            <input type="radio" name="status" value="pending" class="hidden peer"
                                {{ request('status') === 'pending' ? 'checked' : '' }}>
                            <span
                                class="px-2.5 py-1 rounded-lg text-[10px] font-semibold border peer-checked:bg-amber-500/20 peer-checked:border-amber-400 peer-checked:text-amber-300 border-white/10 text-white/60 hover:text-white transition">Pending</span>
                        </label>
                        <label class="cursor-pointer">
                            <input type="radio" name="status" value="paid" class="hidden peer"
                                {{ request('status') === 'paid' ? 'checked' : '' }}>
                            <span
                                class="px-2.5 py-1 rounded-lg text-[10px] font-semibold border peer-checked:bg-emerald-500/20 peer-checked:border-emerald-400 peer-checked:text-emerald-300 border-white/10 text-white/60 hover:text-white transition">Paid</span>
                        </label>
                        <label class="cursor-pointer">
                            <input type="radio" name="status" value="overdue" class="hidden peer"
                                {{ request('status') === 'overdue' ? 'checked' : '' }}>
                            <span
                                class="px-2.5 py-1 rounded-lg text-[10px] font-semibold border peer-checked:bg-rose-500/20 peer-checked:border-rose-400 peer-checked:text-rose-300 border-white/10 text-white/60 hover:text-white transition">Overdue</span>
                        </label>
                        @if (auth()->user()->canPermission('Manage bills'))
                            <label class="cursor-pointer">
                                <input type="radio" name="status" value="trashed" class="hidden peer"
                                    {{ request('status') === 'trashed' ? 'checked' : '' }}>
                                <span
                                    class="px-2.5 py-1 rounded-lg text-[10px] font-semibold border peer-checked:bg-purple-500/20 peer-checked:border-purple-400 peer-checked:text-purple-300 border-white/10 text-white/60 hover:text-white transition flex items-center gap-1">
                                    <span class="material-symbols-outlined text-[12px]">delete_outline</span>
                                    <span>Trash</span>
                                </span>
                            </label>
                        @endif
                    </div>

                    <div class="flex items-center gap-2 ml-auto">
                        @if ($activeFilterCount > 0)
                            <a href="{{ route('maintenance.index') }}"
                                class="px-3 py-1.5 rounded-xl border border-white/15 text-white/70 hover:text-white text-xs font-semibold transition">
                                Reset
                            </a>
                        @endif
                        <button type="submit"
                            class="px-4 py-1.5 rounded-xl bg-gradient-to-r from-[#ffd76a] to-[#f4bf32] text-[#1a0b3d] font-display font-bold text-xs flex items-center gap-1.5 shadow-[0_4px_15px_rgba(244,191,50,0.3)] hover:brightness-105 active:scale-95 transition cursor-pointer">
                            <span class="material-symbols-outlined text-sm font-bold">search</span>
                            <span>Apply Filter</span>
                        </button>
                    </div>
                </div>
            </form>
        </div>

        <!-- Bills List Header -->
        <div class="space-y-2">
            <div class="flex items-center justify-between px-1">
                <div class="flex items-center gap-2">
                    <span class="w-1.5 h-4 rounded-full bg-gradient-to-b from-[#ffd76a] to-[#7c3aed]"></span>
                    <h3 class="font-display font-bold text-sm text-[#e8ddff] uppercase tracking-wider">
                        @if ($isViewingTrash)
                            Trash / Soft-Deleted Invoices
                        @else
                            {{ auth()->user()->canPermission('Manage bills') ? 'All Invoices (Month-wise Table)' : 'Your Invoices (Month-wise Table)' }}
                        @endif
                    </h3>
                </div>
                <span class="font-mono text-[10px] text-white/40">{{ $bills->total() }} INVOICES</span>
            </div>
        </div>

        <!-- Month-Wise Invoices Tables -->
        @if ($groupedBills->isEmpty())
            <div class="glass-card rounded-2xl p-8 text-center text-white/40 space-y-2">
                <span
                    class="material-symbols-outlined text-4xl text-white/20">{{ $isViewingTrash ? 'auto_delete' : 'receipt_long' }}</span>
                <p class="text-xs">
                    @if ($isViewingTrash)
                        No soft-deleted bills in trash.
                    @elseif($selectedPeriod && $selectedPeriod !== 'all')
                        No maintenance bills found for {{ $selectedPeriod }}.
                    @else
                        No maintenance bills found matching your filter criteria.
                    @endif
                </p>
                @if ($groupedBills->isEmpty())
                    <div class="pt-2 flex items-center justify-center gap-2">
                        @if ($selectedPeriod === $currentPeriod)
                            <a href="{{ route('maintenance.index', ['period' => 'all']) }}"
                                class="inline-block px-3 py-1.5 rounded-xl border border-white/20 text-[#ffd76a] font-mono text-xs hover:bg-white/5 transition">
                                View All / Previous Months
                            </a>
                        @else
                            <a href="{{ route('maintenance.index') }}"
                                class="inline-block px-3 py-1.5 rounded-xl border border-white/20 text-[#ffd76a] font-mono text-xs hover:bg-white/5 transition">
                                View Current Month
                            </a>
                        @endif
                    </div>
                @endif
            </div>
        @else
            <div class="space-y-6">
                @foreach ($groupedBills as $monthPeriod => $monthBills)
                    @php
                        $monthTotal = $monthBills->sum('amount');
                        $monthPending = $monthBills->where('status', '!=', 'paid')->sum('amount');
                        $monthPaid = $monthBills->where('status', 'paid')->sum('amount');
                    @endphp
                    <div class="glass-card rounded-2xl border border-white/15 overflow-hidden space-y-0 shadow-lg">

                        <!-- Month Section Header & Statistics -->
                        <div
                            class="p-3.5 bg-gradient-to-r from-[#ffd76a]/15 via-white/[0.04] to-[#7c3aed]/15 border-b border-white/10 flex flex-wrap items-center justify-between gap-2.5">
                            <div class="flex items-center gap-2">
                                <div
                                    class="w-8 h-8 rounded-xl bg-[#ffd76a]/20 border border-[#ffd76a]/30 flex items-center justify-center text-[#ffd76a]">
                                    <span class="material-symbols-outlined text-lg">calendar_month</span>
                                </div>
                                <div>
                                    <h4 class="font-display font-extrabold text-sm text-[#ffd76a] tracking-tight">
                                        {{ $monthPeriod }}</h4>
                                    <span class="text-[10.5px] font-mono text-white/50">{{ $monthBills->count() }}
                                        Invoices</span>
                                </div>
                            </div>

                            <!-- Month Financial Summary Chips -->
                            <div class="flex flex-wrap items-center gap-2 text-[10.5px] font-mono">
                                <span class="px-2.5 py-1 rounded-lg bg-white/5 border border-white/10 text-[#e8ddff]">
                                    Total: <strong class="text-[#ffd76a]">₹{{ number_format($monthTotal) }}</strong>
                                </span>
                                <span
                                    class="px-2.5 py-1 rounded-lg bg-emerald-500/15 border border-emerald-500/30 text-emerald-300">
                                    Paid: <strong>₹{{ number_format($monthPaid) }}</strong>
                                </span>
                                @if ($monthPending > 0)
                                    <span
                                        class="px-2.5 py-1 rounded-lg bg-amber-500/15 border border-amber-500/30 text-amber-300">
                                        Pending: <strong>₹{{ number_format($monthPending) }}</strong>
                                    </span>
                                @endif
                            </div>
                        </div>

                        <!-- Scrollable Table Container -->
                        <div class="overflow-x-auto">
                            <table class="w-full text-left text-xs border-collapse">
                                <thead>
                                    <tr
                                        class="border-b border-white/10 bg-white/[0.02] text-[#ffd76a] font-mono text-[10px] uppercase tracking-wider">
                                        <th class="py-2.5 px-3">Resident / Household</th>
                                        <th class="py-2.5 px-3 text-right whitespace-nowrap w-24">Amount</th>
                                        <th class="py-2.5 px-3 text-center whitespace-nowrap w-28">Status</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-white/5 font-body-md text-xs">
                                    @foreach ($monthBills as $bill)
                                        <tr
                                            class="hover:bg-white/[0.04] transition-colors {{ $bill->trashed() ? 'bg-purple-950/10' : '' }}">
                                            <td class="py-3 px-3 align-top">
                                                <div class="space-y-1 min-w-0 flex-1">
                                                    @if (auth()->user()->canPermission('Manage bills'))
                                                        <div
                                                            class="font-display font-bold text-[#e8ddff] text-xs leading-tight">
                                                            {{ $bill->user->name ?? 'Resident' }}
                                                        </div>
                                                        <div class="font-mono text-[10px] text-white/50">
                                                            House
                                                            {{ $bill->user->house_no ?? 'N/A' }}{{ $bill->user->block ? ' · Block ' . $bill->user->block : '' }}
                                                        </div>
                                                        @if (!empty($bill->user->mobile))
                                                            <div
                                                                class="font-mono text-[10px] text-[#ffd76a]/80 flex items-center gap-1">
                                                                <span
                                                                    class="material-symbols-outlined text-[11px]">call</span>
                                                                <span>{{ $bill->user->mobile }}</span>
                                                            </div>
                                                        @endif
                                                    @else
                                                        <div class="font-display font-bold text-[#e8ddff] text-xs">
                                                            {{ $bill->period }}
                                                        </div>
                                                    @endif

                                                    <!-- Action buttons inside Resident / Household column -->
                                                    @if (auth()->user()->canPermission('Manage bills'))
                                                        <div class="flex items-center gap-1.5 pt-1">
                                                            @if (!$bill->trashed())
                                                                @if ($bill->status !== 'paid')
                                                                    @if ($bill->exists)
                                                                        <form method="POST"
                                                                            action="{{ route('maintenance.pay', $bill) }}"
                                                                            class="inline">
                                                                            @csrf
                                                                            <button type="submit" title="Mark Paid"
                                                                                class="px-2 py-0.5 rounded-lg bg-gradient-to-r from-[#ffd76a] to-[#f4bf32] text-[#1a0b3d] font-display font-extrabold text-[10px] flex items-center gap-0.5 shadow-sm active:scale-95 transition cursor-pointer">
                                                                                <span
                                                                                    class="material-symbols-outlined text-[11px] font-bold">check_circle</span>
                                                                                <span>Pay</span>
                                                                            </button>
                                                                        </form>
                                                                    @else
                                                                        <form method="POST"
                                                                            action="{{ route('maintenance.pay-resident') }}"
                                                                            class="inline">
                                                                            @csrf
                                                                            <input type="hidden" name="user_id" value="{{ $bill->user_id }}">
                                                                            <input type="hidden" name="period" value="{{ $bill->period }}">
                                                                            <input type="hidden" name="amount" value="{{ $bill->amount }}">
                                                                            <button type="submit" title="Mark Paid"
                                                                                class="px-2 py-0.5 rounded-lg bg-gradient-to-r from-[#ffd76a] to-[#f4bf32] text-[#1a0b3d] font-display font-extrabold text-[10px] flex items-center gap-0.5 shadow-sm active:scale-95 transition cursor-pointer">
                                                                                <span
                                                                                    class="material-symbols-outlined text-[11px] font-bold">check_circle</span>
                                                                                <span>Pay</span>
                                                                            </button>
                                                                        </form>
                                                                    @endif
                                                                @endif
                                                            @else
                                                                <form method="POST"
                                                                    action="{{ route('maintenance.restore', $bill->id) }}"
                                                                    class="inline"
                                                                    onsubmit="return confirm('Restore this maintenance bill for {{ addslashes($bill->user->name ?? 'resident') }}?');">
                                                                    @csrf
                                                                    <button type="submit" title="Restore Bill"
                                                                        class="px-1.5 py-0.5 rounded-lg bg-emerald-500/15 hover:bg-emerald-500/25 border border-emerald-500/30 text-emerald-300 font-bold text-[10px] flex items-center gap-0.5 active:scale-95 transition cursor-pointer">
                                                                        <span
                                                                            class="material-symbols-outlined text-xs">restore_from_trash</span>
                                                                        <span>Restore</span>
                                                                    </button>
                                                                </form>
                                                            @endif
                                                        </div>
                                                    @endif
                                                </div>
                        </div>
                        </td>

                        <td
                            class="py-3 px-3 text-right align-top font-mono font-bold text-[#e8ddff] whitespace-nowrap text-sm">
                            ₹{{ number_format($bill->amount) }}
                        </td>

                        <td class="py-3 px-3 text-center align-top whitespace-nowrap">
                            <div>
                                <span
                                    class="inline-block px-2 py-0.5 rounded-full font-mono text-[9px] font-bold tracking-wider uppercase {{ $bill->trashed() ? 'bg-purple-500/20 border border-purple-400/50 text-purple-300' : ($bill->status === 'paid' ? 'bg-emerald-500/20 border border-emerald-400/50 text-emerald-300' : ($bill->status === 'overdue' ? 'bg-rose-500/20 border border-rose-400/50 text-rose-300' : 'bg-amber-500/20 border border-amber-400/50 text-amber-300')) }}">
                                    {{ $bill->trashed() ? 'TRASHED' : strtoupper($bill->status) }}
                                </span>
                            </div>
                            @if ($bill->status === 'paid')
                                @if ($bill->updated_at)
                                    <div class="mt-1 font-mono text-[10px] text-white/70 tracking-tight"
                                        title="Paid Date & Time">
                                        {{ $bill->updated_at->format('d-m-Y H:i') }}
                                    </div>
                                @endif
                                <div class="mt-0.5 font-mono text-[9px] text-emerald-300/80 font-semibold tracking-tight"
                                    title="Receipt Number">
                                    {{ $bill->receipt_no ?? 'AE-RCPT-' . $bill->id }}
                                </div>
                            @endif
                        </td>
                        </tr>
                @endforeach
                </tbody>
                </table>
            </div>

            <!-- Scroll Hint for small screens -->
            <div
                class="py-1 px-3 bg-white/[0.01] border-t border-white/5 text-[9.5px] font-mono text-white/40 flex items-center justify-between">
                <span>Month total: ₹{{ number_format($monthTotal) }} ({{ $monthBills->count() }} bills)</span>
                <span class="hidden sm:inline text-white/30">Scroll horizontally if table overflows</span>
            </div>

    </div>
    @endforeach
    </div>
    @endif

    <!-- Pagination -->
    <div class="pt-2">
        {{ $bills->links() }}
    </div>

    </div>

    <script>
        function initMonthCombobox() {
            const input = document.getElementById('month-combobox-input');
            const menu = document.getElementById('month-combobox-menu');
            const arrow = document.getElementById('month-combobox-arrow');
            const arrowIcon = document.getElementById('combobox-arrow-icon');
            const clearBtn = document.getElementById('month-combobox-clear');
            const container = document.getElementById('month-combobox-container');
            const optionBtns = document.querySelectorAll('.month-option-btn');
            const noMatches = document.getElementById('no-month-matches');
            const doneBtn = document.getElementById('month-dropdown-close-btn');

            if (!input || !menu) return;

            function openMenu() {
                menu.classList.remove('hidden');
                if (arrowIcon) arrowIcon.classList.add('rotate-180', 'text-[#ffd76a]');
            }

            function closeMenu() {
                menu.classList.add('hidden');
                if (arrowIcon) arrowIcon.classList.remove('rotate-180', 'text-[#ffd76a]');
            }

            function updateClearBtn() {
                if (clearBtn) {
                    if (input.value.trim().length > 0) {
                        clearBtn.classList.remove('hidden');
                    } else {
                        clearBtn.classList.add('hidden');
                    }
                }
            }

            input.addEventListener('focus', openMenu);
            input.addEventListener('click', openMenu);

            if (arrow) {
                arrow.addEventListener('click', function(e) {
                    e.preventDefault();
                    e.stopPropagation();
                    if (menu.classList.contains('hidden')) {
                        openMenu();
                        input.focus();
                    } else {
                        closeMenu();
                    }
                });
            }

            if (doneBtn) {
                doneBtn.addEventListener('click', function(e) {
                    e.preventDefault();
                    e.stopPropagation();
                    closeMenu();
                });
            }

            if (clearBtn) {
                clearBtn.addEventListener('click', function(e) {
                    e.preventDefault();
                    e.stopPropagation();
                    input.value = '';
                    updateClearBtn();
                    input.focus();
                    openMenu();
                    // Show all options again
                    optionBtns.forEach(btn => btn.classList.remove('hidden'));
                    if (noMatches) noMatches.classList.add('hidden');
                });
            }

            // Live filter as user types
            input.addEventListener('input', function() {
                openMenu();
                updateClearBtn();
                const term = input.value.toLowerCase().trim();
                let visibleCount = 0;

                optionBtns.forEach(btn => {
                    const val = (btn.getAttribute('data-val') || '').toLowerCase();
                    const text = btn.textContent.toLowerCase();
                    if (!term || val.includes(term) || text.includes(term)) {
                        btn.classList.remove('hidden');
                        visibleCount++;
                    } else {
                        btn.classList.add('hidden');
                    }
                });

                if (noMatches) {
                    if (visibleCount === 0 && term.length > 0) {
                        noMatches.classList.remove('hidden');
                    } else {
                        noMatches.classList.add('hidden');
                    }
                }
            });

            // Selecting an option
            optionBtns.forEach(btn => {
                btn.addEventListener('click', function(e) {
                    e.preventDefault();
                    const val = this.getAttribute('data-val');
                    input.value = val === 'all' ? 'All Months' : val;
                    updateClearBtn();
                    closeMenu();
                });
            });

            // Close when clicking outside
            document.addEventListener('click', function(e) {
                if (container && !container.contains(e.target)) {
                    closeMenu();
                }
            });

            // Close on Escape key
            input.addEventListener('keydown', function(e) {
                if (e.key === 'Escape') {
                    closeMenu();
                }
            });

            updateClearBtn();
        }

        document.addEventListener('DOMContentLoaded', initMonthCombobox);
    </script>
@endsection
