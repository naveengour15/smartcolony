@extends('layouts.superadmin')

@section('title', 'Colony operations')

@section('panel-content')
    <div style="display:flex;align-items:flex-start;justify-content:space-between;gap:16px;flex-wrap:wrap;margin-bottom:20px;">
        <div>
            <p class="muted" style="margin:0 0 5px;font-size:12px;">COLONY WORKSPACE</p>
            <h1 style="margin:0;font-size:26px;">{{ $tenant->name }} operations</h1>
            <p class="muted" style="margin:6px 0 0;font-size:13px;">Create bills and notices, publish announcements, and follow colony issues.</p>
        </div>
        <a class="button" href="{{ route('superadmin.dashboard', ['tenant_id' => $tenant->id]) }}">Back to colony dashboard</a>
    </div>

    @if (session('status') || session('error'))
        <div role="status" class="panel" style="margin-bottom:14px;padding:13px;color:{{ session('error') ? '#fca5a5' : '#86efac' }};">
            {{ session('status') ?? session('error') }}
        </div>
    @endif
    @if ($errors->any())
        <div role="alert" class="panel" style="margin-bottom:14px;padding:14px;color:#fca5a5;font-size:13px;">
            @foreach ($errors->all() as $error)<p style="margin:4px 0;">{{ $error }}</p>@endforeach
        </div>
    @endif

    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(280px,1fr));gap:14px;margin-bottom:28px;">
        <section id="generate-maintenance" class="panel" style="padding:18px;scroll-margin-top:20px;">
            <h2 style="margin:0 0 14px;">Generate monthly maintenance</h2>
            <form method="POST" action="{{ route('superadmin.colonies.maintenance.store', $tenant) }}" style="display:grid;gap:10px;">
                @csrf
                <label class="form-field"><span class="field-label">Resident household</span>
                    <select class="field" name="user_id" required>
                        <option value="all">All approved residents (skip existing bills)</option>
                        @foreach ($residents as $resident)
                            <option value="{{ $resident->id }}">{{ $resident->name }} — House {{ $resident->house_no }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="form-field"><span class="field-label">Billing month</span><input class="field" name="period" value="{{ old('period', now()->format('F Y')) }}" required maxlength="30"></label>
                <label class="form-field"><span class="field-label">Amount (₹)</span><input class="field" name="amount" type="number" min="1" step="0.01" value="{{ old('amount', 2500) }}" required></label>
                <label class="form-field"><span class="field-label">Due date</span><input class="field" name="due_date" type="date" value="{{ old('due_date', now()->addDays(15)->format('Y-m-d')) }}" required></label>
                <button class="button" type="submit">Generate bills</button>
            </form>
        </section>

        <section id="publish-notice" class="panel" style="padding:18px;scroll-margin-top:20px;">
            <h2 style="margin:0 0 14px;">Publish notice</h2>
            <form method="POST" action="{{ route('superadmin.colonies.notices.store', $tenant) }}" style="display:grid;gap:10px;">
                @csrf
                <label class="form-field"><span class="field-label">Category</span>
                    <select class="field" name="tag" required>
                        @foreach (['Notice', 'Urgent', 'Maintenance', 'Event', 'Security'] as $tag)
                            <option value="{{ $tag }}">{{ $tag }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="form-field"><span class="field-label">Headline</span><input class="field" name="title" maxlength="150" required></label>
                <label class="form-field"><span class="field-label">Details</span><textarea class="field" name="body" maxlength="2000" required></textarea></label>
                <button class="button" type="submit">Publish notice</button>
            </form>
        </section>

        <section id="publish-announcement" class="panel" style="padding:18px;scroll-margin-top:20px;">
            <h2 style="margin:0 0 14px;">Publish announcement</h2>
            <form method="POST" action="{{ route('superadmin.colonies.announcements.store', $tenant) }}" enctype="multipart/form-data" style="display:grid;gap:10px;">
                @csrf
                <label class="form-field"><span class="field-label">Announcement</span><textarea class="field" name="content" maxlength="1000" required></textarea></label>
                <label class="form-field"><span class="field-label">Image (optional)</span><input class="field" type="file" name="image" accept="image/*"></label>
                <label class="form-field"><span class="field-label">Optional poll question</span><input class="field" name="poll_question" maxlength="200"></label>
                @for ($option = 0; $option < 5; $option++)
                    <label class="form-field"><span class="field-label">Poll option {{ $option + 1 }}{{ $option < 2 ? ' (required with a poll)' : ' (optional)' }}</span>
                        <input class="field" name="poll_options[]" maxlength="100" {{ $option < 2 ? 'data-poll-required' : '' }}>
                    </label>
                @endfor
                <button class="button" type="submit">Publish announcement</button>
            </form>
        </section>
    </div>

    <section style="margin-bottom:28px;">
        <div style="margin-bottom:14px;">
            <h2 style="margin:0;font-size:20px;">Manage announcements</h2>
            <p class="muted" style="margin:5px 0 0;font-size:13px;">Edit announcement text, images and poll choices for {{ $tenant->name }}.</p>
        </div>
        <div style="display:grid;gap:12px;">
            @forelse ($announcements as $announcement)
                <details class="panel" style="padding:16px;">
                    <summary style="cursor:pointer;font-weight:700;">{{ \Illuminate\Support\Str::limit($announcement->content, 110) }} <span class="muted" style="font-size:12px;font-weight:400;">· {{ $announcement->created_at->diffForHumans() }}</span></summary>
                    <form method="POST" action="{{ route('superadmin.colonies.announcements.update', [$tenant, $announcement->id]) }}" enctype="multipart/form-data" style="display:grid;gap:10px;margin-top:14px;">
                        @csrf @method('PATCH')
                        <label class="form-field"><span class="field-label">Announcement</span><textarea class="field" name="content" maxlength="1000" required>{{ $announcement->content }}</textarea></label>
                        @if ($announcement->image_path)
                            <img src="{{ asset('storage/'.$announcement->image_path) }}" alt="Announcement image" style="max-width:100%;max-height:220px;object-fit:cover;border-radius:10px;">
                        @endif
                        <label class="form-field"><span class="field-label">Replace image (optional)</span><input class="field" type="file" name="image" accept="image/*"></label>
                        <label class="form-field"><span class="field-label">Optional poll question</span><input class="field" name="poll_question" value="{{ $announcement->poll_question }}" maxlength="200"></label>
                        @for ($option = 0; $option < 5; $option++)
                            <label class="form-field"><span class="field-label">Poll option {{ $option + 1 }}</span>
                                <input class="field" name="poll_options[]" value="{{ $announcement->poll_options[$option] ?? '' }}" maxlength="100">
                            </label>
                        @endfor
                        @if ($announcement->poll_votes_count > 0)
                            <p class="muted" style="margin:0;font-size:12px;">Changing poll options resets {{ $announcement->poll_votes_count }} existing vote(s).</p>
                        @endif
                        <button class="button" type="submit">Save announcement</button>
                    </form>
                </details>
            @empty
                <div class="panel muted" style="padding:20px;text-align:center;">No announcements have been published for this colony.</div>
            @endforelse
        </div>
        <div style="margin-top:14px;">{{ $announcements->links() }}</div>
    </section>

    <section>
        <div style="margin-bottom:14px;">
            <h2 style="margin:0;font-size:20px;">Colony issues & discussion</h2>
            <p class="muted" style="margin:5px 0 0;font-size:13px;">Visible to all approved residents in this colony.</p>
        </div>
        <form method="GET" action="{{ route('superadmin.colonies.operations', $tenant) }}" style="display:flex;align-items:end;gap:10px;flex-wrap:wrap;margin-bottom:12px;">
            <label class="form-field" style="flex:1;min-width:190px;">
                <span class="field-label">Search issue / resident / house</span>
                <input class="field" type="search" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Search issues">
            </label>
            <label class="form-field" style="min-width:150px;">
                <span class="field-label">Category</span>
                <select class="field" name="category">
                    <option value="">All categories</option>
                    @foreach (['plumbing' => 'Plumbing', 'electrical' => 'Electrical', 'generator' => 'Generator', 'other' => 'Other'] as $category => $label)
                        <option value="{{ $category }}" @selected(($filters['category'] ?? '') === $category)>{{ $label }}</option>
                    @endforeach
                </select>
            </label>
            <label class="form-field" style="min-width:150px;">
                <span class="field-label">Status</span>
                <select class="field" name="status">
                    <option value="">All statuses</option>
                    @foreach (['pending' => 'Pending', 'progress' => 'In progress', 'resolved' => 'Complete'] as $status => $label)
                        <option value="{{ $status }}" @selected(($filters['status'] ?? '') === $status)>{{ $label }}</option>
                    @endforeach
                </select>
            </label>
            <button class="button" type="submit">Filter issues</button>
            @if (collect($filters)->filter()->isNotEmpty())
                <a class="muted" href="{{ route('superadmin.colonies.operations', $tenant) }}" style="padding:10px 4px;font-size:12px;">Clear</a>
            @endif
        </form>
        <div style="display:grid;gap:14px;">
            @forelse ($complaints as $complaint)
                <article class="panel" style="padding:16px;">
                    <div style="display:flex;justify-content:space-between;gap:12px;flex-wrap:wrap;">
                        <div>
                            <strong>{{ $complaint->title }}</strong>
                            <div class="muted" style="font-size:12px;margin-top:4px;">{{ $complaint->user?->name ?? 'Resident' }} · {{ strtoupper($complaint->category) }} · {{ $complaint->created_at->diffForHumans() }}</div>
                            @if ($complaint->description)<p class="muted" style="margin:9px 0 0;white-space:pre-line;">{{ $complaint->description }}</p>@endif
                        </div>
                        <form method="POST" action="{{ route('superadmin.colonies.issues.status', [$tenant, $complaint]) }}" style="display:flex;gap:8px;align-items:center;">
                            @csrf @method('PATCH')
                            <select class="field" name="status" aria-label="Issue status">
                                @foreach (['pending' => 'Pending', 'progress' => 'In progress', 'resolved' => 'Complete'] as $status => $label)
                                    <option value="{{ $status }}" @selected($complaint->status === $status)>{{ $label }}</option>
                                @endforeach
                            </select>
                            <button class="button" type="submit">Update</button>
                        </form>
                    </div>
                    <div style="margin-top:14px;padding-top:12px;border-top:1px solid #293247;">
                        @foreach ($complaint->messages as $message)
                            <p style="margin:0 0 8px;font-size:13px;"><strong>{{ $message->user?->name ?? $message->author_name ?? 'Resident' }}</strong> <span class="muted">· {{ $message->created_at->diffForHumans() }}</span><br>{{ $message->body }}</p>
                        @endforeach
                        <form method="POST" action="{{ route('superadmin.colonies.issues.messages.store', [$tenant, $complaint]) }}" style="display:flex;gap:8px;margin-top:12px;">
                            @csrf
                            <input class="field" name="body" maxlength="1000" placeholder="Reply to this issue..." required>
                            <button class="button" type="submit">Reply</button>
                        </form>
                    </div>
                </article>
            @empty
                <div class="panel muted" style="padding:24px;text-align:center;">No colony issues have been raised.</div>
            @endforelse
        </div>
        <div style="margin-top:14px;">{{ $complaints->links() }}</div>
    </section>
@endsection
