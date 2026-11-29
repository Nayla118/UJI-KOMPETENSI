<!DOCTYPE html>
<html lang="{{ $locale ?? 'id' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="light">
    <title>{{ $__env->yieldContent('page_title') }} · Travelo</title>
    <meta name="description" content="@yield('page_description')">
    <link rel="icon" type="image/png" href="{{ asset('images/logos/travelo-favicon.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Nunito:wght@600;700;800&family=Nunito+Sans:wght@400;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --cotton: #E9A0B8;
            --blush: #F9E7ED;
            --vanilla: #FFF9F7;
            --rosewood: #A95372;
            --plum: #493747;
            --muted: #6E5A68;
            --border: #E7D9DF;
        }
        * { box-sizing: border-box; }
        body {
            margin: 0;
            background: var(--vanilla);
            color: var(--plum);
            font-family: 'Nunito Sans', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif;
            line-height: 1.7;
            font-size: 15px;
        }
        a { color: var(--rosewood); }
        .topbar { background: #fff; border-bottom: 1px solid var(--border); position: sticky; top: 0; z-index: 10; }
        .topbar-inner {
            max-width: 860px; margin: 0 auto; padding: 14px 20px;
            display: flex; align-items: center; justify-content: space-between; gap: 16px; flex-wrap: wrap;
        }
        .brand { font-family: 'Nunito', sans-serif; font-weight: 800; font-size: 20px; color: var(--rosewood); text-decoration: none; letter-spacing: .3px; }
        .nav { display: flex; align-items: center; gap: 6px; flex-wrap: wrap; }
        .nav a { text-decoration: none; font-weight: 600; font-size: 14px; color: var(--muted); padding: 8px 12px; border-radius: 10px; }
        .nav a:hover { background: var(--blush); color: var(--rosewood); }
        .nav a.active { background: var(--blush); color: var(--rosewood); }
        .lang { display: inline-flex; border: 1px solid var(--border); border-radius: 10px; overflow: hidden; margin-left: 4px; }
        .lang a { padding: 6px 10px; font-size: 12px; font-weight: 700; color: var(--muted); text-decoration: none; }
        .lang a.active { background: var(--rosewood); color: #fff; }
        .hero { background: var(--rosewood); color: #fff; padding: 40px 20px 36px; }
        .hero-inner { max-width: 860px; margin: 0 auto; }
        .hero h1 { font-family: 'Nunito', sans-serif; font-size: 30px; line-height: 1.25; margin: 0 0 10px; }
        .hero p { margin: 0; color: #F9E7ED; font-size: 14px; }
        .meta { max-width: 860px; margin: -18px auto 0; padding: 0 20px; }
        .meta-card {
            background: #fff; border: 1px solid var(--border); border-radius: 16px; padding: 14px 18px;
            display: flex; flex-wrap: wrap; gap: 8px 24px; font-size: 13px; color: var(--muted);
        }
        .meta-card strong { color: var(--plum); }
        main { max-width: 860px; margin: 0 auto; padding: 28px 20px 8px; }
        .intro {
            background: var(--blush); border: 1px solid var(--border); border-radius: 16px;
            padding: 16px 18px; margin: 0 0 22px; color: var(--plum);
        }
        section { background: #fff; border: 1px solid var(--border); border-radius: 16px; padding: 20px 22px; margin: 0 0 14px; }
        section h2 { font-family: 'Nunito', sans-serif; font-size: 17px; margin: 0 0 10px; color: var(--rosewood); }
        section p { margin: 0 0 10px; }
        section p:last-child { margin-bottom: 0; }
        section ul { margin: 0; padding-left: 20px; }
        section li { margin-bottom: 8px; }
        section li:last-child { margin-bottom: 0; }
        .contact { background: #fff; border: 1px solid var(--border); border-radius: 16px; padding: 20px 22px; margin: 20px 0; }
        .contact h2 { font-family: 'Nunito', sans-serif; font-size: 17px; margin: 0 0 8px; color: var(--rosewood); }
        .contact dl { margin: 12px 0 0; display: grid; grid-template-columns: max-content 1fr; gap: 6px 16px; font-size: 14px; }
        .contact dt { color: var(--muted); }
        .contact dd { margin: 0; font-weight: 600; }
        .note { font-size: 12px; color: var(--muted); text-align: center; max-width: 860px; margin: 6px auto 0; padding: 0 24px; }
        footer { max-width: 860px; margin: 0 auto; padding: 20px; color: var(--muted); font-size: 12px; text-align: center; }
        @media (max-width: 640px) { .hero h1 { font-size: 24px; } }
    </style>
</head>
<body>
    <header class="topbar">
        <div class="topbar-inner">
            <a class="brand" href="{{ url('/') }}">Travelo</a>
            <nav class="nav">
                <a href="{{ route('legal.terms', ['lang' => $locale]) }}" class="{{ $page === 'terms' ? 'active' : '' }}">
                    {{ __('legal.common.terms_link') }}
                </a>
                <a href="{{ route('legal.privacy', ['lang' => $locale]) }}" class="{{ $page === 'privacy' ? 'active' : '' }}">
                    {{ __('legal.common.privacy_link') }}
                </a>
                <span class="lang" aria-label="{{ __('legal.common.language') }}">
                    <a href="{{ route('legal.'.$page, ['lang' => 'id']) }}" class="{{ $locale === 'id' ? 'active' : '' }}">ID</a>
                    <a href="{{ route('legal.'.$page, ['lang' => 'en']) }}" class="{{ $locale === 'en' ? 'active' : '' }}">EN</a>
                </span>
            </nav>
        </div>
    </header>

    <div class="hero">
        <div class="hero-inner">
            <h1>@yield('page_title')</h1>
            <p>@yield('page_subtitle')</p>
        </div>
    </div>

    <div class="meta">
        <div class="meta-card">
            <span><strong>{{ __('legal.common.effective') }}:</strong> {{ $updatedAt }}</span>
            <span><strong>{{ __('legal.common.version') }}:</strong> {{ $version }}</span>
            <span><strong>{{ __('legal.common.entity') }}:</strong> {{ $entity }}</span>
        </div>
    </div>

    <main>
        @yield('content')

        <div class="contact">
            <h2>{{ __('legal.common.contact_title') }}</h2>
            @if ($contactEmail)
                <p>{{ __('legal.common.contact_body', ['email' => $contactEmail]) }}</p>
            @else
                <p>{{ __('legal.common.contact_missing') }}</p>
            @endif
            <dl>
                <dt>{{ __('legal.common.entity') }}</dt>
                <dd>{{ $entity }}</dd>
                @if ($contactEmail)
                    <dt>Email</dt>
                    <dd><a href="mailto:{{ $contactEmail }}">{{ $contactEmail }}</a></dd>
                @endif
                @if ($address !== '')
                    <dt>{{ __('legal.common.address') }}</dt>
                    <dd>{{ $address }}</dd>
                @endif
            </dl>
        </div>
    </main>

    <p class="note">{{ __('legal.common.governing') }}</p>
    <footer>{{ __('legal.common.footer', ['year' => date('Y')]) }}</footer>
</body>
</html>
