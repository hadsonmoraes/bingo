@extends('layouts.app')
@section('title', 'Painel Administrativo')

@section('content')
    <div class="flex items-center justify-between">
        <h1 class="text-2xl font-bold">Painel Administrativo</h1>
    </div>

    <div class="mt-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <div class="rounded-2xl bg-white p-5 shadow">
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Total de Usuários</p>
            <p class="mt-1 text-3xl font-black">{{ $stats['total_users'] }}</p>
        </div>
        <div class="rounded-2xl bg-white p-5 shadow">
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Administradores</p>
            <p class="mt-1 text-3xl font-black">{{ $stats['total_admins'] }}</p>
        </div>
        <div class="rounded-2xl bg-white p-5 shadow">
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Organizadores</p>
            <p class="mt-1 text-3xl font-black">{{ $stats['total_organizers'] }}</p>
        </div>
        <div class="rounded-2xl bg-white p-5 shadow">
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Participantes</p>
            <p class="mt-1 text-3xl font-black">{{ $stats['total_participants'] }}</p>
        </div>
        <div class="rounded-2xl bg-white p-5 shadow">
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Bloqueados</p>
            <p class="mt-1 text-3xl font-black text-red-600">{{ $stats['blocked_users'] }}</p>
        </div>
        <div class="rounded-2xl bg-white p-5 shadow">
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Excluídos</p>
            <p class="mt-1 text-3xl font-black text-slate-400">{{ $stats['deleted_users'] }}</p>
        </div>
        <div class="rounded-2xl bg-white p-5 shadow">
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Total de Jogos</p>
            <p class="mt-1 text-3xl font-black">{{ $stats['total_games'] }}</p>
        </div>
        <div class="rounded-2xl bg-white p-5 shadow">
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Jogos Ativos</p>
            <p class="mt-1 text-3xl font-black text-emerald-600">{{ $stats['active_games'] }}</p>
        </div>
        <div class="rounded-2xl bg-white p-5 shadow">
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Jogos Encerrados</p>
            <p class="mt-1 text-3xl font-black">{{ $stats['finished_games'] }}</p>
        </div>
        <div class="rounded-2xl bg-white p-5 shadow">
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Jogos Excluídos</p>
            <p class="mt-1 text-3xl font-black text-slate-400">{{ $stats['deleted_games'] }}</p>
        </div>
        <div class="rounded-2xl bg-white p-5 shadow">
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Total de Cartelas</p>
            <p class="mt-1 text-3xl font-black">{{ $stats['total_cards'] }}</p>
        </div>
        <div class="rounded-2xl bg-white p-5 shadow">
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Total de Participações</p>
            <p class="mt-1 text-3xl font-black">{{ $stats['total_participations'] }}</p>
        </div>
    </div>

    <div class="mt-8 grid gap-4 sm:grid-cols-2">
        <div class="rounded-2xl bg-white p-5 shadow">
            <h3 class="font-semibold text-slate-800">Ações Rápidas</h3>
            <div class="mt-4 flex flex-wrap gap-3">
                <a href="{{ route('admin.users.index') }}" class="rounded-lg bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-700">Gerenciar Usuários</a>
                <a href="{{ route('admin.games.index') }}" class="rounded-lg bg-emerald-600 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-500">Gerenciar Jogos</a>
                <a href="{{ route('admin.trash.index') }}" class="rounded-lg bg-amber-500 px-4 py-2 text-sm font-semibold text-slate-900 hover:bg-amber-400">Lixeira</a>
            </div>
        </div>
    </div>
@endsection
