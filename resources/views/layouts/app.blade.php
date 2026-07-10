<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? 'Otomate' }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="@yield('body_class', 'min-h-screen bg-stone-100 text-stone-900')">
    <main class="@yield('main_class', 'mx-auto flex min-h-screen w-full max-w-md items-center justify-center px-6 py-10')">
        @yield('content')
    </main>
</body>
</html>
