<?php

namespace App\Http\Controllers;

use App\Models\Event;
use App\Models\EventPayment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class EventController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'amount_type' => ['nullable', 'in:fixed,open'],
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date', 'after_or_equal:date_from'],
        ]);
        $searchTerm = trim((string) ($filters['q'] ?? ''));

        $events = Event::withCount('rsvps')
            ->when($searchTerm !== '', fn ($q) => $q->where(fn ($qq) => $qq
                ->where('title', 'like', "%{$searchTerm}%")
                ->orWhere('location', 'like', "%{$searchTerm}%")
                ->orWhere('description', 'like', "%{$searchTerm}%")))
            ->when($filters['amount_type'] ?? null, fn ($q, $type) => $q->where('amount_type', $type))
            ->when($filters['date_from'] ?? null, fn ($q, $date) => $q->whereDate('event_date', '>=', $date))
            ->when($filters['date_to'] ?? null, fn ($q, $date) => $q->whereDate('event_date', '<=', $date))
            ->orderBy('event_date')
            ->paginate(10)
            ->withQueryString();

        return view('events.index', compact('events', 'filters'));
    }

    public function create()
    {
        abort_unless(Auth::user()->canPermission('Manage events'), 403);

        return view('events.create');
    }

    public function store(Request $request)
    {
        abort_unless(Auth::user()->canPermission('Manage events'), 403);

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:1000'],
            'location' => ['nullable', 'string', 'max:150'],
            'event_date' => ['required', 'date'],
            'amount_type' => ['required', 'in:fixed,open'],
            'amount' => ['nullable', 'numeric', 'min:0'],
            'banner' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'organiser_name' => ['nullable', 'string', 'max:100'],
            'organiser_mobile' => ['nullable', 'string', 'max:20'],
        ]);

        if ($request->hasFile('banner')) {
            $validated['banner_path'] = $request->file('banner')->store('event-banners', 'public');
        }

        $validated['created_by'] = Auth::id();

        $event = Event::create(collect($validated)->except(['banner', 'organiser_name', 'organiser_mobile'])->toArray());

        if ($request->organiser_name) {
            $event->organisers()->create([
                'name' => $request->organiser_name,
                'mobile' => $request->organiser_mobile,
            ]);
        }

        return redirect()->route('events.index')->with('toast', 'Event created');
    }

    public function show(Event $event)
    {
        $event->load('organisers', 'payments.user');
        $userRsvped = $event->rsvps()->where('user_id', Auth::id())->exists();

        return view('events.show', compact('event', 'userRsvped'));
    }

    public function rsvp(Event $event)
    {
        $event->rsvps()->firstOrCreate(['user_id' => Auth::id()]);

        return back()->with('toast', 'RSVP confirmed');
    }

    public function submitPayment(Request $request, Event $event)
    {
        $validated = $request->validate([
            'amount' => ['required', 'numeric', 'min:1'],
            'proof' => ['nullable', 'image', 'max:2048'],
        ]);

        if ($request->hasFile('proof')) {
            $validated['proof_path'] = $request->file('proof')->store('payment-proofs', 'public');
        }

        $event->payments()->create([
            'user_id' => Auth::id(),
            'amount' => $validated['amount'],
            'proof_path' => $validated['proof_path'] ?? null,
            'status' => 'pending',
        ]);

        return back()->with('toast', 'Payment submitted for approval');
    }

    public function approvePayment(EventPayment $payment)
    {
        abort_unless(Auth::user()->canPermission('Manage events'), 403);
        $payment->update(['status' => 'approved', 'paid_at' => now()]);

        return back()->with('toast', 'Payment approved');
    }

    public function rejectPayment(Request $request, EventPayment $payment)
    {
        abort_unless(Auth::user()->canPermission('Manage events'), 403);
        $payment->update(['status' => 'rejected', 'reject_reason' => $request->reason]);

        return back()->with('toast', 'Payment rejected');
    }
}
