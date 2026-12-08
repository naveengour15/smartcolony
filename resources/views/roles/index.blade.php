@extends('layouts.app')

@section('back', route('dashboard'))
@section('appbar_title', 'Roles & Permissions')
@section('appbar_sub', 'ACCESS CONTROL MATRIX')

@section('content')
    <div class="space-y-5">

        <!-- Header Box -->
        @include('partials.page-header', [
            'title' => 'Roles & Permissions',
            'subtitle' => 'ACCESS CONTROL MATRIX',
            'actionUrl' => '#add-role',
            'actionLabel' => 'Add Role',
            'actionIcon' => 'add',
            'actionPermission' => auth()->user()->canPermission('Manage roles'),
        ])

        <div id="add-role" class="glass-card rounded-2xl p-4 border border-white/15 space-y-3 scroll-mt-20">
            <h3 class="font-display font-bold text-sm text-[#ffd76a]">Add a colony role</h3>
            <form method="POST" action="{{ route('roles.store') }}" class="space-y-3 pt-2">
                @csrf
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                    <label class="block text-[10px] font-mono uppercase tracking-wider text-[#ffd76a]">
                        Role name
                        <input name="name" value="{{ old('name') }}" maxlength="100" required
                            class="mt-1 w-full rounded-xl border border-white/15 bg-white/[0.04] px-3 py-2 text-xs text-[#e8ddff]">
                    </label>
                    <label class="block text-[10px] font-mono uppercase tracking-wider text-[#ffd76a]">
                        Role color
                        <input name="color" type="color" value="{{ old('color', '#7c3aed') }}" required
                            class="mt-1 h-10 w-full rounded-xl border border-white/15 bg-white/[0.04] px-2">
                    </label>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                    @foreach (\App\Models\Role::PERMISSIONS as $permission)
                        <label
                            class="flex items-center justify-between p-2.5 rounded-xl bg-white/[0.03] border border-white/10 text-xs text-white/80">
                            {{ $permission }}
                            <input type="checkbox" name="permissions[]" value="{{ $permission }}"
                                @checked(in_array($permission, old('permissions', []), true)) class="rounded bg-white/10 border-white/20 text-[#ffd76a]">
                        </label>
                    @endforeach
                </div>
                <button type="submit"
                    class="rounded-xl bg-gradient-to-r from-[#ffd76a] to-[#f4bf32] px-4 py-2 text-xs font-bold text-[#1a0b3d]">Create
                    role</button>
            </form>
        </div>

        <form method="GET" action="{{ route('roles.index') }}"
            class="glass-card rounded-2xl p-3 border border-white/10 flex gap-2">
            <input name="q" type="search" value="{{ $filters['q'] ?? '' }}" placeholder="Search role name..."
                data-live-search="#roles-list" data-search-empty="#roles-search-empty" autocomplete="off"
                class="flex-1 bg-white/[0.04] border border-white/15 rounded-xl px-3 py-2 text-xs text-[#e8ddff] placeholder:text-white/30">
            <button
                class="px-4 py-2 rounded-xl bg-primary/20 border border-primary/30 text-primary text-xs font-bold">Filter</button>
            @if (!empty($filters['q']))
                <a href="{{ route('roles.index') }}" class="px-3 py-2 rounded-xl bg-white/5 text-white/60 text-xs">Clear</a>
            @endif
        </form>

        <!-- Roles Matrix -->
        <div id="roles-list" class="space-y-4">
            @forelse($roles as $role)
                <div class="live-search-item glass-card rounded-2xl p-5 border border-white/15 space-y-3.5 shadow-lg"
                    data-search="{{ strtolower($role->name) }}">
                    <div class="flex items-center justify-between border-b border-white/10 pb-3">
                        <div class="flex items-center gap-2.5">
                            <span class="w-3 h-3 rounded-full"
                                style="background: {{ $role->color ?? '#7c3aed' }}; box-shadow: 0 0 10px {{ $role->color ?? '#7c3aed' }};"></span>
                            <h3 class="font-display font-bold text-sm text-[#e8ddff] uppercase tracking-wider">
                                {{ $role->name }}</h3>
                        </div>
                        <span class="font-mono text-[10px] text-white/40 font-bold uppercase">ROLE
                            #{{ $role->id }}</span>
                    </div>

                    <form method="POST" action="{{ route('roles.update', $role) }}" class="space-y-3.5">
                        @csrf @method('PUT')

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                            @php $perms = $role->permissions ?? []; @endphp
                            @foreach (['View residents', 'Manage residents', 'Manage bills', 'Manage complaints', 'Post notices', 'Manage events', 'View reports', 'Manage roles'] as $perm)
                                <label
                                    class="flex items-center justify-between p-2.5 rounded-xl bg-white/[0.03] border border-white/10 hover:bg-white/[0.06] cursor-pointer transition select-none">
                                    <span class="text-xs text-white/80 font-medium">{{ $perm }}</span>
                                    <input type="checkbox" name="permissions[]" value="{{ $perm }}"
                                        @checked(in_array($perm, $perms))
                                        class="rounded bg-white/10 border-white/20 text-[#ffd76a] focus:ring-[#ffd76a]/40 w-4 h-4">
                                </label>
                            @endforeach
                        </div>

                        <button type="submit"
                            class="w-full py-2.5 rounded-xl bg-white/[0.06] border border-white/15 hover:bg-white/10 text-[#e8ddff] font-display font-bold text-xs flex items-center justify-center gap-1.5 active:scale-95 transition">
                            <span class="material-symbols-outlined text-base">save</span>
                            <span>Save {{ $role->name }} Permissions</span>
                        </button>
                    </form>
                </div>
            @empty
                <div class="glass-card rounded-2xl p-8 text-center text-white/40">
                    <span class="material-symbols-outlined text-4xl mb-2 text-white/20">admin_panel_settings</span>
                    <p class="text-xs">No roles configured in database</p>
                </div>
            @endforelse
        </div>

    </div>
@endsection
