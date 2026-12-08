<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#111827">
    <title>@yield('title', 'Super Admin') — SmartColony</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@20..48,400,0,0" rel="stylesheet">
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; min-height: 100vh; color: #e5e7eb; background: #0b1020; font-family: "DM Sans", sans-serif; }
        a { color: inherit; text-decoration: none; }
        .panel { border: 1px solid #293247; border-radius: 14px; background: #151c2e; }
        .muted { color: #9ca3af; }
        .button { display: inline-flex; align-items: center; justify-content: center; border: 0; border-radius: 10px; padding: 10px 15px; color: #111827; background: #f4bf32; font: inherit; font-weight: 700; cursor: pointer; }
        .field { width: 100%; border: 1px solid #364158; border-radius: 10px; padding: 11px 13px; color: #f9fafb; background: #0f1728; font: inherit; }
        .table-wrap { overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; min-width: 720px; }
        th, td { padding: 12px 14px; border-bottom: 1px solid #293247; text-align: left; vertical-align: top; font-size: 13px; }
        th { color: #f4bf32; font-size: 11px; text-transform: uppercase; letter-spacing: .08em; }
        td { max-width: 360px; overflow-wrap: anywhere; }
        .admin-shell { min-height: 100vh; display: grid; grid-template-columns: 252px minmax(0, 1fr); grid-template-rows: 68px minmax(0, 1fr); }
        .topbar { grid-column: 1 / -1; display: flex; align-items: center; justify-content: space-between; gap: 20px; padding: 0 26px; border-bottom: 1px solid #293247; background: #111827; }
        .sidebar { grid-column: 1; grid-row: 2; padding: 20px 14px; border-right: 1px solid #293247; background: #111827; }
        .workspace { min-width: 0; grid-column: 2; grid-row: 2; padding: 28px; }
        .nav-section { margin: 22px 9px 8px; color: #738099; font-size: 10px; font-weight: 800; letter-spacing: .13em; text-transform: uppercase; }
        .nav-link { display: flex; align-items: center; justify-content: space-between; gap: 10px; margin: 3px 0; padding: 10px 11px; border-radius: 8px; color: #aeb8cb; font-size: 13px; font-weight: 600; }
        .nav-link:hover, .nav-link.active { color: #f4bf32; background: #f4bf3214; }
        .nav-main { display: inline-flex; align-items: center; gap: 10px; min-width: 0; }
        .nav-icon { width: 19px; height: 19px; flex: 0 0 19px; font-size: 19px; line-height: 1; }
        .nav-count { color: #8490a4; font-size: 11px; }
        .dashboard-stats { display: grid; grid-template-columns: repeat(auto-fit, minmax(190px, 1fr)); gap: 14px; }
        .dashboard-stat { display: flex; align-items: center; gap: 14px; padding: 18px; }
        .dashboard-icon { display: inline-flex; width: 42px; height: 42px; flex: 0 0 42px; align-items: center; justify-content: center; border: 1px solid #f4bf3240; border-radius: 12px; color: #f4bf32; background: #f4bf3214; }
        .dashboard-icon .material-symbols-outlined { font-size: 23px; }
        .dashboard-module { display: flex; align-items: center; justify-content: space-between; gap: 12px; padding: 14px; }
        .field-label { display: block; margin-bottom: 7px; color: #bdc7d9; font-size: 12px; font-weight: 700; }
        .form-field { min-width: 0; }
        textarea.field { min-height: 110px; resize: vertical; }
        .content-shell { max-width: 1420px; margin: 0 auto; }
        @media (max-width: 900px) {
            .admin-shell { grid-template-columns: minmax(0, 1fr); grid-template-rows: 64px auto minmax(0, 1fr); }
            .topbar { grid-row: 1; padding: 0 16px; }
            .sidebar { grid-row: 2; padding: 10px 12px; border-right: 0; border-bottom: 1px solid #293247; overflow-x: auto; }
            .sidebar-nav { display: flex; align-items: center; gap: 4px; min-width: max-content; }
            .sidebar-nav-inner { display: flex; align-items: center; gap: 4px; }
            .sidebar-nav-inner > div { display: contents; }
            .nav-section { display: none; }
            .nav-link { white-space: nowrap; }
            .tenant-picker { width: 190px !important; }
            .workspace { grid-column: 1; grid-row: 3; padding: 20px 14px; }
        }
        @media (max-width: 600px) {
            .admin-shell { grid-template-rows: auto auto minmax(0, 1fr); }
            .topbar { min-width: 0; min-height: 0; flex-wrap: wrap; gap: 8px; padding: 10px 12px; }
            .topbar > a { max-width: 100%; }
            .topbar > a strong { font-size: 16px !important; }
            .topbar > div { min-width: 0; flex: 1 1 100%; flex-wrap: wrap; justify-content: space-between; gap: 8px !important; }
            .topbar > div > span.muted { max-width: 34vw; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
            .topbar .button { min-height: 40px; }
            .sidebar { padding: 8px; }
            .sidebar-nav { min-width: 0; }
            .sidebar-nav-inner { width: max-content; }
            .workspace { padding: 16px 10px; }
            .workspace h1 { font-size: 24px !important; }
            .workspace h2 { font-size: 18px !important; }
            .workspace .form-field { min-width: 0 !important; width: auto !important; flex: 1 1 100%; }
            .workspace .field { min-height: 44px; font-size: 16px; }
            .workspace .button { min-height: 42px; }
            .table-wrap { max-width: 100%; -webkit-overflow-scrolling: touch; }
        }
    </style>
</head>
<body>
    @hasSection('panel-content')
        @php($routePrefix = request()->routeIs('tenantadmin.*') ? 'tenantadmin' : 'superadmin')
        @php($homeUrl = route($routePrefix.'.dashboard', array_filter(['tenant_id' => $routePrefix === 'superadmin' ? ($selectedTenant ?? null) : null])))
        @php($topAddAction = null)
        @if ($routePrefix === 'superadmin' && request()->routeIs('superadmin.dashboard'))
            @php($topAddAction = ['url' => $homeUrl.'#add-colony', 'label' => 'Add colony'])
        @elseif ($routePrefix === 'superadmin' && request()->routeIs('superadmin.colonies.operations'))
            @php($topAddAction = ['url' => '#publish-announcement', 'label' => 'Add announcement'])
        @elseif ($routePrefix === 'superadmin' && request()->routeIs('superadmin.records') && request()->route('module') === 'roles')
            @php($topAddAction = ['url' => '#add-role', 'label' => 'Add role'])
        @elseif ($routePrefix === 'superadmin' && request()->routeIs('superadmin.records'))
            @php($topAddAction = ['url' => route('superadmin.records.create', array_filter(['module' => request()->route('module'), 'tenant_id' => $selectedTenant])), 'label' => 'Add'])
        @elseif ($routePrefix === 'tenantadmin' && request()->routeIs('tenantadmin.records') && request()->route('module') === 'roles')
            @php($topAddAction = ['url' => '#add-role', 'label' => 'Add role'])
        @elseif ($routePrefix === 'tenantadmin' && request()->routeIs('tenantadmin.records'))
            @php($topAddAction = ['url' => route('tenantadmin.records.create', request()->route('module')), 'label' => 'Add'])
        @endif
        <div class="admin-shell">
            <header class="topbar">
                <a href="{{ route($routePrefix.'.dashboard', array_filter(['tenant_id' => request()->routeIs('superadmin.*') ? ($selectedTenant ?? null) : null])) }}">
                    <strong style="font-size:18px;">SmartColony <span style="color:#f4bf32;">{{ $routePrefix === 'tenantadmin' ? 'Colony Admin' : 'Super-admin' }}</span></strong>
                    <span class="muted" style="display:block;font-size:11px;">{{ $routePrefix === 'tenantadmin' ? 'Colony management panel' : 'Platform control panel' }}</span>
                </a>
                <div style="display:flex;align-items:center;gap:16px;">
                    <a class="button" href="{{ $homeUrl }}" title="Home" aria-label="Home" style="padding:8px 10px;">
                        <span class="material-symbols-outlined" aria-hidden="true" style="font-size:20px;">home</span>
                    </a>
                    @if ($topAddAction)
                        <a class="button" href="{{ $topAddAction['url'] }}" title="{{ $topAddAction['label'] }}" style="gap:4px;padding:8px 11px;">
                            <span class="material-symbols-outlined" aria-hidden="true" style="font-size:19px;">add</span>
                            <span>{{ $topAddAction['label'] }}</span>
                        </a>
                    @endif
                    @if (! empty($selectedTenant))
                        <span class="muted" style="font-size:12px;">{{ $tenants->firstWhere('id', $selectedTenant)?->name }}</span>
                    @else
                        <span class="muted" style="font-size:12px;">All colonies</span>
                    @endif
                    <form method="POST" action="{{ route($routePrefix.'.logout') }}">
                        @csrf
                        <button class="button" type="submit">Sign out</button>
                    </form>
                </div>
            </header>
            <aside class="sidebar">
                <nav class="sidebar-nav">
                    <div class="sidebar-nav-inner">
                        <div>
                            <div class="nav-section" style="margin-top:0;">Overview</div>
                            <a class="nav-link {{ request()->routeIs($routePrefix.'.dashboard') ? 'active' : '' }}"
                               href="{{ route($routePrefix.'.dashboard', array_filter(['tenant_id' => $routePrefix === 'superadmin' ? ($selectedTenant ?? null) : null])) }}">
                                <span class="nav-main"><span class="material-symbols-outlined nav-icon" aria-hidden="true">dashboard</span><span>Dashboard</span></span>
                            </a>
                            <a class="nav-link {{ request()->routeIs($routePrefix.'.settings.*') ? 'active' : '' }}"
                               href="{{ route($routePrefix.'.settings.index', array_filter(['tenant_id' => $routePrefix === 'superadmin' ? ($selectedTenant ?? null) : null])) }}">
                                <span class="nav-main"><span class="material-symbols-outlined nav-icon" aria-hidden="true">settings</span><span>Settings</span></span>
                            </a>
                            @if ($routePrefix === 'superadmin')
                                <a class="nav-link" href="{{ route('superadmin.dashboard', array_filter(['tenant_id' => $selectedTenant ?? null])) }}#tenants">
                                    <span class="nav-main"><span class="material-symbols-outlined nav-icon" aria-hidden="true">domain</span><span>Colony management</span></span>
                                </a>
                                <a class="nav-link {{ request()->routeIs('superadmin.modules.*') ? 'active' : '' }}"
                                   href="{{ route('superadmin.modules.index', array_filter(['tenant_id' => $selectedTenant ?? null])) }}">
                                    <span class="nav-main"><span class="material-symbols-outlined nav-icon" aria-hidden="true">extension</span><span>Module management</span></span>
                                </a>
                            @endif
                            <div class="nav-section">Current workspace</div>
                            @if ($routePrefix === 'superadmin')
                                <form method="GET" action="{{ route('superadmin.dashboard') }}" style="padding:0 7px 8px;">
                                    <label class="field-label" for="sidebar-tenant">View data for</label>
                                    <select class="field tenant-picker" id="sidebar-tenant" name="tenant_id" onchange="this.form.submit()">
                                        <option value="">All colonies</option>
                                        @foreach ($tenants as $tenant)
                                            <option value="{{ $tenant->id }}" @selected((string) ($selectedTenant ?? '') === (string) $tenant->id)>
                                                {{ $tenant->name }}
                                            </option>
                                        @endforeach
                                    </select>
                                </form>
                            @else
                                <div style="margin:0 7px 8px;padding:10px;border:1px solid #293247;border-radius:8px;color:#aeb8cb;font-size:13px;">
                                    {{ $tenants->first()?->name }}
                                </div>
                            @endif
                        </div>
                        <div>
                            <div class="nav-section">Modules</div>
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
                                    <a class="nav-link {{ request()->route('module') === $key ? 'active' : '' }}"
                                       href="{{ route($routePrefix.'.records', array_filter(['module' => $key, 'tenant_id' => $routePrefix === 'superadmin' ? ($selectedTenant ?? null) : null])) }}">
                                        <span class="nav-main"><span class="material-symbols-outlined nav-icon" aria-hidden="true">{{ $moduleIcons[$key] ?? 'folder' }}</span><span>{{ $module['label'] }}</span></span>
                                        @if (isset($counts[$key]))
                                            <span class="nav-count">{{ number_format($counts[$key]) }}</span>
                                        @endif
                                    </a>
                                @endif
                            @endforeach
                        </div>
                    </div>
                </nav>
            </aside>
            <main class="workspace">
                <div class="content-shell">
                    @if (session('status'))
                        <p role="status" style="margin:0 0 18px;padding:12px 14px;border:1px solid #166534;border-radius:10px;color:#86efac;background:#14532d33;">
                            {{ session('status') }}
                        </p>
                    @endif
                    @yield('panel-content')
                </div>
            </main>
        </div>
    @else
        @yield('body')
    @endif
</body>
</html>
