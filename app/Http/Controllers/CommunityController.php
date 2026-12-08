<?php

namespace App\Http\Controllers;

use App\Models\CommunityComment;
use App\Models\CommunityPollVote;
use App\Models\CommunityPost;
use App\Support\CommunityAnnouncementData;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class CommunityController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'poll' => ['nullable', 'in:yes,no'],
        ]);
        $searchTerm = trim((string) ($filters['q'] ?? ''));

        $posts = CommunityPost::with(['user', 'comments', 'pollVotes'])
            ->withCount(['comments', 'pollVotes'])
            ->when($searchTerm !== '', fn ($q) => $q->where(fn ($qq) => $qq
                ->where('content', 'like', "%{$searchTerm}%")
                ->orWhere('poll_question', 'like', "%{$searchTerm}%")
                ->orWhereHas('user', fn ($user) => $user->where('name', 'like', "%{$searchTerm}%"))))
            ->when(($filters['poll'] ?? null) === 'yes', fn ($q) => $q->whereNotNull('poll_question'))
            ->when(($filters['poll'] ?? null) === 'no', fn ($q) => $q->whereNull('poll_question'))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('community.index', compact('posts', 'filters'));
    }

    public function store(Request $request)
    {
        abort_unless(Auth::user()->canPermission('Post notices'), 403);
        $validated = CommunityAnnouncementData::validate($request);

        if ($request->hasFile('image')) {
            $validated['image_path'] = $request->file('image')->store('community', 'public');
        }
        $validated['user_id'] = Auth::id();
        unset($validated['image']);

        CommunityPost::create($validated);

        return back()->with('toast', 'Post shared with community');
    }

    public function update(Request $request, CommunityPost $post)
    {
        abort_unless(Auth::user()->canPermission('Post notices'), 403);

        $validated = CommunityAnnouncementData::validate($request);
        if ($request->hasFile('image')) {
            $validated['image_path'] = $request->file('image')->store('community', 'public');
        }
        unset($validated['image']);

        $pollOptionsChanged = $post->poll_options !== $validated['poll_options'];
        $votesReset = false;
        DB::transaction(function () use ($post, $validated, $pollOptionsChanged, &$votesReset): void {
            if ($pollOptionsChanged && $post->pollVotes()->exists()) {
                $post->pollVotes()->delete();
                $votesReset = true;
            }

            $post->update($validated);
        });

        return back()->with('toast', $votesReset
            ? 'Announcement updated. Poll votes were reset because the options changed.'
            : 'Announcement updated');
    }

    public function like(CommunityPost $post)
    {
        $post->increment('likes_count');

        return back();
    }

    public function storeComment(Request $request, CommunityPost $post)
    {
        $validated = $request->validate([
            'body' => ['required', 'string', 'max:1000'],
        ]);

        CommunityComment::create([
            'community_post_id' => $post->id,
            'user_id' => Auth::id(),
            'body' => $validated['body'],
        ]);

        return back()->with('toast', 'Comment added');
    }

    public function vote(Request $request, CommunityPost $post)
    {
        abort_unless($post->poll_question && is_array($post->poll_options), 404);

        $validated = $request->validate([
            'option_index' => ['required', 'integer', 'between:0,'.(count($post->poll_options) - 1)],
        ]);

        if ($post->pollVotes()->where('user_id', Auth::id())->exists()) {
            return back()->with('warning', 'You have already voted in this poll.');
        }

        CommunityPollVote::create([
            'community_post_id' => $post->id,
            'user_id' => Auth::id(),
            'option_index' => $validated['option_index'],
        ]);

        return back()->with('toast', 'Your vote has been recorded');
    }
}
