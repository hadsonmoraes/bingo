@extends('layouts.admin')
@section('title', 'Painel Administrativo')

@section('admin-header')
    <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <p class="text-sm font-semibold text-amber-700">Painel administrativo</p>
            <h1 class="mt-1 text-2xl font-bold tracking-tight text-slate-950 sm:text-3xl">Visão geral da plataforma</h1>
            <p class="mt-2 text-sm text-slate-500">Acompanhe a atividade e acesse rapidamente as áreas de gestão.</p>
        </div>
        <span class="inline-flex w-fit items-center gap-2 rounded-full border border-emerald-200 bg-emerald-50 px-3 py-1.5 text-xs font-semibold text-emerald-700">
            <span class="h-2 w-2 rounded-full bg-emerald-500" aria-hidden="true"></span>
            Sistema operacional
        </span>
    </div>
@endsection

@section('admin-content')
    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <a href="{{ route('admin.users.index') }}" class="group rounded-2xl border border-slate-200 bg-white p-5 shadow-sm transition hover:-translate-y-0.5 hover:border-slate-300 hover:shadow-md cursor-pointer">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <p class="text-sm font-medium text-slate-500">Usuários</p>
                    <p class="mt-3 text-3xl font-bold tracking-tight text-slate-950">{{ number_format($stats['total_users'], 0, ',', '.') }}</p>
                </div>
                <span class="rounded-xl bg-blue-50 p-2.5 text-blue-600">
                    <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 7.5a3.75 3.75 0 1 1-7.5 0 3.75 3.75 0 0 1 7.5 0ZM4.5 20.25a7.5 7.5 0 0 1 15 0M17.25 8.25a3 3 0 0 1 0 5.83M19.5 18a5.23 5.23 0 0 0-2.25-4.32" /></svg>
                </span>
            </div>
            <p class="mt-4 text-xs font-semibold text-blue-700 group-hover:underline">Gerenciar usuários →</p>
        </a>
        <a href="{{ route('admin.games.index') }}" class="group rounded-2xl border border-slate-200 bg-white p-5 shadow-sm transition hover:-translate-y-0.5 hover:border-slate-300 hover:shadow-md cursor-pointer">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <p class="text-sm font-medium text-slate-500">Jogos ativos</p>
                    <p class="mt-3 text-3xl font-bold tracking-tight text-slate-950">{{ number_format($stats['active_games'], 0, ',', '.') }}</p>
                </div>
                <span class="rounded-xl bg-emerald-50 p-2.5 text-emerald-600">
                    <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m5.25 12.75 4.5 4.5 9-10.5" /></svg>
                </span>
            </div>
            <p class="mt-4 text-xs text-slate-500">de {{ number_format($stats['total_games'], 0, ',', '.') }} jogos cadastrados</p>
        </a>
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <p class="text-sm font-medium text-slate-500">Cartelas</p>
                    <p class="mt-3 text-3xl font-bold tracking-tight text-slate-950">{{ number_format($stats['total_cards'], 0, ',', '.') }}</p>
                </div>
                <span class="rounded-xl bg-violet-50 p-2.5 text-violet-600">
                    <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><rect x="3.75" y="3.75" width="16.5" height="16.5" rx="2.25" /><path stroke-linecap="round" d="M3.75 9h16.5M9 3.75v16.5M15 9v11.25M9 15h11.25" /></svg>
                </span>
            </div>
            <p class="mt-4 text-xs text-slate-500">Cartelas geradas na plataforma</p>
        </div>
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <p class="text-sm font-medium text-slate-500">Participações</p>
                    <p class="mt-3 text-3xl font-bold tracking-tight text-slate-950">{{ number_format($stats['total_participations'], 0, ',', '.') }}</p>
                </div>
                <span class="rounded-xl bg-amber-50 p-2.5 text-amber-600">
                    <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6l4 2.25m5.25 3a9.75 9.75 0 1 1-19.5 0 9.75 9.75 0 0 1 19.5 0Z" /></svg>
                </span>
            </div>
            <p class="mt-4 text-xs text-slate-500">Inscrições em jogos online</p>
        </div>
    </div>

    <div class="mt-6 grid gap-6 xl:grid-cols-3">
        <a href="{{ route('admin.settings.gallery') }}"
            class="group rounded-2xl border border-slate-200 bg-white p-5 shadow-sm transition hover:-translate-y-0.5 hover:border-slate-300 hover:shadow-md cursor-pointer">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <p class="text-sm font-medium text-slate-500">Vitrine pública</p>
                    <p class="mt-3 text-3xl font-bold tracking-tight text-slate-950">
                        @php
                            $galleryEnabled = \App\Models\Setting::isPublicGalleryEnabled();
                        @endphp
                        {{ $galleryEnabled ? 'Ativa' : 'Desativada' }}
                    </p>
                </div>
                <span class="rounded-xl bg-amber-50 p-2.5 text-amber-600">
                    <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6" /></svg>
                </span>
            </div>
            <p class="mt-4 text-xs text-slate-500">Habilitar ou desativar a vitrine pública para todos os visitantes</p>
        </a>

        <section class="rounded-2xl border border-slate-200 bg-white shadow-sm" aria-labelledby="users-summary">
            <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4">
                <div>
                    <h2 id="users-summary" class="font-semibold text-slate-900">Comunidade</h2>
                    <p class="mt-1 text-xs text-slate-500">Distribuição e situação dos usuários</p>
                </div>
                <a href="{{ route('admin.users.index') }}" class="text-xs font-semibold text-amber-700 hover:text-amber-800 hover:underline cursor-pointer">Ver todos</a>
            </div>
            <dl class="grid grid-cols-2 gap-px bg-slate-100 sm:grid-cols-3">
                <div class="bg-white p-4"><dt class="text-xs text-slate-500">Organizadores</dt><dd class="mt-1 text-xl font-bold text-slate-900">{{ $stats['total_organizers'] }}</dd></div>
                <div class="bg-white p-4"><dt class="text-xs text-slate-500">Participantes</dt><dd class="mt-1 text-xl font-bold text-slate-900">{{ $stats['total_participants'] }}</dd></div>
                <div class="bg-white p-4"><dt class="text-xs text-slate-500">Administradores</dt><dd class="mt-1 text-xl font-bold text-slate-900">{{ $stats['total_admins'] }}</dd></div>
                <div class="bg-white p-4"><dt class="text-xs text-slate-500">Bloqueados</dt><dd class="mt-1 text-xl font-bold text-red-600">{{ $stats['blocked_users'] }}</dd></div>
                <div class="bg-white p-4"><dt class="text-xs text-slate-500">Excluídos</dt><dd class="mt-1 text-xl font-bold text-slate-500">{{ $stats['deleted_users'] }}</dd></div>
            </dl>
        </section>

        <section class="rounded-2xl border border-slate-200 bg-white shadow-sm" aria-labelledby="games-summary">
            <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4">
                <div>
                    <h2 id="games-summary" class="font-semibold text-slate-900">Atividade dos jogos</h2>
                    <p class="mt-1 text-xs text-slate-500">Resumo do ciclo de vida das partidas</p>
                </div>
                <a href="{{ route('admin.games.index') }}" class="text-xs font-semibold text-amber-700 hover:text-amber-800 hover:underline cursor-pointer">Ver todos</a>
            </div>
            <dl class="grid grid-cols-3 gap-px bg-slate-100">
                <div class="bg-white p-4"><dt class="text-xs text-slate-500">Ativos</dt><dd class="mt-1 text-xl font-bold text-emerald-600">{{ $stats['active_games'] }}</dd></div>
                <div class="bg-white p-4"><dt class="text-xs text-slate-500">Encerrados</dt><dd class="mt-1 text-xl font-bold text-slate-900">{{ $stats['finished_games'] }}</dd></div>
                <div class="bg-white p-4"><dt class="text-xs text-slate-500">Excluídos</dt><dd class="mt-1 text-xl font-bold text-slate-500">{{ $stats['deleted_games'] }}</dd></div>
            </dl>
            <div class="border-t border-slate-100 p-5">
                <a href="{{ route('admin.trash.index') }}" class="flex items-center justify-between gap-4 rounded-xl bg-slate-50 px-4 py-3 transition hover:bg-slate-100 cursor-pointer">
                    <div>
                        <p class="text-sm font-semibold text-slate-800">Revisar itens excluídos</p>
                        <p class="mt-1 text-xs text-slate-500">Restaure registros ou gerencie a lixeira.</p>
                    </div>
                    <span class="text-xl text-slate-400" aria-hidden="true">→</span>
                </a>
            </div>
        </section>
    </div>
@endsection
