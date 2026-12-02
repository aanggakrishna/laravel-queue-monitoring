<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-qm-dark="0">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>{{ $title ?? 'Queue monitor' }} · {{ config('app.name') }}</title>
    @if(config('queue-monitor.dark_mode', true))
        <script>
            (function () {
                try {
                    var stored = localStorage.getItem('qm.dark');
                    var dark = stored === null ? window.matchMedia('(prefers-color-scheme: dark)').matches : stored === '1';
                    var html = document.documentElement;
                    html.setAttribute('data-qm-dark', dark ? '1' : '0');
                    html.setAttribute('data-bs-theme', dark ? 'dark' : 'light');
                    if (dark) html.classList.add('dark');
                } catch (error) {}
            })();
        </script>
    @endif
    @include('queue-monitor::partials.assets')
</head>
<body class="{{ $ui('body') }}">
<div class="qm-root qm-theme-{{ $ui->name() }} {{ $ui('shell') }}" data-qm-poll="{{ (int) config('queue-monitor.polling', 5) }}">
    @include('queue-monitor::partials.frame')
</div>
</body>
</html>
