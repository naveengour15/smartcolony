@extends('layouts.app')

@section('back', route('maintenance.index'))
@section('appbar_title', 'Generate Bill')
@section('appbar_sub', 'MAINTENANCE INVOICE')

@section('content')
<div class="space-y-5">
    <!-- Header Box -->
    @include('partials.page-header', [
        'title' => 'Generate Bill',
        'subtitle' => 'MAINTENANCE INVOICE & DUES',
    ])

    @if($canConfigureDefaultAmount ?? false)
        <form method="POST" action="{{ route('maintenance.default-amount') }}" class="glass-card rounded-2xl p-5 border border-[#ffd76a]/25 space-y-3">
            @csrf
            <div class="flex items-center justify-between gap-2 border-b border-white/10 pb-2.5">
                <div class="flex items-center gap-2">
                    <span class="material-symbols-outlined text-[#ffd76a] text-lg">tune</span>
                    <div>
                        <h3 class="font-display text-xs font-bold text-[#e8ddff] uppercase tracking-wider">Monthly Maintenance Rate</h3>
                        <p class="text-[11px] text-white/50">Applies automatically from <strong class="text-[#ffd76a]">{{ $nextMonthLabel }}</strong> onwards</p>
                    </div>
                </div>
                <span class="px-2.5 py-1 rounded-full bg-white/[0.06] border border-white/15 font-mono text-[10px] font-bold text-[#ffd76a] shrink-0">
                    Current: ₹{{ number_format($currentDefaultAmount ?? 500) }}
                </span>
            </div>

            <div class="flex items-end gap-2.5">
                <div class="flex-1">
                    <label class="font-mono text-[10.5px] font-bold text-[#ffd76a] tracking-wider uppercase block mb-1">
                        Next Month Amount (₹)
                    </label>
                    <input name="amount" type="number" step="0.01" min="1" required
                        value="{{ $nextMonthAmount ?? ($currentDefaultAmount ?? 500) }}" placeholder="500"
                        class="w-full bg-white/[0.04] border border-white/15 focus:border-primary focus:ring-1 focus:ring-primary rounded-xl px-3.5 py-2.5 text-sm font-mono text-[#e8ddff] placeholder:text-white/30 focus:outline-none transition">
                </div>
                <button type="submit"
                    class="px-4 py-2.5 rounded-xl bg-gradient-to-r from-[#ffd76a] to-[#f4bf32] text-[#1a0b3d] font-display font-extrabold text-xs flex items-center gap-1.5 shadow-md active:scale-95 transition cursor-pointer shrink-0">
                    <span class="material-symbols-outlined text-base">save</span>
                    <span>Save Rate</span>
                </button>
            </div>
            @if($nextMonthAmount !== null)
                <p class="text-[11px] font-mono text-emerald-300">
                    Scheduled: ₹{{ number_format($nextMonthAmount) }}/month starting {{ \Carbon\Carbon::createFromFormat('Y-m', $nextEffectiveMonth)->format('F Y') }}
                </p>
            @endif
        </form>
    @endif

    <form method="POST" action="{{ route('maintenance.store') }}" class="space-y-4">
        @csrf

        <div class="glass-card rounded-2xl p-5 border border-white/15 space-y-3.5">
            <div>
                <label class="font-mono text-[10.5px] font-bold text-[#ffd76a] tracking-wider uppercase block mb-1">Select Resident</label>
                <select name="user_id" id="resident_select" required
                    class="w-full bg-[#1e1638] border border-white/15 focus:border-primary focus:ring-1 focus:ring-primary rounded-xl px-3.5 py-2.5 text-sm text-[#e8ddff] focus:outline-none transition">
                    <option value="" class="bg-[#1e1638]">-- Select Resident Household --</option>
                    <option value="all" {{ old('user_id') === 'all' ? 'selected' : '' }} class="bg-[#241a45] text-[#ffd76a] font-bold">
                        🌟 All Residents (All {{ $residents->count() }} Households)
                    </option>
                    @foreach($residents as $r)
                        <option value="{{ $r->id }}" {{ old('user_id') == $r->id ? 'selected' : '' }} class="bg-[#1e1638]">
                            {{ $r->name }} (House {{ $r->house_no }}{{ $r->block ? ' · Block '.$r->block : '' }})
                        </option>
                    @endforeach
                </select>

                <div id="all-residents-hint" class="hidden mt-2 p-2.5 rounded-xl bg-[#ffd76a]/10 border border-[#ffd76a]/30 text-[#ffd76a] text-xs flex items-center gap-2">
                    <span class="material-symbols-outlined text-base">groups</span>
                    <span>Monthly bill will be created for <strong>all {{ $residents->count() }} active resident households</strong>.</span>
                </div>
            </div>

            <div>
                <label class="font-mono text-[10.5px] font-bold text-[#ffd76a] tracking-wider uppercase block mb-1">Billing Period</label>
                <input name="period" value="{{ old('period', now()->format('F Y')) }}" placeholder="e.g. August 2026" required
                    class="w-full bg-white/[0.04] border border-white/15 focus:border-primary focus:ring-1 focus:ring-primary rounded-xl px-3.5 py-2.5 text-sm text-[#e8ddff] placeholder:text-white/30 focus:outline-none transition">
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="font-mono text-[10.5px] font-bold text-[#ffd76a] tracking-wider uppercase block mb-1">Amount (₹)</label>
                    <input name="amount" type="number" step="0.01" value="{{ old('amount', $currentDefaultAmount ?? 500) }}" placeholder="500" required
                        class="w-full bg-white/[0.04] border border-white/15 focus:border-primary focus:ring-1 focus:ring-primary rounded-xl px-3.5 py-2.5 text-sm font-mono text-[#e8ddff] placeholder:text-white/30 focus:outline-none transition">
                </div>
                <div>
                    <label class="font-mono text-[10.5px] font-bold text-[#ffd76a] tracking-wider uppercase block mb-1">Due Date</label>
                    <input name="due_date" type="date" value="{{ old('due_date', now()->addDays(15)->format('Y-m-d')) }}" required
                        class="w-full bg-white/[0.04] border border-white/15 focus:border-primary focus:ring-1 focus:ring-primary rounded-xl px-3.5 py-2.5 text-sm text-[#e8ddff] focus:outline-none transition">
                </div>
            </div>
        </div>

        <button type="submit" id="submit-btn"
            class="w-full py-3.5 rounded-2xl bg-gradient-to-r from-[#ffd76a] via-[#f4bf32] to-[#d946ef] text-[#1a0b3d] font-display font-extrabold text-base tracking-wide flex items-center justify-center gap-2 shadow-[0_8px_25px_rgba(217,70,239,0.35)] active:scale-95 hover:brightness-105 transition-all cursor-pointer">
            <span class="material-symbols-outlined text-xl font-bold" id="btn-icon">send</span>
            <span id="btn-text">Issue Invoice</span>
        </button>
    </form>
</div>

<script>
    const residentSelect = document.getElementById('resident_select');
    const allResidentsHint = document.getElementById('all-residents-hint');
    const btnText = document.getElementById('btn-text');
    const btnIcon = document.getElementById('btn-icon');

    function updateView() {
        if (residentSelect.value === 'all') {
            allResidentsHint.classList.remove('hidden');
            btnText.textContent = 'Issue Invoices for All Residents';
            btnIcon.textContent = 'playlist_add_check';
        } else {
            allResidentsHint.classList.add('hidden');
            btnText.textContent = 'Issue Invoice';
            btnIcon.textContent = 'send';
        }
    }

    residentSelect.addEventListener('change', updateView);
    updateView();
</script>
@endsection
