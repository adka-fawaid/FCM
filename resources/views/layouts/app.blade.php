<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') | PHAPROS CMF</title>
    <link rel="stylesheet" href="{{ mix('css/app.css') }}">
    <script src="{{ mix('js/app.js') }}" defer></script>
</head>
<body class="app-shell">
    <div class="app-frame" data-app-frame>
        @include('layouts.partials.sidebar')
        <button class="sidebar-backdrop" type="button" data-sidebar-close aria-label="Tutup sidebar"></button>

        <div class="app-main">
            @include('layouts.partials.navbar')

            <main class="app-content">
                @yield('content')
            </main>
        </div>
    </div>

    <div class="confirm-modal" data-confirm-modal hidden>
        <div class="confirm-modal-panel" role="dialog" aria-modal="true" aria-labelledby="confirm-modal-title" aria-describedby="confirm-modal-message" tabindex="-1">
            <div class="confirm-modal-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none"><path d="M12 3.5 21 20H3l9-16.5Z"/><path d="M12 9v5m0 3h.01"/></svg></div>
            <h2 id="confirm-modal-title" data-confirm-modal-title>Konfirmasi tindakan</h2>
            <p id="confirm-modal-message" data-confirm-modal-message></p>
            <div class="confirm-modal-actions">
                <button class="secondary-action" type="button" data-confirm-cancel><svg class="button-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="m18 6-12 12M6 6l12 12"/></svg>Batal</button>
                <button class="danger-action" type="button" data-confirm-accept><svg class="button-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12.5 9.5 17 19 7.5"/></svg>Konfirmasi</button>
            </div>
        </div>
    </div>
</body>
</html>
