@extends('layouts.app')

@section('back', route('dashboard'))
@section('appbar_title', 'Smart City Grid')
@section('appbar_sub', 'IOT & INFRASTRUCTURE STATUS')

@section('content')
    <div class="space-y-5">
        @php
            $activeCount = $utilities->where('is_active', true)->count();
            $totalCount = $utilities->count();
            $headerBadge = $totalCount > 0 && $activeCount === $totalCount
                ? 'ALL ONLINE'
                : "{$activeCount} / {$totalCount} ONLINE";
        @endphp

        <!-- Header Box -->
        @include('partials.page-header', [
            'title' => 'Smart City Grid',
            'subtitle' => 'IOT & INFRASTRUCTURE STATUS',
            'badge' => $headerBadge,
        ])

        <!-- Utilities List -->
        <div class="space-y-3">
            @foreach ($utilities as $u)
                @php
                    $isOn = (bool) $u->is_active;
                    $statusLower = strtolower($u->status ?? '');
                    $isScheduled = $isOn && str_contains($statusLower, 'scheduled');
                    $labelLower = strtolower($u->label);
                @endphp
                <div class="glass-card rounded-2xl p-4 border border-white/10 space-y-2.5 shadow-lg {{ $isOn ? '' : 'opacity-75' }}">
                    <div class="flex items-center justify-between gap-3">
                        <div class="flex items-center gap-3 min-w-0">
                            <div
                                class="w-11 h-11 rounded-2xl flex items-center justify-center shrink-0 {{ !$isOn ? 'bg-rose-500/15 border border-rose-500/30 text-rose-300' : ($isScheduled ? 'bg-amber-500/20 border border-amber-400/30 text-amber-300' : 'bg-[#00E5A0]/15 border border-[#00E5A0]/30 text-[#00E5A0]') }}">
                                @if (str_contains($labelLower, 'water'))
                                    <span class="material-symbols-outlined text-2xl">water_drop</span>
                                @elseif(str_contains($labelLower, 'power') || str_contains($labelLower, 'solar'))
                                    <span class="material-symbols-outlined text-2xl">solar_power</span>
                                @elseif(str_contains($labelLower, 'gate') || str_contains($labelLower, 'barrier'))
                                    <span class="material-symbols-outlined text-2xl">sensors</span>
                                @elseif(str_contains($labelLower, 'cctv') || str_contains($labelLower, 'security'))
                                    <span class="material-symbols-outlined text-2xl">videocam</span>
                                @elseif(str_contains($labelLower, 'lift') || str_contains($labelLower, 'elevator'))
                                    <span class="material-symbols-outlined text-2xl">elevator</span>
                                @elseif(str_contains($labelLower, 'light'))
                                    <span class="material-symbols-outlined text-2xl">lightbulb</span>
                                @elseif(str_contains($labelLower, 'waste'))
                                    <span class="material-symbols-outlined text-2xl">recycling</span>
                                @else
                                    <span class="material-symbols-outlined text-2xl">precision_manufacturing</span>
                                @endif
                            </div>
                            <div class="min-w-0">
                                <h4 class="font-display font-bold text-sm text-[#e8ddff] truncate">{{ $u->label }}</h4>
                                <div class="text-[11px] text-white/45 font-mono mt-0.5">
                                    {{ $isOn ? 'Telemetric Node Active' : 'Node Turned Off' }}
                                </div>
                            </div>
                        </div>

                        <span
                            class="px-2.5 py-1 rounded-full font-mono text-[10px] font-bold tracking-wider uppercase whitespace-nowrap shrink-0 flex items-center gap-1.5 {{ !$isOn ? 'bg-rose-500/15 border border-rose-500/40 text-rose-300' : ($isScheduled ? 'bg-amber-500/15 border border-amber-400/40 text-amber-300' : 'bg-emerald-500/15 border border-emerald-400/40 text-emerald-300') }}">
                            <span class="w-1.5 h-1.5 rounded-full {{ !$isOn ? 'bg-rose-400' : ($isScheduled ? 'bg-amber-400' : 'bg-emerald-400 animate-pulse') }}"></span>
                            {{ !$isOn ? 'OFF' : ($isScheduled ? 'SCHEDULED' : 'ON') }}
                        </span>
                    </div>

                    <div class="rounded-xl bg-white/[0.03] border border-white/5 px-3 py-2 flex items-center justify-between gap-2">
                        <span class="font-mono text-[10px] text-white/40 uppercase tracking-wider shrink-0">STATUS</span>
                        <span class="text-xs font-semibold text-right {{ !$isOn ? 'text-rose-300' : ($isScheduled ? 'text-amber-300' : 'text-emerald-300') }}">
                            {{ $u->status }}
                        </span>
                    </div>

                    @if ($canManage)
                        <div class="pt-1 flex items-center justify-between gap-2">
                            <form method="POST" action="{{ route('smart.toggle', $u) }}">
                                @csrf
                                <button type="submit"
                                    class="px-3 py-1.5 rounded-xl font-mono text-[11px] font-bold flex items-center gap-1.5 active:scale-95 transition cursor-pointer {{ $isOn ? 'bg-rose-500/15 border border-rose-500/40 text-rose-300 hover:bg-rose-500/25' : 'bg-emerald-500/20 border border-emerald-400/40 text-emerald-300 hover:bg-emerald-500/30' }}">
                                    <span class="material-symbols-outlined text-sm">power_settings_new</span>
                                    <span>{{ $isOn ? 'Turn OFF' : 'Turn ON' }}</span>
                                </button>
                            </form>

                            <button type="button"
                                onclick="document.getElementById('edit-utility-{{ $u->id }}').classList.toggle('hidden')"
                                class="px-3 py-1.5 rounded-xl bg-white/[0.06] border border-white/15 hover:bg-white/10 text-[#e8ddff] font-mono text-[11px] font-bold flex items-center gap-1 active:scale-95 transition cursor-pointer">
                                <span class="material-symbols-outlined text-sm">edit</span>
                                <span>Edit</span>
                            </button>
                        </div>

                        <div id="edit-utility-{{ $u->id }}" class="hidden pt-2 border-t border-white/10 space-y-2.5">
                            <form method="POST" action="{{ route('smart.update', $u) }}" class="space-y-2.5">
                                @csrf
                                @method('PUT')

                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                                    <div>
                                        <label class="font-mono text-[10px] font-bold text-[#ffd76a] uppercase block mb-1">Utility Name</label>
                                        <input name="label" value="{{ $u->label }}" required maxlength="100"
                                            class="w-full bg-white/[0.04] border border-white/15 focus:border-primary rounded-xl px-3 py-2 text-xs text-[#e8ddff] focus:outline-none">
                                    </div>
                                    <div>
                                        <label class="font-mono text-[10px] font-bold text-[#ffd76a] uppercase block mb-1">Power State</label>
                                        <select name="is_active"
                                            class="w-full bg-[#1e1638] border border-white/15 focus:border-primary rounded-xl px-3 py-2 text-xs text-[#e8ddff] focus:outline-none">
                                            <option value="1" @selected($isOn)>ON (Online)</option>
                                            <option value="0" @selected(!$isOn)>OFF (Offline)</option>
                                        </select>
                                    </div>
                                </div>

                                <div>
                                    <label class="font-mono text-[10px] font-bold text-[#ffd76a] uppercase block mb-1">Status Message</label>
                                    <input name="status" value="{{ $u->status }}" required maxlength="255"
                                        class="w-full bg-white/[0.04] border border-white/15 focus:border-primary rounded-xl px-3 py-2 text-xs text-[#e8ddff] focus:outline-none">
                                </div>

                                <div class="flex items-center gap-2">
                                    <button type="submit"
                                        class="flex-1 py-2 rounded-xl bg-gradient-to-r from-[#ffd76a] to-[#f4bf32] text-[#1a0b3d] font-display font-bold text-xs flex items-center justify-center gap-1 cursor-pointer active:scale-95 transition">
                                        <span class="material-symbols-outlined text-sm">save</span>
                                        <span>Save Update</span>
                                    </button>
                                </div>
                            </form>

                            <form method="POST" action="{{ route('smart.destroy', $u) }}"
                                onsubmit="return confirm('Remove {{ $u->label }} from Smart City Grid?');">
                                @csrf
                                @method('DELETE')
                                <button type="submit"
                                    class="w-full py-1.5 rounded-xl bg-rose-500/10 border border-rose-500/30 text-rose-300 hover:bg-rose-500/20 font-mono text-[11px] font-bold cursor-pointer transition">
                                    Remove Node
                                </button>
                            </form>
                        </div>
                    @endif
                </div>
            @endforeach
        </div>

        @if ($canManage)
            <div class="glass-card rounded-2xl p-4 border border-white/15 space-y-3">
                <div class="flex items-center gap-2 border-b border-white/10 pb-2">
                    <span class="material-symbols-outlined text-[#ffd76a] text-lg">add_circle</span>
                    <h3 class="font-display text-xs font-bold text-[#e8ddff] uppercase tracking-wider">Add Smart Utility Node</h3>
                </div>

                <form method="POST" action="{{ route('smart.store') }}" class="space-y-2.5">
                    @csrf
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                        <input name="label" placeholder="e.g. Solar Inverter" required maxlength="100"
                            class="w-full bg-white/[0.04] border border-white/15 focus:border-primary rounded-xl px-3 py-2 text-xs text-[#e8ddff] placeholder:text-white/30 focus:outline-none">
                        <select name="is_active"
                            class="w-full bg-[#1e1638] border border-white/15 focus:border-primary rounded-xl px-3 py-2 text-xs text-[#e8ddff] focus:outline-none">
                            <option value="1">ON (Online)</option>
                            <option value="0">OFF (Offline)</option>
                        </select>
                    </div>
                    <input name="status" placeholder="Status message (e.g. Generating 12 kW)" required maxlength="255"
                        class="w-full bg-white/[0.04] border border-white/15 focus:border-primary rounded-xl px-3 py-2 text-xs text-[#e8ddff] placeholder:text-white/30 focus:outline-none">
                    <button type="submit"
                        class="w-full py-2.5 rounded-xl bg-primary/20 border border-primary/40 text-primary hover:bg-primary/30 font-display font-bold text-xs flex items-center justify-center gap-1.5 cursor-pointer active:scale-95 transition">
                        <span class="material-symbols-outlined text-base">add</span>
                        <span>Add Utility</span>
                    </button>
                </form>
            </div>
        @endif

    </div>
@endsection
