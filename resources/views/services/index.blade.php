@extends('layouts.app')

@section('back', route('dashboard'))
@section('appbar_title', 'Local Services')
@section('appbar_sub', 'VERIFIED SERVICE PROVIDERS')

@section('content')
    <div class="space-y-5">

        <!-- Header Box -->
        @include('partials.page-header', [
            'title' => 'Local Services',
            'subtitle' => 'COMMUNITY SERVICE DIRECTORY',
            'actionUrl' => route('services.create'),
            'actionLabel' => 'Add Provider',
            'actionIcon' => 'add',
            'actionPermission' => auth()->user()->canPermission('Manage residents'),
        ])

        <form method="GET" action="{{ route('services.index') }}"
            class="glass-card rounded-2xl p-3 border border-white/10 grid grid-cols-1 sm:grid-cols-4 gap-2">
            <input id="service-search-input" name="q" type="search" value="{{ $filters['q'] ?? '' }}"
                placeholder="Name, category or phone..." autocomplete="off"
                class="bg-white/[0.04] border border-white/15 rounded-xl px-3 py-2 text-xs text-[#e8ddff] placeholder:text-white/30">
            <select name="category" onchange="this.form.submit()"
                class="bg-[#1e1638] border border-white/15 rounded-xl px-3 py-2 text-xs text-[#e8ddff]">
                <option value="">All categories</option>
                @foreach ($categories as $category)
                    <option value="{{ $category }}" @selected(($filters['category'] ?? '') === $category)>{{ $category }}</option>
                @endforeach
            </select>
            <select name="verified" onchange="this.form.submit()"
                class="bg-[#1e1638] border border-white/15 rounded-xl px-3 py-2 text-xs text-[#e8ddff]">
                <option value="">All providers</option>
                <option value="1" @selected(($filters['verified'] ?? '') === '1')>Verified</option>
                <option value="0" @selected(($filters['verified'] ?? '') === '0')>Unverified</option>
            </select>
            <div class="flex gap-2">
                <button type="submit"
                    class="flex-1 px-3 py-2 rounded-xl bg-primary/20 border border-primary/30 text-primary text-xs font-bold cursor-pointer">Filter</button>
                @if (collect($filters)->filter(fn($value) => $value !== null && $value !== '')->isNotEmpty())
                    <a href="{{ route('services.index') }}"
                        class="px-3 py-2 rounded-xl bg-white/5 text-white/60 text-xs">Clear</a>
                @endif
            </div>
        </form>

        <!-- Providers List -->
        <div id="service-providers-list" class="space-y-3">
            @forelse($providers as $p)
                <div class="service-provider-card glass-card rounded-2xl p-4 border border-white/10 space-y-3"
                    data-search="{{ strtolower($p->name . ' ' . $p->category . ' ' . $p->phone) }}">
                    <div class="flex items-center justify-between">
                        <div class="flex items-center gap-3 min-w-0">
                            <div
                                class="w-11 h-11 rounded-2xl bg-gradient-to-tr from-[#f97316] to-[#ffd76a] flex items-center justify-center font-display font-bold text-sm text-[#1a0b3d] shadow-md shrink-0">
                                {{ strtoupper(substr($p->name, 0, 2)) }}
                            </div>
                            <div class="min-w-0">
                                <div class="flex items-center gap-1.5">
                                    <h4 class="font-display font-bold text-sm text-[#e8ddff] truncate">{{ $p->name }}
                                    </h4>
                                    @if ($p->verified)
                                        <span class="material-symbols-outlined text-[#00E5A0] text-base"
                                            style="font-variation-settings: 'FILL' 1;"
                                            title="Verified Provider">verified</span>
                                    @endif
                                </div>
                                <div class="flex items-center gap-2 mt-0.5 text-xs">
                                    <span
                                        class="font-mono text-[10px] text-[#ffd76a] font-bold uppercase">{{ $p->category }}</span>
                                    <span class="text-white/30">·</span>
                                    <span class="flex items-center gap-0.5 text-amber-300 font-mono text-[11px] font-bold">
                                        <span class="material-symbols-outlined text-xs"
                                            style="font-variation-settings: 'FILL' 1;">star</span>
                                        {{ number_format($p->rating, 1) }}
                                    </span>
                                </div>
                            </div>
                        </div>

                        <a href="tel:{{ $p->phone }}"
                            class="px-3.5 py-2 rounded-xl bg-emerald-500/20 border border-emerald-400/50 text-emerald-300 font-display font-bold text-xs flex items-center gap-1 hover:bg-emerald-500/30 active:scale-95 transition shrink-0">
                            <span class="material-symbols-outlined text-base">call</span>
                            <span>Call</span>
                        </a>
                    </div>

                    <div
                        class="pt-2 border-t border-white/5 font-mono text-xs text-white/50 flex items-center justify-between">
                        <span>PHONE NUMBER</span>
                        <a href="tel:{{ $p->phone }}"
                            class="text-[#e8ddff] font-semibold hover:text-primary transition">{{ $p->phone }}</a>
                    </div>
                </div>
            @empty
                <div class="glass-card rounded-2xl p-8 text-center text-white/40">
                    <span class="material-symbols-outlined text-4xl mb-2 text-white/20">handyman</span>
                    <p class="text-xs">No service providers listed yet</p>
                </div>
            @endforelse
        </div>

        <!-- Pagination -->
        <div class="pt-2">
            {{ $providers->links() }}
        </div>

        <div id="service-no-matches" class="hidden glass-card rounded-2xl p-8 text-center text-white/40">
            <span class="material-symbols-outlined text-4xl mb-2 text-white/20">search_off</span>
            <p class="text-xs">No matching service providers found</p>
        </div>

    </div>

    <script>
        (function () {
            const searchInput = document.getElementById('service-search-input');
            const cards = document.querySelectorAll('.service-provider-card');
            const emptyState = document.getElementById('service-no-matches');
            if (!searchInput || !cards.length) return;

            function filterCards() {
                const term = searchInput.value.trim().toLowerCase();
                let visible = 0;
                cards.forEach(function (card) {
                    const haystack = card.getAttribute('data-search') || '';
                    const match = term === '' || haystack.includes(term);
                    card.classList.toggle('hidden', !match);
                    if (match) visible++;
                });
                if (emptyState) {
                    emptyState.classList.toggle('hidden', visible > 0);
                }
            }

            searchInput.addEventListener('input', filterCards);
        })();
    </script>
@endsection
