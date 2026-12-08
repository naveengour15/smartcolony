@extends('layouts.app')

@section('back', route('parking.index'))
@section('appbar_title', 'Add Parking Slot')
@section('appbar_sub', 'VEHICLE BAY CONFIGURATION')

@section('content')
<div class="space-y-5">
    <!-- Header Box -->
    @include('partials.page-header', [
        'title' => 'Add Parking Slot',
        'subtitle' => 'VEHICLE BAY CONFIGURATION',
    ])

    <form method="POST" action="{{ route('parking.store') }}" class="space-y-4">
        @csrf

        <div class="glass-card rounded-2xl p-5 border border-white/15 space-y-3.5">
            <div>
                <label class="font-mono text-[10.5px] font-bold text-[#ffd76a] tracking-wider uppercase block mb-1">Slot Identifier</label>
                <input name="slot_no" value="{{ old('slot_no') }}" placeholder="e.g. P-102 or B-44" required
                    class="w-full bg-white/[0.04] border border-white/15 focus:border-primary focus:ring-1 focus:ring-primary rounded-xl px-3.5 py-2.5 text-sm font-mono text-[#e8ddff] placeholder:text-white/30 focus:outline-none transition">
            </div>

            <div>
                <label class="font-mono text-[10.5px] font-bold text-[#ffd76a] tracking-wider uppercase block mb-1">Assign to Resident</label>
                <select name="user_id"
                    class="w-full bg-[#1e1638] border border-white/15 focus:border-primary focus:ring-1 focus:ring-primary rounded-xl px-3.5 py-2.5 text-sm text-[#e8ddff] focus:outline-none transition">
                    <option value="" class="bg-[#1e1638]">— Unassigned / Vacant —</option>
                    @foreach($residents as $r)
                        <option value="{{ $r->id }}" class="bg-[#1e1638]">{{ $r->name }} (House {{ $r->house_no }})</option>
                    @endforeach
                </select>
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="font-mono text-[10.5px] font-bold text-[#ffd76a] tracking-wider uppercase block mb-1">House No.</label>
                    <input name="house_no" value="{{ old('house_no') }}" placeholder="e.g. 102"
                        class="w-full bg-white/[0.04] border border-white/15 focus:border-primary focus:ring-1 focus:ring-primary rounded-xl px-3.5 py-2.5 text-sm text-[#e8ddff] placeholder:text-white/30 focus:outline-none transition">
                </div>
                <div>
                    <label class="font-mono text-[10.5px] font-bold text-[#ffd76a] tracking-wider uppercase block mb-1">Vehicle Type</label>
                    <select name="type"
                        class="w-full bg-[#1e1638] border border-white/15 focus:border-primary focus:ring-1 focus:ring-primary rounded-xl px-3.5 py-2.5 text-sm text-[#e8ddff] focus:outline-none transition">
                        <option value="car" class="bg-[#1e1638]">Car (4-Wheeler)</option>
                        <option value="bike" class="bg-[#1e1638]">Bike (2-Wheeler)</option>
                        <option value="other" class="bg-[#1e1638]">EV / Other</option>
                    </select>
                </div>
            </div>

            <div>
                <label class="font-mono text-[10.5px] font-bold text-[#ffd76a] tracking-wider uppercase block mb-1">Vehicle Registration Number</label>
                <input name="vehicle_no" value="{{ old('vehicle_no') }}" placeholder="e.g. DL 01 AB 1234"
                    class="w-full bg-white/[0.04] border border-white/15 focus:border-primary focus:ring-1 focus:ring-primary rounded-xl px-3.5 py-2.5 text-sm font-mono text-[#e8ddff] placeholder:text-white/30 focus:outline-none transition">
            </div>
        </div>

        <button type="submit"
            class="w-full py-3.5 rounded-2xl bg-gradient-to-r from-[#ffd76a] via-[#f4bf32] to-[#d946ef] text-[#1a0b3d] font-display font-extrabold text-base tracking-wide flex items-center justify-center gap-2 shadow-[0_8px_25px_rgba(217,70,239,0.35)] active:scale-95 hover:brightness-105 transition-all cursor-pointer">
            <span class="material-symbols-outlined text-xl font-bold">local_parking</span>
            <span>Save Parking Slot</span>
        </button>
    </form>
</div>
@endsection
