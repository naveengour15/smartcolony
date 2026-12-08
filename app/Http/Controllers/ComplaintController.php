<?php

namespace App\Http\Controllers;

use App\Models\Complaint;
use App\Models\ComplaintMessage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ComplaintController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', 'in:pending,progress,resolved'],
            'category' => ['nullable', 'in:plumbing,electrical,generator,other'],
        ]);
        $searchTerm = trim((string) ($filters['q'] ?? ''));

        $complaints = Complaint::with(['user', 'messages'])
            ->when($searchTerm !== '', fn ($q) => $q->where(function ($qq) use ($searchTerm) {
                $qq->where('title', 'like', "%{$searchTerm}%")
                    ->orWhere('description', 'like', "%{$searchTerm}%")
                    ->orWhere('category', 'like', "%{$searchTerm}%")
                    ->orWhereHas('user', fn ($user) => $user->where('name', 'like', "%{$searchTerm}%")
                        ->orWhere('house_no', 'like', "%{$searchTerm}%"));
            }))
            ->when($filters['status'] ?? null, fn ($q, $status) => $q->where('status', $status))
            ->when($filters['category'] ?? null, fn ($q, $category) => $q->where('category', $category))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('complaints.index', compact('complaints', 'filters'));
    }

    public function create()
    {
        return view('complaints.create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'category' => ['required', 'in:plumbing,electrical,generator,other'],
            'title' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:1000'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ]);
        if ($request->hasFile('image')) {
            $validated['image_path'] = $request->file('image')->store('complaint-images', 'public');
        }
        unset($validated['image']);
        $validated['user_id'] = Auth::id();
        $validated['status'] = 'pending';

        Complaint::create($validated);

        return redirect()->route('complaints.index')->with('toast', 'Complaint submitted');
    }

    public function updateStatus(Request $request, Complaint $complaint)
    {
        abort_unless(Auth::user()->canPermission('Manage complaints'), 403);

        $validated = $request->validate([
            'status' => ['required', 'in:pending,progress,resolved'],
            'admin_remark' => ['nullable', 'string', 'max:1000'],
        ]);
        $complaint->forceFill($validated)->save();

        return back()->with('toast', 'Complaint marked '.$validated['status']);
    }

    public function storeRating(Request $request, Complaint $complaint)
    {
        abort_unless((int) $complaint->user_id === (int) Auth::id(), 403);
        abort_unless($complaint->status === 'resolved', 403);

        $validated = $request->validate([
            'rating' => ['required', 'integer', 'between:1,5'],
            'rating_remark' => ['required', 'string', 'max:1000'],
        ]);
        $updated = Complaint::query()
            ->whereKey($complaint->getKey())
            ->where('user_id', Auth::id())
            ->where('status', 'resolved')
            ->whereNull('rating')
            ->update($validated);

        if ($updated !== 1) {
            return back()->with('warning', 'A rating has already been submitted for this complaint.');
        }

        return back()->with('toast', 'Thank you for rating the resolved complaint.');
    }

    public function storeMessage(Request $request, Complaint $complaint)
    {
        $validated = $request->validate([
            'body' => ['required', 'string', 'max:1000'],
        ]);

        ComplaintMessage::create([
            'complaint_id' => $complaint->id,
            'user_id' => Auth::id(),
            'body' => $validated['body'],
        ]);

        return back()->with('toast', 'Reply added to issue');
    }
}
