@extends('layouts.app')

@section('title', 'Sign In')

@section('content')
<div class="min-h-[85vh] flex flex-col justify-center px-2 py-6 relative z-10">

    <!-- Logo & Header -->
    <div class="flex flex-col items-center mb-8 text-center">
        <div class="w-20 h-20 mb-4 rounded-3xl bg-gradient-to-tr from-[#ffd76a] via-[#f4bf32] to-[#7c3aed] flex items-center justify-center font-display font-black text-[#1a0b3d] text-4xl shadow-[0_0_30px_rgba(244,191,50,0.4)] ring-4 ring-white/10">
            A
        </div>
        <h1 class="font-display text-3xl font-extrabold tracking-tight text-[#e8ddff]">Shingapore Radhakunj</h1>
        <p class="text-[13.5px] font-medium text-[#c9b6ff]/75 tracking-wide mt-1">Smart Colony Resident Portal</p>
    </div>

    <!-- Login Form Card -->
    <form method="POST" action="{{ route('login.attempt') }}"
        class="glass-card rounded-3xl p-6 relative overflow-hidden shadow-2xl border border-white/15">
        @csrf

        <div class="mb-5">
            <h2 class="font-display text-xl font-bold text-[#e8ddff]">Sign In</h2>
            <p class="text-[13px] text-[#c9b6ff]/70">Enter your mobile number and password</p>
        </div>

        <!-- Mobile Field -->
        <div class="space-y-1.5 mb-4">
            <label class="font-mono text-[11px] font-bold text-[#ffd76a] tracking-wider uppercase block">
                Mobile Number
            </label>
            <div class="flex items-center gap-2.5 bg-white/[0.04] border border-white/15 focus-within:border-primary focus-within:shadow-[0_0_16px_rgba(210,187,255,0.25)] rounded-2xl px-4 py-3 transition-all">
                <span class="font-mono font-bold text-[#ffd76a] text-sm border-r border-white/15 pr-2.5">+91</span>
                <input id="login-mobile" name="mobile" type="tel" inputmode="numeric" maxlength="10" placeholder="98765 43210"
                    value="{{ old('mobile') }}" required autofocus
                    class="flex-1 min-w-0 bg-transparent border-0 text-[#f3edff] placeholder:text-[#c9b6ff]/35 font-mono text-base font-bold tracking-wider focus:outline-none focus:ring-0 p-0">
                <span class="material-symbols-outlined text-white/40 text-lg">call</span>
            </div>
        </div>

        <!-- Password Field -->
        <div class="space-y-1.5 mb-4">
            <label class="font-mono text-[11px] font-bold text-[#ffd76a] tracking-wider uppercase block">
                Password
            </label>
            <div class="flex items-center gap-2.5 bg-white/[0.04] border border-white/15 focus-within:border-primary focus-within:shadow-[0_0_16px_rgba(210,187,255,0.25)] rounded-2xl px-4 py-3 transition-all">
                <input id="login-password" name="password" type="password" placeholder="••••••••" required
                    class="flex-1 min-w-0 bg-transparent border-0 text-[#f3edff] placeholder:text-[#c9b6ff]/35 text-base focus:outline-none focus:ring-0 p-0">
                <button type="button" onclick="togglePasswordVisibility('login-password', this)" class="text-white/40 hover:text-white transition">
                    <span class="material-symbols-outlined text-lg">visibility</span>
                </button>
            </div>
        </div>

        <!-- Remember Me Checkbox -->
        <div class="flex items-center justify-between py-1 mb-6 text-xs text-[#c9b6ff]/80">
            <label class="flex items-center gap-2 cursor-pointer select-none">
                <input type="checkbox" name="remember" id="remember" class="rounded bg-white/10 border-white/20 text-primary focus:ring-primary/40">
                <span>Keep me signed in</span>
            </label>
        </div>

        <!-- Submit Button -->
        <button type="submit"
            class="w-full py-3.5 rounded-2xl bg-gradient-to-r from-[#ffd76a] via-[#f4bf32] to-[#d946ef] text-[#1a0b3d] font-display font-extrabold text-base tracking-wide flex items-center justify-center gap-2 shadow-[0_8px_25px_rgba(217,70,239,0.35)] active:scale-95 hover:brightness-105 transition-all cursor-pointer">
            <span>Sign In</span>
            <span class="material-symbols-outlined text-xl font-bold">arrow_forward</span>
        </button>
    </form>

    <!-- Register Link -->
    <div class="text-center mt-6">
        <p class="text-xs text-[#c9b6ff]/70">
            New resident in colony?
            <a href="{{ route('register') }}" class="text-[#ffd76a] font-bold hover:underline ml-1">
                Create an account
            </a>
        </p>
    </div>
    <div class="text-center mt-3">
        <a href="{{ route('superadmin.login') }}" class="text-xs text-[#c9b6ff]/50 hover:text-[#ffd76a]">
            Super-admin sign in
        </a>
    </div>
    <div class="text-center mt-2">
        <a href="{{ route('tenantadmin.login') }}" class="text-xs text-[#c9b6ff]/50 hover:text-[#ffd76a]">
            Colony admin sign in
        </a>
    </div>
</div>

<script>
function togglePasswordVisibility(inputId, btn) {
    const input = document.getElementById(inputId);
    const icon = btn.querySelector('.material-symbols-outlined');
    if (input.type === 'password') {
        input.type = 'text';
        icon.innerText = 'visibility_off';
    } else {
        input.type = 'password';
        icon.innerText = 'visibility';
    }
}
</script>
@endsection
