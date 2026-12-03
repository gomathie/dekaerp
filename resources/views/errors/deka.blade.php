{{--
    Shared DEKA error page (2026-12-03, user: "build beautiful error pages").
    Self-contained on purpose: no Vite build, no session, no database, no
    external font, so it still renders when the thing that failed is one of
    those. Never print the exception message: it can carry SQL, paths or
    another company's data. The support reference is Sentry's event id only.
--}}
@php
    $code = (string) ($code ?? 500);
    $text = function (string $key, array $replace = []): string {
        $full = 'support::errors.'.$key;

        return trans()->has($full) ? __($full, $replace) : __($full, $replace, 'en');
    };

    $previous = url()->previous();
    $sameHost = parse_url($previous, PHP_URL_HOST) === request()->getHost()
        && rtrim($previous, '/') !== rtrim(request()->fullUrl(), '/');

    $reference = null;

    if ($code === '500' && app()->bound('sentry')) {
        try {
            $reference = (string) (app('sentry')->getLastEventId() ?? '') ?: null;
        } catch (\Throwable) {
            $reference = null;
        }
    }

    $locale = str_replace('_', '-', app()->getLocale());
    $rtl = in_array(substr($locale, 0, 2), ['ar', 'he', 'fa', 'ur'], true);
@endphp
<!DOCTYPE html>
<html lang="{{ $locale }}" dir="{{ $rtl ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>{{ $text($code.'.title') }} · DEKA</title>
    <link rel="icon" href="{{ asset('images/favicon.ico') }}">
    <style>
        :root {
            --ground: #f4f5f7;
            --ink: #1c242b;
            --muted: #5d6670;
            --line: rgba(28, 36, 43, .07);
            --accent: #f08a0c;
            --accent-ink: #1c242b;
            --accent-soft: rgba(253, 150, 31, .14);
            --button: #ffffff;
            --button-line: #d9dde2;
        }

        @media (prefers-color-scheme: dark) {
            :root {
                --ground: #12171c;
                --ink: #eef1f4;
                --muted: #9aa4ae;
                --line: rgba(238, 241, 244, .05);
                --accent: #fd961f;
                --accent-ink: #12171c;
                --accent-soft: rgba(253, 150, 31, .12);
                --button: #1b2229;
                --button-line: #2d363f;
            }
        }

        * { box-sizing: border-box; }

        html, body { height: 100%; margin: 0; }

        body {
            background:
                radial-gradient(60rem 30rem at 0% 0%, var(--accent-soft), transparent 60%),
                repeating-linear-gradient(to bottom, transparent 0 31px, var(--line) 31px 32px),
                var(--ground);
            color: var(--ink);
            font: 400 16px/1.6 ui-sans-serif, system-ui, -apple-system, "Segoe UI", Roboto, "Helvetica Neue", Arial, "Noto Sans", sans-serif;
            -webkit-font-smoothing: antialiased;
            display: flex;
            flex-direction: column;
            padding-inline: 20px;
        }

        .brand {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            padding-block: 28px;
            color: inherit;
            text-decoration: none;
            font-weight: 700;
            letter-spacing: .14em;
            font-size: 14px;
        }

        .brand img { width: 30px; height: 30px; }

        main {
            flex: 1;
            display: flex;
            align-items: center;
            padding-block: 24px 64px;
        }

        .panel { max-width: 34rem; margin-inline: auto; width: 100%; }

        .code {
            font-size: clamp(88px, 22vw, 148px);
            line-height: .9;
            font-weight: 800;
            letter-spacing: -.04em;
            font-variant-numeric: tabular-nums;
            color: transparent;
            -webkit-text-stroke: 2px var(--accent);
            margin: 0 0 20px;
            user-select: none;
        }

        .eyebrow {
            display: inline-block;
            font-size: 12px;
            font-weight: 600;
            letter-spacing: .12em;
            text-transform: uppercase;
            color: var(--accent);
            margin-bottom: 8px;
        }

        h1 {
            font-size: clamp(24px, 4.2vw, 32px);
            line-height: 1.2;
            letter-spacing: -.01em;
            margin: 0 0 12px;
            text-wrap: balance;
        }

        p.body { color: var(--muted); margin: 0 0 32px; max-width: 32rem; }

        .actions { display: flex; flex-wrap: wrap; gap: 12px; }

        .button {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-height: 44px;
            padding: 0 20px;
            border-radius: 10px;
            border: 1px solid var(--button-line);
            background: var(--button);
            color: var(--ink);
            font-weight: 600;
            font-size: 15px;
            text-decoration: none;
            transition: border-color .15s, transform .15s;
        }

        .button.primary {
            background: var(--accent);
            border-color: var(--accent);
            color: var(--accent-ink);
        }

        .button:hover { border-color: var(--accent); }

        .button:focus-visible { outline: 3px solid var(--accent); outline-offset: 3px; }

        .reference {
            margin-top: 32px;
            padding-top: 16px;
            border-top: 1px dashed var(--button-line);
            font: 13px/1.5 ui-monospace, SFMono-Regular, Menlo, Consolas, monospace;
            color: var(--muted);
            overflow-wrap: anywhere;
        }

        @media (prefers-reduced-motion: no-preference) {
            .button:hover { transform: translateY(-1px); }
        }
    </style>
</head>
<body>
    <a class="brand" href="{{ url('admin') }}">
        <img src="{{ asset('images/logo.svg') }}" alt="">
        <span>DEKA</span>
    </a>

    <main>
        <div class="panel">
            <div class="code" aria-hidden="true">{{ $code }}</div>
            <span class="eyebrow">{{ $text('error', ['code' => $code]) }}</span>
            <h1>{{ $text($code.'.title') }}</h1>
            <p class="body">{{ $text($code.'.body') }}</p>

            <div class="actions">
                @if ($code === '401' || $code === '419')
                    <a class="button primary" href="{{ url('admin/login') }}">{{ $text('sign-in') }}</a>
                @elseif (in_array($code, ['429', '500', '503'], true))
                    <a class="button primary" href="{{ request()->fullUrl() }}">{{ $text('retry') }}</a>
                @else
                    <a class="button primary" href="{{ url('admin') }}">{{ $text('dashboard') }}</a>
                @endif

                @if ($sameHost)
                    <a class="button" href="{{ $previous }}">{{ $text('back') }}</a>
                @elseif ($code !== '404' && $code !== '403')
                    <a class="button" href="{{ url('admin') }}">{{ $text('dashboard') }}</a>
                @endif
            </div>

            @if ($reference)
                <div class="reference">{{ $text('reference', ['id' => $reference]) }}</div>
            @endif
        </div>
    </main>
</body>
</html>
