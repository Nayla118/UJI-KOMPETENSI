<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ config('app.name', 'Travelo') }} — Tiket wisata yang aman dan mudah</title>
    <meta name="description" content="Pesan paket wisata, terima e-ticket ber-QR, dan masuk ke destinasi tanpa antre. Reschedule, refund, dan kredit perjalanan dalam satu aplikasi.">
    <link rel="canonical" href="{{ url('/') }}">
    <meta property="og:type" content="website">
    <meta property="og:site_name" content="{{ config('app.name', 'Travelo') }}">
    <meta property="og:title" content="{{ config('app.name', 'Travelo') }} — Tiket wisata yang aman dan mudah">
    <meta property="og:description" content="Pesan paket wisata, bayar lewat QRIS, dan tunjukkan e-ticket ber-QR di gerbang. Refund H-3 penuh dan kredit perjalanan 6 bulan.">
    <meta property="og:url" content="{{ url('/') }}">
    @php($shareImage = $destinations->first()?->imageUrl ?? asset('images/logos/travelo-logo-192.png'))
    <meta property="og:image" content="{{ $shareImage }}">
    <meta property="og:locale" content="id_ID">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="{{ config('app.name', 'Travelo') }} — Tiket wisata yang aman dan mudah">
    <meta name="twitter:description" content="Paket wisata, e-ticket ber-QR, refund dan kredit perjalanan dalam satu aplikasi.">
    <meta name="twitter:image" content="{{ $shareImage }}">
    <style>
        :root {
            --ink: #2b1a20;
            --muted: #6f5b63;
            --rose: #8d3b52;
            --rose-deep: #632637;
            --blush: #fbf1f3;
            --cream: #fffaf5;
            --line: #ecd9de;
            --sage: #2f6b52;
        }

        * { box-sizing: border-box; }

        body {
            margin: 0;
            font-family: "Instrument Sans", ui-sans-serif, system-ui, -apple-system, "Segoe UI", sans-serif;
            color: var(--ink);
            background: var(--cream);
            line-height: 1.55;
        }

        a { color: inherit; }

        .wrap { width: min(1120px, 92vw); margin: 0 auto; }

        header.nav {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 22px 0;
        }

        .brand {
            display: flex;
            align-items: center;
            gap: 10px;
            font-weight: 700;
            font-size: 20px;
            letter-spacing: -0.02em;
        }

        .brand-mark {
            width: 34px; height: 34px;
            border-radius: 12px;
            background: linear-gradient(140deg, var(--rose), #d08a6a);
            display: grid; place-items: center;
            color: #fff; font-size: 17px;
        }

        nav.links { display: flex; gap: 22px; font-size: 14px; color: var(--muted); }
        nav.links a { text-decoration: none; }
        nav.links a:hover { color: var(--rose); }

        .hero {
            position: relative;
            overflow: hidden;
            border-radius: 28px;
            background:
                radial-gradient(120% 90% at 85% 10%, rgba(208, 138, 106, .55), transparent 55%),
                linear-gradient(140deg, #40202c 0%, #6d2c40 55%, #8d3b52 100%);
            color: #fff;
            padding: clamp(32px, 6vw, 68px);
            display: grid;
            grid-template-columns: 1.15fr .85fr;
            gap: 40px;
            align-items: center;
        }

        .hero::after {
            content: "";
            position: absolute;
            width: 420px; height: 420px;
            right: -120px; bottom: -200px;
            border-radius: 50%;
            border: 1px solid rgba(255, 255, 255, .18);
        }

        .eyebrow {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            font-size: 12px;
            letter-spacing: .18em;
            text-transform: uppercase;
            color: #f4d8d0;
            margin-bottom: 18px;
        }

        .eyebrow::before {
            content: "";
            width: 26px; height: 1px;
            background: #f4d8d0;
        }

        h1 {
            font-size: clamp(34px, 5vw, 56px);
            line-height: 1.06;
            letter-spacing: -0.035em;
            margin: 0 0 18px;
        }

        .hero p.lead {
            font-size: clamp(15px, 1.6vw, 18px);
            color: #f0dcd8;
            max-width: 46ch;
            margin: 0 0 28px;
        }

        .cta-row { display: flex; flex-wrap: wrap; gap: 12px; }

        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            padding: 13px 22px;
            border-radius: 999px;
            font-weight: 600;
            font-size: 15px;
            text-decoration: none;
            transition: transform .15s ease, background .15s ease;
        }

        .btn:hover { transform: translateY(-1px); }

        .btn-primary { background: #fff; color: var(--rose-deep); }
        .btn-ghost { border: 1px solid rgba(255, 255, 255, .45); color: #fff; }

        .stats { display: flex; gap: 26px; margin-top: 34px; flex-wrap: wrap; }
        .stat strong { display: block; font-size: 24px; letter-spacing: -0.02em; }
        .stat span { font-size: 12px; color: #e8cdc8; }

        .hero-card {
            background: rgba(255, 255, 255, .1);
            border: 1px solid rgba(255, 255, 255, .22);
            border-radius: 22px;
            padding: 20px;
            backdrop-filter: blur(6px);
        }

        .hero-card .ticket {
            background: #fff;
            color: var(--ink);
            border-radius: 16px;
            padding: 18px;
        }

        .ticket-row { display: flex; justify-content: space-between; font-size: 13px; color: var(--muted); margin-bottom: 6px; }
        .ticket-title { font-weight: 700; font-size: 16px; margin: 6px 0 12px; }
        .ticket-qr {
            height: 92px;
            border-radius: 12px;
            background:
                repeating-linear-gradient(90deg, #2b1a20 0 6px, #fff 6px 12px),
                repeating-linear-gradient(0deg, #2b1a20 0 6px, #fff 6px 12px);
            background-blend-mode: multiply;
            opacity: .85;
        }

        section { padding: clamp(44px, 7vw, 78px) 0; }

        .section-head { max-width: 60ch; margin-bottom: 30px; }
        .section-head h2 { font-size: clamp(26px, 3.2vw, 38px); letter-spacing: -0.03em; margin: 0 0 10px; }
        .section-head p { color: var(--muted); margin: 0; }

        .features { display: grid; grid-template-columns: repeat(auto-fit, minmax(230px, 1fr)); gap: 16px; }
        .feature {
            background: #fff;
            border: 1px solid var(--line);
            border-radius: 18px;
            padding: 22px;
        }
        .feature .dot {
            width: 38px; height: 38px; border-radius: 11px;
            background: var(--blush); color: var(--rose);
            display: grid; place-items: center; font-size: 18px; margin-bottom: 14px;
        }
        .feature h3 { font-size: 16px; margin: 0 0 6px; }
        .feature p { margin: 0; font-size: 14px; color: var(--muted); }

        .dest-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 18px; }
        .dest {
            border-radius: 20px;
            overflow: hidden;
            background: #fff;
            border: 1px solid var(--line);
            display: flex;
            flex-direction: column;
        }
        .dest img { width: 100%; height: 170px; object-fit: cover; display: block; }
        .dest .body { padding: 16px 18px 20px; }
        .dest h3 { font-size: 17px; margin: 0 0 4px; letter-spacing: -0.01em; }
        .dest .place { font-size: 13px; color: var(--muted); }
        .dest .price { margin-top: 12px; font-weight: 700; color: var(--rose); font-size: 15px; }
        .dest .price small { font-weight: 400; color: var(--muted); }

        .steps { display: grid; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); gap: 16px; counter-reset: step; }
        .step {
            background: #fff;
            border: 1px solid var(--line);
            border-radius: 18px;
            padding: 24px;
            counter-increment: step;
        }
        .step::before {
            content: "0" counter(step);
            font-weight: 700;
            color: var(--rose);
            letter-spacing: .08em;
            font-size: 13px;
        }
        .step h3 { margin: 10px 0 6px; font-size: 17px; }
        .step p { margin: 0; color: var(--muted); font-size: 14px; }

        .band {
            background: linear-gradient(120deg, #fff, var(--blush));
            border: 1px solid var(--line);
            border-radius: 24px;
            padding: clamp(26px, 4vw, 44px);
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 22px;
            flex-wrap: wrap;
        }
        .band h2 { margin: 0 0 6px; font-size: clamp(22px, 2.6vw, 30px); letter-spacing: -0.02em; }
        .band p { margin: 0; color: var(--muted); }
        .btn-dark { background: var(--rose-deep); color: #fff; }
        .btn-outline { border: 1px solid var(--rose); color: var(--rose); background: #fff; }

        footer {
            border-top: 1px solid var(--line);
            padding: 30px 0 46px;
            color: var(--muted);
            font-size: 14px;
        }
        footer .row { display: flex; justify-content: space-between; gap: 18px; flex-wrap: wrap; }
        footer a { text-decoration: none; margin-right: 16px; }
        footer a:hover { color: var(--rose); }

        @media (max-width: 860px) {
            .hero { grid-template-columns: 1fr; }
            .hero-card { display: none; }
            nav.links { display: none; }
        }
    </style>
</head>
<body>
    <div class="wrap">
        <header class="nav">
            <div class="brand">
                <span class="brand-mark">✈</span>
                {{ config('app.name', 'Travelo') }}
            </div>
            <nav class="links">
                <a href="#destinasi">Destinasi</a>
                <a href="#cara-kerja">Cara kerja</a>
                <a href="{{ url('/terms') }}">Syarat</a>
                <a href="{{ url('/privacy') }}">Privasi</a>
                <a href="{{ url('/admin/login') }}">Masuk admin</a>
            </nav>
        </header>

        <section class="hero">
            <div>
                <div class="eyebrow">Travel agent digital</div>
                <h1>Pesan perjalanan,<br>masuk destinasi<br>cukup satu scan.</h1>
                <p class="lead">
                    Travelo menghubungkan traveller dengan paket wisata pilihan: pilih tanggal,
                    bayar aman lewat Midtrans, lalu tunjukkan e-ticket ber-QR di gerbang.
                    Reschedule, refund, dan kredit perjalanan semuanya dari satu aplikasi.
                </p>
                <div class="cta-row">
                    <a class="btn btn-primary" href="{{ url('/admin/login') }}">Masuk panel</a>
                    <a class="btn btn-ghost" href="#cara-kerja">Lihat cara kerja</a>
                </div>
                <div class="stats">
                    <div class="stat">
                        <strong>{{ $stats['destinations'] ?? 0 }}</strong>
                        <span>Destinasi</span>
                    </div>
                    <div class="stat">
                        <strong>{{ $stats['packages'] ?? 0 }}</strong>
                        <span>Paket wisata</span>
                    </div>
                    <div class="stat">
                        <strong>{{ $stats['bookings'] ?? 0 }}</strong>
                        <span>Booking diproses</span>
                    </div>
                </div>
            </div>
            <div class="hero-card">
                <div class="ticket">
                    <div class="ticket-row">
                        <span>E-ticket</span>
                        <span>{{ now()->format('d M Y') }}</span>
                    </div>
                    <div class="ticket-title">Bromo Sunrise</div>
                    <div class="ticket-row"><span>2 dewasa · 1 anak</span><span>Lunas</span></div>
                    <div class="ticket-qr" aria-hidden="true"></div>
                    <div class="ticket-row" style="margin-top:10px">
                        <span>Scan di gerbang</span>
                        <span>Berlaku sekali</span>
                    </div>
                </div>
            </div>
        </section>

        <section id="destinasi">
            <div class="section-head">
                <h2>Destinasi yang bisa dipesan sekarang</h2>
                <p>Dikelola langsung oleh pemilik destinasi: kapasitas per tanggal, harga dewasa/anak, dan titik kumpul yang jelas.</p>
            </div>

            <div class="dest-grid">
                @forelse ($destinations as $destination)
                    <article class="dest">
                        @if ($destination->imageUrl)
                            <img src="{{ $destination->imageUrl }}" alt="{{ $destination->name }}" loading="lazy">
                        @endif
                        <div class="body">
                            <h3>{{ $destination->name }}</h3>
                            <div class="place">{{ $destination->city }}, {{ $destination->country }}</div>
                            @if ($destination->packages_min_price)
                                <div class="price">
                                    Rp {{ number_format($destination->packages_min_price, 0, ',', '.') }}
                                    <small>/ orang</small>
                                </div>
                            @endif
                        </div>
                    </article>
                @empty
                    <p>Belum ada destinasi yang dipublikasikan. Tambahkan dari panel admin.</p>
                @endforelse
            </div>
        </section>

        <section>
            <div class="section-head">
                <h2>Kenapa Travelo</h2>
                <p>Alur tiket yang rapi dari pembayaran sampai scan gerbang.</p>
            </div>
            <div class="features">
                <div class="feature">
                    <div class="dot">◎</div>
                    <h3>Harga transparan</h3>
                    <p>Tarif dewasa, anak, dan bayi dihitung server; promo dan kredit tidak bisa dobel.</p>
                </div>
                <div class="feature">
                    <div class="dot">▤</div>
                    <h3>E-ticket ber-QR</h3>
                    <p>Token ditandatangani, berlaku sekali, dan tetap bisa dibuka tanpa jaringan.</p>
                </div>
                <div class="feature">
                    <div class="dot">↺</div>
                    <h3>Ubah tanggal & refund</h3>
                    <p>Reschedule divalidasi terhadap kapasitas nyata; refund H-3 penuh, selebihnya 50%.</p>
                </div>
                <div class="feature">
                    <div class="dot">✓</div>
                    <h3>Scan gerbang</h3>
                    <p>Setiap scan tercatat: siapa, kapan, dan tiket versi berapa yang dipakai.</p>
                </div>
            </div>
        </section>

        <section id="cara-kerja">
            <div class="section-head">
                <h2>Cara kerja</h2>
                <p>Tiga langkah dari memilih paket sampai masuk destinasi.</p>
            </div>
            <div class="steps">
                <div class="step">
                    <h3>Pilih paket & tanggal</h3>
                    <p>Sisa kursi per tanggal terlihat langsung. Kalau penuh, gabung waitlist.</p>
                </div>
                <div class="step">
                    <h3>Bayar dengan aman</h3>
                    <p>QRIS, e-wallet, atau kartu lewat Midtrans. Tiket terbit setelah pembayaran terkonfirmasi.</p>
                </div>
                <div class="step">
                    <h3>Datang & scan</h3>
                    <p>Tunjukkan QR di gerbang. Petugas memindai, tiket ditandai terpakai sekali.</p>
                </div>
            </div>
        </section>

        <section id="aplikasi">
            <div class="band">
                <div>
                    <h2>Bawa Travelo di saku.</h2>
                    <p>Aplikasi Android untuk memesan, menyimpan e-ticket offline, dan mengajukan refund.</p>
                </div>
                <div class="cta-row">
                    @if (config('travelo.app.download_url'))
                        <a class="btn btn-dark" href="{{ config('travelo.app.download_url') }}" rel="noopener">Unduh aplikasi</a>
                    @else
                        <span class="btn btn-outline">Aplikasi Android segera hadir</span>
                    @endif
                </div>
            </div>
        </section>

        <section>
            <div class="band">
                <div>
                    <h2>Butuh panel untuk mengelola destinasi?</h2>
                    <p>Admin dan pemilik destinasi mengatur paket, kapasitas, booking, refund, dan laporan dari satu tempat.</p>
                </div>
                <div class="cta-row">
                    <a class="btn btn-dark" href="{{ url('/admin/login') }}">Masuk panel</a>
                    <a class="btn btn-outline" href="{{ url('/terms') }}">Baca syarat</a>
                </div>
            </div>
        </section>

        <footer>
            <div class="row">
                <div>© {{ now()->year }} {{ config('app.name', 'Travelo') }}. Semua harga dalam IDR.</div>
                <div>
                    <a href="{{ url('/terms') }}">Syarat & ketentuan</a>
                    <a href="{{ url('/privacy') }}">Kebijakan privasi</a>
                    <a href="{{ url('/admin/login') }}">Admin</a>
                </div>
            </div>
        </footer>
    </div>
</body>
</html>
