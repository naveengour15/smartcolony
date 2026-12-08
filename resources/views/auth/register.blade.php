@extends('layouts.app')

@section('title', 'Resident Registration')

@section('content')
<div class="min-h-[85vh] flex flex-col justify-center px-2 py-4 relative z-10">

    <!-- Logo & Header -->
    <div class="flex flex-col items-center mb-6 text-center">
        <div class="w-16 h-16 mb-3 rounded-2xl bg-gradient-to-tr from-[#ffd76a] via-[#f4bf32] to-[#7c3aed] flex items-center justify-center font-display font-black text-[#1a0b3d] text-3xl shadow-[0_0_25px_rgba(244,191,50,0.35)] ring-4 ring-white/10">
            A
        </div>
        <h1 class="font-display text-2xl font-extrabold tracking-tight text-[#e8ddff]">Resident Registration</h1>
        <p class="text-[12.5px] font-medium text-[#c9b6ff]/70 tracking-wide mt-0.5">Your application will be sent to society admin for approval</p>
    </div>

    <!-- Registration Form -->
    <form method="POST" action="{{ route('register.store') }}" class="space-y-4">
        @csrf

        <!-- Personal Details Card -->
        <div class="glass-card rounded-2xl p-5 border border-white/15 space-y-3.5">
            <div class="flex items-center gap-2 border-b border-white/10 pb-2.5">
                <span class="material-symbols-outlined text-[#ffd76a] text-lg">person</span>
                <h2 class="font-display text-sm font-bold text-[#e8ddff] uppercase tracking-wider">Personal Details</h2>
            </div>

            <div>
                <label class="font-mono text-[10.5px] font-bold text-[#ffd76a] tracking-wider uppercase block mb-1">Full Name</label>
                <input name="name" value="{{ old('name') }}" placeholder="e.g. Rahul Sharma" required
                    class="w-full bg-white/[0.04] border border-white/15 focus:border-primary focus:ring-1 focus:ring-primary rounded-xl px-3.5 py-2.5 text-sm text-[#e8ddff] placeholder:text-white/30 focus:outline-none transition">
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="font-mono text-[10.5px] font-bold text-[#ffd76a] tracking-wider uppercase block mb-1">Mobile (+91)</label>
                    <div class="flex items-center bg-white/[0.04] border border-white/15 focus-within:border-primary focus-within:ring-1 focus-within:ring-primary rounded-xl px-3 py-2.5 transition">
                        <span class="font-mono text-xs font-bold text-[#ffd76a] mr-2">+91</span>
                        <input name="mobile" type="tel" inputmode="numeric" maxlength="10" value="{{ old('mobile') }}" placeholder="9876543210" required
                            class="w-full bg-transparent border-0 text-sm font-mono text-[#e8ddff] placeholder:text-white/30 focus:outline-none focus:ring-0 p-0">
                    </div>
                </div>

                <div>
                    <label class="font-mono text-[10.5px] font-bold text-[#ffd76a] tracking-wider uppercase block mb-1">Email <span class="font-normal opacity-60">(Optional)</span></label>
                    <input name="email" type="email" value="{{ old('email') }}" placeholder="rahul@example.com"
                        class="w-full bg-white/[0.04] border border-white/15 focus:border-primary focus:ring-1 focus:ring-primary rounded-xl px-3.5 py-2.5 text-sm text-[#e8ddff] placeholder:text-white/30 focus:outline-none transition">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="font-mono text-[10.5px] font-bold text-[#ffd76a] tracking-wider uppercase block mb-1">Password</label>
                    <input name="password" type="password" placeholder="••••••••" required
                        class="w-full bg-white/[0.04] border border-white/15 focus:border-primary focus:ring-1 focus:ring-primary rounded-xl px-3.5 py-2.5 text-sm text-[#e8ddff] placeholder:text-white/30 focus:outline-none transition">
                </div>
                <div>
                    <label class="font-mono text-[10.5px] font-bold text-[#ffd76a] tracking-wider uppercase block mb-1">Confirm Password</label>
                    <input name="password_confirmation" type="password" placeholder="••••••••" required
                        class="w-full bg-white/[0.04] border border-white/15 focus:border-primary focus:ring-1 focus:ring-primary rounded-xl px-3.5 py-2.5 text-sm text-[#e8ddff] placeholder:text-white/30 focus:outline-none transition">
                </div>
            </div>
        </div>

        <!-- Residence Details Card -->
        <div class="glass-card rounded-2xl p-5 border border-white/15 space-y-3.5">
            <div class="flex items-center gap-2 border-b border-white/10 pb-2.5">
                <span class="material-symbols-outlined text-[#00E5A0] text-lg">home</span>
                <h2 class="font-display text-sm font-bold text-[#e8ddff] uppercase tracking-wider">Residence Details</h2>
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="font-mono text-[10.5px] font-bold text-[#ffd76a] tracking-wider uppercase block mb-1">House / Flat No.</label>
                    <input name="house_no" value="{{ old('house_no') }}" placeholder="e.g. 402" required
                        class="w-full bg-white/[0.04] border border-white/15 focus:border-primary focus:ring-1 focus:ring-primary rounded-xl px-3.5 py-2.5 text-sm text-[#e8ddff] placeholder:text-white/30 focus:outline-none transition">
                </div>
                <div>
                    <label class="font-mono text-[10.5px] font-bold text-[#ffd76a] tracking-wider uppercase block mb-1">Block / Wing</label>
                    <input name="block" value="{{ old('block') }}" placeholder="e.g. B"
                        class="w-full bg-white/[0.04] border border-white/15 focus:border-primary focus:ring-1 focus:ring-primary rounded-xl px-3.5 py-2.5 text-sm text-[#e8ddff] placeholder:text-white/30 focus:outline-none transition">
                </div>
            </div>

            <div>
                <label class="font-mono text-[10.5px] font-bold text-[#ffd76a] tracking-wider uppercase block mb-1">Number of Family Members</label>
                <input name="members_count" type="number" min="1" value="{{ old('members_count', 1) }}"
                    class="w-full bg-white/[0.04] border border-white/15 focus:border-primary focus:ring-1 focus:ring-primary rounded-xl px-3.5 py-2.5 text-sm text-[#e8ddff] placeholder:text-white/30 focus:outline-none transition">
            </div>

            <div>
                <label class="font-mono text-[10.5px] font-bold text-[#ffd76a] tracking-wider uppercase block mb-1">Address Details</label>
                <textarea name="address" rows="2" placeholder="House no, Street, Lane..."
                    class="w-full bg-white/[0.04] border border-white/15 focus:border-primary focus:ring-1 focus:ring-primary rounded-xl px-3.5 py-2 text-sm text-[#e8ddff] placeholder:text-white/30 focus:outline-none transition resize-none">{{ old('address') }}</textarea>
            </div>
        </div>

        <!-- Submit Button -->
        <button type="submit"
            class="w-full py-3.5 rounded-2xl bg-gradient-to-r from-[#ffd76a] via-[#f4bf32] to-[#d946ef] text-[#1a0b3d] font-display font-extrabold text-base tracking-wide flex items-center justify-center gap-2 shadow-[0_8px_25px_rgba(217,70,239,0.35)] active:scale-95 hover:brightness-105 transition-all cursor-pointer">
            <span>Submit Registration</span>
            <span class="material-symbols-outlined text-xl font-bold">how_to_reg</span>
        </button>
    </form>

    <!-- Sign In Link -->
    <div class="text-center mt-5 mb-3">
        <p class="text-xs text-[#c9b6ff]/70">
            Already registered?
            <a href="{{ route('login') }}" class="text-[#ffd76a] font-bold hover:underline ml-1">
                Sign In
            </a>
        </p>
    </div>
</div>
@endsection
