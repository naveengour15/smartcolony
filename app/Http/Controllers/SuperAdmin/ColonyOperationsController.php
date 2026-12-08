<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\CommunityPost;
use App\Models\Complaint;
use App\Models\MaintenanceBill;
use App\Models\Notice;
use App\Models\Tenant;
use App\Models\User;
use App\Repositories\SuperAdmin\SuperAdminRepository;
use App\Support\CommunityAnnouncementData;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ColonyOperationsController extends Controller
{
    public function index(Request $request, Tenant $tenant, SuperAdminRepository $repository): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::in(['pending', 'progress', 'resolved'])],
            'category' => ['nullable', Rule::in(['plumbing', 'electrical', 'generator', 'other'])],
        ]);

        return view('superadmin.colony-operations', [
            'tenant' => $tenant,
            'tenants' => Tenant::query()->orderBy('name')->get(),
            'selectedTenant' => (int) $tenant->id,
            'modules' => $repository->modules(),
            'residents' => User::query()
                ->where('role', 'resident')
                ->where('status', 'approved')
                ->orderBy('house_no')
                ->get(),
            'filters' => $filters,
            'complaints' => Complaint::with(['user', 'messages'])
                ->when($filters['q'] ?? null, fn ($query, $term) => $query->where(function ($search) use ($term) {
                    $search->where('title', 'like', '%'.$term.'%')
                        ->orWhere('description', 'like', '%'.$term.'%')
                        ->orWhereHas('user', fn ($user) => $user->where('name', 'like', '%'.$term.'%')
                            ->orWhere('house_no', 'like', '%'.$term.'%'));
                }))
                ->when($filters['status'] ?? null, fn ($query, $status) => $query->where('status', $status))
                ->when($filters['category'] ?? null, fn ($query, $category) => $query->where('category', $category))
                ->latest()
                ->paginate(15)
                ->withQueryString(),
            'announcements' => CommunityPost::query()
                ->withCount('pollVotes')
                ->latest()
                ->paginate(10, ['*'], 'announcements-page')
                ->withQueryString(),
        ]);
    }

    public function storeMaintenance(Request $request, Tenant $tenant): RedirectResponse
    {
        $validated = $request->validate([
            'user_id' => ['required', 'string'],
            'period' => ['required', 'string', 'max:30'],
            'amount' => ['required', 'numeric', 'min:1'],
            'due_date' => ['required', 'date'],
        ]);

        if ($validated['user_id'] !== 'all') {
            $request->validate([
                'user_id' => [
                    Rule::exists('users', 'id')
                        ->where(fn ($query) => $query
                            ->where('tenant_id', $tenant->id)
                            ->where('role', 'resident')
                            ->where('status', 'approved')),
                ],
            ]);
            $residentId = (int) $validated['user_id'];

            if (MaintenanceBill::where('user_id', $residentId)->where('period', $validated['period'])->exists()) {
                return back()->withInput()->with('error', "A maintenance bill for this resident and period ({$validated['period']}) already exists.");
            }

            MaintenanceBill::create([
                'user_id' => $residentId,
                'period' => $validated['period'],
                'amount' => $validated['amount'],
                'due_date' => $validated['due_date'],
                'status' => 'pending',
            ]);

            return back()->with('status', 'Maintenance bill created for '.$tenant->name.'.');
        }

        $residents = User::query()->where('role', 'resident')->where('status', 'approved')->get();
        if ($residents->isEmpty()) {
            return back()->withInput()->with('error', 'This colony has no approved residents.');
        }

        $createdCount = 0;
        DB::transaction(function () use ($residents, $validated, &$createdCount): void {
            foreach ($residents as $resident) {
                $exists = MaintenanceBill::where('user_id', $resident->id)
                    ->where('period', $validated['period'])
                    ->exists();
                if ($exists) {
                    continue;
                }

                MaintenanceBill::create([
                    'user_id' => $resident->id,
                    'period' => $validated['period'],
                    'amount' => $validated['amount'],
                    'due_date' => $validated['due_date'],
                    'status' => 'pending',
                ]);
                $createdCount++;
            }
        });

        return back()->with('status', "Created {$createdCount} maintenance bill(s) for {$validated['period']}.");
    }

    public function storeNotice(Request $request, Tenant $tenant): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:150'],
            'body' => ['required', 'string', 'max:2000'],
            'tag' => ['required', 'string', 'max:30'],
        ]);

        Notice::create($validated + ['posted_by' => null]);

        return back()->with('status', 'Notice published for '.$tenant->name.'.');
    }

    public function storeAnnouncement(Request $request, Tenant $tenant): RedirectResponse
    {
        $validated = CommunityAnnouncementData::validate($request);
        if ($request->hasFile('image')) {
            $validated['image_path'] = $request->file('image')->store('community', 'public');
        }
        unset($validated['image']);

        CommunityPost::create([
            'user_id' => null,
            ...$validated,
        ]);

        return back()->with('status', 'Announcement published for '.$tenant->name.'.');
    }

    public function updateAnnouncement(Request $request, Tenant $tenant, int $postId): RedirectResponse
    {
        $post = CommunityPost::query()->findOrFail($postId);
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

        return back()->with('status', $votesReset
            ? 'Announcement updated for '.$tenant->name.'. Poll votes were reset because the options changed.'
            : 'Announcement updated for '.$tenant->name.'.');
    }

    public function updateIssueStatus(Request $request, Tenant $tenant, int $complaint): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', Rule::in(['pending', 'progress', 'resolved'])],
        ]);
        $complaint = Complaint::findOrFail($complaint);
        $complaint->update(['status' => $validated['status']]);

        return back()->with('status', 'Issue marked '.$validated['status'].' for '.$tenant->name.'.');
    }

    public function storeIssueMessage(Request $request, Tenant $tenant, int $complaint): RedirectResponse
    {
        $validated = $request->validate([
            'body' => ['required', 'string', 'max:1000'],
        ]);
        $complaint = Complaint::findOrFail($complaint);

        $complaint->messages()->create([
            'user_id' => null,
            'author_name' => 'Super Admin',
            'body' => $validated['body'],
        ]);

        return back()->with('status', 'Reply added to issue.');
    }
}
