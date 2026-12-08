<!DOCTYPE html>
<html class="dark" lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport"
        content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no, shrink-to-fit=no">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <meta name="apple-mobile-web-app-title" content="SmartColony">
    <meta name="theme-color" content="#160d2f">
    <meta name="format-detection" content="telephone=no">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <title>@yield('title', 'Singhapore Radhakunj') — Smart Colony</title>

    <!-- Favicon -->
    <link rel="icon" type="image/webp" href="{{ asset('fsrapp/images/logo.webp') }}">
    <link rel="shortcut icon" type="image/webp" href="{{ asset('fsrapp/images/logo.webp') }}">
    <link rel="apple-touch-icon" href="{{ asset('fsrapp/images/logo.webp') }}">

    <!-- Google Fonts Preload & Fallback -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link
        href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Source+Sans+3:wght@400;500;600;700&display=swap"
        rel="stylesheet">
    <link
        href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@20..48,100..700,0..1,-50..200"
        rel="stylesheet" />

    <!-- Local App Stylesheets -->
    <link rel="stylesheet" href="{{ asset('fsrapp/css/fonts.css') }}">
    <link rel="stylesheet" href="{{ asset('fsrapp/css/style.css') }}">

    @stack('styles')

    <style>
        /* Responsive scrollbar hide */
        ::-webkit-scrollbar {
            width: 0;
            height: 0;
            display: none;
        }

        * {
            scrollbar-width: none;
            -ms-overflow-style: none;
        }

        /* Ensure smooth glass styling */
        .glass-card {
            background: rgba(255, 255, 255, 0.04);
            backdrop-filter: blur(14px);
            -webkit-backdrop-filter: blur(14px);
            border: 1px solid rgba(255, 255, 255, 0.1);
        }

        .glass-card-interactive {
            background: rgba(255, 255, 255, 0.04);
            backdrop-filter: blur(14px);
            -webkit-backdrop-filter: blur(14px);
            border: 1px solid rgba(255, 255, 255, 0.1);
            transition: all 0.2s ease;
        }

        .glass-card-interactive:hover {
            background: rgba(255, 255, 255, 0.07);
            border-color: rgba(210, 187, 255, 0.3);
            transform: translateY(-1px);
        }

        .glass-card-interactive:active {
            transform: scale(0.98);
        }

        /* Material Symbols Outlined default styling */
        .material-symbols-outlined {
            font-family: 'Material Symbols Outlined';
            font-weight: normal;
            font-style: normal;
            display: inline-block;
            line-height: 1;
            text-transform: none;
            letter-spacing: normal;
            word-wrap: normal;
            white-space: nowrap;
            direction: ltr;
            vertical-align: middle;
            -webkit-font-smoothing: antialiased;
        }

        .glow-orb-bg {
            position: fixed;
            width: 380px;
            height: 380px;
            border-radius: 50%;
            pointer-events: none;
            z-index: 0;
            filter: blur(60px);
        }
    </style>

    <script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>
    <script id="tailwind-config">
        tailwind.config = {
            darkMode: "class",
            theme: {
                extend: {
                    colors: {
                        "primary": "#d2bbff",
                        "primary-container": "#7c3aed",
                        "on-primary": "#3f008e",
                        "on-primary-container": "#ede0ff",
                        "secondary": "#ffb1c2",
                        "secondary-container": "#c9005b",
                        "tertiary": "#ffd76a",
                        "tertiary-container": "#826200",
                        "surface": "#160d2f",
                        "surface-container-lowest": "#11072a",
                        "surface-container-low": "#1e1638",
                        "surface-container": "#221a3c",
                        "surface-container-high": "#2d2447",
                        "surface-container-highest": "#382f53",
                        "on-surface": "#e8ddff",
                        "on-surface-variant": "#ccc3d8",
                        "mint": "#00E5A0",
                        "error": "#ffb4ab",
                        "error-container": "#93000a",
                        "border-glass": "rgba(255, 255, 255, 0.1)",
                        "surface-glass": "rgba(255, 255, 255, 0.06)"
                    },
                    borderRadius: {
                        "DEFAULT": "0.25rem",
                        "lg": "0.5rem",
                        "xl": "0.75rem",
                        "2xl": "1rem",
                        "3xl": "1.5rem",
                        "full": "9999px"
                    },
                    fontFamily: {
                        "display": ["Plus Jakarta Sans", "sans-serif"],
                        "headline-lg": ["Plus Jakarta Sans", "sans-serif"],
                        "headline-md": ["Plus Jakarta Sans", "sans-serif"],
                        "body-md": ["Source Sans 3", "sans-serif"],
                        "body-lg": ["Source Sans 3", "sans-serif"],
                        "label-caps": ["JetBrains Mono", "monospace"],
                        "mono": ["JetBrains Mono", "monospace"]
                    }
                }
            }
        }
    </script>
</head>

<body
    class="bg-[#160d2f] text-[#e8ddff] min-h-screen relative font-body-md selection:bg-[#7c3aed]/40 selection:text-white antialiased">

    <!-- Ambient Glowing Backdrops -->
    <div class="glow-orb-bg top-[-80px] left-[-120px]"
        style="background: radial-gradient(circle, rgba(124, 58, 237, 0.22) 0%, rgba(22, 13, 47, 0) 70%);"></div>
    <div class="glow-orb-bg bottom-[-50px] right-[-100px]"
        style="background: radial-gradient(circle, rgba(255, 177, 194, 0.12) 0%, rgba(22, 13, 47, 0) 70%);"></div>
    <div class="glow-orb-bg top-[40%] right-[-140px]"
        style="background: radial-gradient(circle, rgba(244, 191, 50, 0.08) 0%, rgba(22, 13, 47, 0) 70%);"></div>

    <!-- App Root Container -->
    <div id="app" class="max-w-md mx-auto min-h-screen relative z-10 flex flex-col justify-between">

        <!-- Header -->
        @auth
            @include('layouts.header')
        @endauth

        <!-- Main Content Area -->
        <main class="w-full flex-1 @auth pt-20 pb-28 px-4 @else px-4 py-8 @endauth">

            <!-- Global Flash / Status Alerts -->
            @if (session('status'))
                <div
                    class="mb-4 p-3.5 rounded-2xl bg-emerald-500/15 border border-emerald-500/30 text-emerald-300 text-xs font-semibold flex items-center justify-between gap-2 shadow-lg backdrop-blur-md">
                    <div class="flex items-center gap-2">
                        <span class="material-symbols-outlined text-emerald-400 text-lg">check_circle</span>
                        <span>{{ session('status') }}</span>
                    </div>
                    <button onclick="this.parentElement.remove()" class="text-emerald-300/70 hover:text-emerald-200">
                        <span class="material-symbols-outlined text-sm">close</span>
                    </button>
                </div>
            @endif

            @if (session('warning'))
                <div
                    class="mb-4 p-3.5 rounded-2xl bg-amber-500/20 border border-amber-400/50 text-amber-200 text-xs font-semibold flex items-center justify-between gap-2 shadow-lg backdrop-blur-md">
                    <div class="flex items-center gap-2">
                        <span class="material-symbols-outlined text-amber-300 text-lg">warning</span>
                        <span>{{ session('warning') }}</span>
                    </div>
                    <button onclick="this.parentElement.remove()" class="text-amber-300 hover:text-white">
                        <span class="material-symbols-outlined text-sm">close</span>
                    </button>
                </div>
            @endif

            @if (session('error'))
                <div
                    class="mb-4 p-3.5 rounded-2xl bg-rose-500/20 border border-rose-500/40 text-rose-200 text-xs font-semibold flex items-center justify-between gap-2 shadow-lg backdrop-blur-md">
                    <div class="flex items-center gap-2">
                        <span class="material-symbols-outlined text-rose-300 text-lg">error</span>
                        <span>{{ session('error') }}</span>
                    </div>
                    <button onclick="this.parentElement.remove()" class="text-rose-300 hover:text-white">
                        <span class="material-symbols-outlined text-sm">close</span>
                    </button>
                </div>
            @endif

            @if ($errors->any())
                <div
                    class="mb-4 p-3.5 rounded-2xl bg-rose-500/20 border border-rose-500/40 text-rose-200 text-xs font-medium shadow-lg backdrop-blur-md space-y-1">
                    <div class="flex items-center gap-1.5 font-bold text-rose-300 mb-1">
                        <span class="material-symbols-outlined text-base">warning</span>
                        <span>Please fix the following issues:</span>
                    </div>
                    <ul class="list-disc list-inside space-y-0.5 text-[11.5px] opacity-90 pl-1">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @yield('content')
        </main>

        <!-- Bottom Navigation Menu -->
        @auth
            @include('layouts.bottommenu')
        @endauth

    </div>

    <!-- Toast Notification -->
    <div id="toast"
        class="fixed top-4 left-1/2 -translate-x-1/2 z-[100] hidden max-w-[90%] px-4 py-3 rounded-2xl border glass-card shadow-2xl font-body-md text-xs backdrop-blur-xl transition-all duration-300">
    </div>

    <!-- Global Loading Overlay -->
    <div id="global-loader"
        class="fixed inset-0 bg-black/60 backdrop-blur-md z-[90] hidden items-center justify-center">
        <div class="w-11 h-11 border-4 border-primary/30 border-t-primary rounded-full spin"></div>
    </div>

    <!-- Global Utility Scripts -->
    <script>
        let toastTimer = null;

        function toast(msg, type = 'info') {
            const box = document.querySelector('#toast');
            if (!box) return;
            const colors = {
                info: 'bg-[#221a3c]/90 border-white/20 text-[#e8ddff]',
                error: 'bg-rose-950/90 border-rose-500/50 text-rose-200',
                success: 'bg-[#00E5A0]/20 border-[#00E5A0]/60 text-[#00E5A0]'
            };
            box.className =
                `fixed top-4 left-1/2 -translate-x-1/2 z-[100] toast-enter max-w-[90%] px-4 py-3 rounded-2xl border shadow-2xl font-body-md text-xs font-semibold backdrop-blur-xl flex items-center gap-2 ${colors[type] || colors.info}`;
            box.innerHTML =
                `<span class="material-symbols-outlined text-base">${type === 'success' ? 'check_circle' : (type === 'error' ? 'error' : 'info')}</span><span>${msg}</span>`;
            box.classList.remove('hidden');
            clearTimeout(toastTimer);
            toastTimer = setTimeout(() => box.classList.add('hidden'), 3200);
        }

        function showLoader() {
            const loader = document.querySelector('#global-loader');
            if (loader) {
                loader.classList.remove('hidden');
                loader.classList.add('flex');
            }
        }

        function hideLoader() {
            const loader = document.querySelector('#global-loader');
            if (loader) {
                loader.classList.add('hidden');
                loader.classList.remove('flex');
            }
        }

        @if (session('toast'))
            document.addEventListener('DOMContentLoaded', function() {
                toast("{{ session('toast') }}", "success");
            });
        @endif

        document.addEventListener('DOMContentLoaded', function() {
            document.querySelectorAll('[data-auto-submit]').forEach(function(el) {
                el.addEventListener('change', function() {
                    if (el.form) el.form.submit();
                });
            });

            document.querySelectorAll('[data-live-search]').forEach(function(input) {
                const container = document.querySelector(input.getAttribute('data-live-search'));
                if (!container) return;
                const items = container.querySelectorAll('.live-search-item');
                const emptySelector = input.getAttribute('data-search-empty');
                const emptyEl = emptySelector ? document.querySelector(emptySelector) : null;

                function applyLiveSearch() {
                    if (!items.length) return;
                    const term = input.value.trim().toLowerCase();
                    let visible = 0;
                    items.forEach(function(item) {
                        const haystack = (item.getAttribute('data-search') || item.textContent || '').toLowerCase();
                        const match = term === '' || haystack.includes(term);
                        item.classList.toggle('hidden', !match);
                        if (match) visible++;
                    });
                    if (emptyEl) {
                        emptyEl.classList.toggle('hidden', visible > 0);
                    }
                }

                input.addEventListener('input', applyLiveSearch);
            });
        });
    </script>

    @stack('scripts')
</body>

</html>
