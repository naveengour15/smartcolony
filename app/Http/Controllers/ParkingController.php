<?php

namespace App\Http\Controllers;

use App\Models\ParkingSlot;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ParkingController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'type' => ['nullable', 'in:car,bike,other'],
            'assignment' => ['nullable', 'in:assigned,vacant'],
        ]);
        $searchTerm = trim((string) ($filters['q'] ?? ''));

        $slots = ParkingSlot::with('user')
            ->when($searchTerm !== '', fn ($q) => $q->where(fn ($qq) => $qq
                ->where('slot_no', 'like', "%{$searchTerm}%")
                ->orWhere('house_no', 'like', "%{$searchTerm}%")
                ->orWhere('vehicle_no', 'like', "%{$searchTerm}%")
                ->orWhereHas('user', fn ($user) => $user->where('name', 'like', "%{$searchTerm}%"))))
            ->when($filters['type'] ?? null, fn ($q, $type) => $q->where('type', $type))
            ->when(($filters['assignment'] ?? null) === 'assigned', fn ($q) => $q->whereNotNull('user_id'))
            ->when(($filters['assignment'] ?? null) === 'vacant', fn ($q) => $q->whereNull('user_id'))
            ->orderBy('slot_no')
            ->paginate(20)
            ->withQueryString();

        return view('parking.index', compact('slots', 'filters'));
    }

    public function create()
    {
        abort_unless(Auth::user()->canPermission('Manage residents'), 403);
        $residents = User::where('role', 'resident')->where('status', 'approved')->orderBy('house_no')->get();

        return view('parking.create', compact('residents'));
    }

    public function store(Request $request)
    {
        abort_unless(Auth::user()->canPermission('Manage residents'), 403);

        $validated = $request->validate([
            'slot_no' => ['required', 'string', 'max:20', 'unique:parking_slots,slot_no'],
            'house_no' => ['nullable', 'string', 'max:30'],
            'vehicle_no' => ['nullable', 'string', 'max:30'],
            'type' => ['required', 'in:car,bike,other'],
            'user_id' => ['nullable', 'exists:users,id'],
        ]);

        ParkingSlot::create($validated);

        return redirect()->route('parking.index')->with('toast', 'Parking slot added');
    }
}
