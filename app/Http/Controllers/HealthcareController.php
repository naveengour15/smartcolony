<?php

namespace App\Http\Controllers;

use App\Models\HealthcareContact;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class HealthcareController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'category' => ['nullable', 'string', 'max:50'],
        ]);
        $searchTerm = trim((string) ($filters['q'] ?? ''));

        $query = HealthcareContact::query()
            ->when($searchTerm !== '', fn ($q) => $q->where(fn ($qq) => $qq
                ->where('name', 'like', "%{$searchTerm}%")
                ->orWhere('phone', 'like', "%{$searchTerm}%")
                ->orWhere('address', 'like', "%{$searchTerm}%")
                ->orWhere('category', 'like', "%{$searchTerm}%")))
            ->when($filters['category'] ?? null, fn ($q, $category) => $q->where('category', $category));
        $contacts = $query->orderBy('category')->orderBy('name')->get()->groupBy('category');
        $categories = HealthcareContact::query()->distinct()->orderBy('category')->pluck('category');

        return view('healthcare.index', compact('contacts', 'filters', 'categories'));
    }

    public function store(Request $request)
    {
        abort_unless(Auth::user()->canPermission('Manage residents'), 403);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'category' => ['required', 'string', 'max:50'],
            'phone' => ['required', 'string', 'max:20'],
            'address' => ['nullable', 'string', 'max:255'],
        ]);

        HealthcareContact::create($validated);

        return redirect()->route('healthcare.index')->with('toast', 'Contact added');
    }
}
