@extends('layouts.app')

@section('content')
    @php
        $navigation = [
            ['route' => 'admin.dashboard', 'label' => 'Visão geral', 'pattern' => 'admin.dashboard'],
            ['route' => 'admin.users.index', 'label' => 'Usuários', 'pattern' => 'admin.users.*'],
            ['route' => 'admin.games.index', 'label' => 'Jogos', 'pattern' => 'admin.games.*'],
            ['route' => 'admin.trash.index', 'label' => 'Lixeira', 'pattern' => 'admin.trash.*'],
        ];
    @endphp

    <div class="grid gap-6 lg:grid-cols-[12rem_minmax(0,1fr)] lg:gap-8">
        <aside class="lg:sticky lg:top-6 lg:self-start" aria-label="Navegação administrativa">
            <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                <div class="border-b border-slate-100 bg-slate-950 px-5 py-4 text-white">
                    <p class="text-xs font-semibold uppercase tracking-[0.18em] text-amber-400">Administração</p>
                    <p class="mt-1 text-sm text-slate-300">Controle da plataforma</p>
                </div>
                <nav class="flex gap-1 overflow-x-auto p-2 lg:flex-col lg:overflow-visible" aria-label="Seções do painel">
                    @foreach ($navigation as $item)
                        <a href="{{ route($item['route']) }}" @if (request()->routeIs($item['pattern'])) aria-current="page" @endif
                            class="flex shrink-0 items-center gap-3 rounded-xl px-4 py-3 text-sm font-semibold transition {{ request()->routeIs($item['pattern']) ? 'bg-amber-50 text-amber-800 ring-1 ring-inset ring-amber-200' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-950' }}">
                            @if ($item['label'] === 'Visão geral')
                                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                                    stroke-width="1.8" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round"
                                        d="M3.75 12 12 3.75 20.25 12M5.25 9.75v9A1.5 1.5 0 0 0 6.75 20.25h3v-6h4.5v6h3a1.5 1.5 0 0 0 1.5-1.5v-9" />
                                </svg>
                            @elseif ($item['label'] === 'Usuários')
                                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                                    stroke-width="1.8" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round"
                                        d="M15.75 7.5a3.75 3.75 0 1 1-7.5 0 3.75 3.75 0 0 1 7.5 0ZM4.5 20.25a7.5 7.5 0 0 1 15 0M17.25 8.25a3 3 0 0 1 0 5.83M19.5 18a5.23 5.23 0 0 0-2.25-4.32" />
                                </svg>
                            @elseif ($item['label'] === 'Jogos')
                                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                                    stroke-width="1.8" aria-hidden="true">
                                    <rect x="3.75" y="3.75" width="16.5" height="16.5" rx="2.25" />
                                    <path stroke-linecap="round" d="M3.75 9h16.5M9 3.75v16.5M15 9v11.25M9 15h11.25" />
                                </svg>
                            @else
                                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                                    stroke-width="1.8" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round"
                                        d="m14.74 9-.35 9m-4.78-9-.35 9M3.75 6h16.5m-13.5 0 .75-2.25h9l.75 2.25m-12 0 .75 13.5a1.5 1.5 0 0 0 1.5 1.4h9a1.5 1.5 0 0 0 1.5-1.4l.75-13.5" />
                                </svg>
                            @endif
                            {{ $item['label'] }}
                        </a>
                    @endforeach
                </nav>
            </div>
            <a href="{{ route('games.index') }}"
                class="mt-3 hidden items-center justify-center gap-2 rounded-xl px-4 py-2 text-sm font-medium text-slate-500 transition hover:bg-white hover:text-slate-900 cursor-pointer lg:flex">
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"
                    aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5 3 12m0 0 7.5-7.5M3 12h18" />
                </svg>
                Voltar às partidas
            </a>
        </aside>

        <section class="min-w-0" aria-label="Conteúdo administrativo">
            <header class="mb-6">@yield('admin-header')</header>
            @yield('admin-content')
        </section>
    </div>
@endsection
