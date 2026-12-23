<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#123F30">
    <title>{{ $title ?? 'NYAKOLA' }}</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,700;12..96,800&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css'])
    <link rel="stylesheet" href="{{ asset('css/nyakola.css') }}?v={{ filemtime(public_path('css/nyakola.css')) }}">
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.14.3/dist/cdn.min.js"></script>
    <style>[x-cloak]{display:none!important}</style>
    @stack('styles')
</head>
<body class="min-h-screen bg-[#F7F6EC] font-sans text-nyakola-forest antialiased">
    <a href="#main-content" class="sr-only focus:not-sr-only focus:fixed focus:top-3 focus:left-3 focus:z-50 focus:px-4 focus:py-2 focus:rounded-xl focus:bg-nyakola-yellow focus:font-bold">Lewati ke konten utama</a>
    @yield('content')
    @if(session('status'))
        <div x-data="{ show: true }" x-show="show" x-init="setTimeout(() => show = false, 5000)" role="status" class="fixed bottom-4 inset-x-4 sm:inset-x-auto sm:right-5 sm:max-w-sm z-50 rounded-2xl bg-nyakola-forest text-nyakola-cream px-5 py-4 text-sm shadow-2xl">{{ session('status') }}</div>
    @endif
    @stack('scripts')
</body>
</html>
