@extends('layouts.app')

@section('back', route('services.index'))
@section('appbar_title', 'Add Provider')
@section('appbar_sub', 'SERVICE PROVIDER DIRECTORY')

@section('content')
<div class="space-y-5">
    <!-- Header Box -->
    @include('partials.page-header', [
        'title' => 'Add Provider',
        'subtitle' => 'SERVICE PROVIDER DIRECTORY',
    ])

    <form method="POST" action="{{ route('services.store') }}" class="space-y-4">
        @csrf

        <div class="glass-card rounded-2xl p-5 border border-white/15 space-y-3.5">
            <div>
                <label class="font-mono text-[10.5px] font-bold text-[#ffd76a] tracking-wider uppercase block mb-1">Provider Full Name</label>
                <input name="name" value="{{ old('name') }}" placeholder="e.g. Suresh Electrician" required
                    class="w-full bg-white/[0.04] border border-white/15 focus:border-primary focus:ring-1 focus:ring-primary rounded-xl px-3.5 py-2.5 text-sm text-[#e8ddff] placeholder:text-white/30 focus:outline-none transition">
            </div>

            <div>
                <label class="font-mono text-[10.5px] font-bold text-[#ffd76a] tracking-wider uppercase block mb-1">Service Category</label>
                <input name="category" value="{{ old('category') }}" placeholder="e.g. Plumber, Electrician, Carpenter, AC Repair" required
                    class="w-full bg-white/[0.04] border border-white/15 focus:border-primary focus:ring-1 focus:ring-primary rounded-xl px-3.5 py-2.5 text-sm text-[#e8ddff] placeholder:text-white/30 focus:outline-none transition">
            </div>

            <div>
                <label class="font-mono text-[10.5px] font-bold text-[#ffd76a] tracking-wider uppercase block mb-1">Phone Number</label>
                <input name="phone" type="tel" value="{{ old('phone') }}" placeholder="10-digit mobile" required
                    class="w-full bg-white/[0.04] border border-white/15 focus:border-primary focus:ring-1 focus:ring-primary rounded-xl px-3.5 py-2.5 text-sm font-mono text-[#e8ddff] placeholder:text-white/30 focus:outline-none transition">
            </div>
        </div>

        <button type="submit"
            class="w-full py-3.5 rounded-2xl bg-gradient-to-r from-[#ffd76a] via-[#f4bf32] to-[#d946ef] text-[#1a0b3d] font-display font-extrabold text-base tracking-wide flex items-center justify-center gap-2 shadow-[0_8px_25px_rgba(217,70,239,0.35)] active:scale-95 hover:brightness-105 transition-all cursor-pointer">
            <span class="material-symbols-outlined text-xl font-bold">person_add</span>
            <span>Save Provider</span>
        </button>
    </form>
</div>
@endsection
