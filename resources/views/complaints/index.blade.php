@extends('layouts.app')

@section('back', route('dashboard'))
@section('appbar_title', 'Complaints & Issues')
@section('appbar_sub', 'MAINTENANCE HELPDESK')

@section('content')
    <div class="space-y-5">

        @if ($errors->any())
            <div role="alert" class="rounded-xl border border-red-400/30 bg-red-500/10 p-3 text-xs text-red-200">
                @foreach ($errors->all() as $error)
                    <p>{{ $error }}</p>
                @endforeach
            </div>
        @endif

        <!-- Header Box -->
        @include('partials.page-header', [
            'title' => 'Complaints & Issues',
            'subtitle' => 'MAINTENANCE HELPDESK',
            'actionUrl' => route('complaints.create'),
            'actionLabel' => 'Raise Issue',
            'actionIcon' => 'add',
        ])

        <form method="GET" action="{{ route('complaints.index') }}"
            class="glass-card rounded-2xl p-3 border border-white/10 grid grid-cols-1 sm:grid-cols-4 gap-2">
            <input name="q" type="search" value="{{ $filters['q'] ?? '' }}" placeholder="Issue, details, resident or house..."
                data-live-search="#complaints-list" data-search-empty="#complaints-search-empty" autocomplete="off"
                class="bg-white/[0.04] border border-white/15 focus:border-primary rounded-xl px-3 py-2 text-xs text-[#e8ddff] placeholder:text-white/30">
            <select name="category" data-auto-submit class="bg-[#1e1638] border border-white/15 rounded-xl px-3 py-2 text-xs text-[#e8ddff]">
                <option value="">All categories</option>
                @foreach (['plumbing' => 'Plumbing', 'electrical' => 'Electrical', 'generator' => 'Generator', 'other' => 'Other'] as $category => $label)
                    <option value="{{ $category }}" @selected(($filters['category'] ?? '') === $category)>{{ $label }}</option>
                @endforeach
            </select>
            <select name="status" data-auto-submit class="bg-[#1e1638] border border-white/15 rounded-xl px-3 py-2 text-xs text-[#e8ddff]">
                <option value="">All statuses</option>
                @foreach (['pending' => 'Pending', 'progress' => 'In progress', 'resolved' => 'Resolved'] as $status => $label)
                    <option value="{{ $status }}" @selected(($filters['status'] ?? '') === $status)>{{ $label }}</option>
                @endforeach
            </select>
            <div class="flex gap-2">
                <button
                    class="flex-1 px-3 py-2 rounded-xl bg-primary/20 border border-primary/30 text-primary text-xs font-bold">Filter</button>
                @if (collect($filters)->filter()->isNotEmpty())
                    <a href="{{ route('complaints.index') }}"
                        class="px-3 py-2 rounded-xl bg-white/5 text-white/60 text-xs">Clear</a>
                @endif
            </div>
        </form>

        <!-- Complaints List -->
        <div id="complaints-list" class="space-y-3">
            @forelse($complaints as $c)
                <div class="live-search-item glass-card rounded-2xl p-4 border border-white/10 space-y-3"
                    data-search="{{ strtolower($c->title . ' ' . ($c->description ?? '') . ' ' . $c->category . ' ' . ($c->user?->name ?? '') . ' ' . ($c->user?->house_no ?? '')) }}">
                    <div class="flex items-start justify-between gap-2">
                        <div class="flex items-center gap-2.5">
                            <div
                                class="w-9 h-9 rounded-xl bg-white/[0.05] border border-white/10 flex items-center justify-center text-primary shrink-0">
                                @if ($c->category === 'plumbing')
                                    <span class="material-symbols-outlined text-lg">plumbing</span>
                                @elseif($c->category === 'electrical')
                                    <span class="material-symbols-outlined text-lg">electric_bolt</span>
                                @elseif($c->category === 'generator')
                                    <span class="material-symbols-outlined text-lg">power</span>
                                @else
                                    <span class="material-symbols-outlined text-lg">build</span>
                                @endif
                            </div>
                            <div>
                                <h4 class="font-display font-bold text-sm text-[#e8ddff]">{{ $c->title }}</h4>
                                <div class="text-[11px] text-white/50">
                                    <span class="text-[#ffd76a] font-semibold uppercase">{{ $c->category }}</span>
                                    @if (auth()->user()->canPermission('Manage complaints'))
                                        · {{ $c->user?->name ?? 'Resident' }} (House {{ $c->user?->house_no ?? '—' }})
                                    @endif
                                    · {{ $c->created_at->diffForHumans() }}
                                </div>
                            </div>
                        </div>

                        <span
                            class="px-2.5 py-0.5 rounded-full font-mono text-[9px] font-bold tracking-wider uppercase shrink-0 {{ $c->status === 'resolved' ? 'bg-emerald-500/20 border border-emerald-400/50 text-emerald-300' : ($c->status === 'progress' ? 'bg-purple-500/20 border border-purple-400/50 text-purple-300' : 'bg-amber-500/20 border border-amber-400/50 text-amber-300') }}">
                            {{ strtoupper($c->status) }}
                        </span>
                    </div>

                    @if ($c->description)
                        <div
                            class="text-xs text-white/70 bg-white/[0.02] p-2.5 rounded-xl border border-white/5 leading-relaxed">
                            {{ $c->description }}
                        </div>
                    @endif
                    @if ($c->image_path)
                        <a href="{{ asset('storage/' . $c->image_path) }}" target="_blank" rel="noopener noreferrer"
                            class="inline-block">
                            <img src="{{ asset('storage/' . $c->image_path) }}" alt="Image attached to {{ $c->title }}"
                                class="max-h-64 max-w-full rounded-xl border border-white/10 object-contain">
                        </a>
                    @endif

                    @if ($c->admin_remark)
                        <div class="rounded-xl bg-amber-500/10 border border-amber-400/20 px-3 py-2 text-xs text-amber-100">
                            <strong class="text-amber-300">Admin remark</strong>
                            <p class="mt-1 whitespace-pre-line">{{ $c->admin_remark }}</p>
                        </div>
                    @endif

                    @if (auth()->user()->canPermission('Manage complaints'))
                        <form method="POST" action="{{ route('complaints.status', $c) }}"
                            class="grid grid-cols-1 sm:grid-cols-[minmax(0,1fr)_minmax(0,2fr)_auto] gap-2 pt-2 border-t border-white/10">
                            @csrf @method('PATCH')
                            <select name="status" aria-label="Complaint status"
                                class="bg-[#1e1638] border border-white/15 rounded-xl px-3 py-2 text-xs text-[#e8ddff]">
                                @foreach (['pending' => 'Pending', 'progress' => 'In progress', 'resolved' => 'Resolved'] as $statusValue => $statusLabel)
                                    <option value="{{ $statusValue }}" @selected($c->status === $statusValue)>{{ $statusLabel }}
                                    </option>
                                @endforeach
                            </select>
                            <input name="admin_remark" maxlength="1000" value="{{ $c->admin_remark }}"
                                placeholder="Add a remark for the resident"
                                class="min-w-0 bg-white/[0.04] border border-white/10 focus:border-primary rounded-xl px-3 py-2 text-xs text-[#e8ddff] placeholder:text-white/30">
                            <button type="submit"
                                class="px-3 py-2 rounded-xl bg-primary/20 border border-primary/30 text-primary text-xs font-bold">Save
                                update</button>
                        </form>
                    @endif

                    @if ($c->status === 'resolved' && (int) $c->user_id === (int) auth()->id())
                        @if ($c->rating)
                            <div
                                class="rounded-xl bg-emerald-500/10 border border-emerald-400/20 px-3 py-2 text-xs text-emerald-100">
                                <strong class="text-emerald-300">Your rating: {{ $c->rating }} / 5</strong>
                                @if ($c->rating_remark)
                                    <p class="mt-1 whitespace-pre-line">{{ $c->rating_remark }}</p>
                                @endif
                            </div>
                        @else
                            <form method="POST" action="{{ route('complaints.rating', $c) }}"
                                class="rounded-xl bg-white/[0.03] border border-white/10 p-3 space-y-2">
                                @csrf
                                <p class="text-xs font-bold text-[#ffd76a]">Rate the resolution</p>
                                <label class="block text-[11px] text-white/60" for="rating-{{ $c->id }}">Rating (1
                                    to 5 stars)</label>
                                <select id="rating-{{ $c->id }}" name="rating" required
                                    class="w-full bg-[#1e1638] border border-white/15 rounded-xl px-3 py-2 text-xs text-[#e8ddff]">
                                    <option value="">Choose a rating</option>
                                    @foreach (range(1, 5) as $rating)
                                        <option value="{{ $rating }}" @selected((string) old('rating') === (string) $rating)>
                                            {{ str_repeat('★', $rating) }} ({{ $rating }} / 5)</option>
                                    @endforeach
                                </select>
                                <textarea name="rating_remark" maxlength="1000" required rows="2" placeholder="Tell us about your experience"
                                    class="w-full bg-white/[0.04] border border-white/10 focus:border-primary rounded-xl px-3 py-2 text-xs text-[#e8ddff] placeholder:text-white/30">{{ old('rating_remark') }}</textarea>
                                <button type="submit"
                                    class="w-full py-2 rounded-xl bg-emerald-500/20 border border-emerald-400/40 text-emerald-300 text-xs font-bold">Submit
                                    rating</button>
                            </form>
                        @endif
                    @endif

                    <div class="pt-2 border-t border-white/10 space-y-2">
                        <p class="text-[10px] font-mono uppercase tracking-wider text-[#ffd76a]">Colony discussion</p>
                        @foreach ($c->messages as $message)
                            <div class="rounded-xl bg-white/[0.03] px-3 py-2 text-xs text-white/80">
                                <strong
                                    class="text-[#e8ddff]">{{ $message->user?->name ?? ($message->author_name ?? 'Resident') }}</strong>
                                <span class="text-white/35"> · {{ $message->created_at->diffForHumans() }}</span>
                                <p class="mt-1 whitespace-pre-line">{{ $message->body }}</p>
                            </div>
                        @endforeach
                        <form method="POST" action="{{ route('complaints.messages.store', $c) }}" class="flex gap-2">
                            @csrf
                            <input name="body" maxlength="1000" required
                                placeholder="Write a reply visible to colony residents..."
                                class="flex-1 min-w-0 bg-white/[0.04] border border-white/10 focus:border-primary rounded-xl px-3 py-2 text-xs text-[#e8ddff] placeholder:text-white/30">
                            <button type="submit"
                                class="px-3 py-2 rounded-xl bg-primary/20 border border-primary/30 text-primary text-xs font-bold">Send</button>
                        </form>
                    </div>
                </div>
            @empty
                <div class="glass-card rounded-2xl p-8 text-center text-white/40">
                    <span class="material-symbols-outlined text-4xl mb-2 text-white/20">task_alt</span>
                    <p class="text-xs">No complaints found</p>
                </div>
            @endforelse
        </div>

        <!-- Pagination -->
        <div class="pt-2">
            {{ $complaints->links() }}
        </div>

    </div>
@endsection
