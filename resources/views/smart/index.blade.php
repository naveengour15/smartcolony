@extends('layouts.app')

@section('back', route('dashboard'))
@section('appbar_title', 'Smart City Grid')
@section('appbar_sub', 'IOT & INFRASTRUCTURE STATUS')

@section('content')
    <div class="space-y-5">

        <!-- Header Box -->
        @include('partials.page-header', [
            'title' => 'Smart City Grid',
            'subtitle' => 'IOT & INFRASTRUCTURE STATUS',
            'badge' => 'ALL ONLINE',
        ])

        <!-- Utilities Grid -->
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            @foreach ($utilities as $u)
                @php
                    $statusLower = strtolower($u['status'] ?? '');
                    $isGood =
                        str_contains($statusLower, 'normal') ||
                        str_contains($statusLower, 'online') ||
                        str_contains($statusLower, 'active') ||
                        str_contains($statusLower, 'clear') ||
                        str_contains($statusLower, 'full');
                @endphp
                <div
                    class="glass-card rounded-2xl p-4 border border-white/10 flex items-center justify-between gap-3 shadow-lg">
                    <div class="flex items-center gap-3">
                        <div
                            class="w-11 h-11 rounded-2xl {{ $isGood ? 'bg-[#00E5A0]/15 text-[#00E5A0]' : 'bg-amber-500/20 text-amber-300' }} flex items-center justify-center shrink-0">
                            @if (str_contains(strtolower($u['label']), 'water'))
                                <span class="material-symbols-outlined text-2xl">water_drop</span>
                            @elseif(str_contains(strtolower($u['label']), 'power') || str_contains(strtolower($u['label']), 'solar'))
                                <span class="material-symbols-outlined text-2xl">solar_power</span>
                            @elseif(str_contains(strtolower($u['label']), 'gate') || str_contains(strtolower($u['label']), 'barrier'))
                                <span class="material-symbols-outlined text-2xl">sensors</span>
                            @elseif(str_contains(strtolower($u['label']), 'cctv') || str_contains(strtolower($u['label']), 'security'))
                                <span class="material-symbols-outlined text-2xl">videocam</span>
                            @elseif(str_contains(strtolower($u['label']), 'lift') || str_contains(strtolower($u['label']), 'elevator'))
                                <span class="material-symbols-outlined text-2xl">elevator</span>
                            @else
                                <span class="material-symbols-outlined text-2xl">precision_manufacturing</span>
                            @endif
                        </div>
                        <div>
                            <h4 class="font-display font-bold text-xs text-[#e8ddff]">{{ $u['label'] }}</h4>
                            <div class="text-[10.5px] text-white/40 font-mono mt-0.5">Telemetric Node Active</div>
                        </div>
                    </div>

                    <span
                        class="px-2.5 py-1 rounded-full font-mono text-[10px] font-bold tracking-wider uppercase {{ $isGood ? 'bg-emerald-500/20 border border-emerald-400/50 text-emerald-300' : 'bg-amber-500/20 border border-amber-400/50 text-amber-300' }}">
                        {{ $u['status'] }}
                    </span>
                </div>
            @endforeach
        </div>

    </div>
@endsection
