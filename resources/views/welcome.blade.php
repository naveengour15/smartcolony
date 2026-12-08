@extends('layouts.app')

@section('title', 'Welcome to Shingapore Radhakunj')

@section('content')
<div class="min-h-[85vh] flex flex-col justify-center items-center px-4 py-8 text-center relative z-10">

    <div class="w-24 h-24 mb-6 rounded-3xl bg-gradient-to-tr from-[#ffd76a] via-[#f4bf32] to-[#7c3aed] flex items-center justify-center font-display font-black text-[#1a0b3d] text-5xl shadow-[0_0_40px_rgba(244,191,50,0.4)] ring-4 ring-white/10">
        A
    </div>

    <h1 class="font-display text-3xl font-black text-[#e8ddff] tracking-tight mb-2">
        Shingapore Radhakunj
    </h1>
    <p class="text-sm font-medium text-[#c9b6ff]/75 max-w-xs leading-relaxed mb-8">
        Smart Colony Resident Management, Automated Gate Security, Maintenance Bills & Community Hub.
    </p>

    <div class="w-full max-w-xs space-y-3">
        <a href="{{ route('login') }}"
            class="w-full py-3.5 rounded-2xl bg-gradient-to-r from-[#ffd76a] via-[#f4bf32] to-[#d946ef] text-[#1a0b3d] font-display font-extrabold text-base tracking-wide flex items-center justify-center gap-2 shadow-[0_8px_25px_rgba(217,70,239,0.35)] active:scale-95 hover:brightness-105 transition-all">
            <span>Resident Sign In</span>
            <span class="material-symbols-outlined text-xl font-bold">arrow_forward</span>
        </a>

        <a href="{{ route('register') }}"
            class="w-full py-3.5 rounded-2xl bg-white/[0.06] border border-white/15 text-[#e8ddff] font-display font-bold text-sm flex items-center justify-center gap-2 hover:bg-white/10 active:scale-95 transition-all">
            <span>New Resident Register</span>
        </a>
    </div>

</div>
@endsection
