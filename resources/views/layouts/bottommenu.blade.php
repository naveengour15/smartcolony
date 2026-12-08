<nav class="fixed bottom-0 w-full z-40 bg-surface-glass backdrop-blur-xl border-t border-glass px-2 pb-6 pt-2 max-w-md mx-auto left-1/2 -translate-x-1/2">
    <div class="flex justify-around items-center w-full">
        @php
            $r = request();
            $activeClass = 'text-primary scale-105 font-bold';
            $inactiveClass = 'text-on-surface-variant hover:text-on-surface opacity-70';
            $tenantId = auth()->user()?->tenant_id;
        @endphp

        <a href="{{ route('dashboard') }}" aria-label="Home"
            class="flex flex-col items-center gap-1 transition-all duration-200 py-1 px-2.5 rounded-xl {{ $r->routeIs('dashboard') ? $activeClass : $inactiveClass }}">
            <span class="material-symbols-outlined text-2xl" {!! $r->routeIs('dashboard') ? 'style="font-variation-settings: \'FILL\' 1;"' : '' !!}>dashboard</span>
            <span class="font-label-caps text-[10px]">Home</span>
        </a>

        @if(\App\Models\TenantModule::isEnabledForTenant($tenantId, 'maintenance-bills'))
            <a href="{{ route('maintenance.index') }}"
                class="flex flex-col items-center gap-1 transition-all duration-200 py-1 px-2.5 rounded-xl {{ $r->routeIs('maintenance.*') ? $activeClass : $inactiveClass }}">
                <span class="material-symbols-outlined text-2xl" {!! $r->routeIs('maintenance.*') ? 'style="font-variation-settings: \'FILL\' 1;"' : '' !!}>receipt_long</span>
                <span class="font-label-caps text-[10px]">Bills</span>
            </a>
        @endif

        @if(\App\Models\TenantModule::isEnabledForTenant($tenantId, 'expenses'))
            <a href="{{ route('expenses.index') }}"
                class="flex flex-col items-center gap-1 transition-all duration-200 py-1 px-2.5 rounded-xl {{ $r->routeIs('expenses.*') ? $activeClass : $inactiveClass }}">
                <span class="material-symbols-outlined text-2xl" {!! $r->routeIs('expenses.*') ? 'style="font-variation-settings: \'FILL\' 1;"' : '' !!}>payments</span>
                <span class="font-label-caps text-[10px]">Expenses</span>
            </a>
        @endif

        @if(\App\Models\TenantModule::isEnabledForTenant($tenantId, 'complaints'))
            <a href="{{ route('complaints.index') }}"
                class="flex flex-col items-center gap-1 transition-all duration-200 py-1 px-2.5 rounded-xl {{ $r->routeIs('complaints.*') ? $activeClass : $inactiveClass }}">
                <span class="material-symbols-outlined text-2xl" {!! $r->routeIs('complaints.*') ? 'style="font-variation-settings: \'FILL\' 1;"' : '' !!}>report_problem</span>
                <span class="font-label-caps text-[10px]">Issues</span>
            </a>
        @endif

        @if(\App\Models\TenantModule::isEnabledForTenant($tenantId, 'notices'))
            <a href="{{ route('notices.index') }}"
                class="flex flex-col items-center gap-1 transition-all duration-200 py-1 px-2.5 rounded-xl {{ $r->routeIs('notices.*') ? $activeClass : $inactiveClass }}">
                <span class="material-symbols-outlined text-2xl" {!! $r->routeIs('notices.*') ? 'style="font-variation-settings: \'FILL\' 1;"' : '' !!}>campaign</span>
                <span class="font-label-caps text-[10px]">Notices</span>
            </a>
        @endif

        <a href="{{ route('profile.edit') }}"
            class="flex flex-col items-center gap-1 transition-all duration-200 py-1 px-2.5 rounded-xl {{ $r->routeIs('profile.*') ? $activeClass : $inactiveClass }}">
            <span class="material-symbols-outlined text-2xl" {!! $r->routeIs('profile.*') ? 'style="font-variation-settings: \'FILL\' 1;"' : '' !!}>person</span>
            <span class="font-label-caps text-[10px]">Profile</span>
        </a>
    </div>
</nav>
