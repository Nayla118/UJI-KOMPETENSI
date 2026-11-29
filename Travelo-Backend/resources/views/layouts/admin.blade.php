<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Travelo Admin')</title>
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
    <aside id="admin-sidebar" class="fixed inset-y-0 left-0 z-50 w-72 bg-white border-r border-slate-200 flex flex-col -translate-x-full lg:translate-x-0 transition-transform duration-200">
        <div class="p-6 flex items-center justify-between gap-3 border-b border-slate-100">
            <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-3 group">
                <img src="/images/logos/travelo-logo-primary.png" alt="Travelo" class="h-12 w-12" width="48" height="48">
            </a>
            <div class="flex items-center gap-2">
                <button type="button" id="sidebar-close" class="lg:hidden inline-flex items-center justify-center size-10 rounded-xl text-muted hover:bg-blush" aria-label="Close navigation">
                    <span class="material-symbols-outlined">close</span>
                </button>
            </div>
        </div>

        <nav class="flex-1 px-4 py-4 space-y-1 overflow-y-auto" aria-label="Admin navigation">
            @php($portalUser = auth()->user())

            @if ($portalUser?->hasPermission('reports.revenue'))
                <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-3 px-4 py-3 {{ request()->routeIs('admin.dashboard') ? 'bg-primary/10 text-primary font-semibold' : 'text-slate-600 hover:bg-blush' }} rounded-xl transition-colors duration-200">
                    <span class="material-symbols-outlined">dashboard</span>
                    <span class="font-medium text-sm">Dashboard</span>
                </a>

                <a href="{{ route('admin.reports.index') }}" class="flex items-center gap-3 px-4 py-3 {{ request()->routeIs('admin.reports.*') ? 'bg-primary/10 text-primary font-semibold' : 'text-slate-600 hover:bg-blush' }} rounded-xl transition-colors duration-200">
                    <span class="material-symbols-outlined">analytics</span>
                    <span class="font-medium text-sm">Laporan</span>
                </a>
            @endif

            @if ($portalUser?->hasPermission('destinations.view'))
                <a href="{{ route('admin.destinations.index') }}" class="flex items-center gap-3 px-4 py-3 {{ request()->routeIs('admin.destinations.*') ? 'bg-primary/10 text-primary font-semibold' : 'text-slate-600 hover:bg-blush' }} rounded-xl transition-colors duration-200">
                    <span class="material-symbols-outlined">map</span>
                    <span class="font-medium text-sm">Destinasi</span>
                </a>
            @endif

            @if ($portalUser?->hasPermission('packages.view'))
                <a href="{{ route('admin.tour-packages.index') }}" class="flex items-center gap-3 px-4 py-3 {{ request()->routeIs('admin.tour-packages.*') ? 'bg-primary/10 text-primary font-semibold' : 'text-slate-600 hover:bg-blush' }} rounded-xl transition-colors duration-200">
                    <span class="material-symbols-outlined">inventory_2</span>
                    <span class="font-medium text-sm">Paket Wisata</span>
                </a>
            @endif

            @if ($portalUser?->hasPermission('admin.manage'))
                <a href="{{ route('admin.import.index') }}" class="flex items-center gap-3 px-4 py-3 {{ request()->routeIs('admin.import.*') ? 'bg-primary/10 text-primary font-semibold' : 'text-slate-600 hover:bg-blush' }} rounded-xl transition-colors duration-200">
                    <span class="material-symbols-outlined">upload_file</span>
                    <span class="font-medium text-sm">Impor Data</span>
                </a>
            @endif

            @if ($portalUser?->hasPermission('bookings.view'))
                <a href="{{ route('admin.bookings.index') }}" class="flex items-center gap-3 px-4 py-3 {{ request()->routeIs('admin.bookings.*') ? 'bg-primary/10 text-primary font-semibold' : 'text-slate-600 hover:bg-blush' }} rounded-xl transition-colors duration-200">
                    <span class="material-symbols-outlined">calendar_month</span>
                    <span class="font-medium text-sm">Booking</span>
                </a>
            @endif

            @if ($portalUser?->hasPermission('promos.manage'))
                <a href="{{ route('admin.promos.index') }}" class="flex items-center gap-3 px-4 py-3 {{ request()->routeIs('admin.promos.*') ? 'bg-primary/10 text-primary font-semibold' : 'text-slate-600 hover:bg-blush' }} rounded-xl transition-colors duration-200">
                    <span class="material-symbols-outlined">sell</span>
                    <span class="font-medium text-sm">Promo &amp; Voucher</span>
                </a>
            @endif

            @if ($portalUser?->hasPermission('change_requests.decide'))
                <a href="{{ route('admin.change-requests.index') }}" class="flex items-center gap-3 px-4 py-3 {{ request()->routeIs('admin.change-requests.*') ? 'bg-primary/10 text-primary font-semibold' : 'text-slate-600 hover:bg-blush' }} rounded-xl transition-colors duration-200">
                    <span class="material-symbols-outlined">published_with_changes</span>
                    <span class="font-medium text-sm">Pengajuan Pembatalan</span>
                </a>
            @endif

            @if ($portalUser?->hasPermission('payments.view'))
                <a href="{{ route('admin.payments.index') }}" class="flex items-center gap-3 px-4 py-3 {{ request()->routeIs('admin.payments.*') ? 'bg-primary/10 text-primary font-semibold' : 'text-slate-600 hover:bg-blush' }} rounded-xl transition-colors duration-200">
                    <span class="material-symbols-outlined">payments</span>
                    <span class="font-medium text-sm">Pembayaran</span>
                </a>
            @endif

            @if ($portalUser?->hasPermission('tickets.redeem'))
                <a href="{{ route('admin.scanner') }}" class="flex items-center gap-3 px-4 py-3 {{ request()->routeIs('admin.scanner') ? 'bg-primary/10 text-primary font-semibold' : 'text-slate-600 hover:bg-blush' }} rounded-xl transition-colors duration-200">
                    <span class="material-symbols-outlined">qr_code_scanner</span>
                    <span class="font-medium text-sm">Scanner</span>
                </a>
            @endif

            @if ($portalUser?->hasPermission('scanner.history.all'))
                <a href="{{ route('admin.scanner.history') }}" class="flex items-center gap-3 px-4 py-3 {{ request()->routeIs('admin.scanner.history') ? 'bg-primary/10 text-primary font-semibold' : 'text-slate-600 hover:bg-blush' }} rounded-xl transition-colors duration-200">
                    <span class="material-symbols-outlined">fact_check</span>
                    <span class="font-medium text-sm">Scan history</span>
                </a>
            @endif

            @if ($portalUser?->hasPermission('visitor_documents.view'))
                <a href="{{ route('admin.visitors.index') }}" class="flex items-center gap-3 px-4 py-3 {{ request()->routeIs('admin.visitors.*') ? 'bg-primary/10 text-primary font-semibold' : 'text-slate-600 hover:bg-blush' }} rounded-xl transition-colors duration-200">
                    <span class="material-symbols-outlined">folder_shared</span>
                    <span class="font-medium text-sm">Visitor documents</span>
                </a>
            @endif

            @if ($portalUser?->hasPermission('staff.manage'))
                <a href="{{ route('admin.staff.index') }}" class="flex items-center gap-3 px-4 py-3 {{ request()->routeIs('admin.staff.*') ? 'bg-primary/10 text-primary font-semibold' : 'text-slate-600 hover:bg-blush' }} rounded-xl transition-colors duration-200">
                    <span class="material-symbols-outlined">badge</span>
                    <span class="font-medium text-sm">Staf</span>
                </a>
            @endif

            @if ($portalUser?->hasPermission('admin.manage'))
                <a href="{{ route('admin.users.index') }}" class="flex items-center gap-3 px-4 py-3 {{ request()->routeIs('admin.users.*') ? 'bg-primary/10 text-primary font-semibold' : 'text-slate-600 hover:bg-blush' }} rounded-xl transition-colors duration-200">
                    <span class="material-symbols-outlined">group</span>
                    <span class="font-medium text-sm">Users</span>
                </a>

                <a href="{{ route('admin.managers.index') }}" class="flex items-center gap-3 px-4 py-3 {{ request()->routeIs('admin.managers.*') ? 'bg-primary/10 text-primary font-semibold' : 'text-slate-600 hover:bg-blush' }} rounded-xl transition-colors duration-200">
                    <span class="material-symbols-outlined">manage_accounts</span>
                    <span class="font-medium text-sm">Managers</span>
                </a>
            @endif

            @if ($portalUser?->hasPermission('admin.manage'))
                <a href="{{ route('admin.reviews.index') }}" class="flex items-center gap-3 px-4 py-3 {{ request()->routeIs('admin.reviews.*') ? 'bg-primary/10 text-primary font-semibold' : 'text-slate-600 hover:bg-blush' }} rounded-xl transition-colors duration-200">
                    <span class="material-symbols-outlined">reviews</span>
                    <span class="font-medium text-sm">Ulasan</span>
                </a>
            @endif

            @if ($portalUser?->hasPermission('activity.view'))
                <div class="pt-4 mt-4 border-t border-slate-100">
                    <a href="{{ route('admin.activity-logs.index') }}" class="flex items-center gap-3 px-4 py-3 {{ request()->routeIs('admin.activity-logs.*') ? 'bg-primary/10 text-primary font-semibold' : 'text-slate-600 hover:bg-blush' }} rounded-xl transition-colors duration-200">
                        <span class="material-symbols-outlined">history</span>
                        <span class="font-medium text-sm">Activity Log</span>
                    </a>
                </div>
            @endif
        </nav>

        <div class="p-4 border-t border-slate-100 bg-cream">
            <div class="flex items-center gap-3 px-2 py-2">
                <div class="size-10 rounded-full bg-blush text-primary flex items-center justify-center shrink-0">
                    <span class="material-symbols-outlined">person</span>
                </div>
                <div class="flex-1 overflow-hidden">
                    <p class="text-sm font-semibold text-slate-900 truncate">{{ auth()->user()->name ?? 'Admin' }}</p>
                    <p class="text-xs text-slate-500 truncate">{{ auth()->user()->email ?? '' }}</p>
                </div>
            </div>
            <a href="{{ route('admin.profile.password.edit') }}"
               class="mt-2 w-full inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl border border-slate-200 text-sm font-semibold text-slate-600 hover:bg-blush transition-colors">
                <span class="material-symbols-outlined text-[18px]">lock_reset</span>
                Ganti password
            </a>
            <form method="POST" action="{{ route('admin.logout') }}" class="mt-2">
                @csrf
                <button type="submit" class="w-full inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl border border-slate-200 text-sm font-semibold text-slate-600 hover:bg-blush transition-colors">
                    <span class="material-symbols-outlined text-[18px]">logout</span>
                    Log out
                </button>
            </form>
        </div>
    </aside>

    <!-- Main Content -->
    <div class="lg:ml-72 min-h-screen flex flex-col">
        <header class="lg:hidden sticky top-0 z-30 flex items-center gap-3 bg-white border-b border-slate-200 px-4 py-3">
            <button type="button" id="sidebar-open" class="inline-flex items-center justify-center size-10 rounded-xl text-ink hover:bg-blush" aria-label="Open navigation" aria-controls="admin-sidebar" aria-expanded="false">
                <span class="material-symbols-outlined">menu</span>
            </button>
            <span class="font-display font-bold text-ink">Travelo Admin</span>
        </header>

        <main class="flex-1">
            @yield('content')
        </main>
    </div>
</div>

<script>
    (function () {
        const sidebar = document.getElementById('admin-sidebar');
        const backdrop = document.getElementById('sidebar-backdrop');
        const openButton = document.getElementById('sidebar-open');
        const closeButton = document.getElementById('sidebar-close');
        const body = document.getElementById('app-body');

        function setOpen(open) {
            if (!sidebar || !backdrop || !openButton) return;
            sidebar.classList.toggle('-translate-x-full', !open);
            backdrop.classList.toggle('hidden', !open);
            openButton.setAttribute('aria-expanded', open ? 'true' : 'false');
            document.body.classList.toggle('overflow-hidden', open);
        }

        openButton?.addEventListener('click', function () { setOpen(true); });
        closeButton?.addEventListener('click', function () { setOpen(false); });
        backdrop?.addEventListener('click', function () { setOpen(false); });
        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape') setOpen(false);
        });
    })();
</script>

@stack('scripts')
<script>
    /*
     * Live search for admin list pages.
     *
     * Every listed page keeps its filters in hidden inputs inside a GET form;
     * submitting 450 ms after the last keystroke makes results appear without
     * pressing the search button repeatedly. Without JavaScript the form still
     * submits normally.
     */
    (function () {
        var timer = null;

        document.querySelectorAll('form').forEach(function (form) {
            if ((form.getAttribute('method') || '').toLowerCase() !== 'get') return;

            var input = form.querySelector('input[type="search"][name="search"]');
            if (!input) return;

            var lastValue = input.value;

            input.addEventListener('input', function () {
                clearTimeout(timer);
                timer = setTimeout(function () {
                    if (input.value === lastValue) return;
                    lastValue = input.value;

                    if (typeof form.requestSubmit === 'function') {
                        form.requestSubmit();
                    } else {
                        form.submit();
                    }
                }, 450);
            });
        });
    })();
</script>
</body>
</html>
