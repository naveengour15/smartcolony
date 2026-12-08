@extends('layouts.superadmin')

@section('title', 'Update '.$module['label'])

@section('panel-content')
    @php($routePrefix = request()->routeIs('tenantadmin.*') ? 'tenantadmin' : 'superadmin')
    <div style="margin-bottom:20px;">
        <a class="muted" href="{{ route($routePrefix.'.records', array_filter(['module' => $moduleKey, 'tenant_id' => $routePrefix === 'superadmin' ? $selectedTenant : null])) }}">← Back to {{ $module['label'] }}</a>
        <p class="muted" style="margin:20px 0 5px;font-size:12px;">RECORD #{{ $record->getKey() }} · {{ $record->tenant?->name ?? 'Tenant '.$record->tenant_id }}</p>
        <h1 style="margin:0;font-size:26px;">View / update {{ $module['label'] }}</h1>
        <p class="muted" style="margin:6px 0 0;font-size:13px;">Tenant ownership and credential fields are protected.</p>
    </div>

    @if ($errors->any())
        <div class="panel" role="alert" style="margin-bottom:18px;padding:14px;color:#fca5a5;font-size:13px;">
            @foreach ($errors->all() as $error)
                <p style="margin:4px 0;">{{ $error }}</p>
            @endforeach
        </div>
    @endif

    <form class="panel" method="POST"
        action="{{ route($routePrefix.'.records.update', array_filter(['module' => $moduleKey, 'record' => $record->getKey()])) }}"
        style="padding:22px;">
        @csrf
        @method('PATCH')
        @if ($routePrefix === 'superadmin' && $selectedTenant)
            <input type="hidden" name="tenant_id" value="{{ $selectedTenant }}">
        @endif

        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,340px),1fr));gap:16px;">
            @foreach ($fields as $field)
                <label class="form-field" @if (in_array($field['type'], ['textarea', 'json'], true)) style="grid-column:1/-1;" @endif>
                    <span class="field-label">{{ $field['label'] }} @if (! $field['nullable'])<span style="color:#fca5a5;">*</span>@endif</span>

                    @if ($field['type'] === 'enum')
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
        </div>

        <div style="display:flex;align-items:center;gap:10px;margin-top:22px;padding-top:18px;border-top:1px solid #293247;">
            <button class="button" type="submit">Save changes</button>
            <a class="muted" style="padding:10px 12px;font-size:13px;" href="{{ route($routePrefix.'.records', array_filter(['module' => $moduleKey, 'tenant_id' => $routePrefix === 'superadmin' ? $selectedTenant : null])) }}">Cancel</a>
        </div>
    </form>
@endsection
