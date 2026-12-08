@extends('layouts.superadmin')

@section('title', ($expense ? 'Edit ' : 'Add ').$module['label'])

@section('panel-content')
    @php($routePrefix = $isTenantAdmin ? 'tenantadmin' : 'superadmin')
    <style>
        .panel-expense-form { padding: 22px; border: 1px solid #293247; border-radius: 14px; background: #151c2e; }
        .panel-expense-form > label, .panel-expense-form .expense-item-row label { display: block; margin-bottom: 14px; color: #bdc7d9; font-size: 12px; font-weight: 700; }
        .panel-expense-form input:not([type="checkbox"]), .panel-expense-form textarea { box-sizing: border-box; width: 100%; margin-top: 6px; border: 1px solid #364158; border-radius: 10px; padding: 10px 12px; color: #f9fafb; background: #0f1728; font: inherit; }
        .panel-expense-form input[type="file"] { padding: 8px; }
        .panel-expense-form input[type="checkbox"] { width: auto; }
        .panel-expense-form textarea { min-height: 90px; resize: vertical; }
        .panel-expense-form .grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 12px; }
        .panel-expense-form .grid.grid-cols-3 { grid-template-columns: repeat(3, minmax(0, 1fr)); }
        .panel-expense-form .flex { display: flex; align-items: center; justify-content: space-between; gap: 12px; }
        .panel-expense-form .space-y-4 > * + * { margin-top: 18px; }
        .panel-expense-form .space-y-3 > * + * { margin-top: 12px; }
        .panel-expense-form .space-y-2 > * + * { margin-top: 8px; }
        .panel-expense-form .expense-item-row { margin-bottom: 10px; padding: 14px; border: 1px solid #293247; border-radius: 12px; background: #111827; }
        .panel-expense-form .expense-item-row input { margin-bottom: 6px; }
        .panel-expense-form .item-total { border-color: #166534 !important; color: #86efac !important; }
        .panel-expense-form #expense-grand-total { color: #86efac; font-weight: 800; }
        .panel-expense-form button[type="submit"] { border: 0; border-radius: 10px; padding: 12px 16px; color: #111827; background: #f4bf32; font: inherit; font-weight: 800; cursor: pointer; }
        .panel-expense-form button[type="button"] { border: 1px solid #4c1d95; border-radius: 10px; padding: 8px 12px; color: #ddd6fe; background: #4c1d9533; font: inherit; cursor: pointer; }
        @media (max-width: 520px) {
            .panel-expense-form .grid { grid-template-columns: minmax(0, 1fr); }
            .panel-expense-form .grid.grid-cols-3 { grid-template-columns: repeat(3, minmax(0, 1fr)); }
            .panel-expense-form { padding: 16px; }
        }
    </style>

    <div style="max-width:900px;margin:0 auto;">
        <div style="margin-bottom:20px;">
            <a class="muted" href="{{ route($routePrefix.'.records', array_filter(['module' => $moduleKey, 'tenant_id' => $isTenantAdmin ? null : $selectedTenant])) }}">← Back to {{ $module['label'] }}</a>
            <h1 style="margin:16px 0 0;font-size:26px;">{{ $expense ? 'Edit expense' : 'Add expense' }}</h1>
            <p class="muted" style="margin:6px 0 0;font-size:13px;">
                {{ $tenants->firstWhere('id', $selectedTenant)?->name }}
            </p>
        </div>

        @if ($errors->any())
            <div class="panel" role="alert" style="margin-bottom:18px;padding:14px;color:#fca5a5;font-size:13px;">
                @foreach ($errors->all() as $error)
                    <p style="margin:4px 0;">{{ $error }}</p>
                @endforeach
            </div>
        @endif

        @if (! $selectedTenant)
            <form method="GET" action="{{ route('superadmin.records.create', ['module' => $moduleKey]) }}" class="panel" style="display:flex;align-items:end;gap:12px;flex-wrap:wrap;padding:18px;">
                <label style="min-width:240px;flex:1;">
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
            @include('expenses._form', [
                'panelMode' => true,
                'selectedTenant' => $selectedTenant,
                'isTenantAdmin' => $isTenantAdmin,
                'formAction' => $formAction,
                'formMethod' => $formMethod,
            ])
        @endif
    </div>
@endsection
