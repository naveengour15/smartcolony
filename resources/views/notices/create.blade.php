@extends('layouts.app')

@section('back', route('notices.index'))
@section('appbar_title', 'Post Notice')
@section('appbar_sub', 'COMMUNITY BROADCAST')

@section('content')
<div class="space-y-5">
    <!-- Header Box -->
    @include('partials.page-header', [
        'title' => 'Post Notice',
        'subtitle' => 'COMMUNITY BROADCAST',
    ])

    <form method="POST" action="{{ route('notices.store') }}" class="space-y-4">
        @csrf

        <div class="glass-card rounded-2xl p-5 border border-white/15 space-y-3.5">
            <div>
                <label class="font-mono text-[10.5px] font-bold text-[#ffd76a] tracking-wider uppercase block mb-1">Notice Category / Tag</label>
                <select name="tag" required
                    class="w-full bg-[#1e1638] border border-white/15 focus:border-primary focus:ring-1 focus:ring-primary rounded-xl px-3.5 py-2.5 text-sm text-[#e8ddff] focus:outline-none transition">
                    <option value="Notice" class="bg-[#1e1638]">General Notice</option>
                    <option value="Urgent" class="bg-[#1e1638]">Urgent / Important</option>
                    <option value="Maintenance" class="bg-[#1e1638]">Maintenance Alert</option>
                    <option value="Event" class="bg-[#1e1638]">Community Event</option>
                    <option value="Security" class="bg-[#1e1638]">Security Advisory</option>
                </select>
            </div>

            <div>
                <label class="font-mono text-[10.5px] font-bold text-[#ffd76a] tracking-wider uppercase block mb-1">Notice Headline</label>
                <input name="title" value="{{ old('title') }}" placeholder="e.g. Scheduled Water Tank Cleaning Tomorrow" required
                    class="w-full bg-white/[0.04] border border-white/15 focus:border-primary focus:ring-1 focus:ring-primary rounded-xl px-3.5 py-2.5 text-sm text-[#e8ddff] placeholder:text-white/30 focus:outline-none transition">
            </div>

            <div>
                <label class="font-mono text-[10.5px] font-bold text-[#ffd76a] tracking-wider uppercase block mb-1">Notice Content / Body</label>
                <textarea name="body" rows="5" placeholder="Write full details, timings, instructions for residents..." required
                    class="w-full bg-white/[0.04] border border-white/15 focus:border-primary focus:ring-1 focus:ring-primary rounded-xl px-3.5 py-2 text-sm text-[#e8ddff] placeholder:text-white/30 focus:outline-none transition resize-none">{{ old('body') }}</textarea>
            </div>
        </div>

        <button type="submit"
            class="w-full py-3.5 rounded-2xl bg-gradient-to-r from-[#ffd76a] via-[#f4bf32] to-[#d946ef] text-[#1a0b3d] font-display font-extrabold text-base tracking-wide flex items-center justify-center gap-2 shadow-[0_8px_25px_rgba(217,70,239,0.35)] active:scale-95 hover:brightness-105 transition-all cursor-pointer">
            <span class="material-symbols-outlined text-xl font-bold">campaign</span>
            <span>Broadcast Notice</span>
        </button>
    </form>
</div>
@endsection
