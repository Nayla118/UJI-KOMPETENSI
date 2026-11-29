<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $code }} — {{ $heading }} | {{ config('app.name', 'Travelo') }}</title>
    <link rel="icon" type="image/png" href="/images/logos/travelo-favicon.png">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Nunito:wght@700;800&family=Nunito+Sans:wght@400;600&display=swap" rel="stylesheet">
    <style>
        :root { --ink:#241a1e; --muted:#7a666d; --rose:#8d3b52; --cream:#fffbf7; --line:#ecdfe3; }
        * { box-sizing: border-box; }
        body {
            margin: 0; min-height: 100vh; display: grid; place-items: center;
            background: radial-gradient(120% 80% at 50% 0%, #fbe9ec 0%, var(--cream) 55%);
            color: var(--ink); font-family: "Nunito Sans", system-ui, sans-serif;
            padding: 28px; text-align: center;
        }
        .card { max-width: 520px; }
        .brand {
            display: inline-flex; align-items: center; gap: 10px;
            font-family: "Nunito", sans-serif; font-weight: 800; font-size: 18px;
            color: var(--ink); text-decoration: none; margin-bottom: 26px;
        }
        .brand img { width: 34px; height: 34px; }
        .code {
            font-family: "Nunito", sans-serif; font-weight: 800;
            font-size: clamp(72px, 16vw, 120px); line-height: .9;
            letter-spacing: -.06em; color: var(--rose); margin: 0;
        }
        h1 { font-family: "Nunito", sans-serif; font-size: 24px; letter-spacing: -.02em; margin: 14px 0 10px; }
        p { color: var(--muted); line-height: 1.65; margin: 0 auto 26px; max-width: 42ch; font-size: 15px; }
        .actions { display: flex; gap: 10px; justify-content: center; flex-wrap: wrap; }
        .btn {
            display: inline-flex; align-items: center; justify-content: center;
            min-height: 46px; padding: 0 20px; border-radius: 999px;
            font-weight: 700; font-size: 14px; text-decoration: none;
            background: var(--rose); color: #fff;
        }
        .btn.ghost { background: #fff; color: var(--rose); border: 1px solid var(--line); }
        footer { margin-top: 30px; font-size: 12px; color: var(--muted); }
    </style>
</head>
<body>
    <div class="card">
        <a class="brand" href="{{ url('/') }}">
            <img src="/images/logos/travelo-logo-primary.png" alt="" width="34" height="34">
            {{ config('app.name', 'Travelo') }}
        </a>

        <p class="code">{{ $code }}</p>
        <h1>{{ $heading }}</h1>
        <p>{{ $message }}</p>

        <div class="actions">
            <a class="btn" href="{{ url('/') }}">Kembali ke beranda</a>
            <a class="btn ghost" href="javascript:history.back()">Halaman sebelumnya</a>
        </div>

        <footer>&copy; {{ date('Y') }} {{ config('app.name', 'Travelo') }}</footer>
    </div>
</body>
</html>
