@extends('layouts.app')

@section('back', route('dashboard'))
@section('appbar_title', 'Announcements & Discussions')
@section('appbar_sub', 'COLONY UPDATES & RESIDENT POLLS')

@section('content')
<div class="space-y-5">

    <!-- Header Box -->
    @include('partials.page-header', [
        'title' => 'Announcements & Discussions',
        'subtitle' => 'COMMUNITY FEED & POLLS',
        'actionUrl' => '#create-announcement',
        'actionLabel' => 'Announce',
        'actionIcon' => 'campaign',
        'actionPermission' => auth()->user()->canPermission('Post notices'),
    ])

    @if(auth()->user()->canPermission('Post notices'))
        <div id="create-announcement" class="glass-card rounded-2xl p-4 border border-white/15 space-y-3 shadow-xl scroll-mt-20">
            <form method="POST" action="{{ route('community.store') }}" enctype="multipart/form-data" class="space-y-3">
                @csrf
                <div class="flex items-start gap-3">
                    <div class="w-10 h-10 rounded-2xl bg-gradient-to-tr from-[#7c3aed] to-[#d946ef] flex items-center justify-center font-display font-bold text-xs text-white shrink-0">
                        {{ auth()->user()->initials() }}
                    </div>
                    <div class="flex-1 min-w-0">
                        <textarea name="content" rows="3" placeholder="Write an announcement for your colony..." required
                            class="w-full bg-white/[0.04] border border-white/15 focus:border-primary focus:ring-1 focus:ring-primary rounded-xl p-3 text-xs text-[#e8ddff] placeholder:text-white/30 focus:outline-none transition resize-none">{{ old('content') }}</textarea>
                    </div>
                </div>

                <label class="block">
                    <span class="text-[10px] font-mono uppercase tracking-wider text-[#ffd76a]">Optional poll question</span>
                    <input name="poll_question" value="{{ old('poll_question') }}" maxlength="200" placeholder="Ask residents to vote..."
                        class="mt-1 w-full bg-white/[0.04] border border-white/15 focus:border-primary rounded-xl px-3 py-2 text-xs text-[#e8ddff] placeholder:text-white/30">
                </label>
                <div class="grid grid-cols-2 gap-2">
                    @for($option = 0; $option < 5; $option++)
                        <input name="poll_options[]" value="{{ old('poll_options.'.$option) }}" maxlength="100" placeholder="Poll option {{ $option + 1 }}{{ $option < 2 ? ' *' : '' }}"
                            class="w-full bg-white/[0.04] border border-white/15 focus:border-primary rounded-xl px-3 py-2 text-xs text-[#e8ddff] placeholder:text-white/30">
                    @endfor
                </div>

                <div class="flex items-center justify-end pt-2 border-t border-white/5">
                    <button type="submit"
                        class="px-4 py-2 rounded-xl bg-gradient-to-r from-[#ffd76a] to-[#f4bf32] text-[#1a0b3d] font-display font-bold text-xs flex items-center gap-1 shadow-[0_4px_15px_rgba(244,191,50,0.3)] active:scale-95 transition">
                        <span class="material-symbols-outlined text-base font-bold">campaign</span>
                        <span>Publish</span>
                    </button>
                </div>
            </form>
        </div>
    @endif

    <form method="GET" action="{{ route('community.index') }}" class="glass-card rounded-2xl p-3 border border-white/10 grid grid-cols-1 sm:grid-cols-3 gap-2">
        <input name="q" type="search" value="{{ $filters['q'] ?? '' }}" placeholder="Search announcements or poll questions..."
            data-live-search="#community-posts-list" data-search-empty="#community-search-empty" autocomplete="off"
            class="bg-white/[0.04] border border-white/15 rounded-xl px-3 py-2 text-xs text-[#e8ddff] placeholder:text-white/30">
        <select name="poll" data-auto-submit class="bg-[#1e1638] border border-white/15 rounded-xl px-3 py-2 text-xs text-[#e8ddff]">
            <option value="">All announcements</option>
            <option value="yes" @selected(($filters['poll'] ?? '') === 'yes')>With polls</option>
            <option value="no" @selected(($filters['poll'] ?? '') === 'no')>Without polls</option>
        </select>
        <div class="flex gap-2">
            <button class="flex-1 px-3 py-2 rounded-xl bg-primary/20 border border-primary/30 text-primary text-xs font-bold">Filter</button>
            @if(collect($filters)->filter()->isNotEmpty())
                <a href="{{ route('community.index') }}" class="px-3 py-2 rounded-xl bg-white/5 text-white/60 text-xs">Clear</a>
            @endif
        </div>
    </form>

    <!-- Feed Posts -->
    <div id="community-posts-list" class="space-y-4">
        @forelse($posts as $post)
            <div class="live-search-item glass-card rounded-2xl p-4 border border-white/10 space-y-3"
                data-search="{{ strtolower(($post->user?->name ?? 'Super Admin') . ' ' . $post->content . ' ' . ($post->poll_question ?? '')) }}">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-2xl bg-gradient-to-tr from-[#6366f1] to-[#a855f7] flex items-center justify-center font-display font-bold text-xs text-white shrink-0 shadow-md">
                        {{ $post->user?->initials() ?? 'SA' }}
                    </div>
                    <div class="min-w-0">
                        <h4 class="font-display font-bold text-sm text-[#e8ddff] truncate">{{ $post->user?->name ?? 'Super Admin' }}</h4>
                        <div class="text-[11px] text-white/50">
                            House {{ $post->user?->house_no ?? '—' }} · {{ $post->created_at->diffForHumans() }}
                        </div>
                    </div>
                </div>

                <p class="text-xs text-white/80 leading-relaxed whitespace-pre-line">
                    {{ $post->content }}
                </p>

                @if($post->image_path)
                    <div class="rounded-2xl overflow-hidden border border-white/10">
                        <img src="{{ asset('storage/'.$post->image_path) }}" alt="Post attachment" class="w-full h-auto max-h-72 object-cover">
                    </div>
                @endif

                @if(auth()->user()->canPermission('Post notices'))
                    <details class="rounded-xl border border-white/10 bg-white/[0.02]">
                        <summary class="cursor-pointer px-3 py-2 text-xs font-bold text-primary">Edit announcement / poll</summary>
                        @php
                            $editingThisPost = (string) old('edit_post_id') === (string) $post->id;
                            $editOptions = $editingThisPost ? old('poll_options', []) : ($post->poll_options ?? []);
                        @endphp
                        <form method="POST" action="{{ route('community.update', $post) }}" enctype="multipart/form-data" class="space-y-2 p-3">
                            @csrf
                            @method('PATCH')
                            <input type="hidden" name="edit_post_id" value="{{ $post->id }}">
                            <textarea name="content" rows="3" maxlength="1000" required
                                class="w-full rounded-xl border border-white/15 bg-white/[0.04] p-3 text-xs text-[#e8ddff]">{{ $editingThisPost ? old('content') : $post->content }}</textarea>
                            <label class="block">
                                <span class="text-[10px] font-mono uppercase tracking-wider text-[#ffd76a]">Optional poll question</span>
                                <input name="poll_question" value="{{ $editingThisPost ? old('poll_question') : $post->poll_question }}" maxlength="200"
                                    class="mt-1 w-full rounded-xl border border-white/15 bg-white/[0.04] px-3 py-2 text-xs text-[#e8ddff]">
                            </label>
                            <div class="grid grid-cols-2 gap-2">
                                @for($option = 0; $option < 5; $option++)
                                    <input name="poll_options[]" value="{{ $editOptions[$option] ?? '' }}" maxlength="100" placeholder="Poll option {{ $option + 1 }}"
                                        class="w-full rounded-xl border border-white/15 bg-white/[0.04] px-3 py-2 text-xs text-[#e8ddff]">
                                @endfor
                            </div>
                            <label class="block text-[10px] text-white/50">
                                Replace image (optional)
                                <input type="file" name="image" accept="image/*" class="mt-1 block w-full text-xs">
                            </label>
                            @if($post->poll_votes_count > 0)
                                <p class="text-[10px] text-amber-200">Changing poll options resets the {{ $post->poll_votes_count }} existing vote(s).</p>
                            @endif
                            <button type="submit" class="rounded-xl bg-primary/20 px-4 py-2 text-xs font-bold text-primary">Save changes</button>
                        </form>
                    </details>
                @endif

                @if($post->poll_question && is_array($post->poll_options))
                    @php($myVote = $post->pollVotes->firstWhere('user_id', auth()->id()))
                    <div class="rounded-xl bg-white/[0.03] border border-white/10 p-3 space-y-2">
                        <h5 class="font-display font-bold text-xs text-[#ffd76a]">{{ $post->poll_question }}</h5>
                        @if($myVote)
                            @foreach($post->poll_options as $optionIndex => $option)
                                @php($optionVotes = $post->pollVotes->where('option_index', $optionIndex)->count())
                                <div class="text-xs text-white/80 flex justify-between gap-2">
                                    <span>{{ $option }} @if((int) $myVote->option_index === $optionIndex)<strong class="text-emerald-300">(your vote)</strong>@endif</span>
                                    <span class="font-mono text-white/50">{{ $optionVotes }} vote{{ $optionVotes === 1 ? '' : 's' }}</span>
                                </div>
                            @endforeach
                            <p class="text-[10px] text-white/40">One vote per resident · {{ $post->poll_votes_count }} total</p>
                        @else
                            <form method="POST" action="{{ route('community.vote', $post) }}" class="space-y-1.5">
                                @csrf
                                @foreach($post->poll_options as $optionIndex => $option)
                                    <label class="flex items-center gap-2 text-xs text-white/80">
                                        <input type="radio" name="option_index" value="{{ $optionIndex }}" required class="accent-[#ffd76a]">
                                        {{ $option }}
                                    </label>
                                @endforeach
                                <button class="mt-1 px-3 py-1.5 rounded-lg bg-[#ffd76a]/15 border border-[#ffd76a]/30 text-[#ffd76a] text-xs font-bold">Vote</button>
                            </form>
                        @endif
                    </div>
                @endif

                <div class="pt-2 border-t border-white/5 flex items-center justify-between">
                    <form method="POST" action="{{ route('community.like', $post) }}">
                        @csrf
                        <button type="submit"
                            class="px-3.5 py-1.5 rounded-xl bg-white/[0.05] border border-white/10 hover:bg-white/10 text-xs font-mono font-bold text-[#ffd76a] flex items-center gap-1.5 active:scale-95 transition">
                            <span class="material-symbols-outlined text-base">thumb_up</span>
                            <span>{{ $post->likes_count }}</span>
                        </button>
                    </form>

                    <span class="text-[10.5px] font-mono text-white/30">{{ $post->comments_count }} chat message{{ $post->comments_count === 1 ? '' : 's' }}</span>
                </div>
                <div class="space-y-2">
                    @foreach($post->comments as $comment)
                        <div class="rounded-xl bg-white/[0.03] px-3 py-2 text-xs text-white/80">
                            <strong class="text-[#e8ddff]">{{ $comment->user?->name ?? $comment->author_name ?? 'Resident' }}</strong>
                            <span class="text-white/35"> · {{ $comment->created_at->diffForHumans() }}</span>
                            <p class="mt-1 whitespace-pre-line">{{ $comment->body }}</p>
                        </div>
                    @endforeach
                    <form method="POST" action="{{ route('community.comments.store', $post) }}" class="flex gap-2">
                        @csrf
                        <input name="body" maxlength="1000" required placeholder="Message on this announcement..."
                            class="flex-1 min-w-0 bg-white/[0.04] border border-white/10 focus:border-primary rounded-xl px-3 py-2 text-xs text-[#e8ddff] placeholder:text-white/30">
                        <button class="px-3 py-2 rounded-xl bg-primary/20 border border-primary/30 text-primary text-xs font-bold">Send</button>
                    </form>
                </div>
            </div>
        @empty
            <div class="glass-card rounded-2xl p-8 text-center text-white/40">
                <span class="material-symbols-outlined text-4xl mb-2 text-white/20">forum</span>
                <p class="text-xs">No posts yet — be the first to start a conversation!</p>
            </div>
        @endforelse
        <div id="community-search-empty" class="hidden glass-card rounded-2xl p-8 text-center text-white/40">
            <span class="material-symbols-outlined text-4xl mb-2 text-white/20">search_off</span>
            <p class="text-xs">No matching posts found</p>
        </div>
    </div>

    <!-- Pagination -->
    <div class="pt-2">
        {{ $posts->links() }}
    </div>

</div>
@endsection
