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
</body>
</html>
