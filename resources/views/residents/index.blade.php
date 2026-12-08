@extends('layouts.app')

@section('back', route('dashboard'))
@section('appbar_title', 'Residents Directory')
@section('appbar_sub', 'HOUSEHOLDS & MEMBERS')

@section('content')
    <div class="space-y-5">

        <!-- Header Box -->
        @include('partials.page-header', [
            'title' => 'Residents Directory',
            'subtitle' => 'HOUSEHOLDS & MEMBERS · ' . $approvedCount . ' APPROVED',
            'actionUrl' => route('residents.create'),
            'actionLabel' => 'Add Resident',
            'actionIcon' => 'add',
            'actionPermission' => auth()->user()->canPermission('Manage residents'),
        ])

        <!-- Search Form -->
        <form method="GET" action="{{ route('residents.index') }}"
            class="glass-card rounded-2xl p-3 border border-white/10 grid grid-cols-1 sm:grid-cols-4 gap-2">
            <input name="q" type="search" value="{{ $filters['q'] ?? '' }}" placeholder="Name, mobile, block or house..."
                data-live-search="#residents-list" data-search-empty="#residents-search-empty" autocomplete="off"
                class="bg-white/[0.04] border border-white/15 focus:border-primary rounded-xl px-3 py-2 text-xs text-[#e8ddff] placeholder:text-white/30">
            <select name="status" data-auto-submit class="bg-[#1e1638] border border-white/15 rounded-xl px-3 py-2 text-xs text-[#e8ddff]">
                <option value="">All statuses</option>
                @foreach (['approved' => 'Approved', 'pending' => 'Pending', 'rejected' => 'Rejected'] as $status => $label)
                    <option value="{{ $status }}" @selected(($filters['status'] ?? '') === $status)>{{ $label }}</option>
                @endforeach
            </select>
            <input name="block" value="{{ $filters['block'] ?? '' }}" placeholder="Block"
                class="bg-white/[0.04] border border-white/15 focus:border-primary rounded-xl px-3 py-2 text-xs text-[#e8ddff] placeholder:text-white/30">
            <div class="flex gap-2">
                <button
                    class="flex-1 px-3 py-2 rounded-xl bg-primary/20 border border-primary/30 text-primary text-xs font-bold">Filter</button>
                @if (collect($filters)->filter()->isNotEmpty())
                    <a href="{{ route('residents.index') }}"
                        class="px-3 py-2 rounded-xl bg-white/5 text-white/60 text-xs">Clear</a>
                @endif
            </div>
        </form>

        <!-- Residents List -->
        <div id="residents-list" class="space-y-3">
            @forelse($residents as $r)
                <div class="live-search-item glass-card rounded-2xl p-4 border border-white/10 space-y-3"
                    data-search="{{ strtolower($r->name . ' ' . ($r->mobile ?? '') . ' ' . ($r->house_no ?? '') . ' ' . ($r->block ?? '')) }}">
                    <div class="flex items-center justify-between">
                        <div class="flex items-center gap-3 min-w-0">
                            <div
                                class="w-11 h-11 rounded-2xl bg-gradient-to-tr from-[#7c3aed] to-[#d946ef] flex items-center justify-center font-display font-bold text-sm text-white shadow-md shrink-0">
                                {{ $r->initials() }}
                            </div>
                            <div class="min-w-0">
                                <h4 class="font-display font-bold text-sm text-[#e8ddff] truncate">{{ $r->name }}</h4>
                                <div class="font-mono text-[11px] text-[#ffd76a] font-semibold">
                                    House {{ $r->house_no }}{{ $r->block ? ' · Block ' . $r->block : '' }}
                                </div>
                            </div>
                        </div>
                        <span
                            class="px-2.5 py-1 rounded-full font-mono text-[9px] font-bold tracking-wider uppercase {{ $r->status === 'approved' ? 'bg-emerald-500/20 border border-emerald-400/50 text-emerald-300' : ($r->status === 'pending' ? 'bg-amber-500/20 border border-amber-400/50 text-amber-300' : 'bg-rose-500/20 border border-rose-400/50 text-rose-300') }}">
                            {{ strtoupper($r->status) }}
                        </span>
                    </div>

                    <div class="grid grid-cols-2 gap-2 pt-2 border-t border-white/5 font-mono text-xs">
                        <div class="flex items-center gap-1.5 text-white/70">
                            <span class="material-symbols-outlined text-sm text-white/40">call</span>
                            <a href="tel:{{ $r->mobile }}"
                                class="hover:text-primary transition">{{ $r->mobile }}</a>
                        </div>
                        <div class="flex items-center gap-1.5 text-white/70 justify-end">
                            <span class="material-symbols-outlined text-sm text-white/40">family_restroom</span>
                            <span>{{ $r->members_count ?? '1' }} members</span>
                        </div>
                    </div>

                    @if (auth()->user()->canPermission('Manage residents') && $r->status === 'pending')
                        <div class="flex gap-2 pt-2 border-t border-white/10">
                            <form method="POST" action="{{ route('residents.approve', $r) }}" class="flex-1">
                                @csrf
                                <button type="submit"
                                    class="w-full py-2 rounded-xl bg-emerald-500/20 border border-emerald-400/50 text-emerald-300 font-display font-bold text-xs flex items-center justify-center gap-1 hover:bg-emerald-500/30 active:scale-95 transition">
                                    <span class="material-symbols-outlined text-sm">check</span> Approve
                                </button>
                            </form>
                            <form method="POST" action="{{ route('residents.reject', $r) }}" class="flex-1">
                                @csrf
                                <button type="submit"
                                    class="w-full py-2 rounded-xl bg-rose-500/20 border border-rose-500/50 text-rose-300 font-display font-bold text-xs flex items-center justify-center gap-1 hover:bg-rose-500/30 active:scale-95 transition">
                                    <span class="material-symbols-outlined text-sm">close</span> Reject
                                </button>
                            </form>
                        </div>
                    @endif
                </div>
            @empty
                <div class="glass-card rounded-2xl p-8 text-center text-white/40">
                    <span class="material-symbols-outlined text-4xl mb-2 text-white/20">search_off</span>
                    <p class="text-xs">No residents found</p>
                </div>
            @endforelse
        </div>

        <!-- Pagination -->
        <div class="pt-2">
            {{ $residents->links() }}
        </div>

    </div>
@endsection
