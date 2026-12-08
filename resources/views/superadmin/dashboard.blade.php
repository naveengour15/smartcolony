@extends('layouts.superadmin')

@section('title', 'Super-admin dashboard')

@section('panel-content')
    @if ($errors->any())
        <div role="alert" class="panel" style="margin-bottom:18px;padding:14px;color:#fca5a5;font-size:13px;">
            @foreach ($errors->all() as $error)
                <p style="margin:4px 0;">{{ $error }}</p>
            @endforeach
        </div>
    @endif

    <div style="display:flex;align-items:flex-start;justify-content:space-between;gap:18px;flex-wrap:wrap;margin-bottom:22px;">
        <div>
            <p class="muted" style="margin:0 0 5px;font-size:12px;">PLATFORM OVERVIEW</p>
            <h1 style="margin:0;font-size:28px;">Dashboard</h1>
            <p class="muted" style="margin:7px 0 0;font-size:13px;">
                @if ($selectedTenant)
                    Managing {{ $tenants->firstWhere('id', $selectedTenant)?->name }} data.
                @else
                    Managing data across all colonies.
                @endif
            </p>
        </div>
        <div style="display:flex;gap:9px;flex-wrap:wrap;">
            <a class="button" href="{{ route('superadmin.modules.index', array_filter(['tenant_id' => $selectedTenant])) }}">
                <span class="material-symbols-outlined" aria-hidden="true" style="margin-right:6px;font-size:18px;vertical-align:middle;">extension</span>
                Manage modules
            </a>
            @if ($selectedTenant)
                <a class="button" href="{{ route('superadmin.colonies.operations', $tenants->firstWhere('id', $selectedTenant)) }}">
                    <span class="material-symbols-outlined" aria-hidden="true" style="margin-right:6px;font-size:18px;vertical-align:middle;">domain</span>
                    Colony operations
                </a>
            @endif
            <a class="button" href="{{ route('superadmin.dashboard', array_filter(['tenant_id' => $selectedTenant])) }}#add-colony">
                <span class="material-symbols-outlined" aria-hidden="true" style="margin-right:6px;font-size:18px;vertical-align:middle;">add_business</span>
                Add colony
            </a>
        </div>
    </div>

    <section class="dashboard-stats">
        <div class="panel dashboard-stat">
            <span class="dashboard-icon"><span class="material-symbols-outlined" aria-hidden="true">domain</span></span>
            <div>
                <div class="muted" style="font-size:13px;">Colonies</div>
                <div style="margin-top:5px;font-size:30px;font-weight:800;">{{ $tenants->count() }}</div>
            </div>
        </div>
        <div class="panel dashboard-stat">
            <span class="dashboard-icon"><span class="material-symbols-outlined" aria-hidden="true">widgets</span></span>
            <div>
                <div class="muted" style="font-size:13px;">Modules</div>
                <div style="margin-top:5px;font-size:30px;font-weight:800;">{{ count($modules) }}</div>
            </div>
        </div>
        <div class="panel dashboard-stat">
            <span class="dashboard-icon"><span class="material-symbols-outlined" aria-hidden="true">database</span></span>
            <div>
                <div class="muted" style="font-size:13px;">{{ $selectedTenant ? 'Colony records' : 'Records across all colonies' }}</div>
                <div style="margin-top:5px;font-size:30px;font-weight:800;color:#f4bf32;">{{ number_format($totalRecords) }}</div>
            </div>
        </div>
    </section>

    <section style="margin-top:28px;">
        <div style="margin-bottom:14px;">
            <h2 style="margin:0;font-size:20px;">All modules</h2>
            <p class="muted" style="margin:5px 0 0;font-size:13px;">Choose a module to view and update records for the selected colony.</p>
        </div>
        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:12px;">
            @php($moduleIcons = [
                'users' => 'groups',
                'maintenance-bills' => 'receipt_long',
                'complaints' => 'report_problem',
                'visitors' => 'badge',
                'notices' => 'campaign',
                'events' => 'event',
                'event-organisers' => 'event_available',
                'event-rsvps' => 'how_to_reg',
                'event-payments' => 'payments',
                'parking-slots' => 'local_parking',
                'service-providers' => 'handyman',
                'community-posts' => 'forum',
                'healthcare-contacts' => 'medical_services',
                'job-posts' => 'work',
                'roles' => 'admin_panel_settings',
            ])
            @foreach ($modules as $key => $module)
                @if ($module['model'] ?? null)
                    <a href="{{ route('superadmin.records', array_filter(['module' => $key, 'tenant_id' => $selectedTenant])) }}"
                       class="panel dashboard-module">
                        <span style="display:flex;align-items:center;gap:11px;font-weight:700;">
                            <span class="dashboard-icon" style="width:36px;height:36px;flex-basis:36px;border-radius:10px;">
                                <span class="material-symbols-outlined" aria-hidden="true">{{ $moduleIcons[$key] ?? 'folder' }}</span>
                            </span>
                            {{ $module['label'] }}
                        </span>
                        <span style="color:#f4bf32;font-size:13px;font-weight:800;">{{ number_format($counts[$key]) }}</span>
                    </a>
                @endif
            @endforeach
        </div>
    </section>

    <section id="tenants" style="margin-top:30px;scroll-margin-top:20px;">
        <div style="margin-bottom:14px;">
            <h2 style="margin:0;font-size:20px;">Colony tenants</h2>
            <p class="muted" style="margin:5px 0 0;font-size:13px;">Manage colony access and choose which tenant's data to review.</p>
        </div>
        <form method="GET" action="{{ route('superadmin.dashboard') }}#tenants"
            style="display:flex;align-items:end;gap:10px;flex-wrap:wrap;margin-bottom:12px;">
            @if ($selectedTenant)
                <input type="hidden" name="tenant_id" value="{{ $selectedTenant }}">
            @endif
            <label class="form-field" style="width:220px;">
                <span class="field-label">Search colony</span>
                <input class="field" type="search" name="tenant_q" value="{{ $tenantFilters['q'] }}" placeholder="Name, domain or admin email">
            </label>
            <label class="form-field" style="width:150px;">
                <span class="field-label">Login status</span>
                <select class="field" name="tenant_status">
                    <option value="">All colonies</option>
                    <option value="active" @selected($tenantFilters['status'] === 'active')>Active</option>
                    <option value="inactive" @selected($tenantFilters['status'] === 'inactive')>Inactive</option>
                </select>
            </label>
            <label class="form-field" style="width:150px;">
                <span class="field-label">Entries per page</span>
                <select class="field" name="tenant_per_page">
                    @foreach ([10, 20, 50, 100, 200, 500, 1000] as $pageSize)
                        <option value="{{ $pageSize }}" @selected($tenantPerPage === $pageSize)>{{ $pageSize }}</option>
                    @endforeach
                </select>
            </label>
            <button class="button" type="submit">Apply</button>
        </form>
        <div class="panel table-wrap">
            <table style="min-width:700px;">
                <thead><tr><th>Colony</th><th>Tenant ID</th><th>Domain</th><th>Admin email</th><th>Login access</th><th>Action</th></tr></thead>
                <tbody>
                    @forelse ($tenantRecords as $tenant)
                        <tr>
                            <td>{{ $tenant->name }}</td>
                            <td>{{ $tenant->id }}</td>
                            <td>{{ $tenant->domain ?: 'Default host' }}</td>
                            <td>{{ $tenant->email ?: 'Not configured' }}</td>
                            <td>
                                <span style="display:inline-flex;align-items:center;gap:6px;color:{{ $tenant->is_active ? '#86efac' : '#fca5a5' }};">
                                    <span aria-hidden="true" style="width:8px;height:8px;border-radius:50%;background:currentColor;"></span>
                                    {{ $tenant->is_active ? 'Active' : 'Inactive' }}
                                </span>
                            </td>
                            <td>
                                <a class="button" href="{{ route('superadmin.colonies.operations', $tenant) }}" style="margin:0 6px 6px 0;">Operations</a>
                                <form method="POST" action="{{ route('superadmin.tenants.toggle-status', $tenant) }}">
                                    @csrf
                                    @method('PATCH')
                                    <button class="button" type="submit" style="background:{{ $tenant->is_active ? '#374151' : '#f4bf32' }};color:{{ $tenant->is_active ? '#fca5a5' : '#111827' }};">
                                        {{ $tenant->is_active ? 'Deactivate login' : 'Activate login' }}
                                    </button>
                                </form>
                                <details style="margin-top:8px;">
                                    <summary class="muted" style="cursor:pointer;font-size:12px;">Edit colony / admin</summary>
                                    <form method="POST" action="{{ route('superadmin.tenants.update', $tenant) }}" enctype="multipart/form-data"
                                        style="position:relative;z-index:2;min-width:280px;max-height:60vh;overflow:auto;margin-top:8px;padding:12px;border:1px solid #293247;border-radius:10px;background:#111827;">
                                        @csrf
                                        @method('PATCH')
                                        @foreach (['name' => 'Colony name', 'domain' => 'Domain', 'email' => 'Admin email', 'state' => 'State', 'city' => 'City', 'pincode' => 'Pincode'] as $field => $label)
                                            <label class="form-field" style="display:block;margin-bottom:9px;">
                                                <span class="field-label">{{ $label }}</span>
                                                <input class="field" name="{{ $field }}" value="{{ $tenant->$field }}" maxlength="{{ $field === 'domain' ? 253 : 191 }}">
                                            </label>
                                        @endforeach
                                        <label class="form-field" style="display:block;margin-bottom:9px;">
                                            <span class="field-label">Address</span>
                                            <textarea class="field" name="address" maxlength="2000">{{ $tenant->address }}</textarea>
                                        </label>
                                        <label class="form-field" style="display:block;margin-bottom:9px;">
                                            <span class="field-label">New password (leave empty to keep current)</span>
                                            <input class="field" name="password" type="password" autocomplete="new-password" minlength="12">
                                        </label>
                                        <label class="form-field" style="display:block;margin-bottom:9px;">
                                            <span class="field-label">Confirm new password</span>
                                            <input class="field" name="password_confirmation" type="password" autocomplete="new-password">
                                        </label>
                                        <label class="form-field" style="display:block;margin-bottom:12px;">
                                            <span class="field-label">Colony image</span>
                                            <input class="field" name="colony_image" type="file" accept=".jpg,.jpeg,.png,.webp">
                                        </label>
                                        <button class="button" type="submit">Save colony details</button>
                                    </form>
                                </details>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="muted">No tenant colonies found.</td></tr>
                    @endforelse
                </tbody>
            </table>
            <div style="display:flex;align-items:center;justify-content:space-between;gap:14px;flex-wrap:wrap;padding:14px;">
                <span class="muted" style="font-size:12px;">
                    Showing {{ number_format($tenantRecords->firstItem()) }} to {{ number_format($tenantRecords->lastItem()) }}
                    of {{ number_format($tenantRecords->total()) }} colonies
                </span>
                @if ($tenantRecords->hasPages())
                    <nav aria-label="Colony pagination" style="display:flex;align-items:center;gap:8px;">
                        @if ($tenantRecords->onFirstPage())
                            <span aria-disabled="true" style="padding:8px 11px;border:1px solid #293247;border-radius:8px;color:#657087;font-size:12px;">Previous</span>
                        @else
                            <a rel="prev" href="{{ $tenantRecords->previousPageUrl() }}#tenants" style="padding:8px 11px;border:1px solid #364158;border-radius:8px;color:#e5e7eb;font-size:12px;">Previous</a>
                        @endif
                        <span aria-current="page" style="color:#bdc7d9;font-size:12px;">Page {{ $tenantRecords->currentPage() }} of {{ $tenantRecords->lastPage() }}</span>
                        @if ($tenantRecords->hasMorePages())
                            <a rel="next" href="{{ $tenantRecords->nextPageUrl() }}#tenants" style="padding:8px 11px;border:1px solid #364158;border-radius:8px;color:#e5e7eb;font-size:12px;">Next</a>
                        @else
                            <span aria-disabled="true" style="padding:8px 11px;border:1px solid #293247;border-radius:8px;color:#657087;font-size:12px;">Next</span>
                        @endif
                    </nav>
                @endif
            </div>
        </div>
    </section>

    <section id="add-colony" class="panel" style="margin-top:20px;padding:20px;scroll-margin-top:20px;">
        <h2 style="margin:0 0 5px;font-size:18px;">Add a colony</h2>
        <p class="muted" style="margin:0 0 15px;font-size:13px;">Use a unique hostname. Login access starts active and can be changed above.</p>
        <form method="POST" action="{{ route('superadmin.tenants.store') }}" enctype="multipart/form-data" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(190px,1fr));align-items:end;gap:12px;">
            @csrf
            <label class="form-field">
                <span class="field-label">Colony name</span>
                <input class="field" name="name" value="{{ old('name') }}" maxlength="150" required>
            </label>
            <label class="form-field">
                <span class="field-label">Tenant slug</span>
                <input class="field" name="slug" value="{{ old('slug') }}" maxlength="191" pattern="[A-Za-z0-9_-]+" required>
            </label>
            <label class="form-field">
                <span class="field-label">Domain (optional)</span>
                <input class="field" name="domain" type="text" value="{{ old('domain') }}" placeholder="colony.example.com" maxlength="253">
            </label>
            <label class="form-field">
                <span class="field-label">Colony admin email</span>
                <input class="field" name="email" type="email" value="{{ old('email') }}" maxlength="191" required>
            </label>
            <label class="form-field">
                <span class="field-label">Colony admin password (12+ characters)</span>
                <input class="field" name="password" type="password" minlength="12" autocomplete="new-password" required>
            </label>
            <label class="form-field">
                <span class="field-label">Confirm password</span>
                <input class="field" name="password_confirmation" type="password" minlength="12" autocomplete="new-password" required>
            </label>
            <label class="form-field">
                <span class="field-label">State</span>
                <input class="field" name="state" value="{{ old('state') }}" maxlength="100">
            </label>
            <label class="form-field">
                <span class="field-label">City</span>
                <input class="field" name="city" value="{{ old('city') }}" maxlength="100">
            </label>
            <label class="form-field">
                <span class="field-label">Pincode</span>
                <input class="field" name="pincode" value="{{ old('pincode') }}" maxlength="20">
            </label>
            <label class="form-field" style="grid-column:1/-1;">
                <span class="field-label">Address</span>
                <textarea class="field" name="address" maxlength="2000">{{ old('address') }}</textarea>
            </label>
            <label class="form-field">
                <span class="field-label">Colony image</span>
                <input class="field" name="colony_image" type="file" accept=".jpg,.jpeg,.png,.webp">
            </label>
            <button class="button" type="submit">Create colony</button>
        </form>
    </section>
@endsection
