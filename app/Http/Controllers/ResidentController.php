<?php

namespace App\Http\Controllers;

use App\Models\Concerns\TenantContext;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class ResidentController extends Controller
{
    public function index(Request $request)
    {
        abort_unless(auth()->user()->canPermission('View residents'), 403);

        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', 'in:pending,approved,rejected'],
            'block' => ['nullable', 'string', 'max:30'],
        ]);
        $searchTerm = trim((string) ($filters['q'] ?? ''));

        $residents = User::where('role', 'resident')
            ->when($searchTerm !== '', fn ($q) => $q->where(function ($qq) use ($searchTerm) {
                $qq->where('name', 'like', "%{$searchTerm}%")
                    ->orWhere('house_no', 'like', "%{$searchTerm}%")
                    ->orWhere('mobile', 'like', "%{$searchTerm}%")
                    ->orWhere('block', 'like', "%{$searchTerm}%");
            }))
            ->when($filters['status'] ?? null, fn ($q, $status) => $q->where('status', $status))
            ->when($filters['block'] ?? null, fn ($q, $block) => $q->where('block', 'like', "%{$block}%"))
            ->orderBy('house_no')
            ->paginate(15)
            ->withQueryString();

        $pendingCount = User::where('role', 'resident')->where('status', 'pending')->count();
        $approvedCount = User::where('role', 'resident')->where('status', 'approved')->count();

        return view('residents.index', compact('residents', 'pendingCount', 'approvedCount', 'filters'));
    }

    public function create()
    {
        $this->authorizeAdmin();

        return view('residents.create');
    }

    public function store(Request $request)
    {
        $this->authorizeAdmin();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'mobile' => ['required', 'digits_between:10,15', Rule::unique('users', 'mobile')->where('tenant_id', TenantContext::id())],
            'email' => ['nullable', 'email', Rule::unique('users', 'email')->where('tenant_id', TenantContext::id())],
            'house_no' => ['required', 'string', 'max:30'],
            'block' => ['nullable', 'string', 'max:30'],
            'members_count' => ['nullable', 'integer', 'min:1'],
            'address' => ['nullable', 'string', 'max:255'],
        ]);

        $validated['password'] = Hash::make('welcome123');
        $validated['role'] = 'resident';
        $validated['status'] = 'approved';
        $validated['member_since'] = now();

        $resident = User::create($validated);
        $resident->update(['card_no' => 'AE-'.str_pad($resident->id, 4, '0', STR_PAD_LEFT).'-'.now()->format('y')]);

        return redirect()->route('residents.index')->with('toast', 'Resident added — default password: welcome123');
    }

    public function approve(User $resident)
    {
        $this->authorizeAdmin();
        $resident->update([
            'status' => 'approved',
            'card_no' => $resident->card_no ?? 'AE-'.str_pad($resident->id, 4, '0', STR_PAD_LEFT).'-'.now()->format('y'),
            'member_since' => $resident->member_since ?? now(),
        ]);

        return back()->with('toast', $resident->name.' approved as resident');
    }

    public function reject(User $resident)
    {
        $this->authorizeAdmin();
        $resident->update(['status' => 'rejected']);

        return back()->with('toast', $resident->name.' registration rejected');
    }

    protected function authorizeAdmin(): void
    {
        abort_unless(auth()->user()->canPermission('Manage residents'), 403);
    }
}
