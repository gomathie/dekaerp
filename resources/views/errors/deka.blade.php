{{--
    Shared DEKA error page (2026-12-03, user: "build beautiful error pages",
    comic version approved from the mockup the same day).
    Self-contained on purpose: no Vite build, no session, no database, no
    external font, so it still renders when the thing that failed is one of
    those. Never print the exception message: it can carry SQL, paths or
    another company's data. The support reference is Sentry's event id only.
    The drawings are fixed SVG written here, never built from request data,
    which is why they alone are printed unescaped.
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

    $burst = function (float $cx, float $cy, float $outer, float $inner): string {
        $points = [];

        for ($i = 0; $i < 20; $i++) {
            $angle = M_PI * $i / 10;
            $radius = $i % 2 ? $inner : $outer;
            $points[] = ($i ? 'L' : 'M').round($cx + $radius * cos($angle) * 1.25, 1).' '.round($cy + $radius * sin($angle) * 0.8, 1);
        }

        return '<path class="ink fp" d="'.implode('', $points).'z"/>';
    };

    $drawings = [
        '401' => '<rect class="ink fo" x="62" y="84" width="116" height="90" rx="12"/><path class="ink fn" d="M88 86V62a32 32 0 0 1 64 0" stroke-width="12"/><circle class="ink fp" cx="120" cy="122" r="12"/><path class="ink" d="M120 134v18" stroke-width="6"/><g class="wob"><path class="ink fp" d="M150 10h90v38h-42l-16 14 3-14h-35z"/><text class="pow" x="195" y="36" font-size="19" text-anchor="middle">KNOCK</text></g>',
        '403' => '<path class="ink fn" d="M88 86V62a32 32 0 0 1 64 0v24" stroke-width="12"/><rect class="ink fo" x="62" y="84" width="116" height="90" rx="12"/><circle class="fi" cx="100" cy="122" r="5"/><circle class="fi" cx="140" cy="122" r="5"/><path class="ink" d="M92 110l14 5M148 110l-14 5"/><path class="ink" d="M104 150h32"/><g class="wob"><path class="ink fp" d="M156 14h82v38h-44l-16 14 3-14h-25z"/><text class="pow" x="197" y="40" font-size="19" text-anchor="middle">NOPE</text></g>',
        '404' => '<path class="ink fo" d="M28 62h52l12 14h92v84H28z"/><path class="ink fp" d="M28 84h156v76H28z"/><circle class="ink fp" cx="150" cy="96" r="38"/><path class="ink" d="M178 124l34 34" stroke-width="12"/><path class="ink fn" d="M136 86c0-9 7-15 15-15s15 6 15 14c0 10-14 11-14 20"/><circle class="fi" cx="152" cy="116" r="3.5"/><g class="wob">'.$burst(54, 40, 44, 30).'<text class="pow" x="54" y="47" font-size="19" text-anchor="middle">HUH?</text></g>',
        '419' => '<path class="ink fp" d="M88 24c0 40 30 46 30 71s-30 31-30 71h64c0-40-30-46-30-71s30-31 30-71z"/><path class="ink fo" d="M100 160c4-18 16-24 20-24s16 6 20 24z"/><path class="ink fn" d="M120 100v30" stroke-dasharray="2 8"/><rect class="ink fi" x="74" y="12" width="92" height="12" rx="4"/><rect class="ink fi" x="74" y="166" width="92" height="12" rx="4"/><path class="ink" d="M44 70h18M38 92h16M184 70h18M190 92h16"/><g class="wob"><path class="ink fp" d="M160 112h80v38h-38l-16 14 4-14h-30z"/><text class="pow" x="200" y="138" font-size="18" text-anchor="middle">TICK…</text></g>',
        '429' => '<path class="ink fo" d="M56 80h104v58a30 30 0 0 1-30 30H86a30 30 0 0 1-30-30z"/><path class="ink fn" d="M160 94h12a18 18 0 0 1 0 36h-12" stroke-width="8"/><path class="ink fn" d="M84 112q6-6 12 0M120 112q6-6 12 0"/><path class="ink fp" d="M98 136q10 8 20 0"/><path class="ink fn" d="M86 62c-8-10 8-14 0-26M108 62c-8-10 8-14 0-26M130 62c-8-10 8-14 0-26"/><path class="ink fp" d="M150 118c4 6 4 12 0 14-4-2-4-8 0-14z"/><g class="wob"><path class="ink fp" d="M150 10h90v38h-42l-16 14 3-14h-35z"/><text class="pow" x="195" y="36" font-size="19" text-anchor="middle">PHEW!</text></g>',
        '500' => '<g transform="translate(-6 6) rotate(-10 90 100)"><path class="ink fo" d="M90 52l10 0 4 14 12 6 13-8 8 8-8 13 5 12 15 4v10H90z"/><circle class="ink fp" cx="98" cy="104" r="14"/></g><g transform="translate(14 -2) rotate(12 150 110)"><path class="ink fo" d="M140 64v58h59v-10l-15-4-5-12 8-13-8-8-13 8-12-6-4-13z"/></g><path class="ink" d="M40 150h18M36 132h12M190 156h18M200 138h12"/><g class="wob">'.$burst(182, 34, 50, 34).'<text class="pow" x="182" y="41" font-size="19" text-anchor="middle">KRAK!</text></g>',
        '503' => '<rect class="ink fo" x="40" y="118" width="160" height="52" rx="6"/><path class="ink fn" d="M92 118v-12h56v12"/><path class="ink" d="M40 136h160"/><rect class="ink fp" x="108" y="130" width="24" height="12" rx="3"/><path class="ink fo" d="M70 104a50 44 0 0 1 100 0z"/><path class="ink fp" d="M56 104h128v10H56z"/><path class="ink fn" d="M120 60v-6M104 64l6 24M136 64l-6 24"/><g transform="rotate(-30 196 70)"><path class="ink fp" d="M188 40a14 14 0 1 0 16 0v-6h-6v8h-4v-8h-6zM192 66h8v52h-8z"/></g><g class="wob"><path class="ink fp" d="M6 16h84v38H48l-18 14 4-14H6z"/><text class="pow" x="48" y="43" font-size="20" text-anchor="middle">BRB!</text></g>',
    ];

    $drawing = $drawings[$code] ?? $drawings['500'];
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
            --paper: #fffdf8;
            --card: #ffffff;
            --ink: #1c242b;
            --muted: #5d6670;
            --dot: rgba(28, 36, 43, .13);
            --accent: #fd961f;
        }

        @media (prefers-color-scheme: dark) {
            :root {
                --paper: #1a2027;
                --card: #161c22;
                --ink: #eef1f4;
                --muted: #9aa4ae;
                --dot: rgba(238, 241, 244, .09);
            }
        }

        * { box-sizing: border-box; min-width: 0; }

        html, body { min-height: 100%; margin: 0; }

        body {
            background: radial-gradient(var(--dot) 1.3px, transparent 1.6px) 0 0 / 12px 12px, var(--paper);
            color: var(--ink);
            font: 400 16px/1.55 ui-sans-serif, system-ui, -apple-system, "Segoe UI", Roboto, "Helvetica Neue", Arial, "Noto Sans", sans-serif;
            -webkit-font-smoothing: antialiased;
            display: flex;
            flex-direction: column;
            padding-inline: 20px;
            min-height: 100vh;
        }

        .brand {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            padding-block: 24px;
            color: inherit;
            text-decoration: none;
            font-weight: 700;
            letter-spacing: .14em;
            font-size: 14px;
            align-self: flex-start;
        }

        .brand img { width: 28px; height: 28px; }

        main { flex: 1; display: flex; align-items: center; padding-block: 16px 56px; }

        .panel {
            width: 100%;
            max-width: 920px;
            margin-inline: auto;
            display: grid;
            grid-template-columns: minmax(0, 1fr) minmax(0, .9fr);
            gap: 24px;
            align-items: center;
            border: 3px solid var(--ink);
            border-radius: 6px;
            background: var(--card);
            box-shadow: 8px 8px 0 var(--ink);
            padding: clamp(22px, 4vw, 44px);
        }

        .code {
            display: inline-block;
            font-size: clamp(56px, 9vw, 84px);
            line-height: 1;
            font-weight: 900;
            letter-spacing: -.02em;
            color: var(--accent);
            -webkit-text-stroke: 3px var(--ink);
            paint-order: stroke fill;
            transform: rotate(-3deg);
            margin-bottom: 10px;
            font-variant-numeric: tabular-nums;
        }

        h1 {
            font-size: clamp(24px, 3.6vw, 32px);
            line-height: 1.15;
            font-weight: 850;
            margin: 0 0 10px;
            text-wrap: balance;
        }

        p.body { color: var(--muted); margin: 0 0 24px; max-width: 32rem; }

        .actions { display: flex; flex-wrap: wrap; gap: 12px; }

        .button {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-height: 44px;
            padding: 0 18px;
            border-radius: 8px;
            border: 2.5px solid var(--ink);
            background: var(--card);
            color: var(--ink);
            font-weight: 800;
            font-size: 15px;
            text-decoration: none;
            box-shadow: 3px 3px 0 var(--ink);
            transition: transform .12s, box-shadow .12s;
        }

        .button.primary { background: var(--accent); color: #1c242b; }

        .button:hover { transform: translate(-1px, -1px); box-shadow: 4px 4px 0 var(--ink); }

        .button:active { transform: translate(2px, 2px); box-shadow: 1px 1px 0 var(--ink); }

        .button:focus-visible { outline: 3px solid var(--accent); outline-offset: 3px; }

        .reference {
            margin-top: 24px;
            padding-top: 14px;
            border-top: 2px dashed var(--ink);
            font: 13px/1.5 ui-monospace, SFMono-Regular, Menlo, Consolas, monospace;
            color: var(--muted);
            overflow-wrap: anywhere;
        }

        .art svg { width: 100%; height: auto; display: block; overflow: visible; }

        .ink { stroke: var(--ink); stroke-width: 4; stroke-linejoin: round; stroke-linecap: round; }
        .fo { fill: var(--accent); }
        .fp { fill: var(--card); }
        .fi { fill: var(--ink); }
        .fn { fill: none; }
        .pow { font: 900 20px/1 ui-sans-serif, system-ui, sans-serif; fill: var(--ink); }

        @media (max-width: 640px) {
            .panel { grid-template-columns: 1fr; box-shadow: 6px 6px 0 var(--ink); }
            .art { order: -1; max-width: 240px; }
        }

        @media (prefers-reduced-motion: no-preference) {
            .wob { animation: wob 2.4s ease-in-out infinite; transform-origin: 50% 50%; transform-box: fill-box; }

            @keyframes wob { 50% { transform: rotate(-6deg); } }
        }

        @media (prefers-reduced-motion: reduce) {
            .button { transition: none; }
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
            <div>
                <span class="code" role="text" aria-label="{{ $text('error', ['code' => $code]) }}">{{ $code }}</span>
                <h1>{{ $text($code.'.title') }}</h1>
                <p class="body">{{ $text($code.'.body') }}</p>

                <div class="actions">
                    @if ($code === '401')
                        <a class="button primary" href="{{ url('admin/login') }}">{{ $text('sign-in') }}</a>
                    @elseif ($code === '419')
                        <a class="button primary" href="{{ $sameHost ? $previous : url('admin') }}">{{ $text('back') }}</a>
                    @elseif (in_array($code, ['429', '500', '503'], true))
                        <a class="button primary" href="{{ request()->fullUrl() }}">{{ $text('retry') }}</a>
                    @else
                        <a class="button primary" href="{{ url('admin') }}">{{ $text('dashboard') }}</a>
                    @endif

                    @if ($code === '419')
                        <a class="button" href="{{ url('admin') }}">{{ $text('dashboard') }}</a>
                    @elseif ($code === '503')
                    @elseif ($sameHost)
                        <a class="button" href="{{ $previous }}">{{ $text('back') }}</a>
                    @elseif ($code !== '404' && $code !== '403')
                        <a class="button" href="{{ url('admin') }}">{{ $text('dashboard') }}</a>
                    @endif
                </div>

                @if ($reference)
                    <div class="reference">{{ $text('reference', ['id' => $reference]) }}</div>
                @endif
            </div>

            <div class="art" aria-hidden="true">
                <svg viewBox="0 0 240 190" xmlns="http://www.w3.org/2000/svg">{!! $drawing !!}</svg>
            </div>
        </div>
    </main>
</body>
</html>
