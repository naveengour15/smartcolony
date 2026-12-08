@extends('layouts.app')

@section('back', route('events.index'))
@section('appbar_title', $event->title)
@section('appbar_sub', 'EVENT DETAILS & CONTRIBUTION')

@section('content')
<div class="space-y-5">
    <!-- Header Box -->
    @include('partials.page-header', [
        'title' => $event->title,
        'subtitle' => 'EVENT DETAILS & CONTRIBUTIONS',
        'badge' => $event->event_date->format('d M Y'),
    ])

    <!-- Event Header Card -->
    <div class="glass-card rounded-3xl overflow-hidden border border-white/15 relative bg-gradient-to-br from-[#ffd76a]/10 via-transparent to-[#7c3aed]/10">
        @if($event->banner_path)
            <div class="relative w-full overflow-hidden border-b border-white/10 bg-[#120a24]">
                <img src="{{ asset('storage/' . $event->banner_path) }}" alt="" aria-hidden="true"
                    class="absolute inset-0 w-full h-full object-cover blur-2xl scale-110 opacity-45 pointer-events-none">
                <img src="{{ asset('storage/' . $event->banner_path) }}" alt="{{ $event->title }}"
                    class="relative z-10 w-full h-auto max-h-[28rem] object-contain mx-auto block">
            </div>
        @endif
        <div class="p-5">
        <div class="flex items-center justify-between gap-2 mb-2">
            <span class="font-mono text-[10px] font-bold uppercase tracking-widest text-[#ffd76a]">
                {{ $event->event_date->format('l, d F Y') }}
            </span>
            <span class="font-mono text-xs font-bold text-emerald-300">
                COLLECTED ₹{{ number_format($event->totalCollected()) }}
            </span>
        </div>

        <h2 class="font-display text-2xl font-black text-[#e8ddff] tracking-tight">{{ $event->title }}</h2>
        <div class="flex items-center gap-1.5 text-xs text-white/60 mt-1">
            <span class="material-symbols-outlined text-sm text-[#ffd76a]">location_on</span>
            <span>{{ $event->location }}</span>
        </div>

        @if($event->description)
            <p class="text-xs text-white/70 mt-3 bg-white/[0.03] p-3 rounded-2xl border border-white/5 leading-relaxed whitespace-pre-line">
                {{ $event->description }}
            </p>
        @endif

        <div class="grid grid-cols-2 gap-3 mt-4 pt-3 border-t border-white/10 font-mono text-xs">
            <div>
                <span class="text-[10px] text-white/40 block">CONTRIBUTION TYPE</span>
                <span class="text-[#ffd76a] font-bold">
                    @if($event->amount_type === 'fixed')
                        ₹{{ number_format($event->amount) }} / Household
                    @else
                        Open Contribution
                    @endif
                </span>
            </div>
            <div class="text-right">
                <span class="text-[10px] text-white/40 block">RSVP STATUS</span>
                <span class="text-emerald-300 font-bold">{{ $event->rsvps_count }} attending</span>
            </div>
        </div>
        </div>
    </div>

    <!-- RSVP Action -->
    <form method="POST" action="{{ route('events.rsvp', $event) }}">
        @csrf
        <button type="submit" @if($userRsvped) disabled @endif
            class="w-full py-3 rounded-2xl font-display font-extrabold text-xs flex items-center justify-center gap-2 transition-all {{ $userRsvped ? 'bg-emerald-500/20 border border-emerald-400/50 text-emerald-300 opacity-90' : 'bg-white/[0.06] border border-white/15 text-[#e8ddff] hover:bg-white/10 active:scale-95' }}">
            <span class="material-symbols-outlined text-base">{{ $userRsvped ? 'how_to_reg' : 'event_available' }}</span>
            <span>{{ $userRsvped ? "You're Attending This Event ✅" : 'Click to RSVP / Confirm Attendance' }}</span>
        </button>
    </form>

    <!-- Payment Submission Card -->
    <div class="glass-card rounded-2xl p-5 border border-white/15 space-y-3.5">
        <div class="flex items-center gap-2 border-b border-white/10 pb-2.5">
            <span class="material-symbols-outlined text-[#ffd76a] text-lg">payment</span>
            <h3 class="font-display text-sm font-bold text-[#e8ddff] uppercase tracking-wider">Contribute / Pay for Event</h3>
        </div>

        <form method="POST" action="{{ route('events.pay', $event) }}" enctype="multipart/form-data" class="space-y-3.5">
            @csrf

            <div>
                <label class="font-mono text-[10.5px] font-bold text-[#ffd76a] tracking-wider uppercase block mb-1">Amount (₹)</label>
                <input name="amount" type="number" step="0.01" required value="{{ $event->amount_type === 'fixed' ? $event->amount : '' }}" placeholder="Enter amount"
                    class="w-full bg-white/[0.04] border border-white/15 focus:border-primary focus:ring-1 focus:ring-primary rounded-xl px-3.5 py-2.5 text-sm font-mono text-[#e8ddff] placeholder:text-white/30 focus:outline-none transition">
            </div>

            <div>
                <label class="font-mono text-[10.5px] font-bold text-[#ffd76a] tracking-wider uppercase block mb-1">Payment Proof Screenshot</label>
                <input type="file" name="proof" accept="image/*"
                    class="w-full text-xs text-white/60 file:mr-3 file:py-2 file:px-3 file:rounded-xl file:border-0 file:text-xs file:font-semibold file:bg-white/10 file:text-white hover:file:bg-white/20">
            </div>

            <button type="submit"
                class="w-full py-3 rounded-2xl bg-gradient-to-r from-[#ffd76a] via-[#f4bf32] to-[#d946ef] text-[#1a0b3d] font-display font-extrabold text-xs flex items-center justify-center gap-2 shadow-[0_8px_25px_rgba(217,70,239,0.35)] active:scale-95 transition-all">
                <span class="material-symbols-outlined text-base font-bold">send</span>
                <span>Submit Payment Proof</span>
            </button>
        </form>
    </div>

    <!-- Admin Approval Section for Event Payments -->
    @if(auth()->user()->canPermission('Manage events'))
        <div class="glass-card rounded-2xl p-4 border border-white/15 space-y-3">
            <div class="flex justify-between items-center pb-2 border-b border-white/10">
                <div class="flex items-center gap-2">
                    <span class="material-symbols-outlined text-amber-300 text-lg">pending_actions</span>
                    <h3 class="font-display font-bold text-xs text-[#e8ddff] uppercase tracking-wider">Pending Payment Proofs</h3>
                </div>
                <span class="font-mono text-[10px] text-amber-300 font-bold">
                    {{ $event->payments->where('status','pending')->count() }} PENDING
                </span>
            </div>

            <div class="space-y-2.5">
                @forelse($event->payments->where('status','pending') as $p)
                    <div class="p-3 rounded-xl bg-white/[0.03] border border-white/10 space-y-2">
                        <div class="flex justify-between items-start">
                            <div>
                                <div class="font-display font-bold text-xs text-[#e8ddff]">{{ $p->user->name }}</div>
                                <div class="text-[11px] text-white/50">House {{ $p->user->house_no }}</div>
                            </div>
                            <span class="font-mono text-xs font-bold text-[#ffd76a]">₹{{ number_format($p->amount) }}</span>
                        </div>

                        @if($p->proof_path)
                            <div class="text-xs">
                                <a href="{{ asset('storage/'.$p->proof_path) }}" target="_blank" class="text-primary hover:underline flex items-center gap-1 font-mono text-[11px]">
                                    <span class="material-symbols-outlined text-sm">attachment</span> View Attached Screenshot
                                </a>
                            </div>
                        @endif

                        <div class="flex gap-2 pt-1">
                            <form method="POST" action="{{ route('events.payments.approve', $p) }}" class="flex-1">
                                @csrf
                                <button type="submit" class="w-full py-1.5 rounded-lg bg-emerald-500/20 border border-emerald-400/50 text-emerald-300 text-xs font-bold flex items-center justify-center gap-1">
                                    <span class="material-symbols-outlined text-sm">check</span> Approve
                                </button>
                            </form>
                            <form method="POST" action="{{ route('events.payments.reject', $p) }}" class="flex-1">
                                @csrf
                                <input type="hidden" name="reason" value="Not verified">
                                <button type="submit" class="w-full py-1.5 rounded-lg bg-rose-500/20 border border-rose-500/50 text-rose-300 text-xs font-bold flex items-center justify-center gap-1">
                                    <span class="material-symbols-outlined text-sm">close</span> Reject
                                </button>
                            </form>
                        </div>
                    </div>
                @empty
                    <div class="text-center py-2 text-xs text-white/40">No pending payments for approval</div>
                @endforelse
            </div>
        </div>
    @endif

    <!-- Payment History -->
    <div class="glass-card rounded-2xl p-4 border border-white/10 space-y-3">
        <div class="flex items-center gap-2 pb-2 border-b border-white/10">
            <span class="material-symbols-outlined text-emerald-300 text-lg">receipt_long</span>
            <h3 class="font-display font-bold text-xs text-[#e8ddff] uppercase tracking-wider">Approved Contributions</h3>
        </div>

        <div class="space-y-2">
            @forelse($event->payments->where('status','approved') as $p)
                <div class="flex justify-between items-center py-1.5 border-b border-white/5 last:border-0 font-mono text-xs">
                    <div>
                        <span class="text-[#e8ddff] font-semibold">{{ $p->user->name }}</span>
                        <span class="text-white/40 text-[10px] block">House {{ $p->user->house_no }} · {{ optional($p->paid_at)->format('d M Y') }}</span>
                    </div>
                    <span class="text-emerald-300 font-bold">₹{{ number_format($p->amount) }}</span>
                </div>
            @empty
                <div class="text-center py-2 text-xs text-white/40">No confirmed payments yet</div>
            @endforelse
        </div>
    </div>

</div>
@endsection
