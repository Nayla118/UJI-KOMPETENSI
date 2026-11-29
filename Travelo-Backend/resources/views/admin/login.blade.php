<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Masuk panel — Travelo</title>
    <link rel="icon" type="image/png" href="/images/logos/travelo-favicon.png">
    <link rel="apple-touch-icon" href="/images/logos/travelo-logo-192.png">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Nunito:wght@600;700;800&family=Nunito+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">

    @vite('resources/css/app.css')

    <style>
        .login {
            --ink: #241a1e;
            --muted: #7a666d;
            --rose: #8d3b52;
            --rose-deep: #5f2333;
            --cream: #fffbf7;
            --field: #f7f0ec;
            --line: #ecdfe3;
            min-height: 100vh;
            display: grid;
            grid-template-columns: 1.1fr .9fr;
            background: var(--cream);
            color: var(--ink);
            font-family: "Nunito Sans", ui-sans-serif, system-ui, sans-serif;
        }

        .login__visual {
            position: relative;
            overflow: hidden;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            padding: clamp(28px, 4vw, 56px);
            color: #fff;
            background:
                linear-gradient(180deg, rgba(24, 10, 16, .25) 0%, rgba(24, 10, 16, .55) 55%, rgba(24, 10, 16, .88) 100%),
                <?php echo $featuredImage ? 'url("' . e($featuredImage) . '")' : 'radial-gradient(120% 100% at 80% 0%, #b06a72 0%, #6d2c40 45%, #3c1c28 100%)'; ?>;
            background-size: cover;
            background-position: center;
        }

        .login__visual::after {
            content: "";
            position: absolute;
            inset: 0;
            background: radial-gradient(90% 60% at 15% 100%, rgba(141, 59, 82, .35), transparent 70%);
            pointer-events: none;
        }

        .login__brand {
            position: relative;
            z-index: 1;
            display: inline-flex;
            align-items: center;
            gap: 12px;
            font-family: "Nunito", sans-serif;
            font-weight: 800;
            letter-spacing: -.02em;
            font-size: 19px;
            color: #fff;
            text-decoration: none;
        }

        .login__brand img { width: 40px; height: 40px; }

        .login__pitch { position: relative; z-index: 1; max-width: 30ch; }

        .login__chip {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 7px 12px;
            border-radius: 999px;
            background: rgba(255, 255, 255, .14);
            border: 1px solid rgba(255, 255, 255, .22);
            font-size: 11px;
            font-weight: 700;
            letter-spacing: .16em;
            text-transform: uppercase;
            color: #ffe8e4;
            backdrop-filter: blur(6px);
        }

        .login__chip::before {
            content: "";
            width: 6px; height: 6px;
            border-radius: 50%;
            background: #ffd9cf;
        }

        .login__title {
            font-family: "Nunito", sans-serif;
            font-weight: 800;
            font-size: clamp(38px, 4.6vw, 62px);
            line-height: .98;
            letter-spacing: -.045em;
            margin: 18px 0 14px;
        }

        .login__sub {
            margin: 0;
            font-size: clamp(14px, 1.3vw, 16px);
            color: rgba(255, 255, 255, .82);
            line-height: 1.6;
        }

        .login__stats {
            position: relative;
            z-index: 1;
            display: flex;
            align-items: center;
            gap: 18px;
            margin-top: 30px;
            font-size: 13px;
            color: rgba(255, 255, 255, .8);
        }

        .login__stats strong {
            font-family: "Nunito", sans-serif;
            font-size: 17px;
            font-weight: 800;
            color: #fff;
            margin-right: 4px;
        }

        .login__stats .dot { width: 4px; height: 4px; border-radius: 50%; background: rgba(255,255,255,.4); }

        .login__link {
            position: relative;
            z-index: 1;
            color: #fff;
            font-size: 13px;
            font-weight: 700;
            text-decoration: underline;
            text-underline-offset: 4px;
            text-decoration-color: rgba(255,255,255,.5);
            align-self: flex-start;
            margin-top: 26px;
        }

        .login__panel {
            display: flex;
            align-items: center;
            justify-content: center;
            padding: clamp(26px, 5vw, 64px);
        }

        .login__form { width: 100%; max-width: 372px; }

        .login__eyebrow {
            font-size: 12px;
            font-weight: 700;
            letter-spacing: .18em;
            text-transform: uppercase;
            color: var(--rose);
            margin: 0 0 10px;
        }

        .login__h1 {
            font-family: "Nunito", sans-serif;
            font-size: 30px;
            font-weight: 800;
            letter-spacing: -.03em;
            margin: 0 0 6px;
        }

        .login__hint { margin: 0 0 28px; color: var(--muted); font-size: 14px; line-height: 1.6; }

        .field { margin-bottom: 16px; }

        .field label {
            display: block;
            font-size: 12px;
            font-weight: 700;
            letter-spacing: .04em;
            text-transform: uppercase;
            color: var(--muted);
            margin-bottom: 7px;
        }

        .field__wrap { position: relative; }

        .field input {
            width: 100%;
            min-height: 52px;
            padding: 14px 16px;
            border: 1px solid transparent;
            border-radius: 16px;
            background: var(--field);
            color: var(--ink);
            font-size: 15px;
            font-family: inherit;
            outline: none;
            transition: background .15s ease, box-shadow .15s ease;
        }

        .field input::placeholder { color: #a08c93; }

        .field input:focus {
            background: #fff;
            box-shadow: 0 0 0 2px rgba(141, 59, 82, .22);
        }

        .field__toggle {
            position: absolute;
            top: 50%;
            right: 6px;
            transform: translateY(-50%);
            border: 0;
            background: transparent;
            color: var(--rose);
            font: inherit;
            font-size: 12px;
            font-weight: 700;
            padding: 10px 12px;
            border-radius: 10px;
            cursor: pointer;
        }

        .remember {
            display: flex;
            align-items: center;
            gap: 10px;
            color: var(--muted);
            font-size: 13px;
            margin: 6px 0 24px;
            cursor: pointer;
        }

        .remember input {
            width: 18px; height: 18px;
            accent-color: var(--rose);
        }

        .submit {
            width: 100%;
            min-height: 52px;
            border: 0;
            border-radius: 999px;
            background: var(--rose);
            color: #fff;
            font-family: "Nunito", sans-serif;
            font-size: 16px;
            font-weight: 800;
            letter-spacing: -.01em;
            cursor: pointer;
            transition: background .15s ease, transform .15s ease;
        }

        .submit:hover { background: var(--rose-deep); transform: translateY(-1px); }
        .submit:active { transform: none; }

        .alert {
            background: #fff1f0;
            border: 1px solid #f3c9c5;
            color: #8c2b22;
            padding: 12px 14px;
            border-radius: 14px;
            font-size: 13px;
            margin-bottom: 18px;
        }

        .login__legal {
            margin: 20px 0 0;
            font-size: 12px;
            line-height: 1.7;
            color: var(--muted);
        }

        .login__legal a { color: var(--rose); font-weight: 700; text-decoration: none; }
        .login__legal a:hover { text-decoration: underline; }

        .login__back {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-top: 28px;
            font-size: 12px;
            color: var(--muted);
        }

        .login__back a { color: var(--rose); font-weight: 700; text-decoration: none; }

        @media (max-width: 900px) {
            .login { grid-template-columns: 1fr; }
            .login__visual {
                min-height: 240px;
                padding: 22px 22px 26px;
                background-position: center 40%;
            }
            .login__title { font-size: 30px; margin: 12px 0 8px; max-width: 18ch; }
            .login__sub { font-size: 13px; max-width: 34ch; }
            .login__stats, .login__link { display: none; }
            .login__panel { align-items: flex-start; padding: 26px 22px 40px; }
            .login__form { max-width: none; }
        }
    </style>
</head>
<body>
    <main class="login">
        <section class="login__visual">
            <a href="{{ url('/') }}" class="login__brand">
                <img src="/images/logos/travelo-logo-primary.png" alt="" width="40" height="40">
                {{ config('app.name', 'Travelo') }}
            </a>

            <div class="login__pitch">
                <span class="login__chip">Panel operasional</span>
                <h1 class="login__title">Semua trip, satu panel.</h1>
                <p class="login__sub">
                    Paket, kapasitas, pembayaran, refund, dan scan gerbang —
                    semuanya sinkron tanpa spreadsheet.
                </p>

                <div class="login__stats">
                    <span><strong>{{ $stats['destinations'] ?? 0 }}</strong>destinasi</span>
                    <span class="dot" aria-hidden="true"></span>
                    <span><strong>{{ $stats['packages'] ?? 0 }}</strong>paket</span>
                    <span class="dot" aria-hidden="true"></span>
                    <span><strong>{{ $stats['bookings'] ?? 0 }}</strong>booking</span>
                </div>
            </div>

            <a class="login__link" href="{{ url('/') }}">Lihat website →</a>
        </section>

        <section class="login__panel">
            <div class="login__form">
                <p class="login__eyebrow">Masuk</p>
                <h2 class="login__h1">Selamat datang kembali.</h2>
                <p class="login__hint">Admin, manajer, dan staf gerbang memakai akun ini. Traveller memakai aplikasi.</p>

                @if ($errors->any())
                    <div class="alert" role="alert" aria-live="polite">{{ $errors->first() }}</div>
                @endif

                <form method="POST" action="{{ route('admin.login') }}" novalidate>
                    @csrf

                    <div class="field">
                        <label for="email">Email</label>
                        <div class="field__wrap">
                            <input
                                type="email"
                                name="email"
                                id="email"
                                value="{{ old('email') }}"
                                placeholder="admin@travelo.com"
                                autocomplete="username"
                                inputmode="email"
                                required
                                autofocus
                            >
                        </div>
                    </div>

                    <div class="field">
                        <label for="password">Password</label>
                        <div class="field__wrap">
                            <input
                                type="password"
                                name="password"
                                id="password"
                                placeholder="Masukkan password"
                                autocomplete="current-password"
                                required
                            >
                            <button type="button" class="field__toggle" id="toggle-password" aria-label="Tampilkan password">Lihat</button>
                        </div>
                    </div>

                    <label class="remember">
                        <input type="checkbox" name="remember">
                        <span>Ingat saya di perangkat ini</span>
                    </label>

                    <button type="submit" class="submit">Masuk</button>
                </form>

                <p class="login__legal">
                    Dengan masuk kamu menyetujui
                    <a href="{{ route('legal.terms') }}">Syarat &amp; Ketentuan</a> dan
                    <a href="{{ route('legal.privacy') }}">Kebijakan Privasi</a>.
                </p>

                <div class="login__back">
                    <a href="{{ url('/') }}">← Beranda</a>
                    <span>&copy; {{ date('Y') }} {{ config('app.name', 'Travelo') }}</span>
                </div>
            </div>
        </section>
    </main>

    <script>
        // Show/hide password without a library; the label follows the state.
        (function () {
            var toggle = document.getElementById('toggle-password');
            var input = document.getElementById('password');
            if (!toggle || !input) return;

            toggle.addEventListener('click', function () {
                var showing = input.type === 'text';
                input.type = showing ? 'password' : 'text';
                toggle.textContent = showing ? 'Lihat' : 'Sembunyikan';
                toggle.setAttribute('aria-label', showing ? 'Tampilkan password' : 'Sembunyikan password');
            });
        })();
    </script>
</body>
</html>
