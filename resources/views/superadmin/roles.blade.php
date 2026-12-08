@extends('layouts.superadmin')

@section('title', 'Roles & Permissions')

@section('panel-content')
    @php($routePrefix = request()->routeIs('tenantadmin.*') ? 'tenantadmin' : 'superadmin')
    <div style="margin-bottom:22px;">
        <p class="muted" style="margin:0 0 5px;font-size:12px;">COLONY ACCESS CONTROL</p>
        <h1 style="margin:0;font-size:26px;">Roles & permissions</h1>
        <p class="muted" style="margin:6px 0 0;font-size:13px;">
            Every user always inherits the Resident role permissions. Additional role permissions are layered on top.
        </p>
    </div>

    @if ($errors->any())
        <div class="panel" role="alert" style="margin-bottom:18px;padding:14px;color:#fca5a5;font-size:13px;">
            @foreach ($errors->all() as $error)
                <p style="margin:4px 0;">{{ $error }}</p>
            @endforeach
        </div>
    @endif

    @if ($routePrefix === 'superadmin' && ! $selectedTenant)
        <form method="GET" action="{{ route('superadmin.records', 'roles') }}" class="panel" style="display:flex;align-items:end;gap:12px;flex-wrap:wrap;margin-bottom:18px;padding:16px;">
            <label class="form-field" style="min-width:240px;">
                <span class="field-label">Choose a colony to manage roles</span>
                <select class="field" name="tenant_id" required>
                    <option value="">Select colony</option>
                    @foreach ($tenants as $tenant)
                        <option value="{{ $tenant->id }}">{{ $tenant->name }}</option>
                    @endforeach
                </select>
            </label>
            <button class="button" type="submit">Open colony roles</button>
        </form>
    @endif

    <section id="add-role" class="panel" style="margin-bottom:20px;padding:18px;scroll-margin-top:20px;">
        <h2 style="margin:0 0 4px;font-size:18px;">Create a colony role</h2>
        <p class="muted" style="margin:0 0 14px;font-size:13px;">Permissions add to the baseline Resident access; Resident itself cannot be overwritten.</p>
        <form method="POST" action="{{ route($routePrefix.'.roles.store') }}" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(190px,1fr));gap:13px;">
            @csrf
            @if ($routePrefix === 'superadmin')
                <label class="form-field">
                    <span class="field-label">Colony</span>
                    <select class="field" name="tenant_id" required>
                        <option value="">Select colony</option>
                        @foreach ($tenants as $tenant)
                            <option value="{{ $tenant->id }}" @selected((string) old('tenant_id', $selectedTenant) === (string) $tenant->id)>
                                {{ $tenant->name }}
                            </option>
                        @endforeach
                    </select>
                </label>
            @endif
            <label class="form-field">
                <span class="field-label">Role name</span>
                <input class="field" name="name" value="{{ old('name') }}" maxlength="100" required>
            </label>
            <label class="form-field">
                <span class="field-label">Role color</span>
                <input class="field" name="color" type="color" value="{{ old('color', '#1F4D42') }}" required style="min-height:43px;padding:5px;">
            </label>
            <fieldset style="grid-column:1/-1;border:1px solid #293247;border-radius:10px;padding:13px;">
                <legend class="field-label" style="padding:0 6px;">Permissions</legend>
                <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(190px,1fr));gap:8px;">
                    @foreach ($permissions as $permission)
                        <label style="display:flex;align-items:center;gap:8px;padding:9px;border:1px solid #293247;border-radius:8px;font-size:12px;">
                            <input type="checkbox" name="permissions[]" value="{{ $permission }}" @checked(in_array($permission, old('permissions', []), true))>
                            {{ $permission }}
                        </label>
                    @endforeach
                </div>
            </fieldset>
            <button class="button" type="submit">Create role</button>
        </form>
    </section>

    <section style="margin-bottom:22px;">
        <h2 style="margin:0 0 12px;font-size:20px;">Colony role permissions</h2>
        <form method="GET" action="{{ route($routePrefix.'.records', array_filter([
            'module' => 'roles',
            'tenant_id' => $routePrefix === 'superadmin' ? $selectedTenant : null,
        ])) }}" style="display:flex;align-items:end;gap:10px;flex-wrap:wrap;margin-bottom:12px;">
            @if (filled($roleFilters['resident'] ?? null))
                <input type="hidden" name="resident" value="{{ $roleFilters['resident'] }}">
            @endif
            <label class="form-field" style="width:200px;">
                <span class="field-label">Filter role name</span>
                <input class="field" type="search" name="role_name" value="{{ $roleFilters['role_name'] ?? '' }}" placeholder="Search role">
            </label>
            @if (request()->filled('resident_per_page'))
                <input type="hidden" name="resident_per_page" value="{{ $residentPerPage }}">
            @endif
            @if (request()->filled('resident_page'))
                <input type="hidden" name="resident_page" value="{{ $residents->currentPage() }}">
            @endif
            <label class="form-field" style="width:150px;">
                <span class="field-label">Roles per page</span>
                <select class="field" name="role_per_page">
                    @foreach ([10, 20, 50, 100, 200, 500, 1000] as $pageSize)
                        <option value="{{ $pageSize }}" @selected($rolePerPage === $pageSize)>{{ $pageSize }}</option>
                    @endforeach
                </select>
            </label>
            <button class="button" type="submit">Apply</button>
        </form>
        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,420px),1fr));gap:12px;">
            @forelse ($roleRecords as $role)
                <div class="panel" style="padding:16px;">
                    <div style="display:flex;align-items:center;justify-content:space-between;gap:12px;margin-bottom:12px;">
                        <div style="display:flex;align-items:center;gap:9px;">
                            <span style="width:11px;height:11px;border-radius:50%;background:{{ $role->color }};"></span>
                            <strong>{{ $role->name }}</strong>
                        </div>
                        <span class="muted" style="font-size:11px;">{{ $role->tenant?->name }}</span>
                    </div>
                    @if (mb_strtolower($role->name) === 'resident')
                        <p class="muted" style="margin:0 0 10px;font-size:12px;">Base Resident permissions are inherited by every user in this colony.</p>
                    @endif
                    <form method="POST" action="{{ route($routePrefix.'.roles.update', array_filter([
                        'role' => $role->id,
                        'tenant_id' => $routePrefix === 'superadmin' ? $role->tenant_id : null,
                    ])) }}">
                        @csrf
                        @method('PATCH')
                        @if ($routePrefix === 'superadmin')
                            <input type="hidden" name="tenant_id" value="{{ $role->tenant_id }}">
                        @endif
                        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(175px,1fr));gap:7px;">
                            @foreach ($permissions as $permission)
                                <label style="display:flex;align-items:center;gap:7px;padding:8px;border:1px solid #293247;border-radius:8px;font-size:11px;">
                                    <input type="checkbox" name="permissions[]" value="{{ $permission }}"
                                        @checked(in_array($permission, old('permissions', $role->permissions ?? []), true))>
                                    {{ $permission }}
                                </label>
                            @endforeach
                        </div>
                        <button class="button" type="submit" style="margin-top:12px;">Save permissions</button>
                    </form>
                </div>
            @empty
                <p class="muted">No roles found for this colony.</p>
            @endforelse
        </div>
        <div style="display:flex;align-items:center;justify-content:space-between;gap:14px;flex-wrap:wrap;margin-top:12px;">
            <span class="muted" style="font-size:12px;">
                Showing {{ number_format($roleRecords->firstItem()) }} to {{ number_format($roleRecords->lastItem()) }}
                of {{ number_format($roleRecords->total()) }} roles
            </span>
            @if ($roleRecords->hasPages())
                <nav aria-label="Role pagination" style="display:flex;align-items:center;gap:8px;">
                    @if ($roleRecords->onFirstPage())
                        <span aria-disabled="true" style="padding:8px 11px;border:1px solid #293247;border-radius:8px;color:#657087;font-size:12px;">Previous</span>
                    @else
                        <a rel="prev" href="{{ $roleRecords->previousPageUrl() }}" style="padding:8px 11px;border:1px solid #364158;border-radius:8px;color:#e5e7eb;font-size:12px;">Previous</a>
                    @endif
                    <span aria-current="page" style="color:#bdc7d9;font-size:12px;">Page {{ $roleRecords->currentPage() }} of {{ $roleRecords->lastPage() }}</span>
                    @if ($roleRecords->hasMorePages())
                        <a rel="next" href="{{ $roleRecords->nextPageUrl() }}" style="padding:8px 11px;border:1px solid #364158;border-radius:8px;color:#e5e7eb;font-size:12px;">Next</a>
                    @else
                        <span aria-disabled="true" style="padding:8px 11px;border:1px solid #293247;border-radius:8px;color:#657087;font-size:12px;">Next</span>
                    @endif
                </nav>
            @endif
        </div>
    </section>

    @if ($selectedTenant)
        <section>
            <div style="margin-bottom:12px;">
                <h2 style="margin:0;font-size:20px;">Assign role to residents</h2>
                <p class="muted" style="margin:5px 0 0;font-size:13px;">
                    {{ $tenants->firstWhere('id', $selectedTenant)?->name }} · every selected resident keeps the base Resident permissions.
                </p>
            </div>
            <form method="GET" action="{{ route($routePrefix.'.records', array_filter([
                'module' => 'roles',
                'tenant_id' => $routePrefix === 'superadmin' ? $selectedTenant : null,
            ])) }}" style="display:flex;align-items:end;gap:10px;flex-wrap:wrap;margin-bottom:12px;">
                @if (request()->filled('role_per_page'))
                    <input type="hidden" name="role_per_page" value="{{ $rolePerPage }}">
                @endif
                @if (request()->filled('role_page'))
                    <input type="hidden" name="role_page" value="{{ $roleRecords->currentPage() }}">
                @endif
                @if (filled($roleFilters['role_name'] ?? null))
                    <input type="hidden" name="role_name" value="{{ $roleFilters['role_name'] }}">
                @endif
                <label class="form-field" style="width:220px;">
                    <span class="field-label">Filter resident name / mobile / house</span>
                    <input class="field" type="search" name="resident" value="{{ $roleFilters['resident'] ?? '' }}" placeholder="Search residents">
                </label>
                <label class="form-field" style="width:150px;">
                    <span class="field-label">Residents per page</span>
                    <select class="field" name="resident_per_page">
                        @foreach ([10, 20, 50, 100, 200, 500, 1000] as $pageSize)
                            <option value="{{ $pageSize }}" @selected($residentPerPage === $pageSize)>{{ $pageSize }}</option>
                        @endforeach
                    </select>
                </label>
                <button class="button" type="submit">Apply</button>
            </form>
            <form class="panel" method="POST" action="{{ route($routePrefix.'.roles.assign') }}" style="padding:16px;">
                @csrf
                @if ($routePrefix === 'superadmin')
                    <input type="hidden" name="tenant_id" value="{{ $selectedTenant }}">
                @endif
                <label class="form-field" style="display:block;max-width:440px;margin-bottom:14px;">
                    <span class="field-label">Additional role</span>
                    <select class="field" name="role_id" required>
                        <option value="">Resident permissions only (remove additional role)</option>
                        @foreach ($roles->reject(fn ($role) => mb_strtolower($role->name) === 'resident') as $role)
                            @if ($role->tenant_id === $selectedTenant)
                                <option value="{{ $role->id }}">{{ $role->name }}</option>
                            @endif
                        @endforeach
                    </select>
                </label>
                <div class="panel table-wrap">
                    <table style="min-width:600px;">
                        <thead><tr><th>Select</th><th>Resident</th><th>Mobile</th><th>House</th><th>Assigned role</th></tr></thead>
                        <tbody>
                            @forelse ($residents as $resident)
                                <tr>
                                    <td><input type="checkbox" name="user_ids[]" value="{{ $resident->id }}" aria-label="Select {{ $resident->name }}"></td>
                                    <td>{{ $resident->name }}</td>
                                    <td>{{ $resident->mobile }}</td>
                                    <td>{{ $resident->house_no ?: '—' }}</td>
                                    <td>{{ $assignedRoles->get($resident->role_id)?->name ?? 'Resident' }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="muted">No residents in this colony.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <div style="display:flex;align-items:center;justify-content:space-between;gap:14px;flex-wrap:wrap;margin-top:14px;">
                    <span class="muted" style="font-size:12px;">Select one or more residents before saving.</span>
                    <button class="button" type="submit">Apply role to selected residents</button>
                </div>
                <div style="display:flex;align-items:center;justify-content:space-between;gap:14px;flex-wrap:wrap;margin-top:12px;">
                    <span class="muted" style="font-size:12px;">
                        Showing {{ number_format($residents->firstItem()) }} to {{ number_format($residents->lastItem()) }}
                        of {{ number_format($residents->total()) }} residents
                    </span>
                    @if ($residents->hasPages())
                        <nav aria-label="Resident pagination" style="display:flex;align-items:center;gap:8px;">
                            @if ($residents->onFirstPage())
                                <span aria-disabled="true" style="padding:8px 11px;border:1px solid #293247;border-radius:8px;color:#657087;font-size:12px;">Previous</span>
                            @else
                                <a rel="prev" href="{{ $residents->previousPageUrl() }}" style="padding:8px 11px;border:1px solid #364158;border-radius:8px;color:#e5e7eb;font-size:12px;">Previous</a>
                            @endif
                            <span aria-current="page" style="color:#bdc7d9;font-size:12px;">Page {{ $residents->currentPage() }} of {{ $residents->lastPage() }}</span>
                            @if ($residents->hasMorePages())
                                <a rel="next" href="{{ $residents->nextPageUrl() }}" style="padding:8px 11px;border:1px solid #364158;border-radius:8px;color:#e5e7eb;font-size:12px;">Next</a>
                            @else
                                <span aria-disabled="true" style="padding:8px 11px;border:1px solid #293247;border-radius:8px;color:#657087;font-size:12px;">Next</span>
                            @endif
                        </nav>
                    @endif
                </div>
            </form>
        </section>
    @else
        <p class="muted">Select one colony above to manage resident role assignments.</p>
    @endif
@endsection