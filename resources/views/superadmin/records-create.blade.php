@extends('layouts.superadmin')

@section('title', 'Add '.$module['label'])

@section('panel-content')
    @php($routePrefix = request()->routeIs('tenantadmin.*') ? 'tenantadmin' : 'superadmin')
    <div style="margin-bottom:20px;">
        <a class="muted" href="{{ route($routePrefix.'.records', array_filter(['module' => $moduleKey, 'tenant_id' => $routePrefix === 'superadmin' ? $selectedTenant : null])) }}">← Back to {{ $module['label'] }}</a>
        <h1 style="margin:16px 0 0;font-size:26px;">Add {{ $module['label'] }}</h1>
        <p class="muted" style="margin:6px 0 0;font-size:13px;">New records are saved only to the selected colony.</p>
    </div>

    @if ($errors->any())
        <div class="panel" role="alert" style="margin-bottom:18px;padding:14px;color:#fca5a5;font-size:13px;">
            @foreach ($errors->all() as $error)
                <p style="margin:4px 0;">{{ $error }}</p>
            @endforeach
        </div>
    @endif

    @if (! $selectedTenant)
        <form method="GET" action="{{ route('superadmin.records.create', $moduleKey) }}" class="panel" style="display:flex;align-items:end;gap:12px;flex-wrap:wrap;padding:18px;">
            <label class="form-field" style="min-width:240px;flex:1;">
                <span class="field-label">Choose colony</span>
                <select class="field" name="tenant_id" required>
                    <option value="">Select colony</option>
                    @foreach ($tenants as $tenant)
                        <option value="{{ $tenant->id }}" @selected((string) old('tenant_id') === (string) $tenant->id)>{{ $tenant->name }}</option>
                    @endforeach
                </select>
            </label>
            <button class="button" type="submit">Continue</button>
        </form>
    @else
        <form class="panel" method="POST" @if ($moduleKey === 'complaints') enctype="multipart/form-data" @endif
            action="{{ route($routePrefix.'.records.store', array_filter(['module' => $moduleKey])) }}"
            style="padding:22px;">
            @csrf
            @if ($routePrefix === 'superadmin')
                <input type="hidden" name="tenant_id" value="{{ $selectedTenant }}">
                <p class="muted" style="margin:0 0 18px;font-size:13px;">{{ $tenants->firstWhere('id', $selectedTenant)?->name }}</p>
            @endif
            <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,300px),1fr));gap:16px;">
                @if ($moduleKey === 'users')
                    <label class="form-field">
                        <span class="field-label">Initial password <span style="color:#fca5a5;">*</span></span>
                        <input class="field" name="password" type="password" minlength="8" autocomplete="new-password" required>
                    </label>
                @endif
                @foreach ($fields as $field)
                    <label class="form-field" @if (in_array($field['type'], ['textarea', 'json'], true)) style="grid-column:1/-1;" @endif>
                        <span class="field-label">{{ $moduleKey === 'complaints' && $field['name'] === 'user_id' ? 'Resident name' : $field['label'] }} @if (! $field['nullable'])<span style="color:#fca5a5;">*</span>@endif</span>
                        @if ($moduleKey === 'complaints' && $field['name'] === 'user_id')
                            <select class="field" name="user_id" required>
                                <option value="">Select resident</option>
                                @foreach ($complaintResidents as $resident)
                                    <option value="{{ $resident->id }}" @selected((string) old('user_id', $field['value']) === (string) $resident->id)>
                                        {{ $resident->name }}
                                    </option>
                                @endforeach
                            </select>
                        @elseif ($field['type'] === 'enum')
                            <select class="field" name="{{ $field['name'] }}" @required(! $field['nullable'])>
                                @if ($field['nullable'])
                                    <option value="">— None —</option>
                                @endif
                                @foreach ($field['options'] as $option)
                                    <option value="{{ $option }}" @selected((string) old($field['name'], $field['value']) === (string) $option)>
                                        {{ str($option)->replace('_', ' ')->title() }}
                                    </option>
                                @endforeach
                            </select>
                        @elseif ($field['type'] === 'boolean')
                            <span style="display:flex;align-items:center;gap:9px;min-height:42px;">
                                <input type="hidden" name="{{ $field['name'] }}" value="0">
                                <input type="checkbox" name="{{ $field['name'] }}" value="1"
                                    @checked((bool) old($field['name'], $field['value']))>
                                <span class="muted" style="font-size:13px;">Enabled</span>
                            </span>
                        @elseif (in_array($field['type'], ['textarea', 'json'], true))
                            <textarea class="field" name="{{ $field['name'] }}" @required(! $field['nullable'])>{{ old($field['name'], $field['value']) }}</textarea>
                        @else
                            <input class="field" name="{{ $field['name'] }}" type="{{ $field['type'] }}"
                                value="{{ old($field['name'], $field['value']) }}"
                                @if ($field['type'] === 'number') step="{{ $field['step'] }}" @endif
                                @required(! $field['nullable'])>
                        @endif
                    </label>
                @endforeach
                @if ($moduleKey === 'complaints')
                    <label class="form-field" style="grid-column:1/-1;">
                        <span class="field-label">Complaint image <span class="muted">(optional)</span></span>
                        <input class="field" type="file" name="image" accept="image/jpeg,image/png,image/webp">
                        <span class="muted" style="display:block;margin-top:5px;font-size:11px;">JPG, PNG or WebP; maximum 5 MB.</span>
                    </label>
                @endif
            </div>
            <div style="display:flex;align-items:center;gap:10px;margin-top:22px;padding-top:18px;border-top:1px solid #293247;">
                <button class="button" type="submit">Create record</button>
                <a class="muted" style="padding:10px 12px;font-size:13px;"
                    href="{{ route($routePrefix.'.records', array_filter(['module' => $moduleKey, 'tenant_id' => $routePrefix === 'superadmin' ? $selectedTenant : null])) }}">Cancel</a>
            </div>
        </form>
    @endif
@endsection
