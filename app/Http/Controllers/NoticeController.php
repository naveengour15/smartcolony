<?php

namespace App\Http\Controllers;

use App\Models\Notice;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class NoticeController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'tag' => ['nullable', 'string', 'max:30'],
        ]);
        $searchTerm = trim((string) ($filters['q'] ?? ''));

        $notices = Notice::with('poster')
            ->when($searchTerm !== '', fn ($q) => $q->where(fn ($qq) => $qq
                ->where('title', 'like', "%{$searchTerm}%")
                ->orWhere('body', 'like', "%{$searchTerm}%")
                ->orWhere('tag', 'like', "%{$searchTerm}%")))
            ->when($filters['tag'] ?? null, fn ($q, $tag) => $q->where('tag', $tag))
            ->latest()
            ->paginate(15)
            ->withQueryString();
        $tags = Notice::query()->distinct()->orderBy('tag')->pluck('tag');

        return view('notices.index', compact('notices', 'filters', 'tags'));
    }

    public function create()
    {
        abort_unless(Auth::user()->canPermission('Post notices'), 403);

        return view('notices.create');
    }

    public function store(Request $request)
    {
        abort_unless(Auth::user()->canPermission('Post notices'), 403);

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:150'],
            'body' => ['required', 'string', 'max:2000'],
            'tag' => ['required', 'string', 'max:30'],
        ]);
        $validated['posted_by'] = Auth::id();

        Notice::create($validated);

        return redirect()->route('notices.index')->with('toast', 'Notice published');
    }

    public function destroy(Notice $notice)
    {
        abort_unless(Auth::user()->canPermission('Post notices'), 403);
        $notice->delete();

        return back()->with('toast', 'Notice removed');
    }
}
