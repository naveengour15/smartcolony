@extends('layouts.superadmin')

@section('title', 'Module Management')

@section('panel-content')
    <div style="margin-bottom:20px;">
        <p class="muted" style="margin:0 0 5px;font-size:12px;">COLONY CONFIGURATION</p>
        <h1 style="margin:0;font-size:26px;">Module Management</h1>
        <p class="muted" style="margin:6px 0 0;font-size:13px;">Add supported modules to a colony and enable or disable them for Colony Admin.</p>
    </div>

    @if ($errors->any())
        <div class="panel" role="alert" style="margin-bottom:18px;padding:14px;color:#fca5a5;font-size:13px;">
            @foreach ($errors->all() as $error)
                <p style="margin:4px 0;">{{ $error }}</p>
            @endforeach
        </div>
    @endif

    <form method="GET" action="{{ route('superadmin.modules.index') }}" class="panel"
        style="display:flex;align-items:end;gap:12px;flex-wrap:wrap;padding:18px;margin-bottom:18px;">
        <label class="form-field" style="min-width:240px;flex:1;">
            <span class="field-label">Select colony</span>
            <select class="field" name="tenant_id" required>
                <option value="">Choose a colony</option>
                @foreach ($tenants as $tenant)
                    <option value="{{ $tenant->id }}" @selected($selectedTenant === (int) $tenant->id)>{{ $tenant->name }}</option>
                @endforeach
            </select>
        </label>
        <button class="button" type="submit">Load modules</button>
    </form>

    @if ($selectedTenant)
        @if ($availableModules)
            <form method="POST" action="{{ route('superadmin.modules.store') }}" class="panel"
                style="display:flex;align-items:end;gap:12px;flex-wrap:wrap;padding:18px;margin-bottom:18px;">
                @csrf
                <input type="hidden" name="tenant_id" value="{{ $selectedTenant }}">
                <label class="form-field" style="min-width:240px;flex:1;">
                    <span class="field-label">Add module</span>
                    <select class="field" name="name" required>
                        <option value="">Select a supported module</option>
                        @foreach ($availableModules as $key => $module)
                            <option value="{{ $key }}" @selected(old('name') === $key)>{{ $module['label'] }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="form-field" style="min-width:160px;">
                    <span class="field-label">Status</span>
                    <select class="field" name="status" required>
                        <option value="active" @selected(old('status', 'active') === 'active')>Active</option>
                        <option value="inactive" @selected(old('status') === 'inactive')>Inactive</option>
                    </select>
                </label>
                <button class="button" type="submit">Add module</button>
            </form>
        @endif

        <div class="panel table-wrap">
            @if ($entries->isEmpty())
                <p class="muted" style="padding:20px;">No modules are configured for this colony.</p>
            @else
                <table>
                    <thead>
                        <tr><th>Module</th><th>Status</th><th>Action</th></tr>
                    </thead>
                    <tbody>
                        @foreach ($entries as $name => $entry)
                            <tr>
                                <td>{{ $modules[$name]['label'] ?? $name }}</td>
                                <td>{{ str($entry->status)->title() }}</td>
                                <td>
                                    <form method="POST" action="{{ route('superadmin.modules.update', $entry->id) }}"
                                        style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
                                        @csrf
                                        @method('PUT')
                                        <input type="hidden" name="tenant_id" value="{{ $selectedTenant }}">
                                        <select class="field" name="status" aria-label="Status for {{ $modules[$name]['label'] ?? $name }}"
                                            style="width:auto;min-width:130px;">
                                            <option value="active" @selected($entry->status === 'active')>Active</option>
                                            <option value="inactive" @selected($entry->status === 'inactive')>Inactive</option>
                                        </select>
                                        <button class="button" type="submit">Save</button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        </div>
    @endif
@endsection
