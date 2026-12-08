@extends('layouts.app')

@section('back', route('dashboard'))
@section('appbar_title', 'Healthcare Directory')
@section('appbar_sub', 'EMERGENCY MEDICAL CONTACTS')

@section('content')
<div class="space-y-5">

    <!-- Header Box -->
    @include('partials.page-header', [
        'title' => 'Healthcare Directory',
        'subtitle' => 'EMERGENCY & MEDICAL CONTACTS',
        'badge' => '24x7 HELPLINES',
    ])

    <!-- Quick Emergency Dial Card -->
    <div class="glass-card rounded-2xl p-4 border border-rose-500/30 bg-rose-950/20 space-y-2.5">
        <div class="flex items-center justify-between">
            <div class="flex items-center gap-2">
                <span class="material-symbols-outlined text-rose-400 text-xl animate-pulse">e911_emergency</span>
                <h3 class="font-display font-bold text-xs text-rose-200 uppercase tracking-wider">Emergency Helplines</h3>
            </div>
            <span class="font-mono text-[10px] text-rose-300 font-bold">24x7 LIVE</span>
        </div>
        <div class="grid grid-cols-2 gap-2 font-mono text-xs">
            <a href="tel:102" class="p-2.5 rounded-xl bg-white/[0.04] border border-white/10 flex items-center justify-between hover:bg-white/10 transition">
                <span class="text-white/80">Ambulance</span>
                <span class="font-bold text-rose-300">102</span>
            </a>
            <a href="tel:112" class="p-2.5 rounded-xl bg-white/[0.04] border border-white/10 flex items-center justify-between hover:bg-white/10 transition">
                <span class="text-white/80">National Help</span>
                <span class="font-bold text-[#ffd76a]">112</span>
            </a>
        </div>
    </div>

    <!-- Admin Add Contact Card -->
    @if(auth()->user()->canPermission('Manage residents'))
        <div id="add-healthcare-contact" class="glass-card rounded-2xl p-4 border border-white/15 space-y-3 scroll-mt-20">
            <div class="flex items-center gap-2 border-b border-white/10 pb-2">
                <span class="material-symbols-outlined text-[#ffd76a] text-lg">add_location_alt</span>
                <h3 class="font-display font-bold text-xs text-[#e8ddff] uppercase tracking-wider">Add Medical Contact</h3>
            </div>

            <form method="POST" action="{{ route('healthcare.store') }}" class="space-y-3">
                @csrf
                <div class="grid grid-cols-2 gap-2.5">
                    <div>
                        <label class="font-mono text-[10px] text-[#ffd76a] font-bold block mb-1">FACILITY / DOCTOR NAME</label>
                        <input name="name" placeholder="e.g. City Hospital" required
                            class="w-full bg-white/[0.04] border border-white/15 focus:border-primary rounded-xl px-3 py-2 text-xs text-[#e8ddff] focus:outline-none">
                    </div>
                    <div>
                        <label class="font-mono text-[10px] text-[#ffd76a] font-bold block mb-1">CATEGORY</label>
                        <input name="category" placeholder="Hospital / Clinic / Pharmacy" required
                            class="w-full bg-white/[0.04] border border-white/15 focus:border-primary rounded-xl px-3 py-2 text-xs text-[#e8ddff] focus:outline-none">
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-2.5">
                    <div>
                        <label class="font-mono text-[10px] text-[#ffd76a] font-bold block mb-1">PHONE NUMBER</label>
                        <input name="phone" placeholder="Emergency phone" required
                            class="w-full bg-white/[0.04] border border-white/15 focus:border-primary rounded-xl px-3 py-2 text-xs font-mono text-[#e8ddff] focus:outline-none">
                    </div>
                    <div>
                        <label class="font-mono text-[10px] text-[#ffd76a] font-bold block mb-1">ADDRESS / DISTANCE</label>
                        <input name="address" placeholder="e.g. Sector 12 (1.2 km)"
                            class="w-full bg-white/[0.04] border border-white/15 focus:border-primary rounded-xl px-3 py-2 text-xs text-[#e8ddff] focus:outline-none">
                    </div>
                </div>

                <button type="submit"
                    class="w-full py-2.5 rounded-xl bg-gradient-to-r from-[#ffd76a] to-[#f4bf32] text-[#1a0b3d] font-display font-bold text-xs flex items-center justify-center gap-1 shadow-md active:scale-95 transition">
                    <span class="material-symbols-outlined text-base">add</span>
                    <span>Save Contact</span>
                </button>
            </form>
        </div>
    @endif

    <form method="GET" action="{{ route('healthcare.index') }}" class="glass-card rounded-2xl p-3 border border-white/10 grid grid-cols-1 sm:grid-cols-3 gap-2">
        <input name="q" type="search" value="{{ $filters['q'] ?? '' }}" placeholder="Facility, category, phone or address..."
            data-live-search="#healthcare-list" data-search-empty="#healthcare-search-empty" autocomplete="off"
            class="bg-white/[0.04] border border-white/15 rounded-xl px-3 py-2 text-xs text-[#e8ddff] placeholder:text-white/30">
        <select name="category" data-auto-submit class="bg-[#1e1638] border border-white/15 rounded-xl px-3 py-2 text-xs text-[#e8ddff]">
            <option value="">All categories</option>
            @foreach($categories as $category)
                <option value="{{ $category }}" @selected(($filters['category'] ?? '') === $category)>{{ ucfirst($category) }}</option>
            @endforeach
        </select>
        <div class="flex gap-2">
            <button class="flex-1 px-3 py-2 rounded-xl bg-primary/20 border border-primary/30 text-primary text-xs font-bold">Filter</button>
            @if(collect($filters)->filter()->isNotEmpty())
                <a href="{{ route('healthcare.index') }}" class="px-3 py-2 rounded-xl bg-white/5 text-white/60 text-xs">Clear</a>
            @endif
        </div>
    </form>

    <!-- Categorized Contacts List -->
    <div id="healthcare-list" class="space-y-4">
        @forelse($contacts as $category => $items)
            <div class="space-y-2">
                <div class="flex items-center gap-2 px-1">
                    <span class="w-1.5 h-3.5 rounded-full bg-gradient-to-b from-[#ffd76a] to-[#00E5A0]"></span>
                    <h3 class="font-display font-bold text-xs text-[#e8ddff] uppercase tracking-wider">{{ ucfirst($category) }}</h3>
                </div>

                <div class="space-y-2">
                    @foreach($items as $c)
                        <div class="live-search-item glass-card rounded-2xl p-3.5 border border-white/10 flex items-center justify-between gap-3"
                            data-search="{{ strtolower($c->name . ' ' . $c->category . ' ' . $c->phone . ' ' . ($c->address ?? '')) }}">
                            <div class="min-w-0">
                                <h4 class="font-display font-bold text-sm text-[#e8ddff] truncate">{{ $c->name }}</h4>
                                @if($c->address)
                                    <div class="flex items-center gap-1 text-[11px] text-white/50 mt-0.5">
                                        <span class="material-symbols-outlined text-xs text-white/40">location_on</span>
                                        <span class="truncate">{{ $c->address }}</span>
                                    </div>
                                @endif
                            </div>

                            <a href="tel:{{ $c->phone }}"
                                class="px-3 py-1.5 rounded-xl bg-emerald-500/20 border border-emerald-400/50 text-emerald-300 font-display font-bold text-xs flex items-center gap-1 hover:bg-emerald-500/30 active:scale-95 transition shrink-0">
                                <span class="material-symbols-outlined text-sm">call</span>
                                <span class="font-mono">{{ $c->phone }}</span>
                            </a>
                        </div>
                    @endforeach
                </div>
            </div>
        @empty
            <div class="glass-card rounded-2xl p-8 text-center text-white/40">
                <span class="material-symbols-outlined text-4xl mb-2 text-white/20">local_hospital</span>
                <p class="text-xs">No healthcare contacts listed yet</p>
            </div>
        @endforelse
    </div>

</div>
@endsection
