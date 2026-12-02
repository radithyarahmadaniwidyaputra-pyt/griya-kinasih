<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Griya Kinasih')</title>
    <link rel="icon" href="{{ asset('favicon.ico') }}?v=2" sizes="any">
    <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('assets/favicon-32x32.png') }}?v=2">
    <link rel="apple-touch-icon" sizes="180x180" href="{{ asset('assets/apple-touch-icon.png') }}?v=2">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="preload" href="{{ asset('css/app.css') }}" as="style">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
    <script>
        window.__GK_SESSION_USER__ = @json(session('user'));
    </script>
    <script src="{{ asset('js/gk-api.js') }}"></script>
    <script type="module">import"https://cdn.jsdelivr.net/npm/@hotwired/turbo@8.0.4/dist/turbo.es2017-esm.min.js";</script>
    <style>
        .turbo-progress-bar {
            height: 3px;
            background: #1f653e;
        }
    </style>
    @stack('styles')
</head>
<body>
<div style="min-height:100vh;display:flex;flex-direction:column">

    @include('partials.navbar')

    <main style="flex:1" id="main-content">
        @hasSection('page-header')
            <section class="page-header">
                <div class="page-header-inner">
                    @yield('page-header')
                </div>
            </section>
        @endif

        @yield('content')
    </main>

    @include('partials.footer')

</div>
@stack('scripts')
<script>
function toggleNotifDropdown() {
    var d = document.getElementById('navbarNotifDropdown');
    if (d) d.classList.toggle('open');
}
function tandaiSemuaDibacaNavbar() {
    if (window.GK) window.GK.markAllNotifRead();
}
if (!window._gkAppListenersInited) {
    window._gkAppListenersInited = true;
    document.addEventListener('click', function(e) {
        var wrap = document.getElementById('navbarNotifWrap');
        var d = document.getElementById('navbarNotifDropdown');
        if (wrap && d && !wrap.contains(e.target)) d.classList.remove('open');
    });
}
</script>
</body>
</html>
