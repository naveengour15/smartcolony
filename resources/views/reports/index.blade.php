@extends('layouts.app')

@section('back', route('dashboard'))
@section('appbar_title', 'Society Analytics')
@section('appbar_sub', 'METRICS & FINANCIAL REPORTS')

@section('content')
<div class="space-y-5">

    <!-- Header Box -->
    @include('partials.page-header', [
        'title' => 'Society Analytics',
        'subtitle' => 'METRICS & FINANCIAL OVERVIEW',
        'badge' => 'ADMIN ONLY',
    ])

    <!-- Quick Stats Grid -->
    <div class="grid grid-cols-2 gap-3">
        <!-- Households -->
        <div class="glass-card rounded-2xl p-4 border border-white/10 space-y-2">
            <div class="w-9 h-9 rounded-xl bg-[#7c3aed]/20 text-primary flex items-center justify-center">
                <span class="material-symbols-outlined text-lg">groups</span>
            </div>
            <div>
                <div class="font-mono text-2xl font-black text-[#e8ddff]">{{ $residentCount }}</div>
                <div class="text-[11px] text-white/50">Approved Households</div>
            </div>
        </div>

        <!-- Visitors this month -->
        <div class="glass-card rounded-2xl p-4 border border-white/10 space-y-2">
            <div class="w-9 h-9 rounded-xl bg-[#00E5A0]/20 text-[#00E5A0] flex items-center justify-center">
                <span class="material-symbols-outlined text-lg">badge</span>
            </div>
            <div>
                <div class="font-mono text-2xl font-black text-[#00E5A0]">{{ $visitorCountThisMonth }}</div>
                <div class="text-[11px] text-white/50">Visitors This Month</div>
            </div>
        </div>
    </div>

    <!-- Maintenance Collection Chart -->
    <div class="glass-card rounded-3xl p-5 border border-white/15 space-y-4 shadow-xl">
        <div class="flex items-center justify-between">
            <div class="flex items-center gap-2">
                <span class="material-symbols-outlined text-[#ffd76a] text-lg">payments</span>
                <h3 class="font-display font-bold text-xs text-[#e8ddff] uppercase tracking-wider">Maintenance Collection (Last 6 Months)</h3>
            </div>
            <span class="font-mono text-[10px] text-rose-300 font-bold">₹{{ number_format($outstandingDues) }} DUES</span>
        </div>

        <div class="h-40 flex items-end justify-between gap-3 pt-6 pb-2 px-2 border-b border-white/10">
            @php $max = $collectionByMonth->max() ?: 1; @endphp
            @forelse($collectionByMonth as $label => $total)
                @php $heightPercent = max(8, round(($total / $max) * 100)); @endphp
                <div class="flex-1 flex flex-col items-center gap-2 h-full justify-end group">
                    <div class="font-mono text-[9px] text-[#ffd76a] opacity-0 group-hover:opacity-100 transition-opacity whitespace-nowrap">
                        ₹{{ number_format($total) }}
                    </div>
                    <div class="w-full max-w-[28px] rounded-t-lg bg-gradient-to-t from-[#7c3aed] to-[#ffd76a] shadow-[0_0_12px_rgba(244,191,50,0.25)] transition-all duration-500 hover:brightness-125"
                        style="height: {{ $heightPercent }}%;"></div>
                    <span class="font-mono text-[9.5px] text-white/50 font-bold uppercase truncate w-full text-center">
                        {{ $label }}
                    </span>
                </div>
            @empty
                <div class="w-full text-center py-6 text-xs text-white/40">No payment data recorded</div>
            @endforelse
        </div>

        <div class="flex justify-between items-center text-xs font-mono text-white/60 pt-1">
            <span>Outstanding Pending:</span>
            <span class="text-rose-300 font-bold">₹{{ number_format($outstandingDues) }}</span>
        </div>
    </div>

    <!-- Complaints by Category Breakdown -->
    <div class="glass-card rounded-2xl p-4 border border-white/10 space-y-3">
        <div class="flex items-center gap-2 pb-2 border-b border-white/10">
            <span class="material-symbols-outlined text-rose-300 text-lg">pie_chart</span>
            <h3 class="font-display font-bold text-xs text-[#e8ddff] uppercase tracking-wider">Complaints by Category</h3>
        </div>

        <div class="space-y-2">
            @forelse($complaintsByCategory as $category => $total)
                <div class="flex items-center justify-between py-1.5 border-b border-white/5 last:border-0 font-mono text-xs">
                    <span class="text-white/80 uppercase font-semibold">{{ $category }}</span>
                    <span class="px-2 py-0.5 rounded-full bg-white/5 border border-white/10 text-[#ffd76a] font-bold">{{ $total }}</span>
                </div>
            @empty
                <div class="text-center py-2 text-xs text-white/40">No complaints recorded</div>
            @endforelse
        </div>
    </div>

</div>
@endsection
