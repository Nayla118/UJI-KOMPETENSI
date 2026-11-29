<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Masuk panel | Travelo</title>
    <link rel="icon" type="image/png" href="/images/logos/travelo-favicon.png">
    <link rel="apple-touch-icon" href="/images/logos/travelo-logo-192.png">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Nunito:wght@600;700;800&family=Nunito+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">

    <!-- Compiled theme (Tailwind v4 + project tokens). No CDN. -->
    @vite('resources/css/app.css')
</head>
<body class="min-h-screen bg-cream font-sans text-ink">
    <main class="min-h-screen grid lg:grid-cols-[1.05fr_1fr]">

        <!-- Brand / explanation panel -->
        <section class="relative overflow-hidden bg-gradient-to-br from-[#3c1c28] via-[#6d2c40] to-[#8d3b52] text-white px-6 py-10 sm:px-10 lg:px-14 lg:py-14 flex flex-col justify-between">
            <div aria-hidden="true" class="pointer-events-none absolute -right-24 -top-24 h-72 w-72 rounded-full border border-white/15"></div>
            <div aria-hidden="true" class="pointer-events-none absolute -left-20 bottom-10 h-64 w-64 rounded-full bg-white/5 blur-2xl"></div>

            <div class="relative">
                <a href="{{ url('/') }}" class="inline-flex items-center gap-3 text-white/90 hover:text-white">
                    <img src="/images/logos/travelo-logo-primary.png" alt="Travelo" class="h-10 w-10" width="40" height="40">
                    <span class="text-lg font-extrabold tracking-tight">{{ config('app.name', 'Travelo') }}</span>
                </a>

                <p class="mt-10 text-xs font-semibold uppercase tracking-[0.22em] text-white/70">Panel operasional</p>
                <h1 class="mt-3 text-3xl sm:text-4xl lg:text-[2.6rem] font-extrabold leading-[1.1] tracking-tight">
                    Kelola perjalanan,<br>dari kursi pertama<br>sampai scan terakhir.
                </h1>
                <p class="mt-4 max-w-md text-sm sm:text-base text-white/80 leading-relaxed">
                    Satu tempat untuk paket wisata, kapasitas per tanggal, pembayaran,
                    refund, kredit perjalanan, dan riwayat scan gerbang.
                </p>

                <ul class="mt-8 space-y-4 max-w-md text-sm text-white/85">
                    <li class="flex gap-3">
                        <span class="mt-0.5 flex h-7 w-7 shrink-0 items-center justify-center rounded-lg bg-white/12 text-white">◎</span>
                        <span><strong class="font-semibold text-white">Kapasitas per tanggal.</strong> Kursi dihitung otomatis; tanggal penuh punya waitlist.</span>
                    </li>
                    <li class="flex gap-3">
                        <span class="mt-0.5 flex h-7 w-7 shrink-0 items-center justify-center rounded-lg bg-white/12 text-white">↺</span>
                        <span><strong class="font-semibold text-white">Refund yang adil.</strong> H-3 penuh, selebihnya 50%, atau jadi kredit 6 bulan.</span>
                    </li>
                    <li class="flex gap-3">
                        <span class="mt-0.5 flex h-7 w-7 shrink-0 items-center justify-center rounded-lg bg-white/12 text-white">✓</span>
                        <span><strong class="font-semibold text-white">Scan terekam.</strong> Tiap tiket divalidasi tanda tangan, versi, dan status pakai.</span>
                    </li>
                </ul>
            </div>

            <div class="relative mt-10 flex flex-wrap items-end gap-x-8 gap-y-4">
                <div>
                    <div class="text-2xl font-extrabold">{{ $stats['destinations'] ?? 0 }}</div>
                    <div class="text-xs text-white/70">Destinasi</div>
                </div>
                <div>
                    <div class="text-2xl font-extrabold">{{ $stats['packages'] ?? 0 }}</div>
                    <div class="text-xs text-white/70">Paket wisata</div>
                </div>
                <div>
                    <div class="text-2xl font-extrabold">{{ $stats['bookings'] ?? 0 }}</div>
                    <div class="text-xs text-white/70">Booking tercatat</div>
                </div>
                <a href="{{ url('/') }}" class="ml-auto text-xs font-semibold text-white/80 underline underline-offset-4 hover:text-white">
                    Lihat website →
                </a>
            </div>
        </section>

        <!-- Sign-in panel -->
        <section class="flex items-center justify-center px-4 py-10 sm:px-8 lg:px-12">
            <div class="w-full max-w-md">
                <div class="mb-7 lg:hidden">
                    <img src="/images/logos/travelo-logo-primary.png" alt="Travelo" class="h-16 w-16" width="64" height="64">
                </div>

                <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6 sm:p-8">
                    <h2 class="text-xl font-bold text-ink">Sign in</h2>
                    <p class="text-sm text-muted mt-1 mb-6">
                        Gunakan akun admin, manajer, atau staf Travelo. Traveller memakai aplikasi Android.
                    </p>

                    @if ($errors->any())
                        <div role="alert" aria-live="polite" class="bg-red-50 border border-red-200 text-red-800 px-4 py-3 rounded-xl mb-5 text-sm">
                            {{ $errors->first() }}
                        </div>
                    @endif

                    <form method="POST" action="{{ route('admin.login') }}" class="space-y-5">
                        @csrf

                        <div>
                            <label for="email" class="block text-sm font-semibold text-slate-700 mb-1.5">Email</label>
                            <input
                                type="email"
                                name="email"
                                id="email"
                                value="{{ old('email') }}"
                                class="w-full min-h-[48px] px-4 py-3 bg-white border border-slate-200 rounded-xl text-ink placeholder:text-slate-400 focus:ring-2 focus:ring-primary/20 focus:border-primary transition-colors outline-none"
                                placeholder="admin@travelo.com"
                                autocomplete="username"
                                inputmode="email"
                                required
                                autofocus
                            >
                        </div>

                        <div>
                            <label for="password" class="block text-sm font-semibold text-slate-700 mb-1.5">Password</label>
                            <input
                                type="password"
                                name="password"
                                id="password"
                                class="w-full min-h-[48px] px-4 py-3 bg-white border border-slate-200 rounded-xl text-ink placeholder:text-slate-400 focus:ring-2 focus:ring-primary/20 focus:border-primary transition-colors outline-none"
                                placeholder="Masukkan password"
                                autocomplete="current-password"
                                required
                            >
                        </div>

                        <label class="flex items-center gap-3 min-h-[48px] cursor-pointer">
                            <input
                                type="checkbox"
                                name="remember"
                                class="h-5 w-5 rounded border-slate-300 text-primary focus:ring-primary"
                            >
                            <span class="text-sm text-slate-600">Ingat saya di perangkat ini</span>
                        </label>

                        <button
                            type="submit"
                            class="w-full min-h-[48px] bg-primary hover:bg-primary-dark text-white py-3 rounded-xl font-bold transition-colors shadow-sm"
                        >
                            Sign in
                        </button>
                    </form>

                    <p class="mt-6 text-xs text-slate-500 leading-relaxed">
                        Dengan masuk, kamu menyetujui
                        <a href="{{ route('legal.terms') }}" class="font-medium text-primary hover:underline">Syarat &amp; Ketentuan</a>
                        dan
                        <a href="{{ route('legal.privacy') }}" class="font-medium text-primary hover:underline">Kebijakan Privasi</a>.
                        Akses tercatat di activity log.
                    </p>
                </div>

                <div class="mt-6 flex items-center justify-between text-xs text-slate-500">
                    <a href="{{ url('/') }}" class="font-medium text-primary hover:underline">← Kembali ke beranda</a>
                    <span>&copy; {{ date('Y') }} {{ config('app.name', 'Travelo') }}</span>
                </div>
            </div>
        </section>
    </main>
</body>
</html>
