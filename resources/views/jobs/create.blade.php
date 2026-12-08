@extends('layouts.app')

@section('back', route('jobs.index'))
@section('appbar_title', 'Post to Job Portal')
@section('appbar_sub', 'COMMUNITY CLASSIFIED')

@section('content')
<div class="space-y-5">
    <!-- Header Box -->
    @include('partials.page-header', [
        'title' => 'Post to Job Board',
        'subtitle' => 'COMMUNITY CLASSIFIED & EMPLOYMENT',
    ])

    <form method="POST" action="{{ route('jobs.store') }}" class="space-y-4">
        @csrf

        <div class="glass-card rounded-2xl p-5 border border-white/15 space-y-3.5">
            <div>
                <label class="font-mono text-[10.5px] font-bold text-[#ffd76a] tracking-wider uppercase block mb-1">Listing Type</label>
                <select name="type" required
                    class="w-full bg-[#1e1638] border border-white/15 focus:border-primary focus:ring-1 focus:ring-primary rounded-xl px-3.5 py-2.5 text-sm text-[#e8ddff] focus:outline-none transition">
                    <option value="job" class="bg-[#1e1638]">Job / Requirement (e.g. Need Maid, Driver, Tutor)</option>
                    <option value="service" class="bg-[#1e1638]">Service Offered (e.g. Available for Math Tuition, Bakery)</option>
                </select>
            </div>

            <div>
                <label class="font-mono text-[10.5px] font-bold text-[#ffd76a] tracking-wider uppercase block mb-1">Listing Title</label>
                <input name="title" value="{{ old('title') }}" placeholder="e.g. Full-time Cook needed for Block B" required
                    class="w-full bg-white/[0.04] border border-white/15 focus:border-primary focus:ring-1 focus:ring-primary rounded-xl px-3.5 py-2.5 text-sm text-[#e8ddff] placeholder:text-white/30 focus:outline-none transition">
            </div>

            <div>
                <label class="font-mono text-[10.5px] font-bold text-[#ffd76a] tracking-wider uppercase block mb-1">Description & Requirements</label>
                <textarea name="description" rows="3" placeholder="Timings, expected salary / charges, prerequisites..."
                    class="w-full bg-white/[0.04] border border-white/15 focus:border-primary focus:ring-1 focus:ring-primary rounded-xl px-3.5 py-2 text-sm text-[#e8ddff] placeholder:text-white/30 focus:outline-none transition resize-none">{{ old('description') }}</textarea>
            </div>

            <div>
                <label class="font-mono text-[10.5px] font-bold text-[#ffd76a] tracking-wider uppercase block mb-1">Contact Phone / Details</label>
                <input name="contact" value="{{ old('contact', auth()->user()->mobile) }}" placeholder="Phone or email" required
                    class="w-full bg-white/[0.04] border border-white/15 focus:border-primary focus:ring-1 focus:ring-primary rounded-xl px-3.5 py-2.5 text-sm font-mono text-[#e8ddff] placeholder:text-white/30 focus:outline-none transition">
            </div>
        </div>

        <button type="submit"
            class="w-full py-3.5 rounded-2xl bg-gradient-to-r from-[#ffd76a] via-[#f4bf32] to-[#d946ef] text-[#1a0b3d] font-display font-extrabold text-base tracking-wide flex items-center justify-center gap-2 shadow-[0_8px_25px_rgba(217,70,239,0.35)] active:scale-95 hover:brightness-105 transition-all cursor-pointer">
            <span class="material-symbols-outlined text-xl font-bold">post_add</span>
            <span>Publish Listing</span>
        </button>
    </form>
</div>
@endsection
