<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#0f172a">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <link rel="manifest" href="{{ url('/manifest.webmanifest') }}">
    <link rel="icon" href="{{ url('/icons/icon.svg') }}" type="image/svg+xml">
    <link rel="apple-touch-icon" href="{{ url('/icons/icon.svg') }}">
    <title>@yield('title', 'Bingo') — {{ config('app.name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('styles')
</head>

<body class="min-h-screen bg-slate-100 text-slate-900 antialiased">
    <a href="#main-content" class="skip-link cursor-pointer">Pular para o conteúdo principal</a>
    <nav class="bg-slate-900 text-white shadow-lg">
        <div class="mx-auto flex max-w-7xl flex-col gap-3 px-4 py-3 sm:flex-row sm:items-center sm:justify-between">
            <a href="{{ route('games.index') }}" class="flex items-center gap-2 text-xl font-bold tracking-tight cursor-pointer">
                <span
                    class="flex h-8 w-8 items-center justify-center rounded-lg bg-amber-400 font-black text-slate-900">B</span>
                Bingo
            </a>
            <div class="flex flex-wrap items-center gap-4 text-sm font-medium">
                <a href="{{ route('games.index') }}" class="hover:text-amber-300 cursor-pointer">Partidas</a>
                <a href="{{ route('public.games.index') }}" class="hover:text-amber-300 cursor-pointer">Bingos públicos</a>
                {{--   <a href="{{ route('games.create') }}" class="rounded-lg bg-amber-400 px-3 py-1.5 font-semibold text-slate-900 hover:bg-amber-300">Nova partida</a> --}}
                @auth
                    @if (auth()->user()->isParticipant())
                        <a href="{{ route('participant.index') }}" class="hover:text-amber-300 cursor-pointer">Meus Bingos</a>
                    @endif
                    @if (auth()->user()->isAdmin())
                        <a href="{{ route('admin.dashboard') }}" class="hover:text-amber-300 cursor-pointer">Administração</a>
                    @endif
                    <a href="{{ route('profile.edit') }}"
                        class="hidden max-w-48 truncate text-slate-300 hover:text-amber-300 cursor-pointer sm:inline"
                        title="{{ auth()->user()->email }}">{{ auth()->user()->name }}</a>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit"
                            class="rounded-lg border border-slate-600 px-3 py-1.5 text-slate-200 hover:border-amber-400 hover:text-amber-300 cursor-pointer">{{ __('Sair') }}</button>
                    </form>
                @endauth
            </div>
        </div>
    </nav>

    <main id="main-content" class="mx-auto max-w-7xl px-4 py-6">
        @yield('content')
    </main>

    @stack('scripts')
    {{-- BUG-003: Nonce adicionado para permitir execução sob CSP --}}
    <script nonce="{{ Vite::cspNonce() }}">
        document.addEventListener('DOMContentLoaded', () => {
            @if (session('success'))
                window.notifySuccess(@js(session('success')));
            @endif
            @if (session('error'))
                window.notifyError(@js(session('error')));
            @endif
            @if (session('warning'))
                window.notifyWarning(@js(session('warning')));
            @endif
            @if (session('info'))
                window.notifyInfo(@js(session('info')));
            @endif
            @if ($errors->any())
                window.notifyWarning(@js('Revise os campos destacados e tente novamente.'));
            @endif
        });
    </script>
</body>

</html>
