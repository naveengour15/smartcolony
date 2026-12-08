@extends('layouts.superadmin')

@section('title', $tenant->name.' admin panel')

@section('panel-content')
    <div style="display:flex;align-items:center;gap:16px;margin-bottom:24px;">
        @if ($tenant->colony_image)
            <img src="{{ asset('storage/'.$tenant->colony_image) }}" alt="" style="width:64px;height:64px;border-radius:14px;object-fit:cover;">
        @endif
        <div>
            <p class="muted" style="margin:0 0 5px;font-size:12px;">COLONY ADMINISTRATION · TENANT #{{ $tenant->id }}</p>
            <h1 style="margin:0;font-size:28px;">{{ $tenant->name }}</h1>
            <p class="muted" style="margin:6px 0 0;font-size:13px;">
                {{ collect([$tenant->address, $tenant->city, $tenant->state, $tenant->pincode])->filter()->implode(', ') }}
            </p>
        </div>
    </div>

    <section class="dashboard-stats">
        <div class="panel dashboard-stat">
            <span class="dashboard-icon"><span class="material-symbols-outlined" aria-hidden="true">domain</span></span>
            <div>
                <div class="muted" style="font-size:13px;">Your colony</div>
                <div style="margin-top:5px;font-size:20px;font-weight:800;">{{ $tenant->name }}</div>
            </div>
        </div>
        <div class="panel dashboard-stat">
            <span class="dashboard-icon"><span class="material-symbols-outlined" aria-hidden="true">widgets</span></span>
            <div>
                <div class="muted" style="font-size:13px;">Available modules</div>
                <div style="margin-top:5px;font-size:30px;font-weight:800;">{{ count($modules) }}</div>
            </div>
        </div>
        <div class="panel dashboard-stat">
            <span class="dashboard-icon"><span class="material-symbols-outlined" aria-hidden="true">database</span></span>
            <div>
                <div class="muted" style="font-size:13px;">Colony records</div>
                <div style="margin-top:5px;font-size:30px;font-weight:800;color:#f4bf32;">{{ number_format($totalRecords) }}</div>
            </div>
        </div>
    </section>

    <section style="margin-top:28px;">
        <h2 style="margin:0 0 14px;font-size:20px;">Colony modules</h2>
        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:12px;">
            @php($moduleIcons = [
                'users' => 'groups',
                'maintenance-bills' => 'receipt_long',
                'expenses' => 'payments',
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
                    <a href="{{ route('tenantadmin.records', $key) }}"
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
@endsection
