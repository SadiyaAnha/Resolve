<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Home') · Resolve</title>
    <link rel="icon" href="{{ asset('logo.svg') }}" type="image/svg+xml">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
    <script src="{{ asset('js/overlays.js') }}" defer></script>
</head>
<body>
    @auth
        @include('partials.nav')
    @endauth

    <main class="page">
        @include('partials.flash')
        @yield('content')
    </main>
</body>
</html>
