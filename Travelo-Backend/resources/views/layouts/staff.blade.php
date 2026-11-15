<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Travelo Staff')</title>
    <link rel="icon" type="image/png" href="/images/logos/travelo-favicon.png">
    <link rel="apple-touch-icon" href="/images/logos/travelo-logo-192.png">

    <!-- Brand fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Nunito:wght@600;700;800&family=Nunito+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=swap" rel="stylesheet">

    <!-- Compiled theme (Tailwind v4 + project tokens). No CDN. -->
    @vite(['resources/css/app.css', 'resources/js/app.js'])

    @stack('styles')
</head>
<body class="bg-cream font-sans text-ink min-h-screen" id="app-body">
<div class="min-h-screen">
    <!-- Mobile backdrop -->
    <div id="sidebar-backdrop" class="fixed inset-0 bg-ink/30 z-40 hidden lg:hidden"></div>

    <!-- Sidebar -->
    <aside id="staff-sidebar" class="fixed inset-y-0 left-0 z-50 w-72 bg-white border-r border-slate-200 flex flex-col -translate-x-full lg:translate-x-0 transition-transform duration-200">
        <div class="p-6 flex items-center justify-between gap-3 border-b border-slate-100">
            <a href="{{ route('staff.scanner') }}" class="flex items-center gap-3 group">
                <img src="/images/logos/travelo-logo-primary.png" alt="Travelo" class="h-12 w-12" width="48" height="48">
            </a>
            <div class="flex items-center gap-2">
                <button type="button" id="sidebar-close" class="lg:hidden inline-flex items-center justify-center size-10 rounded-xl text-muted hover:bg-blush" aria-label="Close navigation">
                    <span class="material-symbols-outlined">close</span>
                </button>
            </div>
        </div>

        <nav class="flex-1 px-4 py-4 space-y-1 overflow-y-auto" aria-label="Staff navigation">
            <a href="{{ route('staff.scanner') }}" class="flex items-center gap-3 px-4 py-3 {{ request()->routeIs('staff.scanner') || request()->routeIs('staff.tickets.*') ? 'bg-primary/10 text-primary font-semibold' : 'text-slate-600 hover:bg-blush' }} rounded-xl transition-colors duration-200">
                <span class="material-symbols-outlined">qr_code_scanner</span>
                <span class="font-medium text-sm">Scanner Tiket</span>
            </a>

            <a href="{{ route('staff.scanner.history') }}" class="flex items-center gap-3 px-4 py-3 {{ request()->routeIs('staff.scanner.history') ? 'bg-primary/10 text-primary font-semibold' : 'text-slate-600 hover:bg-blush' }} rounded-xl transition-colors duration-200">
                <span class="material-symbols-outlined">history</span>
                <span class="font-medium text-sm">Riwayat Scan Saya</span>
            </a>
        </nav>

        <div class="p-6 border-t border-slate-100">
            <div class="flex items-center gap-3">
                <div class="flex-shrink-0 size-10 rounded-full bg-blush overflow-hidden">
                    <img src="{{ auth()->user()->photo ?? '/images/logos/travelo-logo-192.png' }}" alt="Profile" class="size-10">
                </div>
                <div class="min-w-0 flex-1">
                    <p class="text-sm font-semibold text-ink truncate">{{ auth()->user()->name }}</p>
                    <p class="text-xs text-slate-500 truncate">Gate Staff</p>
                </div>
            </div>
            <form method="POST" action="{{ route('admin.logout') }}" class="mt-4">
                @csrf
                <button type="submit" class="w-full flex items-center gap-3 px-4 py-2.5 rounded-lg text-red-700 hover:bg-red-50 transition-colors">
                    <span class="material-symbols-outlined text-[18px]">logout</span>
                    <span class="font-medium text-sm">Keluar</span>
                </button>
            </form>
        </div>
    </aside>

    <!-- Main content -->
    <main class="flex-1 min-w-0 lg:ml-72 p-8 space-y-6 max-w-7xl">
        @if (session('success'))
            <div class="bg-green-50 border border-green-200 text-green-800 px-6 py-4 rounded-xl">
                {{ session('success') }}
            </div>
        @endif

        @if (session('error'))
            <div class="bg-red-50 border border-red-200 text-red-800 px-6 py-4 rounded-xl">
                {{ session('error') }}
            </div>
        @endif

        @yield('content')
    </main>
</div>

<script>
    (function () {
        const sidebar = document.getElementById('staff-sidebar');
        const backdrop = document.getElementById('sidebar-backdrop');
        const closeButton = document.getElementById('sidebar-close');

        function setOpen(open) {
            if (!sidebar || !backdrop || !closeButton) return;
            sidebar.classList.toggle('-translate-x-full', !open);
            backdrop.classList.toggle('hidden', !open);
            closeButton.setAttribute('aria-expanded', open ? 'true' : 'false');
            document.body.classList.toggle('overflow-hidden', open);
        }

        closeButton?.addEventListener('click', function () { setOpen(false); });
        backdrop?.addEventListener('click', function () { setOpen(false); });
        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape') setOpen(false);
        });
    })();
</script>

@stack('scripts')
</body>
</html>
