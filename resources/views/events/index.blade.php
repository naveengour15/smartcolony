@extends('layouts.app')

@section('back', route('dashboard'))
@section('appbar_title', 'Colony Events')
@section('appbar_sub', 'COMMUNITY FESTIVALS & MEETS')

@section('content')
    <div class="space-y-5">

        <!-- Header Box -->
        @include('partials.page-header', [
            'title' => 'Colony Events',
            'subtitle' => 'COMMUNITY FESTIVALS & MEETS',
            'actionUrl' => route('events.create'),
            'actionLabel' => 'Create Event',
            'actionIcon' => 'add',
            'actionPermission' => auth()->user()->canPermission('Manage events'),
        ])

        <form method="GET" action="{{ route('events.index') }}"
            class="glass-card rounded-2xl p-3 border border-white/10 grid grid-cols-1 sm:grid-cols-5 gap-2">
            <input name="q" type="search" value="{{ $filters['q'] ?? '' }}" placeholder="Event or location..."
                data-live-search="#events-list" data-search-empty="#events-search-empty" autocomplete="off"
                class="bg-white/[0.04] border border-white/15 rounded-xl px-3 py-2 text-xs text-[#e8ddff] placeholder:text-white/30">
            <select name="amount_type" data-auto-submit
                class="bg-[#1e1638] border border-white/15 rounded-xl px-3 py-2 text-xs text-[#e8ddff]">
                <option value="">All contribution types</option>
                <option value="fixed" @selected(($filters['amount_type'] ?? '') === 'fixed')>Fixed</option>
                <option value="open" @selected(($filters['amount_type'] ?? '') === 'open')>Open</option>
            </select>
            <input name="date_from" type="date" data-auto-submit value="{{ $filters['date_from'] ?? '' }}" aria-label="Event from date"
                class="bg-white/[0.04] border border-white/15 rounded-xl px-3 py-2 text-xs text-[#e8ddff]">
            <input name="date_to" type="date" data-auto-submit value="{{ $filters['date_to'] ?? '' }}" aria-label="Event to date"
                class="bg-white/[0.04] border border-white/15 rounded-xl px-3 py-2 text-xs text-[#e8ddff]">
            <div class="flex gap-2">
                <button
                    class="flex-1 px-3 py-2 rounded-xl bg-primary/20 border border-primary/30 text-primary text-xs font-bold">Filter</button>
                @if (collect($filters)->filter()->isNotEmpty())
                    <a href="{{ route('events.index') }}"
                        class="px-3 py-2 rounded-xl bg-white/5 text-white/60 text-xs">Clear</a>
                @endif
            </div>
        </form>

        <!-- Events List -->
        <div id="events-list" class="space-y-4">
            @forelse($events as $e)
                <div class="live-search-item glass-card rounded-3xl overflow-hidden border border-white/10 space-y-0 shadow-xl group"
                    data-search="{{ strtolower($e->title . ' ' . ($e->location ?? '') . ' ' . ($e->description ?? '')) }}">
                    <!-- Event Gradient / Image Banner -->
                    @if ($e->banner_path)
                        <div class="relative overflow-hidden bg-[#120a24] border-b border-white/10">
                            <img src="{{ asset('storage/' . $e->banner_path) }}" alt="" aria-hidden="true"
                                class="absolute inset-0 w-full h-full object-cover blur-2xl scale-110 opacity-45 pointer-events-none">
                            <img src="{{ asset('storage/' . $e->banner_path) }}" alt="{{ $e->title }}"
                                class="relative z-10 w-full h-auto max-h-72 object-contain mx-auto block">
                            <div class="absolute top-3 inset-x-3 z-20 flex justify-between items-start gap-2 pointer-events-none">
                                <span
                                    class="px-2.5 py-1 rounded-full bg-black/55 backdrop-blur-md border border-white/20 font-mono text-[10px] font-bold text-[#ffd76a]">
                                    {{ $e->event_date->format('D, d M Y') }}
                                </span>
                                @if ($e->amount_type === 'fixed')
                                    <span
                                        class="px-2.5 py-1 rounded-full bg-black/55 backdrop-blur-md border border-white/20 font-mono text-[10px] font-bold text-white">
                                        ₹{{ number_format($e->amount) }} / House
                                    </span>
                                @else
                                    <span
                                        class="px-2.5 py-1 rounded-full bg-black/55 backdrop-blur-md border border-white/20 font-mono text-[10px] font-bold text-emerald-300">
                                        Open Contribution
                                    </span>
                                @endif
                            </div>
                        </div>
                    @else
                        <div
                            class="h-28 bg-gradient-to-r from-[#7c3aed] via-[#d946ef] to-[#f4bf32] p-4 flex flex-col justify-between relative overflow-hidden">
                            <div
                                class="absolute -right-6 -bottom-6 w-24 h-24 rounded-full bg-white/20 blur-xl pointer-events-none">
                            </div>

                            <div class="relative z-10 flex justify-between items-start">
                                <span
                                    class="px-2.5 py-1 rounded-full bg-black/40 backdrop-blur-md border border-white/20 font-mono text-[10px] font-bold text-[#ffd76a]">
                                    {{ $e->event_date->format('D, d M Y') }}
                                </span>
                                @if ($e->amount_type === 'fixed')
                                    <span
                                        class="px-2.5 py-1 rounded-full bg-black/40 backdrop-blur-md border border-white/20 font-mono text-[10px] font-bold text-white">
                                        ₹{{ number_format($e->amount) }} / House
                                    </span>
                                @else
                                    <span
                                        class="px-2.5 py-1 rounded-full bg-black/40 backdrop-blur-md border border-white/20 font-mono text-[10px] font-bold text-emerald-300">
                                        Open Contribution
                                    </span>
                                @endif
                            </div>

                            <h3 class="relative z-10 font-display font-extrabold text-lg text-white drop-shadow-md truncate">
                                {{ $e->title }}
                            </h3>
                        </div>
                    @endif

                    <!-- Event Body -->
                    <div class="p-4 space-y-3">
                        @if ($e->banner_path)
                            <h3 class="font-display font-extrabold text-lg text-[#e8ddff] leading-snug">
                                {{ $e->title }}
                            </h3>
                        @endif
                        <div class="flex items-center gap-1.5 text-xs text-white/70">
                            <span class="material-symbols-outlined text-base text-[#ffd76a]">location_on</span>
                            <span>{{ $e->location ?? 'Singapore Radhakunj Community Hall' }}</span>
                        </div>

                        <div class="flex items-center justify-between pt-2 border-t border-white/5">
                            <div class="flex items-center gap-1.5 text-xs text-white/50">
                                <span class="material-symbols-outlined text-sm text-primary">group</span>
                                <span class="font-mono text-primary font-bold">{{ $e->rsvps_count }}</span> attending
                            </div>

                            <a href="{{ route('events.show', $e) }}"
                                class="px-4 py-2 rounded-xl bg-white/[0.06] border border-white/15 text-[#e8ddff] hover:bg-white/10 font-display font-bold text-xs flex items-center gap-1 active:scale-95 transition">
                                <span>Details & Contribute</span>
                                <span class="material-symbols-outlined text-base">arrow_forward</span>
                            </a>
                        </div>
                    </div>
                </div>
            @empty
                <div class="glass-card rounded-2xl p-8 text-center text-white/40">
                    <span class="material-symbols-outlined text-4xl mb-2 text-white/20">event_busy</span>
                    <p class="text-xs">No upcoming events scheduled</p>
                </div>
            @endforelse
        </div>

        <!-- Pagination -->
        <div class="pt-2">
            {{ $events->links() }}
        </div>

    </div>
@endsection
