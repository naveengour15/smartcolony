@extends('layouts.app')

@section('back', route('dashboard'))
@section('appbar_title', 'My Profile')
@section('appbar_sub', 'RESIDENT ACCOUNT & DETAILS')

@section('content')
    <div class="space-y-5">
        <!-- Header Box -->
        @include('partials.page-header', [
            'title' => 'My Profile',
            'subtitle' => 'RESIDENT ACCOUNT & DETAILS',
            'badge' => strtoupper($user->role),
        ])

        <!-- Profile Header Banner Card -->
        <div
            class="glass-card rounded-3xl p-6 border border-white/15 relative overflow-hidden text-center bg-gradient-to-b from-white/[0.08] to-transparent shadow-2xl">

            <!-- Avatar Ring with Live Preview & Upload Button -->
            <div class="relative inline-block mb-3 group">
                <div
                    class="w-24 h-24 rounded-full p-1 bg-gradient-to-tr from-[#ffd76a] via-[#f4bf32] to-[#7c3aed] shadow-[0_0_25px_rgba(244,191,50,0.35)]">
                    <div id="avatar-container"
                        class="w-full h-full rounded-full overflow-hidden bg-[#160d2f] flex items-center justify-center relative">
                        @if ($user->photo_path)
                            <img id="avatar-preview-img" src="{{ asset('storage/' . $user->photo_path) }}"
                                alt="{{ $user->name }}" class="w-full h-full object-cover">
                        @else
                            <img id="avatar-preview-img" src="" alt="{{ $user->name }}"
                                class="w-full h-full object-cover hidden">
                            <span id="avatar-initials"
                                class="font-display font-black text-2xl text-white">{{ $user->initials() }}</span>
                        @endif
                    </div>
                </div>
                <label for="photo-input"
                    class="absolute bottom-0 right-0 w-8 h-8 rounded-full bg-[#7c3aed] border-2 border-[#160d2f] text-white flex items-center justify-center cursor-pointer shadow-lg hover:scale-110 active:scale-95 transition-transform"
                    title="Change Profile Photo">
                    <span class="material-symbols-outlined text-base">photo_camera</span>
                </label>
            </div>

            <h3 class="font-display text-xl font-extrabold text-[#e8ddff] tracking-tight">{{ $user->name }}</h3>
            <div class="flex items-center justify-center gap-2 mt-1">
                <span
                    class="px-2.5 py-0.5 rounded-full font-mono text-[10px] font-bold uppercase tracking-wider bg-[#ffd76a]/20 border border-[#ffd76a]/40 text-[#ffd76a]">
                    {{ strtoupper($user->role) }}
                </span>
                <span class="font-mono text-xs text-white/50">
                    House {{ $user->house_no ?? '—' }}{{ $user->block ? ' (Block ' . $user->block . ')' : '' }}
                </span>
            </div>
            <div class="text-[11px] text-white/40 mt-1 font-mono">
                Member since {{ $user->member_since?->format('F Y') ?? '—' }} · Card
                #{{ $user->card_no ?? 'AE-RES-' . $user->id }}
            </div>

            <div class="flex items-center justify-center gap-2.5 mt-4">
                <a href="#edit-profile-section"
                    onclick="document.getElementById('profile-name-input')?.focus();"
                    class="px-3.5 py-2 rounded-xl bg-primary/20 border border-primary/40 text-primary font-display font-bold text-xs flex items-center gap-1.5 hover:bg-primary/30 active:scale-95 transition">
                    <span class="material-symbols-outlined text-sm">edit</span>
                    <span>Edit Profile</span>
                </a>
                <a href="#change-password-section"
                    onclick="document.getElementById('current_password')?.focus();"
                    class="px-3.5 py-2 rounded-xl bg-[#ffd76a]/15 border border-[#ffd76a]/35 text-[#ffd76a] font-display font-bold text-xs flex items-center gap-1.5 hover:bg-[#ffd76a]/25 active:scale-95 transition">
                    <span class="material-symbols-outlined text-sm">lock_reset</span>
                    <span>Edit Password</span>
                </a>
            </div>
        </div>

        <!-- Edit Profile Form -->
        <form id="edit-profile-section" method="POST" action="{{ route('profile.update') }}" enctype="multipart/form-data" class="space-y-4 scroll-mt-20">
            @csrf
            @method('PUT')

            <div class="glass-card rounded-2xl p-5 border border-white/15 space-y-3.5 shadow-lg">
                <div class="flex items-center gap-2 border-b border-white/10 pb-2.5">
                    <span class="material-symbols-outlined text-[#ffd76a] text-lg">manage_accounts</span>
                    <h3 class="font-display text-sm font-bold text-[#e8ddff] uppercase tracking-wider">Account Details</h3>
                </div>

                <!-- Profile Photo Upload Field -->
                <div>
                    <label class="font-mono text-[10.5px] font-bold text-[#ffd76a] tracking-wider uppercase block mb-1">
                        Upload New Profile Photo
                    </label>
                    <div class="flex items-center gap-3 bg-white/[0.03] border border-white/15 rounded-2xl p-3">
                        <label for="photo-input"
                            class="px-3.5 py-2 rounded-xl bg-white/10 hover:bg-white/20 text-[#e8ddff] border border-white/15 font-display font-bold text-xs flex items-center gap-1.5 cursor-pointer active:scale-95 transition shrink-0">
                            <span class="material-symbols-outlined text-base text-primary">upload</span>
                            <span>Choose Photo</span>
                        </label>
                        <input id="photo-input" type="file" name="photo"
                            accept="image/jpeg,image/png,image/jpg,image/webp,image/gif" class="hidden"
                            onchange="previewProfilePhoto(this)">
                        <span id="photo-file-name" class="text-xs text-white/50 truncate min-w-0">
                            {{ $user->photo_path ? 'Current photo uploaded' : 'No new file chosen' }}
                        </span>
                    </div>
                    @error('photo')
                        <p class="mt-1 text-xs text-rose-400">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="profile-name-input"
                        class="font-mono text-[10.5px] font-bold text-[#ffd76a] tracking-wider uppercase block mb-1">Full
                        Name</label>
                    <input id="profile-name-input" name="name" value="{{ old('name', $user->name) }}" required
                        class="w-full bg-white/[0.04] border border-white/15 focus:border-primary focus:ring-1 focus:ring-primary rounded-xl px-3.5 py-2.5 text-sm text-[#e8ddff] focus:outline-none transition">
                    @error('name')
                        <p class="mt-1 text-xs text-rose-400">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label
                        class="font-mono text-[10.5px] font-bold text-[#ffd76a] tracking-wider uppercase block mb-1">Email
                        Address</label>
                    <input name="email" type="email" value="{{ old('email', $user->email) }}"
                        placeholder="name@example.com"
                        class="w-full bg-white/[0.04] border border-white/15 focus:border-primary focus:ring-1 focus:ring-primary rounded-xl px-3.5 py-2.5 text-sm text-[#e8ddff] focus:outline-none transition">
                    @error('email')
                        <p class="mt-1 text-xs text-rose-400">{{ $message }}</p>
                    @enderror
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label
                            class="font-mono text-[10.5px] font-bold text-white/40 tracking-wider uppercase block mb-1">Registered
                            Phone (Locked)</label>
                        <input value="{{ $user->mobile }}" disabled
                            class="w-full bg-white/[0.02] border border-white/5 rounded-xl px-3.5 py-2.5 text-sm font-mono text-white/40 cursor-not-allowed">
                    </div>
                    <div>
                        <label
                            class="font-mono text-[10.5px] font-bold text-[#ffd76a] tracking-wider uppercase block mb-1">Alternative
                            Contact</label>
                        <input name="alt_phone" value="{{ old('alt_phone', $user->alt_phone) }}"
                            placeholder="Optional phone"
                            class="w-full bg-white/[0.04] border border-white/15 focus:border-primary focus:ring-1 focus:ring-primary rounded-xl px-3.5 py-2.5 text-sm font-mono text-[#e8ddff] focus:outline-none transition">
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label
                            class="font-mono text-[10.5px] font-bold text-[#ffd76a] tracking-wider uppercase block mb-1">Date
                            of Birth</label>
                        <input name="dob" type="date"
                            value="{{ old('dob', optional($user->dob)->format('Y-m-d')) }}"
                            class="w-full bg-white/[0.04] border border-white/15 focus:border-primary focus:ring-1 focus:ring-primary rounded-xl px-3.5 py-2.5 text-sm text-[#e8ddff] focus:outline-none transition">
                    </div>
                    <div>
                        <label
                            class="font-mono text-[10.5px] font-bold text-[#ffd76a] tracking-wider uppercase block mb-1">Family
                            Members</label>
                        <input name="members_count" type="number" min="1"
                            value="{{ old('members_count', $user->members_count) }}"
                            class="w-full bg-white/[0.04] border border-white/15 focus:border-primary focus:ring-1 focus:ring-primary rounded-xl px-3.5 py-2.5 text-sm text-[#e8ddff] focus:outline-none transition">
                    </div>
                </div>

                <div>
                    <label class="font-mono text-[10.5px] font-bold text-[#ffd76a] tracking-wider uppercase block mb-1">Full
                        Postal Address</label>
                    <textarea name="address" rows="2" placeholder="House no, Street, Wing..."
                        class="w-full bg-white/[0.04] border border-white/15 focus:border-primary focus:ring-1 focus:ring-primary rounded-xl px-3.5 py-2 text-sm text-[#e8ddff] focus:outline-none transition resize-none">{{ old('address', $user->address) }}</textarea>
                </div>
            </div>

            <button type="submit"
                class="w-full py-3.5 rounded-2xl bg-gradient-to-r from-[#ffd76a] via-[#f4bf32] to-[#d946ef] text-[#1a0b3d] font-display font-extrabold text-base tracking-wide flex items-center justify-center gap-2 shadow-[0_8px_25px_rgba(217,70,239,0.35)] active:scale-95 hover:brightness-105 transition-all cursor-pointer">
                <span class="material-symbols-outlined text-xl font-bold">save</span>
                <span>Save Profile Changes</span>
            </button>
        </form>

        <!-- Change / Edit Password Form -->
        <form id="change-password-section" method="POST" action="{{ route('profile.password.update') }}" class="space-y-4 scroll-mt-20">
            @csrf
            @method('PUT')

            <div class="glass-card rounded-2xl p-5 border border-white/15 space-y-3.5 shadow-lg">
                <div class="flex items-center gap-2 border-b border-white/10 pb-2.5">
                    <span class="material-symbols-outlined text-[#ffd76a] text-lg">lock</span>
                    <h3 class="font-display text-sm font-bold text-[#e8ddff] uppercase tracking-wider">Edit Password</h3>
                </div>

                <div>
                    <label for="current_password"
                        class="font-mono text-[10.5px] font-bold text-[#ffd76a] tracking-wider uppercase block mb-1">Current
                        Password</label>
                    <div class="relative">
                        <input id="current_password" name="current_password" type="password" required
                            autocomplete="current-password" placeholder="Enter current password"
                            class="w-full bg-white/[0.04] border border-white/15 focus:border-primary focus:ring-1 focus:ring-primary rounded-xl pl-3.5 pr-10 py-2.5 text-sm text-[#e8ddff] placeholder:text-white/30 focus:outline-none transition">
                        <button type="button" onclick="togglePasswordVisibility('current_password', this)"
                            aria-label="Toggle current password visibility"
                            class="absolute right-2.5 top-1/2 -translate-y-1/2 text-white/50 hover:text-white transition cursor-pointer">
                            <span class="material-symbols-outlined text-lg">visibility</span>
                        </button>
                    </div>
                    @error('current_password')
                        <p class="mt-1 text-xs text-rose-400">{{ $message }}</p>
                    @enderror
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label for="new_password"
                            class="font-mono text-[10.5px] font-bold text-[#ffd76a] tracking-wider uppercase block mb-1">New
                            Password</label>
                        <div class="relative">
                            <input id="new_password" name="password" type="password" required minlength="8"
                                autocomplete="new-password" placeholder="Minimum 8 characters"
                                class="w-full bg-white/[0.04] border border-white/15 focus:border-primary focus:ring-1 focus:ring-primary rounded-xl pl-3.5 pr-10 py-2.5 text-sm text-[#e8ddff] placeholder:text-white/30 focus:outline-none transition">
                            <button type="button" onclick="togglePasswordVisibility('new_password', this)"
                                aria-label="Toggle new password visibility"
                                class="absolute right-2.5 top-1/2 -translate-y-1/2 text-white/50 hover:text-white transition cursor-pointer">
                                <span class="material-symbols-outlined text-lg">visibility</span>
                            </button>
                        </div>
                        @error('password')
                            <p class="mt-1 text-xs text-rose-400">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="password_confirmation"
                            class="font-mono text-[10.5px] font-bold text-[#ffd76a] tracking-wider uppercase block mb-1">Confirm
                            New Password</label>
                        <div class="relative">
                            <input id="password_confirmation" name="password_confirmation" type="password" required minlength="8"
                                autocomplete="new-password" placeholder="Re-enter new password"
                                class="w-full bg-white/[0.04] border border-white/15 focus:border-primary focus:ring-1 focus:ring-primary rounded-xl pl-3.5 pr-10 py-2.5 text-sm text-[#e8ddff] placeholder:text-white/30 focus:outline-none transition">
                            <button type="button" onclick="togglePasswordVisibility('password_confirmation', this)"
                                aria-label="Toggle confirm password visibility"
                                class="absolute right-2.5 top-1/2 -translate-y-1/2 text-white/50 hover:text-white transition cursor-pointer">
                                <span class="material-symbols-outlined text-lg">visibility</span>
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <button type="submit"
                class="w-full py-3 rounded-2xl bg-white/[0.08] border border-white/20 hover:bg-white/[0.14] text-[#ffd76a] font-display font-extrabold text-sm tracking-wide flex items-center justify-center gap-2 active:scale-95 transition-all cursor-pointer">
                <span class="material-symbols-outlined text-lg">lock_reset</span>
                <span>Update Password</span>
            </button>
        </form>

        <!-- Logout Form -->
        <form method="POST" action="{{ route('logout') }}" class="pt-2">
            @csrf
            <button type="submit"
                class="w-full py-3 rounded-2xl bg-rose-500/15 border border-rose-500/30 text-rose-300 hover:bg-rose-500/25 font-display font-bold text-xs flex items-center justify-center gap-2 active:scale-95 transition-all cursor-pointer">
                <span class="material-symbols-outlined text-base">logout</span>
                <span>Log Out</span>
            </button>
        </form>

    </div>

    <script>
        function previewProfilePhoto(input) {
            if (input.files && input.files[0]) {
                const file = input.files[0];
                const fileNameEl = document.getElementById('photo-file-name');
                if (fileNameEl) fileNameEl.textContent = file.name;

                const reader = new FileReader();
                reader.onload = function(e) {
                    const img = document.getElementById('avatar-preview-img');
                    const initials = document.getElementById('avatar-initials');
                    if (img) {
                        img.src = e.target.result;
                        img.classList.remove('hidden');
                    }
                    if (initials) {
                        initials.classList.add('hidden');
                    }
                };
                reader.readAsDataURL(file);
            }
        }

        function togglePasswordVisibility(inputId, btn) {
            const input = document.getElementById(inputId);
            const icon = btn?.querySelector('.material-symbols-outlined');
            if (!input) return;
            const show = input.type === 'password';
            input.type = show ? 'text' : 'password';
            if (icon) icon.textContent = show ? 'visibility_off' : 'visibility';
        }
    </script>
@endsection
