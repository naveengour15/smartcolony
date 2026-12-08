<?php

namespace App\Http\Controllers;

use App\Models\ServiceProvider;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ServiceController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'category' => ['nullable', 'string', 'max:50'],
            'verified' => ['nullable', 'in:0,1'],
        ]);
        $searchTerm = trim((string) ($filters['q'] ?? ''));

        $providers = ServiceProvider::when($searchTerm !== '', fn ($q) => $q->where(fn ($qq) => $qq
            ->where('name', 'like', "%{$searchTerm}%")
            ->orWhere('phone', 'like', "%{$searchTerm}%")
            ->orWhere('category', 'like', "%{$searchTerm}%")))
            ->when($filters['category'] ?? null, fn ($q, $category) => $q->where('category', $category))
            ->when(isset($filters['verified']) && $filters['verified'] !== '', fn ($q) => $q->where('verified', (bool) $filters['verified']))
            ->orderByDesc('rating')
            ->paginate(20)
            ->withQueryString();

        $categories = ServiceProvider::query()->distinct()->orderBy('category')->pluck('category');

        return view('services.index', compact('providers', 'filters', 'categories'));
    }

    public function create()
    {
        return view('services.create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'category' => ['required', 'string', 'max:50'],
            'phone' => ['required', 'string', 'max:20'],
        ]);
        $validated['added_by'] = Auth::id();
        $validated['verified'] = Auth::user()->canPermission('Manage residents');

        ServiceProvider::create($validated);

        return redirect()->route('services.index')->with('toast', 'Service provider added');
    }
}
