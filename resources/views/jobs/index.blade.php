@extends('layouts.app')

@section('back', route('dashboard'))
@section('appbar_title', 'Colony Job Board')
@section('appbar_sub', 'LOCAL HIRING & HELP')

@section('content')
    <div class="space-y-5">

        <!-- Header Box -->
        @include('partials.page-header', [
            'title' => 'Colony Job Board',
            'subtitle' => 'LOCAL EMPLOYMENT & GIGS',
            'actionUrl' => route('jobs.create'),
            'actionLabel' => 'Post Listing',
            'actionIcon' => 'add',
        ])

        <form method="GET" action="{{ route('jobs.index') }}"
            class="glass-card rounded-2xl p-3 border border-white/10 grid grid-cols-1 sm:grid-cols-3 gap-2">
            <input name="q" type="search" value="{{ $filters['q'] ?? '' }}" placeholder="Title, details or contact..."
                data-live-search="#jobs-list" data-search-empty="#jobs-search-empty" autocomplete="off"
                class="bg-white/[0.04] border border-white/15 rounded-xl px-3 py-2 text-xs text-[#e8ddff] placeholder:text-white/30">
            <select name="type" data-auto-submit class="bg-[#1e1638] border border-white/15 rounded-xl px-3 py-2 text-xs text-[#e8ddff]">
                <option value="">All listing types</option>
                <option value="job" @selected(($filters['type'] ?? '') === 'job')>Jobs</option>
                <option value="service" @selected(($filters['type'] ?? '') === 'service')>Services</option>
            </select>
            <div class="flex gap-2">
                <button
                    class="flex-1 px-3 py-2 rounded-xl bg-primary/20 border border-primary/30 text-primary text-xs font-bold">Filter</button>
                @if (collect($filters)->filter()->isNotEmpty())
                    <a href="{{ route('jobs.index') }}"
                        class="px-3 py-2 rounded-xl bg-white/5 text-white/60 text-xs">Clear</a>
                @endif
            </div>
        </form>

        <!-- Jobs List -->
        <div id="jobs-list" class="space-y-3">
            @forelse($jobs as $j)
                <div class="live-search-item glass-card rounded-2xl p-4 border border-white/10 space-y-3 {{ $j->status === 'closed' ? 'opacity-75' : '' }}"
                    data-search="{{ strtolower($j->title . ' ' . ($j->description ?? '') . ' ' . $j->contact . ' ' . ($j->poster?->name ?? '')) }}">
                    <div class="flex items-start justify-between gap-2">
                        <div class="flex items-center gap-2.5">
                            <div
                                class="w-10 h-10 rounded-xl {{ $j->type === 'job' ? 'bg-[#ffd76a]/20 text-[#ffd76a]' : 'bg-[#7c3aed]/20 text-primary' }} flex items-center justify-center shrink-0">
                                <span
                                    class="material-symbols-outlined text-xl">{{ $j->type === 'job' ? 'work' : 'volunteer_activism' }}</span>
                            </div>
                            <div>
                                <h4 class="font-display font-bold text-sm text-[#e8ddff]">{{ $j->title }}</h4>
                                <div class="text-[11px] text-white/50">
                                    Posted by <span class="text-white/80 font-medium">{{ $j->poster->name }}</span>
                                </div>
                            </div>
                        </div>

                        <div class="flex items-center gap-1.5 shrink-0">
                            @if ($j->status === 'closed')
                                <span
                                    class="px-2.5 py-0.5 rounded-full font-mono text-[9px] font-bold tracking-wider uppercase bg-rose-500/20 border border-rose-500/40 text-rose-300">
                                    CLOSED
                                </span>
                            @endif
                            <span
                                class="px-2.5 py-0.5 rounded-full font-mono text-[9px] font-bold tracking-wider uppercase {{ $j->type === 'job' ? 'bg-amber-500/20 border border-amber-400/50 text-amber-300' : 'bg-purple-500/20 border border-purple-400/50 text-purple-300' }}">
                                {{ strtoupper($j->type) }}
                            </span>
                        </div>
                    </div>

                    @if ($j->description)
                        <p
                            class="text-xs text-white/70 bg-white/[0.02] p-2.5 rounded-xl border border-white/5 leading-relaxed">
                            {{ $j->description }}
                        </p>
                    @endif

                    <div class="flex items-center justify-between gap-2 pt-2 border-t border-white/5 font-mono text-xs">
                        @if ($j->status === 'closed')
                            <span class="text-[10px] text-rose-300/80">
                                Closed{{ $j->closedBy ? ' by ' . $j->closedBy->name : '' }}
                            </span>
                        @elseif ($j->canBeClosedBy(auth()->user()))
                            <form method="POST" action="{{ route('jobs.close', $j) }}"
                                onsubmit="return confirm('Close this job listing?');">
                                @csrf
                                <button type="submit"
                                    class="px-2.5 py-1 rounded-lg bg-rose-500/15 border border-rose-500/40 text-rose-300 hover:bg-rose-500/25 text-[10px] font-bold flex items-center gap-1 active:scale-95 transition cursor-pointer">
                                    <span class="material-symbols-outlined text-xs">lock</span>
                                    <span>Close Job</span>
                                </button>
                            </form>
                        @else
                            <span class="text-[10px] text-white/40">CONTACT INFO</span>
                        @endif
                        <a href="tel:{{ $j->contact }}"
                            class="text-[#ffd76a] font-bold flex items-center gap-1 hover:underline">
                            <span class="material-symbols-outlined text-sm">call</span>
                            <span>{{ $j->contact }}</span>
                        </a>
                    </div>
                </div>
            @empty
                <div class="glass-card rounded-2xl p-8 text-center text-white/40">
                    <span class="material-symbols-outlined text-4xl mb-2 text-white/20">work_outline</span>
                    <p class="text-xs">No job openings or services posted yet</p>
                </div>
            @endforelse
        </div>

        <!-- Pagination -->
        <div class="pt-2">
            {{ $jobs->links() }}
        </div>

    </div>
@endsection
