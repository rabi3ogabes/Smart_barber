@php
    /** @var \App\Modules\Wallet\Support\PassView $v */
    $d = $v->design;
    $rtl = $v->locale === 'ar';
    $rows = \App\Modules\Wallet\Support\CardDesign::rows($d['layout'], $v->required);
    $ready = count($v->rewards);
    $other = $rtl ? 'en' : 'ar';
    $percent = $v->required > 0 ? min(100, (int) round($v->stamps / $v->required * 100)) : 0;
@endphp
<!doctype html>
<html lang="{{ $v->locale }}" dir="{{ $rtl ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="robots" content="noindex, nofollow">
    <meta name="theme-color" content="{{ $d['background'] }}">
    <title>{{ $v->salonName() }} · {{ __('wallet.card.title') }}</title>
    <style>
        :root {
            --card-bg: {{ $d['background'] }};
            --card-text: {{ $d['text'] }};
            --card-accent: {{ $d['accent'] }};
            --card-stamp: {{ $d['stamp'] }};
            --card-empty: {{ $d['empty'] }};
            --page-bg: #0b0b0c;
            --page-text: #f5f2ec;
            --page-muted: rgba(245, 242, 236, .62);
            --radius-card: 24px;
            --radius-pill: 999px;
            --space-1: 4px; --space-2: 8px; --space-3: 12px; --space-4: 16px; --space-5: 24px; --space-6: 32px;
            --font: -apple-system, BlinkMacSystemFont, "SF Pro Display", "Segoe UI", Roboto, "Noto Sans Arabic", "Geeza Pro", Tahoma, sans-serif;
            --shadow-card: 0 30px 60px -20px rgba(0, 0, 0, .6), 0 0 0 1px rgba(255, 255, 255, .06) inset;
        }
        * { box-sizing: border-box; }
        html, body { margin: 0; background: var(--page-bg); color: var(--page-text); font-family: var(--font); -webkit-font-smoothing: antialiased; }
        body { min-height: 100dvh; display: flex; flex-direction: column; align-items: center; padding: max(var(--space-5), env(safe-area-inset-top)) var(--space-4) max(var(--space-6), env(safe-area-inset-bottom)); }
        .wrap { width: 100%; max-width: 420px; display: flex; flex-direction: column; gap: var(--space-5); }
        .top { display: flex; justify-content: space-between; align-items: center; }
        .brand { font-size: 13px; letter-spacing: .18em; text-transform: uppercase; color: var(--page-muted); }
        .lang { color: var(--page-text); text-decoration: none; font-size: 13px; padding: var(--space-2) var(--space-3); border-radius: var(--radius-pill); border: 1px solid rgba(255,255,255,.14); }
        .card { position: relative; overflow: hidden; background: var(--card-bg); color: var(--card-text); border-radius: var(--radius-card); padding: var(--space-5); box-shadow: var(--shadow-card); }
        .card::after { content: ""; position: absolute; inset: 0; background: radial-gradient(120% 80% at 100% 0%, rgba(255,255,255,.10), transparent 55%); pointer-events: none; }
        .card-head { display: flex; justify-content: space-between; align-items: flex-start; gap: var(--space-3); }
        .salon { font-size: 20px; font-weight: 700; letter-spacing: .02em; }
        .program { font-size: 13px; opacity: .7; margin-block-start: var(--space-1); }
        .count { text-align: end; }
        .count small { display: block; font-size: 10px; letter-spacing: .16em; color: var(--card-accent); }
        .count b { font-size: 26px; font-variant-numeric: tabular-nums; }
        .stamps { display: flex; flex-direction: column; gap: var(--space-3); margin-block: var(--space-5); }
        .row { display: flex; justify-content: center; gap: var(--space-3); }
        .slot { width: 48px; height: 48px; display: grid; place-items: center; border-radius: 50%; border: 2px solid color-mix(in srgb, var(--card-empty) 45%, transparent); color: color-mix(in srgb, var(--card-empty) 35%, transparent); transition: transform .3s; }
        .frame-square .slot { border-radius: 12px; }
        .frame-none .slot { border-color: transparent; }
        .slot svg { width: 60%; height: 60%; }
        .slot.on { background: var(--card-stamp); border-color: var(--card-stamp); color: var(--card-bg); animation: pop .5s ease-out both; }
        .frame-none .slot.on { background: transparent; color: var(--card-stamp); }
        .slot.goal:not(.on) { border-style: dashed; border-color: var(--card-accent); color: var(--card-accent); }
        @keyframes pop { from { transform: scale(.6); opacity: 0 } to { transform: scale(1); opacity: 1 } }
        @media (prefers-reduced-motion: reduce) { .slot.on { animation: none; } }
        .meta { display: flex; justify-content: space-between; gap: var(--space-3); font-size: 12px; }
        .meta span { display: block; font-size: 10px; letter-spacing: .14em; color: var(--card-accent); text-transform: uppercase; margin-block-end: 2px; }
        .meta div:last-child { text-align: end; }
        .progress { height: 4px; border-radius: var(--radius-pill); background: color-mix(in srgb, var(--card-text) 15%, transparent); margin-block-start: var(--space-4); overflow: hidden; }
        .progress i { display: block; height: 100%; inline-size: {{ $percent }}%; background: var(--card-accent); border-radius: inherit; }
        .status { text-align: center; font-size: 16px; line-height: 1.5; }
        .status strong { display: block; font-size: 18px; margin-block-end: var(--space-1); }
        .ready { padding: var(--space-4); border-radius: 16px; background: color-mix(in srgb, var(--card-accent) 18%, transparent); border: 1px solid color-mix(in srgb, var(--card-accent) 50%, transparent); }
        .buttons { display: flex; flex-direction: column; gap: var(--space-3); }
        .btn { display: flex; align-items: center; justify-content: center; gap: var(--space-2); min-height: 52px; border-radius: 14px; font-size: 16px; font-weight: 600; text-decoration: none; }
        .btn-apple { background: #000; color: #fff; border: 1px solid rgba(255,255,255,.25); }
        .btn-google { background: #fff; color: #1f1f1f; }
        .btn svg { width: 20px; height: 20px; }
        .qr { background: #fff; border-radius: 20px; padding: var(--space-5); display: flex; flex-direction: column; align-items: center; gap: var(--space-3); color: #111; }
        .qr svg { width: 200px; height: 200px; }
        .qr .code { font-size: 22px; font-weight: 700; letter-spacing: .2em; font-variant-numeric: tabular-nums; direction: ltr; }
        .qr small { font-size: 13px; color: #555; }
        .muted { color: var(--page-muted); font-size: 13px; text-align: center; line-height: 1.6; }
        .terms { white-space: pre-line; }
    </style>
</head>
<body>
<main class="wrap">
    <div class="top">
        <span class="brand">{{ __('wallet.card.powered') }}</span>
        <a class="lang" href="?lang={{ $other }}" hreflang="{{ $other }}">{{ __('wallet.card.language') }}</a>
    </div>

    <section class="card frame-{{ $d['frame'] }}" aria-label="{{ __('wallet.card.title') }}">
        <div class="card-head">
            <div>
                <div class="salon">{{ $d['wordmark'] ?: $v->salonName() }}</div>
                <div class="program">{{ $v->programName() }}</div>
            </div>
            <div class="count">
                <small>{{ $d['label_stamps'][$v->locale] }}</small>
                <b>{{ $v->stamps }}/{{ $v->required }}</b>
            </div>
        </div>

        <div class="stamps" role="img" aria-label="{{ $v->stamps }} / {{ $v->required }}">
            @foreach ($rows as $row)
                <div class="row">
                    @foreach ($row as $n)
                        <span class="slot {{ $n <= $v->stamps ? 'on' : '' }} {{ $n === $v->required ? 'goal' : '' }}" style="animation-delay: {{ ($n - 1) * 45 }}ms">
                            {!! \App\Modules\Wallet\Support\StampIcons::svg($n === $v->required && $n > $v->stamps ? 'star' : $d['icon']) !!}
                        </span>
                    @endforeach
                </div>
            @endforeach
        </div>

        <div class="meta">
            <div><span>{{ $d['label_name'][$v->locale] }}</span>{{ $v->customerName }}</div>
            @if ($d['show_visits'])
                <div><span>{{ __('wallet.visits') }}</span>{{ $v->visits }}</div>
            @endif
        </div>
        <div class="progress" aria-hidden="true"><i></i></div>
    </section>

    @if (! $v->active)
        <p class="muted">{{ __('wallet.card.inactive') }}</p>
    @elseif ($ready > 0)
        <div class="status ready">
            <strong>{{ trans_choice('wallet.rewards_ready', $ready, ['count' => $ready]) }} · {{ $v->rewardLabel }}</strong>
            {{ __('wallet.card.ready') }}
        </div>
    @else
        <div class="status">
            <strong>{{ trans_choice('wallet.card.stamps_left', $v->left(), ['count' => $v->left()]) }}</strong>
            <span class="muted">{{ __('wallet.next_reward') }}: {{ $v->rewardLabel }}</span>
        </div>
    @endif

    @if ($v->active && ($apple || $google))
        <div class="buttons">
            @if ($apple)
                <a class="btn btn-apple" href="{{ $v->pass->url() }}/pass.pkpass">
                    <svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M16.4 12.6c0-2.4 2-3.6 2.1-3.7-1.1-1.7-2.9-1.9-3.5-1.9-1.5-.2-2.9.9-3.7.9-.8 0-1.9-.9-3.2-.8-1.6 0-3.2 1-4 2.5-1.7 3-.4 7.4 1.2 9.8.8 1.2 1.8 2.5 3 2.4 1.2 0 1.7-.8 3.1-.8s1.9.8 3.2.8c1.3 0 2.1-1.2 2.9-2.4.9-1.4 1.3-2.7 1.3-2.8-.1 0-2.4-.9-2.4-4zM14.1 5.5c.7-.8 1.1-1.9 1-3-1 0-2.1.7-2.8 1.5-.6.7-1.2 1.8-1 2.9 1 .1 2.1-.6 2.8-1.4z"/></svg>
                    {{ __('wallet.card.add_apple') }}
                </a>
            @endif
            @if ($google)
                <a class="btn btn-google" href="{{ $v->pass->url() }}/google" rel="noopener">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path fill="#4285F4" d="M21.6 12.2c0-.7-.1-1.4-.2-2H12v3.8h5.4a4.6 4.6 0 0 1-2 3v2.5h3.2c1.9-1.7 3-4.3 3-7.3z"/><path fill="#34A853" d="M12 22c2.7 0 5-.9 6.6-2.4l-3.2-2.5c-.9.6-2 1-3.4 1-2.6 0-4.8-1.8-5.6-4.1H3.1v2.6A10 10 0 0 0 12 22z"/><path fill="#FBBC05" d="M6.4 14c-.2-.6-.3-1.3-.3-2s.1-1.4.3-2V7.4H3.1a10 10 0 0 0 0 9.2z"/><path fill="#EA4335" d="M12 5.9c1.5 0 2.8.5 3.8 1.5l2.9-2.9A10 10 0 0 0 3.1 7.4L6.4 10c.8-2.3 3-4.1 5.6-4.1z"/></svg>
                    {{ __('wallet.card.add_google') }}
                </a>
            @endif
        </div>
    @endif

    <div class="qr">
        {!! $qr !!}
        <div class="code">{{ $v->pass->formattedCode() }}</div>
        <small>{{ __('wallet.card.show_qr') }}</small>
    </div>

    <p class="muted">{{ __('wallet.how_body', ['count' => $v->required, 'reward' => $v->rewardLabel]) }}</p>
    @if ($v->terms)
        <p class="muted terms">{{ $v->terms }}</p>
    @endif
</main>
</body>
</html>
