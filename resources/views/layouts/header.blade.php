<header class="fsr-header fixed top-0 w-full z-40 h-16 max-w-md mx-auto left-1/2 -translate-x-1/2">
    <div class="flex justify-between items-center px-4 h-full w-full">

        <!-- LEFT: back and home navigation -->
        <div class="flex items-center gap-2.5 min-w-0">
            @hasSection('back')
                <a href="@yield('back')"
                    class="w-9 h-9 rounded-xl bg-white/5 border border-white/15 flex items-center justify-center text-white/80 hover:text-white active:scale-95 transition-all shrink-0">
                    <span class="material-symbols-outlined text-[20px]">arrow_back</span>
                </a>
            @else
                <div
                    class="w-9 h-9 rounded-xl bg-gradient-to-tr from-[#ffd76a] via-[#f4bf32] to-[#7c3aed] flex items-center justify-center font-display font-extrabold text-[#1a0b3d] text-base shadow-[0_0_12px_rgba(244,191,50,0.35)] shrink-0">
                    SRK
                </div>
            @endif


            <div class="flex flex-col min-w-0">
                <h1 class="font-display font-bold text-sm text-[#e8ddff] leading-tight truncate">
                    Singhapore Radhakunj
                </h1>
                <span class="text-[10px] font-mono text-[#ffd76a]/80 tracking-wider uppercase truncate">
                    Powered by NDM
                </span>
            </div>
        </div>

        <!-- RIGHT: Role Badge + Profile Avatar -->
        @auth
            <div class="flex items-center gap-2 shrink-0">

                <a href="{{ route('profile.edit') }}"
                    class="w-9 h-9 rounded-full bg-gradient-to-tr from-[#7c3aed] to-[#d946ef] p-0.5 flex items-center justify-center overflow-hidden border border-white/20 shadow-md hover:scale-105 active:scale-95 transition-transform"
                    title="My Profile">
                    @if (auth()->user()->photo_path)
                        <img src="{{ asset('storage/' . auth()->user()->photo_path) }}" alt="{{ auth()->user()->name }}"
                            class="w-full h-full object-cover rounded-full">
                    @else
                        <span class="font-display font-bold text-xs text-white">{{ auth()->user()->initials() }}</span>
                    @endif
                </a>
            </div>
        @endauth

    </div>
</header>
