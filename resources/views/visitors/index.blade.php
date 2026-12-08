@extends('layouts.app')

@section('back', route('dashboard'))
@section('appbar_title', 'Visitor Management')
@section('appbar_sub', 'GATE PASS & SECURITY')

@section('content')
<div class="space-y-5">

    <!-- Header Box -->
    @include('partials.page-header', [
        'title' => 'Visitor Management',
        'subtitle' => 'GATE PASS & SECURITY DESK',
        'actionUrl' => route('visitors.create'),
        'actionLabel' => 'Pre-approve',
        'actionIcon' => 'add',
    ])

    <form method="GET" action="{{ route('visitors.index') }}" class="glass-card rounded-2xl p-3 border border-white/10 grid grid-cols-1 sm:grid-cols-4 gap-2">
        <input name="q" type="search" value="{{ $filters['q'] ?? '' }}" placeholder="Visitor, resident, phone or vehicle..."
            data-live-search="#visitors-list" data-search-empty="#visitors-search-empty" autocomplete="off"
            class="bg-white/[0.04] border border-white/15 focus:border-primary rounded-xl px-3 py-2 text-xs text-[#e8ddff] placeholder:text-white/30">
        <select name="status" data-auto-submit class="bg-[#1e1638] border border-white/15 rounded-xl px-3 py-2 text-xs text-[#e8ddff]">
            <option value="">All statuses</option>
            @foreach(['expected' => 'Expected', 'checked_in' => 'Checked in', 'checked_out' => 'Checked out'] as $status => $label)
                <option value="{{ $status }}" @selected(($filters['status'] ?? '') === $status)>{{ $label }}</option>
            @endforeach
        </select>
        <input name="date" type="date" data-auto-submit value="{{ $filters['date'] ?? '' }}" aria-label="Visit date"
            class="bg-white/[0.04] border border-white/15 rounded-xl px-3 py-2 text-xs text-[#e8ddff]">
        <div class="flex gap-2">
            <button class="flex-1 px-3 py-2 rounded-xl bg-primary/20 border border-primary/30 text-primary text-xs font-bold">Filter</button>
            @if(collect($filters)->filter()->isNotEmpty())
                <a href="{{ route('visitors.index') }}" class="px-3 py-2 rounded-xl bg-white/5 text-white/60 text-xs">Clear</a>
            @endif
        </div>
    </form>

    <!-- Visitors List -->
    <div id="visitors-list" class="space-y-3">
        @forelse($visitors as $v)
            <div class="live-search-item glass-card rounded-2xl p-4 border border-white/10 space-y-3"
                data-search="{{ strtolower($v->visitor_name . ' ' . ($v->phone ?? '') . ' ' . ($v->vehicle_no ?? '') . ' ' . ($v->purpose ?? '') . ' ' . ($v->resident?->name ?? '') . ' ' . ($v->resident?->house_no ?? '')) }}">
                <div class="flex items-start justify-between gap-2">
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 rounded-2xl bg-gradient-to-tr from-[#10b981] to-[#06b6d4] flex items-center justify-center font-display font-bold text-xs text-[#1a0b3d] shadow-md shrink-0">
                            {{ strtoupper(substr($v->visitor_name, 0, 2)) }}
                        </div>
                        <div>
                            <h4 class="font-display font-bold text-sm text-[#e8ddff]">{{ $v->visitor_name }}</h4>
                            <div class="text-[11px] text-white/50">
                                <span class="text-[#ffd76a] font-semibold">{{ $v->purpose ?? 'Guest' }}</span>
                                @if(auth()->user()->canPermission('Manage residents') || auth()->user()->role === 'security')
                                    · to <span class="text-white/80 font-medium">{{ $v->resident->name }}</span> (House {{ $v->resident->house_no }})
                                @endif
                            </div>
                        </div>
                    </div>

                    <span class="px-2.5 py-0.5 rounded-full font-mono text-[9px] font-bold tracking-wider uppercase shrink-0 {{ $v->status === 'checked_out' ? 'bg-emerald-500/20 border border-emerald-400/50 text-emerald-300' : ($v->status === 'checked_in' ? 'bg-purple-500/20 border border-purple-400/50 text-purple-300' : 'bg-amber-500/20 border border-amber-400/50 text-amber-300') }}">
                        {{ strtoupper(str_replace('_', ' ', $v->status)) }}
                    </span>
                </div>

                @if($v->vehicle_no || $v->phone)
                    <div class="grid grid-cols-2 gap-2 pt-2 border-t border-white/5 font-mono text-xs text-white/60">
                        @if($v->vehicle_no)
                            <div class="flex items-center gap-1.5">
                                <span class="material-symbols-outlined text-sm text-white/40">directions_car</span>
                                <span class="text-white/80">{{ $v->vehicle_no }}</span>
                            </div>
                        @else
                            <div></div>
                        @endif
                        @if($v->phone)
                            <div class="flex items-center gap-1.5 justify-end">
                                <span class="material-symbols-outlined text-sm text-white/40">call</span>
                                <a href="tel:{{ $v->phone }}" class="hover:text-primary transition">{{ $v->phone }}</a>
                            </div>
                        @endif
                    </div>
                @endif

                @if(auth()->user()->canPermission('Manage residents') || auth()->user()->role === 'security')
                    <div class="pt-2 border-t border-white/10">
                        @if($v->status === 'expected')
                            <form method="POST" action="{{ route('visitors.checkin', $v) }}">
                                @csrf
                                <button type="submit"
                                    class="w-full py-2 rounded-xl bg-purple-500/20 border border-purple-400/50 text-purple-300 font-display font-bold text-xs flex items-center justify-center gap-1.5 hover:bg-purple-500/30 active:scale-95 transition">
                                    <span class="material-symbols-outlined text-base">login</span>
                                    <span>Check In Visitor</span>
                                </button>
                            </form>
                        @elseif($v->status === 'checked_in')
                            <form method="POST" action="{{ route('visitors.checkout', $v) }}">
                                @csrf
                                <button type="submit"
                                    class="w-full py-2 rounded-xl bg-emerald-500/20 border border-emerald-400/50 text-emerald-300 font-display font-bold text-xs flex items-center justify-center gap-1.5 hover:bg-emerald-500/30 active:scale-95 transition">
                                    <span class="material-symbols-outlined text-base">logout</span>
                                    <span>Check Out Visitor</span>
                                </button>
                            </form>
                        @endif
                    </div>
                @endif
            </div>
        @empty
            <div class="glass-card rounded-2xl p-8 text-center text-white/40">
                <span class="material-symbols-outlined text-4xl mb-2 text-white/20">badge</span>
                <p class="text-xs">No visitor logs recorded today</p>
            </div>
        @endforelse
    </div>

    <!-- Pagination -->
    <div class="pt-2">
        {{ $visitors->links() }}
    </div>

</div>
@endsection
