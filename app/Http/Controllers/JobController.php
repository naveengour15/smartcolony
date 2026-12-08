<?php

namespace App\Http\Controllers;

use App\Models\JobPost;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class JobController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'type' => ['nullable', 'in:job,service'],
        ]);
        $searchTerm = trim((string) ($filters['q'] ?? ''));

        $jobs = JobPost::with(['poster', 'closedBy'])
            ->when($searchTerm !== '', fn ($q) => $q->where(fn ($qq) => $qq
                ->where('title', 'like', "%{$searchTerm}%")
                ->orWhere('description', 'like', "%{$searchTerm}%")
                ->orWhere('contact', 'like', "%{$searchTerm}%")
                ->orWhereHas('poster', fn ($user) => $user->where('name', 'like', "%{$searchTerm}%"))))
            ->when($filters['type'] ?? null, fn ($q, $type) => $q->where('type', $type))
            ->orderByRaw("CASE WHEN status = 'open' THEN 0 ELSE 1 END")
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('jobs.index', compact('jobs', 'filters'));
    }

    public function create()
    {
        return view('jobs.create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:1000'],
            'type' => ['required', 'in:job,service'],
            'contact' => ['required', 'string', 'max:50'],
        ]);
        $validated['posted_by'] = Auth::id();

        JobPost::create($validated);

        return redirect()->route('jobs.index')->with('toast', 'Posted to job portal');
    }

    public function close(JobPost $job)
    {
        abort_unless($job->canBeClosedBy(Auth::user()), 403);

        if ($job->status === 'closed') {
            return back()->with('toast', 'Job is already closed');
        }

        $job->update([
            'status' => 'closed',
            'closed_at' => now(),
            'closed_by' => Auth::id(),
        ]);

        return back()->with('toast', 'Job closed successfully');
    }
}
