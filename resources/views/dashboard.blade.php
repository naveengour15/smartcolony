@extends('layouts.app')

@section('title', 'Dashboard')
@section('appbar_title', 'Shingapore Radhakunj')
@section('appbar_sub', 'SMART RESIDENT PORTAL')

@section('content')
<div class="space-y-6">

    <!-- ===== Hero Header Section ===== -->
    <div class="glass-card rounded-3xl p-5 relative overflow-hidden border border-white/15 shadow-2xl bg-gradient-to-br from-white/[0.07] via-white/[0.03] to-transparent">
        <div class="absolute -right-10 -top-10 w-40 h-40 rounded-full bg-gradient-to-br from-[#ffd76a]/20 to-[#7c3aed]/20 blur-2xl pointer-events-none"></div>

        <div class="flex items-center justify-between gap-2">
            <span class="font-mono text-[10px] font-bold uppercase tracking-widest text-[#ffd76a] px-2.5 py-1 rounded-full bg-[#ffd76a]/10 border border-[#ffd76a]/30">
                {{ strtoupper(now()->format('l, j F Y')) }}
            </span>
            <span class="flex items-center gap-1.5 text-[11px] font-semibold text-emerald-300">
                <span class="w-2 h-2 rounded-full bg-emerald-400 animate-pulse"></span>
                Society Active
            </span>
        </div>

        <div class="mt-3.5 mb-1">
            <h2 class="font-display text-2xl font-extrabold text-[#e8ddff] tracking-tight">
                Namaste, {{ explode(' ', $user->name)[0] }} 👋
            </h2>
            <p class="text-xs text-[#c9b6ff]/70 mt-0.5">
                {{ $householdCount }} registered households in Shingapore Radhakunj
            </p>
        </div>

        <!-- Horizontal Stats Scroller -->
        <div class="flex gap-3 overflow-x-auto pt-4 pb-1 -mx-2 px-2 scrollbar-hide">
            
            <!-- Stat 1: Households -->
            <div class="min-w-[135px] flex-shrink-0 p-3.5 rounded-2xl bg-white/[0.04] border border-white/10 flex flex-col justify-between">
                <div class="flex items-center justify-between mb-2">
                    <div class="w-8 h-8 rounded-xl bg-[#7c3aed]/20 border border-[#7c3aed]/40 flex items-center justify-center text-primary">
                        <span class="material-symbols-outlined text-lg">groups</span>
                    </div>
                </div>
                <div>
                    <div class="font-mono text-xl font-extrabold text-[#e8ddff]">{{ $householdCount }}</div>
                    <div class="text-[11px] text-white/50 font-medium mt-0.5">Households</div>
                </div>
            </div>

            <!-- Stat 2: Maintenance Collection -->
            @if(\App\Models\TenantModule::isEnabledForTenant($user->tenant_id, 'maintenance-bills'))
            <div class="min-w-[145px] flex-shrink-0 p-3.5 rounded-2xl bg-white/[0.04] border border-white/10 flex flex-col justify-between">
                <div class="flex items-center justify-between mb-2">
                    <div class="w-8 h-8 rounded-xl bg-[#ffd76a]/20 border border-[#ffd76a]/40 flex items-center justify-center text-[#ffd76a]">
                        <span class="material-symbols-outlined text-lg">payments</span>
                    </div>
                    <span class="font-mono text-[9px] text-[#ffd76a] font-bold uppercase">{{ now()->format('M') }}</span>
                </div>
                <div>
                    <div class="font-mono text-xl font-extrabold text-[#ffd76a]">₹{{ number_format($collectedThisMonth) }}</div>
                    <div class="text-[11px] text-white/50 font-medium mt-0.5">Collected</div>
                </div>
            </div>
            @endif

            <!-- Stat 3: Complaints -->
            @if(\App\Models\TenantModule::isEnabledForTenant($user->tenant_id, 'complaints'))
            <div class="min-w-[135px] flex-shrink-0 p-3.5 rounded-2xl bg-white/[0.04] border border-white/10 flex flex-col justify-between">
                <div class="flex items-center justify-between mb-2">
                    <div class="w-8 h-8 rounded-xl bg-rose-500/20 border border-rose-500/40 flex items-center justify-center text-rose-300">
                        <span class="material-symbols-outlined text-lg">report_problem</span>
                    </div>
                    <span class="font-mono text-[9px] px-1.5 py-0.5 rounded bg-rose-500/20 text-rose-300 font-bold">{{ $openComplaints }} open</span>
                </div>
                <div>
                    <div class="font-mono text-xl font-extrabold text-[#e8ddff]">{{ $openComplaints }}</div>
                    <div class="text-[11px] text-white/50 font-medium mt-0.5">Issues</div>
                </div>
            </div>
            @endif

            <!-- Stat 4: Approvals -->
            <div class="min-w-[135px] flex-shrink-0 p-3.5 rounded-2xl bg-white/[0.04] border border-white/10 flex flex-col justify-between">
                <div class="flex items-center justify-between mb-2">
                    <div class="w-8 h-8 rounded-xl bg-emerald-500/20 border border-emerald-500/40 flex items-center justify-center text-emerald-300">
                        <span class="material-symbols-outlined text-lg">how_to_reg</span>
                    </div>
                    <span class="font-mono text-[9px] px-1.5 py-0.5 rounded bg-emerald-500/20 text-emerald-300 font-bold">{{ $pendingApprovals->count() }} new</span>
                </div>
                <div>
                    <div class="font-mono text-xl font-extrabold text-[#e8ddff]">{{ $pendingApprovals->count() }}</div>
                    <div class="text-[11px] text-white/50 font-medium mt-0.5">Approvals</div>
                </div>
            </div>

        </div>
    </div>

    <!-- ===== Quick Access Modules Grid ===== -->
    <div>
        @php
            $tiles = [
                ['residents.index', 'from-[#3b82f6] to-[#1d4ed8]', 'Residents', 'groups', 'users'],
                ['maintenance.index', 'from-[#f59e0b] to-[#d97706]', 'Maintenance', 'receipt_long', 'maintenance-bills'],
                ['expenses.index', 'from-[#14b8a6] to-[#0f766e]', 'Expenses', 'payments', 'expenses'],
                ['complaints.index', 'from-[#ef4444] to-[#b91c1c]', 'Complaints', 'report_problem', 'complaints'],
                ['visitors.index', 'from-[#10b981] to-[#047857]', 'Visitors', 'badge', 'visitors'],
                ['notices.index', 'from-[#8b5cf6] to-[#6d28d9]', 'Notices', 'campaign', 'notices'],
                ['events.index', 'from-[#ec4899] to-[#be185d]', 'Events', 'event', 'events'],
                ['parking.index', 'from-[#06b6d4] to-[#0e7490]', 'Parking', 'local_parking', 'parking-slots'],
                ['services.index', 'from-[#f97316] to-[#c2410c]', 'Services', 'handyman', 'service-providers'],
                ['community.index', 'from-[#6366f1] to-[#4338ca]', 'Announcements', 'campaign', 'community-posts'],
                ['healthcare.index', 'from-[#14b8a6] to-[#0f766e]', 'Healthcare', 'local_hospital', 'healthcare-contacts'],
                ['jobs.index', 'from-[#eab308] to-[#ca8a04]', 'Jobs', 'work', 'job-posts'],
                ['smart.index', 'from-[#0284c7] to-[#0369a1]', 'Smart City', 'precision_manufacturing', 'smart-city'],
                ['reports.index', 'from-[#a855f7] to-[#7e22ce]', 'Reports', 'analytics', null],
                ['roles.index', 'from-[#64748b] to-[#334155]', 'Roles', 'admin_panel_settings', 'roles'],
            ];

            $visibleTiles = collect($tiles)->filter(function ($tile) use ($user) {
                [$route, $gradient, $label, $icon, $moduleKey] = $tile;
                if ($moduleKey && ! \App\Models\TenantModule::isEnabledForTenant($user->tenant_id, $moduleKey)) {
                    return false;
                }
                $requiredPermission = match ($route) {
                    'residents.index' => 'View residents',
                    'maintenance.index' => 'Manage bills',
                    'complaints.index' => 'Manage complaints',
                    'reports.index' => 'View reports',
                    'roles.index' => 'Manage roles',
                    default => null,
                };
                return ! $requiredPermission || $user->canPermission($requiredPermission);
            })->values();
        @endphp

        <div class="flex items-center justify-between mb-3 px-1">
            <div class="flex items-center gap-2">
                <span class="w-1.5 h-4 rounded-full bg-gradient-to-b from-[#ffd76a] to-[#7c3aed]"></span>
                <h3 class="font-display font-bold text-sm text-[#e8ddff] uppercase tracking-wider">Quick Services</h3>
            </div>
            <span class="font-mono text-[10px] text-white/40">{{ $visibleTiles->count() }} MODULES</span>
        </div>

        <div class="flex gap-2.5 overflow-x-auto pb-1 -mx-2 px-2 scrollbar-hide">
            @foreach($visibleTiles as [$route, $gradient, $label, $icon, $moduleKey])
                <a href="{{ route($route) }}"
                   class="glass-card-interactive min-w-[88px] flex-shrink-0 flex flex-col items-center justify-center p-3 rounded-2xl text-center group cursor-pointer">
                    <div class="w-12 h-12 rounded-2xl bg-gradient-to-br {{ $gradient }} flex items-center justify-center text-white shadow-lg group-hover:scale-110 group-active:scale-95 transition-transform mb-1.5">
                        <span class="material-symbols-outlined text-2xl drop-shadow">{{ $icon }}</span>
                    </div>
                    <span class="text-[11px] font-semibold text-[#e8ddff] leading-tight group-hover:text-white truncate w-full">
                        {{ $label }}
                    </span>
                </a>
            @endforeach
        </div>
    </div>

    <!-- ===== Notices Horizontal Scroller ===== -->
    @if($notices->isNotEmpty())
        <div>
            <div class="flex items-center justify-between mb-3 px-1">
                <div class="flex items-center gap-2">
                    <span class="w-1.5 h-4 rounded-full bg-gradient-to-b from-[#ffd76a] to-[#8b5cf6]"></span>
                    <h3 class="font-display font-bold text-sm text-[#e8ddff] uppercase tracking-wider">Notices</h3>
                </div>
                <a href="{{ route('notices.index') }}" class="font-mono text-[10px] text-[#ffd76a] hover:underline uppercase">
                    View All →
                </a>
            </div>

            <div class="flex gap-3 overflow-x-auto pb-1 -mx-2 px-2 scrollbar-hide">
                @foreach($notices as $n)
                    @php
                        $tagColors = [
                            'urgent' => 'bg-rose-500/20 border-rose-500/40 text-rose-300',
                            'maintenance' => 'bg-amber-500/20 border-amber-400/40 text-amber-300',
                            'security' => 'bg-purple-500/20 border-purple-400/40 text-purple-300',
                            'event' => 'bg-emerald-500/20 border-emerald-400/40 text-emerald-300',
                            'notice' => 'bg-primary/20 border-primary/40 text-primary',
                        ];
                        $tagClass = $tagColors[strtolower($n->tag)] ?? $tagColors['notice'];
                    @endphp
                    <a href="{{ route('notices.index') }}"
                       class="glass-card-interactive min-w-[235px] max-w-[235px] flex-shrink-0 rounded-2xl p-3.5 border border-white/10 flex flex-col justify-between space-y-2.5">
                        <div class="space-y-1.5">
                            <div class="flex items-center justify-between gap-2">
                                <span class="px-2 py-0.5 rounded-full border font-mono text-[9px] font-bold uppercase {{ $tagClass }}">
                                    {{ $n->tag }}
                                </span>
                                <span class="font-mono text-[9px] text-white/40 truncate">{{ $n->created_at->diffForHumans() }}</span>
                            </div>
                            <h4 class="font-display font-bold text-xs text-[#e8ddff] truncate">{{ $n->title }}</h4>
                            <p class="text-[11px] text-white/60 leading-relaxed line-clamp-2">{{ $n->body }}</p>
                        </div>
                        <div class="pt-2 border-t border-white/5 flex items-center justify-between text-[10px] text-white/40 font-mono">
                            <span class="truncate">{{ $n->poster?->name ?? 'Admin' }}</span>
                            <span class="text-[#ffd76a] shrink-0">Read →</span>
                        </div>
                    </a>
                @endforeach
            </div>
        </div>
    @endif

    <!-- ===== Announcements Horizontal Scroller ===== -->
    @if($announcements->isNotEmpty())
        <div>
            <div class="flex items-center justify-between mb-3 px-1">
                <div class="flex items-center gap-2">
                    <span class="w-1.5 h-4 rounded-full bg-gradient-to-b from-[#6366f1] to-[#d946ef]"></span>
                    <h3 class="font-display font-bold text-sm text-[#e8ddff] uppercase tracking-wider">Announcements</h3>
                </div>
                <a href="{{ route('community.index') }}" class="font-mono text-[10px] text-[#ffd76a] hover:underline uppercase">
                    View All →
                </a>
            </div>

            <div class="flex gap-3 overflow-x-auto pb-1 -mx-2 px-2 scrollbar-hide">
                @foreach($announcements as $post)
                    <a href="{{ route('community.index') }}"
                       class="glass-card-interactive min-w-[235px] max-w-[235px] flex-shrink-0 rounded-2xl p-3.5 border border-white/10 flex flex-col justify-between space-y-2.5">
                        <div class="space-y-1.5">
                            <div class="flex items-center justify-between gap-2">
                                <span class="font-display font-bold text-[11px] text-[#e8ddff] truncate">
                                    {{ $post->user?->name ?? 'Super Admin' }}
                                </span>
                                @if($post->poll_question)
                                    <span class="px-2 py-0.5 rounded-full bg-primary/20 border border-primary/40 font-mono text-[9px] font-bold text-primary uppercase shrink-0">
                                        Poll
                                    </span>
                                @else
                                    <span class="font-mono text-[9px] text-white/40 shrink-0">{{ $post->created_at->diffForHumans() }}</span>
                                @endif
                            </div>
                            <p class="text-[11px] text-white/75 leading-relaxed line-clamp-2">
                                {{ $post->content }}
                            </p>
                            @if($post->poll_question)
                                <div class="text-[10px] font-semibold text-[#ffd76a] truncate">
                                    📊 {{ $post->poll_question }}
                                </div>
                            @endif
                        </div>
                        <div class="pt-2 border-t border-white/5 flex items-center justify-between text-[10px] text-white/40 font-mono">
                            <span>House {{ $post->user?->house_no ?? '—' }}</span>
                            <span class="text-[#ffd76a] shrink-0">Open →</span>
                        </div>
                    </a>
                @endforeach
            </div>
        </div>
    @endif

    <!-- ===== Events Horizontal Scroller ===== -->
    @if($events->isNotEmpty())
        <div>
            <div class="flex items-center justify-between mb-3 px-1">
                <div class="flex items-center gap-2">
                    <span class="w-1.5 h-4 rounded-full bg-gradient-to-b from-[#ec4899] to-[#f4bf32]"></span>
                    <h3 class="font-display font-bold text-sm text-[#e8ddff] uppercase tracking-wider">Events</h3>
                </div>
                <a href="{{ route('events.index') }}" class="font-mono text-[10px] text-[#ffd76a] hover:underline uppercase">
                    View All →
                </a>
            </div>

            <div class="flex gap-3 overflow-x-auto snap-x snap-mandatory pb-1 scrollbar-hide">
                @foreach($events as $e)
                    <a href="{{ route('events.show', $e) }}"
                       class="glass-card-interactive w-full min-w-full flex-shrink-0 snap-center rounded-2xl overflow-hidden border border-white/10 flex flex-col justify-between">
                        @if($e->banner_path)
                            <div class="relative overflow-hidden bg-[#120a24] border-b border-white/10">
                                <img src="{{ asset('storage/' . $e->banner_path) }}" alt="" aria-hidden="true"
                                    class="absolute inset-0 w-full h-full object-cover blur-2xl scale-110 opacity-45 pointer-events-none">
                                <img src="{{ asset('storage/' . $e->banner_path) }}" alt="{{ $e->title }}"
                                    class="relative z-10 w-full h-auto max-h-48 object-contain mx-auto block">
                                <div class="absolute top-2.5 inset-x-2.5 z-20 flex items-start justify-between gap-2 pointer-events-none">
                                    <span class="px-2.5 py-0.5 rounded-full bg-black/55 backdrop-blur-md border border-white/20 font-mono text-[10px] font-bold text-[#ffd76a]">
                                        {{ $e->event_date->format('D, d M Y') }}
                                    </span>
                                    <span class="px-2.5 py-0.5 rounded-full bg-black/55 backdrop-blur-md border border-white/20 font-mono text-[10px] font-bold text-white">
                                        {{ $e->amount_type === 'fixed' ? '₹' . number_format($e->amount) . ' / House' : 'Open Contribution' }}
                                    </span>
                                </div>
                            </div>
                        @else
                            <div class="h-24 relative overflow-hidden bg-gradient-to-r from-[#7c3aed] via-[#d946ef] to-[#f4bf32] p-3 flex items-start justify-between">
                                <span class="relative z-10 px-2.5 py-0.5 rounded-full bg-black/45 backdrop-blur-md border border-white/20 font-mono text-[10px] font-bold text-[#ffd76a]">
                                    {{ $e->event_date->format('D, d M Y') }}
                                </span>
                                <span class="relative z-10 px-2.5 py-0.5 rounded-full bg-black/45 backdrop-blur-md border border-white/20 font-mono text-[10px] font-bold text-white">
                                    {{ $e->amount_type === 'fixed' ? '₹' . number_format($e->amount) . ' / House' : 'Open Contribution' }}
                                </span>
                            </div>
                        @endif
                        <div class="p-3.5 space-y-1.5">
                            <h4 class="font-display font-bold text-sm text-[#e8ddff] truncate">{{ $e->title }}</h4>
                            <div class="flex items-center gap-1 text-xs text-white/60 truncate">
                                <span class="material-symbols-outlined text-sm text-[#ffd76a]">location_on</span>
                                <span class="truncate">{{ $e->location ?? 'Community Hall' }}</span>
                            </div>
                            <div class="pt-2 border-t border-white/5 flex items-center justify-between text-[11px] font-mono">
                                <span class="text-primary font-bold">{{ $e->rsvps_count }} attending</span>
                                <span class="text-[#ffd76a]">Details →</span>
                            </div>
                        </div>
                    </a>
                @endforeach
            </div>
        </div>
    @endif

    <!-- ===== Digital Resident ID Card ===== -->
    <div>
        <div class="flex items-center justify-between mb-3 px-1">
            <div class="flex items-center gap-2">
                <span class="w-1.5 h-4 rounded-full bg-gradient-to-b from-[#ffd76a] to-[#7c3aed]"></span>
                <h3 class="font-display font-bold text-sm text-[#e8ddff] uppercase tracking-wider">Digital Member ID</h3>
            </div>
            <span class="font-mono text-[10px] text-emerald-300 font-bold uppercase">VERIFIED</span>
        </div>

        <div class="rounded-3xl p-5 relative overflow-hidden border border-[#ffd76a]/30 shadow-2xl bg-gradient-to-br from-[#1e143f] via-[#160d2f] to-[#0c071d]">
            <!-- Card Ambient Shine -->
            <div class="absolute -right-8 -top-8 w-32 h-32 rounded-full bg-[#ffd76a]/15 blur-xl pointer-events-none"></div>

            <!-- Card Header -->
            <div class="flex justify-between items-start mb-4">
                <div class="flex items-center gap-2.5">
                    <div class="w-9 h-9 rounded-xl bg-gradient-to-tr from-[#ffd76a] via-[#f4bf32] to-[#7c3aed] flex items-center justify-center font-display font-extrabold text-[#1a0b3d] text-base shadow-md">
                        {{ strtoupper(substr($user->tenant?->name ?? 'Shingapore Radhakunj', 0, 1)) }}
                    </div>
                    <div>
                        <div class="font-display font-bold text-sm text-white">{{ $user->tenant?->name ?? 'Shingapore Radhakunj' }}</div>
                        <div class="font-mono text-[9px] text-[#ffd76a] tracking-wider uppercase">RESIDENT ID CARD</div>
                    </div>
                </div>
                <span class="px-2.5 py-0.5 rounded-full font-mono text-[9px] font-bold tracking-wider uppercase bg-emerald-500/20 border border-emerald-400/50 text-emerald-300">
                    {{ strtoupper($user->status) }}
                </span>
            </div>

            <!-- Card Body -->
            <div class="flex items-center gap-3.5 mb-4">
                <div class="w-14 h-14 rounded-2xl bg-gradient-to-tr from-[#7c3aed] to-[#d946ef] p-0.5 flex items-center justify-center overflow-hidden border-2 border-[#ffd76a]/50 shadow-md shrink-0">
                    @if($user->photo_path)
                        <img src="{{ asset('storage/'.$user->photo_path) }}" alt="{{ $user->name }}" class="w-full h-full object-cover rounded-2xl">
                    @else
                        <span class="font-display font-extrabold text-lg text-white">{{ $user->initials() }}</span>
                    @endif
                </div>
                <div class="min-w-0 flex-1">
                    <h4 class="font-display font-extrabold text-base text-white truncate">{{ $user->name }}</h4>
                    <div class="font-mono text-xs font-bold text-[#ffd76a] mt-0.5">
                        HOUSE {{ $user->house_no ?? '—' }}{{ $user->block ? ' · BLOCK '.$user->block : '' }} · {{ strtoupper($user->role) }}
                    </div>
                    <div class="text-[10.5px] text-white/60 mt-0.5 flex flex-wrap gap-x-2 gap-y-0.5">
                        <span>Member since {{ $user->member_since?->format('d-m-Y') ?? ($user->created_at?->format('d-m-Y') ?? '—') }}</span>
                        @if($user->dob)
                            <span>· DOB: {{ $user->dob->format('d-m-Y') }}</span>
                        @endif
                        @if($user->members_count)
                            <span>· Family: {{ $user->members_count }}</span>
                        @endif
                    </div>
                </div>
            </div>

            <!-- Card Footer -->
            <div class="flex justify-between items-end pt-3 border-t border-white/10 gap-3">
                <div class="space-y-0.5 min-w-0">
                    <div class="font-mono text-[9px] text-white/40 tracking-wider uppercase">CARD NO.</div>
                    <div class="font-mono text-xs font-bold text-white tracking-widest truncate">
                        {{ $user->card_no ?? 'AE-RES-'.str_pad($user->id, 4, '0', STR_PAD_LEFT) }}
                    </div>
                    <div class="font-mono text-[10px] text-white/60 pt-0.5 flex items-center gap-1">
                        <span class="material-symbols-outlined text-xs text-[#ffd76a]">call</span>
                        <span>{{ $user->mobile }}</span>
                    </div>
                </div>

                <div class="text-right shrink-0">
                    <button type="button" onclick="openQrModal()" title="Click to enlarge QR Code"
                        class="group relative inline-block bg-white rounded-xl p-1 shadow-lg transition-transform hover:scale-105 active:scale-95 cursor-pointer">
                        <img src="{{ $qrCode ?? $user->getMemberIdQrCode() }}" alt="Member ID QR Code" class="w-14 h-14 object-contain">
                        <span class="absolute -top-1.5 -right-1.5 flex h-4 w-4 items-center justify-center rounded-full bg-[#ffd76a] text-[#1a0b3d] shadow text-[10px] font-bold">
                            <span class="material-symbols-outlined text-[12px]">zoom_in</span>
                        </span>
                    </button>
                    <div class="font-mono text-[9px] text-[#ffd76a]/80 mt-0.5 font-semibold">Tap QR</div>
                </div>
            </div>
        </div>
        <p class="text-center text-[10.5px] text-white/40 mt-2">
            Auto-generated resident pass · Scan QR code to view verified member details
        </p>

        <!-- QR Code & Details Modal -->
        <div id="qrModal" class="fixed inset-0 z-50 hidden bg-black/80 backdrop-blur-md flex items-center justify-center p-4">
            <div class="relative w-full max-w-sm rounded-3xl bg-[#180e33] border border-[#ffd76a]/30 p-5 shadow-2xl text-center space-y-3.5 animate-in fade-in zoom-in-95 duration-200">
                <!-- Close Button -->
                <button type="button" onclick="closeQrModal()" class="absolute top-4 right-4 w-8 h-8 rounded-full bg-white/10 hover:bg-white/20 text-white flex items-center justify-center transition cursor-pointer">
                    <span class="material-symbols-outlined text-base">close</span>
                </button>

                <!-- Modal Header -->
                <div class="space-y-0.5">
                    <span class="px-2.5 py-0.5 rounded-full font-mono text-[9px] font-bold tracking-wider uppercase bg-emerald-500/20 border border-emerald-400/50 text-emerald-300">
                        VERIFIED RESIDENT PASS
                    </span>
                    <h3 class="font-display font-extrabold text-base text-white pt-1">
                        {{ $user->tenant?->name ?? 'Shingapore Radhakunj' }}
                    </h3>
                    <p class="text-[11px] text-white/50">Scan this QR code with any camera or scanner</p>
                </div>

                <!-- Large QR Code Container -->
                <div class="inline-block p-2.5 bg-white rounded-2xl shadow-xl mx-auto border-2 border-[#ffd76a]/50">
                    <img src="{{ $qrCode ?? $user->getMemberIdQrCode() }}" alt="Digital Member ID QR Code" class="w-44 h-44 object-contain">
                </div>

                <!-- Scanned Information Preview Box -->
                <div class="text-left bg-white/[0.04] border border-white/10 rounded-2xl p-3 space-y-1.5 text-xs">
                    <div class="font-mono text-[10px] font-bold text-[#ffd76a] uppercase tracking-wider border-b border-white/10 pb-1 flex items-center gap-1">
                        <span class="material-symbols-outlined text-xs">qr_code_scanner</span>
                        <span>QR Code Content (On Scan)</span>
                    </div>
                    <div class="space-y-1 text-[11px] font-mono">
                        <div class="flex justify-between py-0.5 border-b border-white/5">
                            <span class="text-white/50">Colony Name:</span>
                            <strong class="text-[#e8ddff]">{{ $user->tenant?->name ?? 'Shingapore Radhakunj' }}</strong>
                        </div>
                        <div class="flex justify-between py-0.5 border-b border-white/5">
                            <span class="text-white/50">Resident Name:</span>
                            <strong class="text-[#e8ddff]">{{ $user->name }}</strong>
                        </div>
                        <div class="flex justify-between py-0.5 border-b border-white/5">
                            <span class="text-white/50">Role:</span>
                            <strong class="text-[#ffd76a]">{{ ucfirst($user->role ?? 'Resident') }}</strong>
                        </div>
                        <div class="flex justify-between py-0.5 border-b border-white/5">
                            <span class="text-white/50">Birth Date:</span>
                            <strong class="text-[#e8ddff]">{{ $user->dob ? $user->dob->format('d-m-Y') : 'N/A' }}</strong>
                        </div>
                        <div class="flex justify-between py-0.5 border-b border-white/5">
                            <span class="text-white/50">House No:</span>
                            <strong class="text-[#e8ddff]">{{ $user->house_no ?? 'N/A' }}{{ $user->block ? ' (Block ' . $user->block . ')' : '' }}</strong>
                        </div>
                        <div class="flex justify-between py-0.5 border-b border-white/5">
                            <span class="text-white/50">Member Since:</span>
                            <strong class="text-[#e8ddff]">{{ $user->member_since ? $user->member_since->format('d-m-Y') : ($user->created_at ? $user->created_at->format('d-m-Y') : 'N/A') }}</strong>
                        </div>
                        <div class="flex justify-between py-0.5 border-b border-white/5">
                            <span class="text-white/50">Family Member Count:</span>
                            <strong class="text-[#e8ddff]">{{ $user->members_count ?? 1 }}</strong>
                        </div>
                        <div class="flex justify-between py-0.5">
                            <span class="text-white/50">Mobile No:</span>
                            <strong class="text-[#ffd76a]">{{ $user->mobile }}</strong>
                        </div>
                    </div>
                </div>

                <!-- Modal Action Buttons -->
                <div class="pt-0.5 flex gap-2">
                    <a href="{{ $qrCode ?? $user->getMemberIdQrCode() }}" download="Member-QR-{{ $user->card_no ?? $user->id }}.svg"
                        class="flex-1 py-2 rounded-xl bg-gradient-to-r from-[#ffd76a] to-[#f4bf32] text-[#1a0b3d] font-display font-bold text-xs flex items-center justify-center gap-1 shadow-md active:scale-95 transition cursor-pointer">
                        <span class="material-symbols-outlined text-sm">download</span>
                        <span>Download QR</span>
                    </a>
                    <button type="button" onclick="closeQrModal()"
                        class="px-4 py-2 rounded-xl bg-white/10 hover:bg-white/15 text-white/80 font-display font-semibold text-xs active:scale-95 transition cursor-pointer">
                        Close
                    </button>
                </div>
            </div>
        </div>

        <script>
            function openQrModal() {
                document.getElementById('qrModal')?.classList.remove('hidden');
            }
            function closeQrModal() {
                document.getElementById('qrModal')?.classList.add('hidden');
            }
            document.addEventListener('keydown', function(e) {
                if (e.key === 'Escape') closeQrModal();
            });
        </script>
    </div>

    <!-- ===== Admin Pending Approvals Section ===== -->
    @if($user->canPermission('Manage residents'))
        <div class="glass-card rounded-3xl p-5 border border-white/15 space-y-3">
            <div class="flex justify-between items-center pb-2 border-b border-white/10">
                <div class="flex items-center gap-2">
                    <span class="material-symbols-outlined text-[#ffd76a] text-lg">pending_actions</span>
                    <h3 class="font-display font-bold text-sm text-[#e8ddff]">Pending Resident Approvals</h3>
                </div>
                <span class="font-mono text-[10px] px-2 py-0.5 rounded-full bg-amber-500/20 border border-amber-400/40 text-amber-300 font-bold">
                    {{ $pendingApprovals->count() }} PENDING
                </span>
            </div>

            <div class="space-y-2.5">
                @forelse($pendingApprovals as $p)
                    <div class="flex items-center justify-between p-3 rounded-2xl bg-white/[0.03] border border-white/10 gap-2">
                        <div class="flex items-center gap-2.5 min-w-0">
                            <div class="w-9 h-9 rounded-full bg-gradient-to-tr from-[#7c3aed] to-[#ffd76a] flex items-center justify-center font-display font-bold text-xs text-[#1a0b3d] shrink-0">
                                {{ $p->initials() }}
                            </div>
                            <div class="min-w-0">
                                <div class="font-display font-bold text-xs text-[#e8ddff] truncate">{{ $p->name }}</div>
                                <div class="font-mono text-[10px] text-white/50">House {{ $p->house_no }} · {{ $p->created_at->diffForHumans() }}</div>
                            </div>
                        </div>
                        <div class="flex items-center gap-1.5 shrink-0">
                            <form method="POST" action="{{ route('residents.approve', $p) }}">
                                @csrf
                                <button type="submit" class="w-8 h-8 rounded-xl bg-emerald-500/20 border border-emerald-400/50 text-emerald-300 hover:bg-emerald-500/40 flex items-center justify-center active:scale-95 transition" title="Approve">
                                    <span class="material-symbols-outlined text-base">check</span>
                                </button>
                            </form>
                            <form method="POST" action="{{ route('residents.reject', $p) }}">
                                @csrf
                                <button type="submit" class="w-8 h-8 rounded-xl bg-rose-500/20 border border-rose-500/50 text-rose-300 hover:bg-rose-500/40 flex items-center justify-center active:scale-95 transition" title="Reject">
                                    <span class="material-symbols-outlined text-base">close</span>
                                </button>
                            </form>
                        </div>
                    </div>
                @empty
                    <div class="text-center py-4 text-xs text-white/40">
                        No pending resident registrations 👍
                    </div>
                @endforelse
            </div>
        </div>
    @endif

</div>
@endsection
