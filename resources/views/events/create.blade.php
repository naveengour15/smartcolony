@extends('layouts.app')

@section('back', route('events.index'))
@section('appbar_title', 'Create Event')
@section('appbar_sub', 'NEW COMMUNITY EVENT')

@section('content')
    <div class="space-y-5">
        <!-- Header Box -->
        @include('partials.page-header', [
            'title' => 'Create Event',
            'subtitle' => 'COMMUNITY CELEBRATION & GATHERING',
        ])

        <form method="POST" action="{{ route('events.store') }}" enctype="multipart/form-data" class="space-y-4">
            @csrf

            <div class="glass-card rounded-2xl p-5 border border-white/15 space-y-3.5">
                <div>
                    <label class="font-mono text-[10.5px] font-bold text-[#ffd76a] tracking-wider uppercase block mb-1">Event
                        Title</label>
                    <input name="title" value="{{ old('title') }}" placeholder="e.g. Diwali Mela & Fireworks" required
                        class="w-full bg-white/[0.04] border border-white/15 focus:border-primary focus:ring-1 focus:ring-primary rounded-xl px-3.5 py-2.5 text-sm text-[#e8ddff] placeholder:text-white/30 focus:outline-none transition">
                </div>

                <div>
                    <label
                        class="font-mono text-[10.5px] font-bold text-[#ffd76a] tracking-wider uppercase block mb-1">Description
                        & Details</label>
                    <textarea name="description" rows="3" placeholder="Event schedule, venue rules, food arrangements..."
                        class="w-full bg-white/[0.04] border border-white/15 focus:border-primary focus:ring-1 focus:ring-primary rounded-xl px-3.5 py-2 text-sm text-[#e8ddff] placeholder:text-white/30 focus:outline-none transition resize-none">{{ old('description') }}</textarea>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label
                            class="font-mono text-[10.5px] font-bold text-[#ffd76a] tracking-wider uppercase block mb-1">Event
                            Location</label>
                        <input name="location" value="{{ old('location', 'Shingapore Radhakunj Community Park') }}"
                            placeholder="Location"
                            class="w-full bg-white/[0.04] border border-white/15 focus:border-primary focus:ring-1 focus:ring-primary rounded-xl px-3.5 py-2.5 text-sm text-[#e8ddff] placeholder:text-white/30 focus:outline-none transition">
                    </div>
                    <div>
                        <label
                            class="font-mono text-[10.5px] font-bold text-[#ffd76a] tracking-wider uppercase block mb-1">Event
                            Date</label>
                        <input name="event_date" type="date"
                            value="{{ old('event_date', now()->addDays(7)->format('Y-m-d')) }}" required
                            class="w-full bg-white/[0.04] border border-white/15 focus:border-primary focus:ring-1 focus:ring-primary rounded-xl px-3.5 py-2.5 text-sm text-[#e8ddff] focus:outline-none transition">
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label
                            class="font-mono text-[10.5px] font-bold text-[#ffd76a] tracking-wider uppercase block mb-1">Amount
                            Contribution Type</label>
                        <select name="amount_type" id="amount_type"
                            onchange="document.getElementById('amount-field').style.display = this.value==='fixed' ? 'block':'none';"
                            class="w-full bg-[#1e1638] border border-white/15 focus:border-primary focus:ring-1 focus:ring-primary rounded-xl px-3.5 py-2.5 text-sm text-[#e8ddff] focus:outline-none transition">
                            <option value="fixed" class="bg-[#1e1638]">Fixed Per Household</option>
                            <option value="open" class="bg-[#1e1638]">Open / Optional Contribution</option>
                        </select>
                    </div>
                    <div id="amount-field">
                        <label
                            class="font-mono text-[10.5px] font-bold text-[#ffd76a] tracking-wider uppercase block mb-1">Amount
                            (₹)</label>
                        <input name="amount" type="number" step="0.01" value="{{ old('amount', 500) }}"
                            placeholder="e.g. 500"
                            class="w-full bg-white/[0.04] border border-white/15 focus:border-primary focus:ring-1 focus:ring-primary rounded-xl px-3.5 py-2.5 text-sm font-mono text-[#e8ddff] placeholder:text-white/30 focus:outline-none transition">
                    </div>
                </div>

                <div>
                    <label for="event-banner"
                        class="font-mono text-[10.5px] font-bold text-[#ffd76a] tracking-wider uppercase block mb-1">Event
                        Banner (Optional)</label>
                    <input id="event-banner" type="file" name="banner" accept="image/jpeg,image/png,image/webp"
                        onchange="previewEventBanner(this)"
                        class="w-full bg-white/[0.04] border border-white/15 rounded-xl px-3.5 py-2 text-xs text-[#e8ddff] file:mr-3 file:rounded-lg file:border-0 file:bg-primary/20 file:px-3 file:py-1.5 file:text-xs file:font-bold file:text-primary">
                    <p class="mt-1 text-[10px] text-white/40">JPG, PNG or WebP; maximum 5 MB.</p>
                    @error('banner')
                        <p class="mt-1 text-xs text-rose-400">{{ $message }}</p>
                    @enderror
                    <div id="banner-preview-wrap"
                        class="hidden mt-2.5 relative rounded-xl overflow-hidden border border-white/15">
                        <img id="banner-preview-img" src="" alt="Banner preview" class="w-full h-36 object-cover">
                        <button type="button" onclick="clearEventBanner()"
                            class="absolute top-2 right-2 px-2.5 py-1 rounded-lg bg-black/60 backdrop-blur-md border border-white/20 text-[11px] font-bold text-white hover:bg-black/80 transition cursor-pointer">
                            Remove
                        </button>
                    </div>
                </div>
            </div>

            <div class="glass-card rounded-2xl p-5 border border-white/15 space-y-3.5">
                <div class="flex items-center gap-2 border-b border-white/10 pb-2.5">
                    <span class="material-symbols-outlined text-[#ffd76a] text-lg">contact_phone</span>
                    <h3 class="font-display text-sm font-bold text-[#e8ddff] uppercase tracking-wider">Organiser Details
                        (Optional)</h3>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label
                            class="font-mono text-[10.5px] font-bold text-[#ffd76a] tracking-wider uppercase block mb-1">Organiser
                            Name</label>
                        <input name="organiser_name" value="{{ old('organiser_name') }}" placeholder="e.g. Amit Verma"
                            class="w-full bg-white/[0.04] border border-white/15 focus:border-primary focus:ring-1 focus:ring-primary rounded-xl px-3.5 py-2.5 text-sm text-[#e8ddff] placeholder:text-white/30 focus:outline-none transition">
                    </div>
                    <div>
                        <label
                            class="font-mono text-[10.5px] font-bold text-[#ffd76a] tracking-wider uppercase block mb-1">Organiser
                            Mobile</label>
                        <input name="organiser_mobile" type="tel" value="{{ old('organiser_mobile') }}"
                            placeholder="10-digit mobile"
                            class="w-full bg-white/[0.04] border border-white/15 focus:border-primary focus:ring-1 focus:ring-primary rounded-xl px-3.5 py-2.5 text-sm font-mono text-[#e8ddff] placeholder:text-white/30 focus:outline-none transition">
                    </div>
                </div>
            </div>

            <button type="submit"
                class="w-full py-3.5 rounded-2xl bg-gradient-to-r from-[#ffd76a] via-[#f4bf32] to-[#d946ef] text-[#1a0b3d] font-display font-extrabold text-base tracking-wide flex items-center justify-center gap-2 shadow-[0_8px_25px_rgba(217,70,239,0.35)] active:scale-95 hover:brightness-105 transition-all cursor-pointer">
                <span class="material-symbols-outlined text-xl font-bold">celebration</span>
                <span>Publish Event</span>
            </button>
        </form>
    </div>

    <script>
        function previewEventBanner(input) {
            const wrap = document.getElementById('banner-preview-wrap');
            const img = document.getElementById('banner-preview-img');
            if (input.files && input.files[0]) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    img.src = e.target.result;
                    wrap.classList.remove('hidden');
                };
                reader.readAsDataURL(input.files[0]);
            } else {
                wrap.classList.add('hidden');
                img.src = '';
            }
        }

        function clearEventBanner() {
            const input = document.getElementById('event-banner');
            const wrap = document.getElementById('banner-preview-wrap');
            const img = document.getElementById('banner-preview-img');
            input.value = '';
            img.src = '';
            wrap.classList.add('hidden');
        }
    </script>
@endsection
