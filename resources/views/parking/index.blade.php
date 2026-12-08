@extends('layouts.app')

@section('back', route('dashboard'))
@section('appbar_title', 'Parking Slots')
@section('appbar_sub', 'VEHICLE ALLOCATIONS')

@section('content')
    <div class="space-y-5">

        <!-- Header Box -->
        @include('partials.page-header', [
            'title' => 'Parking Slots',
            'subtitle' => 'VEHICLE ALLOCATIONS & RESERVED BAYS',
            'actionUrl' => route('parking.create'),
            'actionLabel' => 'Add Slot',
            'actionIcon' => 'add',
            'actionPermission' => auth()->user()->canPermission('Manage residents'),
        ])

        <form method="GET" action="{{ route('parking.index') }}"
            class="glass-card rounded-2xl p-3 border border-white/10 grid grid-cols-1 sm:grid-cols-4 gap-2">
            <input name="q" type="search" value="{{ $filters['q'] ?? '' }}" placeholder="Slot, house, resident or vehicle..."
                data-live-search="#parking-list" data-search-empty="#parking-search-empty" autocomplete="off"
                class="bg-white/[0.04] border border-white/15 rounded-xl px-3 py-2 text-xs text-[#e8ddff] placeholder:text-white/30">
            <select name="type" data-auto-submit class="bg-[#1e1638] border border-white/15 rounded-xl px-3 py-2 text-xs text-[#e8ddff]">
                <option value="">All vehicle types</option>
                @foreach (['car' => 'Car', 'bike' => 'Bike', 'other' => 'Other'] as $type => $label)
                    <option value="{{ $type }}" @selected(($filters['type'] ?? '') === $type)>{{ $label }}</option>
                @endforeach
            </select>
            <select name="assignment" data-auto-submit
                class="bg-[#1e1638] border border-white/15 rounded-xl px-3 py-2 text-xs text-[#e8ddff]">
                <option value="">All slots</option>
                <option value="assigned" @selected(($filters['assignment'] ?? '') === 'assigned')>Assigned</option>
                <option value="vacant" @selected(($filters['assignment'] ?? '') === 'vacant')>Vacant</option>
            </select>
            <div class="flex gap-2">
                <button
                    class="flex-1 px-3 py-2 rounded-xl bg-primary/20 border border-primary/30 text-primary text-xs font-bold">Filter</button>
                @if (collect($filters)->filter()->isNotEmpty())
                    <a href="{{ route('parking.index') }}"
                        class="px-3 py-2 rounded-xl bg-white/5 text-white/60 text-xs">Clear</a>
                @endif
            </div>
        </form>

        <!-- Slots Grid / List -->
        <div id="parking-list" class="space-y-3">
            @forelse($slots as $s)
                <div class="live-search-item glass-card rounded-2xl p-4 border border-white/10 space-y-2.5"
                    data-search="{{ strtolower($s->slot_no . ' ' . ($s->house_no ?? '') . ' ' . ($s->vehicle_no ?? '') . ' ' . ($s->user?->name ?? '')) }}">
                    <div class="flex items-center justify-between">
                        <div class="flex items-center gap-2.5">
                            <div
                                class="w-10 h-10 rounded-xl bg-[#06b6d4]/20 border border-[#06b6d4]/40 flex items-center justify-center text-[#06b6d4]">
                                <span
                                    class="material-symbols-outlined text-xl">{{ $s->type === 'bike' ? 'two_wheeler' : 'directions_car' }}</span>
                            </div>
                            <div>
                                <span class="font-mono text-[10px] text-white/40 block uppercase">SLOT IDENTIFIER</span>
                                <h4 class="font-mono font-bold text-base text-[#ffd76a]">{{ $s->slot_no }}</h4>
                            </div>
                        </div>

                        <span
                            class="px-2.5 py-0.5 rounded-full font-mono text-[9px] font-bold tracking-wider uppercase {{ $s->user ? 'bg-emerald-500/20 border border-emerald-400/50 text-emerald-300' : 'bg-white/10 border border-white/20 text-white/50' }}">
                            {{ $s->user ? 'RESERVED' : 'VACANT' }}
                        </span>
                    </div>

                    <div class="grid grid-cols-2 gap-2 pt-2 border-t border-white/5 font-mono text-xs text-white/70">
                        <div>
                            <span class="text-[9.5px] text-white/40 block">RESIDENT & HOUSE</span>
                            <span class="text-[#e8ddff] font-semibold truncate block">
                                {{ $s->user->name ?? '— Unassigned —' }}
                                @if ($s->house_no)
                                    (House {{ $s->house_no }})
                                @endif
                            </span>
                        </div>
                        <div class="text-right">
                            <span class="text-[9.5px] text-white/40 block">VEHICLE NO.</span>
                            <span class="text-[#ffd76a] font-bold">
                                {{ $s->vehicle_no ?? '—' }} ({{ ucfirst($s->type) }})
                            </span>
                        </div>
                    </div>
                </div>
            @empty
                <div class="glass-card rounded-2xl p-8 text-center text-white/40">
                    <span class="material-symbols-outlined text-4xl mb-2 text-white/20">local_parking</span>
                    <p class="text-xs">No parking slots configured</p>
                </div>
            @endforelse
        </div>

        <!-- Pagination -->
        <div class="pt-2">
            {{ $slots->links() }}
        </div>

    </div>
@endsection
