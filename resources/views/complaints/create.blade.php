@extends('layouts.app')

@section('back', route('complaints.index'))
@section('appbar_title', 'Raise Complaint')
@section('appbar_sub', 'NEW SERVICE TICKET')

@section('content')
<div class="space-y-5">
    <!-- Header Box -->
    @include('partials.page-header', [
        'title' => 'Raise Complaint',
        'subtitle' => 'NEW SERVICE TICKET',
    ])

    <form method="POST" enctype="multipart/form-data" action="{{ route('complaints.store') }}" class="space-y-4">
        @csrf

        <div class="glass-card rounded-2xl p-5 border border-white/15 space-y-3.5">
            <div>
                <label class="font-mono text-[10.5px] font-bold text-[#ffd76a] tracking-wider uppercase block mb-1">Issue Category</label>
                <select name="category" required
                    class="w-full bg-[#1e1638] border border-white/15 focus:border-primary focus:ring-1 focus:ring-primary rounded-xl px-3.5 py-2.5 text-sm text-[#e8ddff] focus:outline-none transition">
                    <option value="plumbing" class="bg-[#1e1638]">Plumbing / Water Leakage</option>
                    <option value="electrical" class="bg-[#1e1638]">Electrical & Wiring</option>
                    <option value="generator" class="bg-[#1e1638]">Power Backup / Generator</option>
                    <option value="other" class="bg-[#1e1638]">Other Colony Issue</option>
                </select>
            </div>

            <div>
                <label class="font-mono text-[10.5px] font-bold text-[#ffd76a] tracking-wider uppercase block mb-1">Subject / Summary</label>
                <input name="title" value="{{ old('title') }}" placeholder="e.g. Water leakage in bathroom pipe" required
                    class="w-full bg-white/[0.04] border border-white/15 focus:border-primary focus:ring-1 focus:ring-primary rounded-xl px-3.5 py-2.5 text-sm text-[#e8ddff] placeholder:text-white/30 focus:outline-none transition">
            </div>

            <div>
                <label class="font-mono text-[10.5px] font-bold text-[#ffd76a] tracking-wider uppercase block mb-1">Detailed Description</label>
                <textarea name="description" rows="4" placeholder="Describe the issue, location, and any urgent notes..."
                    class="w-full bg-white/[0.04] border border-white/15 focus:border-primary focus:ring-1 focus:ring-primary rounded-xl px-3.5 py-2 text-sm text-[#e8ddff] placeholder:text-white/30 focus:outline-none transition resize-none">{{ old('description') }}</textarea>
            </div>

            <div>
                <label for="complaint-image" class="font-mono text-[10.5px] font-bold text-[#ffd76a] tracking-wider uppercase block mb-1">Attach Image (Optional)</label>
                <input id="complaint-image" type="file" name="image" accept="image/jpeg,image/png,image/webp"
                    class="w-full bg-white/[0.04] border border-white/15 rounded-xl px-3.5 py-2 text-xs text-[#e8ddff] file:mr-3 file:rounded-lg file:border-0 file:bg-primary/20 file:px-3 file:py-1.5 file:text-xs file:font-bold file:text-primary">
                <p class="mt-1 text-[10px] text-white/40">JPG, PNG or WebP; maximum 5 MB.</p>
            </div>
        </div>

        <button type="submit"
            class="w-full py-3.5 rounded-2xl bg-gradient-to-r from-[#ffd76a] via-[#f4bf32] to-[#d946ef] text-[#1a0b3d] font-display font-extrabold text-base tracking-wide flex items-center justify-center gap-2 shadow-[0_8px_25px_rgba(217,70,239,0.35)] active:scale-95 hover:brightness-105 transition-all cursor-pointer">
            <span class="material-symbols-outlined text-xl font-bold">send</span>
            <span>Submit Ticket</span>
        </button>
    </form>
</div>
@endsection
