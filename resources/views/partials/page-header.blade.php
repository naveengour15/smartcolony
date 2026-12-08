<div class="glass-card rounded-2xl p-4 border border-white/15 flex items-center justify-between gap-3 bg-white/[0.03]">
    <div class="flex flex-col min-w-0">
        <h1 class="font-display font-bold text-sm text-[#e8ddff] leading-tight truncate">
            {{ $title }}
        </h1>
        @if(!empty($subtitle))
            <span class="text-[10px] font-mono text-[#ffd76a]/80 tracking-wider uppercase truncate">
                {{ $subtitle }}
            </span>
        @endif
    </div>

    @if(!empty($actionUrl) && (!isset($actionPermission) || $actionPermission))
        <a href="{{ $actionUrl }}"
            class="px-3.5 py-2 rounded-xl bg-gradient-to-r from-[#ffd76a] to-[#f4bf32] text-[#1a0b3d] font-display font-bold text-xs flex items-center gap-1.5 shadow-[0_4px_15px_rgba(244,191,50,0.3)] hover:brightness-105 active:scale-95 transition-all shrink-0">
            <span class="material-symbols-outlined text-base font-bold">{{ $actionIcon ?? 'add' }}</span>
            <span>{{ $actionLabel }}</span>
        </a>
    @elseif(!empty($badge))
        <span class="font-mono text-[10px] text-[#ffd76a] font-bold uppercase px-2.5 py-1 rounded-full bg-[#ffd76a]/10 border border-[#ffd76a]/30 shrink-0">
            {{ $badge }}
        </span>
    @endif
</div>
