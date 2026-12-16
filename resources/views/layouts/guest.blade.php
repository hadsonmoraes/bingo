<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Bingo') — {{ config('app.name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('styles')
</head>
<body class="min-h-screen bg-slate-100 text-slate-900 antialiased">
    <div class="flex min-h-screen flex-col items-center justify-center px-4 py-8 sm:py-10">
        <a href="{{ route('login') }}" class="flex shrink-0 items-center gap-2 text-2xl font-bold tracking-tight cursor-pointer">
            <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-amber-400 font-black text-slate-900">B</span>
            Bingo
        </a>

        <main class="mt-6 w-full shrink-0 border border-slate-200 bg-white px-6 py-6 shadow-xl sm:max-w-md sm:rounded-2xl">
            {{ $slot }}
        </main>
    </div>

    @stack('scripts')
</body>
</html>
