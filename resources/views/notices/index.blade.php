@extends('layouts.app')

@section('back', route('dashboard'))
@section('appbar_title', 'Society Notices')
@section('appbar_sub', 'OFFICIAL ANNOUNCEMENTS')

@section('content')
    <div class="space-y-5">

        <!-- Header Box -->
        @include('partials.page-header', [
            'title' => 'Society Notices',
            'subtitle' => 'OFFICIAL ANNOUNCEMENTS & CIRCULARS',
            'actionUrl' => route('notices.create'),
            'actionLabel' => 'Post Notice',
            'actionIcon' => 'add',
            'actionPermission' => auth()->user()->canPermission('Post notices'),
        ])

        <form method="GET" action="{{ route('notices.index') }}"
            class="glass-card rounded-2xl p-3 border border-white/10 grid grid-cols-1 sm:grid-cols-3 gap-2">
            <input name="q" type="search" value="{{ $filters['q'] ?? '' }}" placeholder="Headline or notice details..."
                data-live-search="#notices-list" data-search-empty="#notices-search-empty" autocomplete="off"
                class="bg-white/[0.04] border border-white/15 rounded-xl px-3 py-2 text-xs text-[#e8ddff] placeholder:text-white/30">
            <select name="tag" data-auto-submit class="bg-[#1e1638] border border-white/15 rounded-xl px-3 py-2 text-xs text-[#e8ddff]">
                <option value="">All categories</option>
                @foreach ($tags as $tag)
                    <option value="{{ $tag }}" @selected(($filters['tag'] ?? '') === $tag)>{{ $tag }}</option>
                @endforeach
            </select>
            <div class="flex gap-2">
                <button
                    class="flex-1 px-3 py-2 rounded-xl bg-primary/20 border border-primary/30 text-primary text-xs font-bold">Filter</button>
                @if (collect($filters)->filter()->isNotEmpty())
                    <a href="{{ route('notices.index') }}"
                        class="px-3 py-2 rounded-xl bg-white/5 text-white/60 text-xs">Clear</a>
                @endif
            </div>
        </form>

        <!-- Notices List -->
        <div id="notices-list" class="space-y-3">
            @forelse($notices as $n)
                @php
                    $tagColors = [
                        'urgent' => 'bg-rose-500/20 border-rose-500/50 text-rose-300',
                        'maintenance' => 'bg-amber-500/20 border-amber-400/50 text-amber-300',
                        'security' => 'bg-purple-500/20 border-purple-400/50 text-purple-300',
                        'event' => 'bg-emerald-500/20 border-emerald-400/50 text-emerald-300',
                        'notice' => 'bg-primary/20 border-primary/40 text-primary',
                    ];
                    $tagClass = $tagColors[strtolower($n->tag)] ?? $tagColors['notice'];
                @endphp

                <div class="live-search-item glass-card rounded-2xl p-4 border border-white/10 space-y-3"
                    data-search="{{ strtolower($n->title . ' ' . $n->body . ' ' . $n->tag) }}">
                    <div class="flex items-start justify-between gap-2">
                        <span
                            class="px-2.5 py-0.5 rounded-full font-mono text-[9px] font-bold tracking-wider uppercase border {{ $tagClass }}">
                            {{ strtoupper($n->tag) }}
                        </span>

                        <span class="font-mono text-[10px] text-white/40">
                            {{ $n->created_at->diffForHumans() }}
                        </span>
                    </div>

                    <div>
                        <h3 class="font-display font-bold text-base text-[#e8ddff]">{{ $n->title }}</h3>
                        <p
                            class="text-xs text-white/70 mt-1.5 leading-relaxed bg-white/[0.02] p-3 rounded-xl border border-white/5 whitespace-pre-line">
                            {{ $n->body }}
                        </p>
                    </div>

                    <div class="flex items-center justify-between pt-2 border-t border-white/5">
                        <div class="flex items-center gap-2">
                            <div
                                class="w-6 h-6 rounded-full bg-gradient-to-tr from-[#7c3aed] to-[#ffd76a] flex items-center justify-center font-display font-bold text-[10px] text-[#1a0b3d]">
                                A
                            </div>
                            <span class="text-[11px] text-white/50">
                                {{ optional($n->poster)->name ?? 'Society Office' }}
                            </span>
                        </div>

                        @if (auth()->user()->canPermission('Post notices'))
                            <form method="POST" action="{{ route('notices.destroy', $n) }}">
                                @csrf @method('DELETE')
                                <button type="submit" onclick="return confirm('Remove this notice?')"
                                    class="px-2.5 py-1 rounded-lg bg-rose-500/10 border border-rose-500/30 text-rose-300 text-[11px] font-bold flex items-center gap-1 hover:bg-rose-500/20 active:scale-95 transition">
                                    <span class="material-symbols-outlined text-xs">delete</span>
                                    <span>Remove</span>
                                </button>
                            </form>
                        @endif
                    </div>
                </div>
            @empty
                <div class="glass-card rounded-2xl p-8 text-center text-white/40">
                    <span class="material-symbols-outlined text-4xl mb-2 text-white/20">campaign</span>
                    <p class="text-xs">No notices posted yet</p>
                </div>
            @endforelse
        </div>

        <!-- Pagination -->
        <div class="pt-2">
            {{ $notices->links() }}
        </div>

    </div>
@endsection
