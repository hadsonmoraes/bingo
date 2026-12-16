@extends('layouts.admin')
@section('title', 'Gerenciar Jogos')

@section('admin-header')
    <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <p class="text-sm font-semibold text-amber-700">Gestão de conteúdo</p>
            <h1 class="mt-1 text-2xl font-bold tracking-tight text-slate-950 sm:text-3xl">Jogos</h1>
            <p class="mt-2 text-sm text-slate-500">Acompanhe partidas, proprietários e volumes de cartelas.</p>
        </div>
        <p class="text-sm text-slate-500"><strong class="font-semibold text-slate-800">{{ $games->total() }}</strong> {{ $games->total() === 1 ? 'jogo encontrado' : 'jogos encontrados' }}</p>
    </div>
@endsection

@section('admin-content')

    <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:p-5">
        <form method="GET" class="grid gap-4 sm:grid-cols-[minmax(16rem,1fr)_12rem_auto] sm:items-end">
            <div>
                <label for="search" class="mb-1.5 block text-xs font-semibold text-slate-700">Buscar jogo</label>
                <div class="relative">
                    <svg class="pointer-events-none absolute left-3 top-2.5 h-5 w-5 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m21 21-5.2-5.2m2.45-5.05a7.5 7.5 0 1 1-15 0 7.5 7.5 0 0 1 15 0Z" /></svg>
                    <input type="search" name="search" id="search" value="{{ request('search') }}" placeholder="Nome da partida" class="w-full rounded-xl border-slate-300 py-2 pl-10 pr-3 text-sm shadow-sm placeholder:text-slate-400 focus:border-amber-500 focus:ring-amber-500">
                </div>
            </div>
            <div>
                <label for="status" class="mb-1.5 block text-xs font-semibold text-slate-700">Status</label>
                <select name="status" id="status" class="w-full rounded-xl border-slate-300 px-3 py-2 text-sm shadow-sm focus:border-amber-500 focus:ring-amber-500">
                    <option value="">Todos os status</option>
                    <option value="active" @selected(request('status') === 'active')>Ativos</option>
                    <option value="finished" @selected(request('status') === 'finished')>Encerrados</option>
                    <option value="deleted" @selected(request('status') === 'deleted')>Excluídos</option>
                </select>
            </div>
            <div class="flex gap-2">
                <button type="submit" class="rounded-xl bg-slate-900 px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-slate-700">Filtrar</button>
                @if (request()->hasAny(['search', 'status']))
                    <a href="{{ route('admin.games.index') }}" class="rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-600 transition hover:bg-slate-50">Limpar</a>
                @endif
            </div>
        </form>
    </div>

    <div class="mt-5 overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="overflow-x-auto">
        <table class="w-full min-w-[62rem] text-left text-sm">
            <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                <tr>
                    <th class="px-4 py-3">Jogo</th>
                    <th class="px-4 py-3">Proprietário</th>
                    <th class="px-4 py-3">Modo</th>
                    <th class="px-4 py-3">Status</th>
                    <th class="px-4 py-3">Participação</th>
                    <th class="px-4 py-3">Cartelas</th>
                    <th class="px-4 py-3">Ações</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($games as $game)
                    <tr class="transition hover:bg-slate-50/80 {{ $game->trashed() ? 'bg-slate-50/50' : '' }}">
                        <td class="px-4 py-3">
                            <p class="font-semibold {{ $game->trashed() ? 'text-slate-400' : 'text-slate-900' }}">{{ $game->name }}</p>
                            <p class="text-slate-500 text-xs">ID: {{ $game->id }}</p>
                        </td>
                        <td class="px-4 py-3">{{ $game->owner?->name ?? '—' }}</td>
                        <td class="px-4 py-3">
                            <span class="rounded-full bg-violet-50 px-2 py-0.5 text-xs font-semibold text-violet-700">{{ $game->modeLabel() }}</span>
                        </td>
                        <td class="px-4 py-3">
                            @if ($game->trashed())
                                <span class="rounded-full bg-slate-100 px-2 py-0.5 text-xs font-semibold text-slate-500">Excluído</span>
                            @elseif ($game->status === 'setup')
                                <span class="rounded-full bg-slate-200 px-2 py-0.5 text-xs font-semibold text-slate-700">Preparação</span>
                            @elseif ($game->status === 'in_progress')
                                <span class="rounded-full bg-emerald-100 px-2 py-0.5 text-xs font-semibold text-emerald-700">Em andamento</span>
                            @elseif ($game->status === 'paused')
                                <span class="rounded-full bg-amber-100 px-2 py-0.5 text-xs font-semibold text-amber-700">Pausado</span>
                            @else
                                <span class="rounded-full bg-slate-200 px-2 py-0.5 text-xs font-semibold text-slate-500">Encerrado</span>
                            @endif
                        </td>
                        <td class="px-4 py-3">
                            @if ($game->online_participation_type === 'rapido')
                                <span class="rounded-full bg-blue-100 px-2 py-0.5 text-xs font-semibold text-blue-700">Bingo Rápido</span>
                            @elseif ($game->online_participation_type === 'cadastro')
                                <span class="rounded-full bg-emerald-100 px-2 py-0.5 text-xs font-semibold text-emerald-700">Bingo com Cadastro</span>
                            @else
                                <span class="rounded-full bg-slate-100 px-2 py-0.5 text-xs font-semibold text-slate-500">Presencial</span>
                            @endif
                        </td>
                        <td class="px-4 py-3">{{ $game->cards_count ?? 0 }}</td>
                        <td class="px-4 py-3">
                            <div class="flex flex-wrap gap-1">
                                @if (! $game->trashed())
                                    <a href="{{ route('games.show', $game) }}" class="rounded-lg bg-slate-200 px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-300" target="_blank">Abrir</a>
                                    <form method="POST" action="{{ route('admin.games.delete', $game) }}" class="inline">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="rounded-lg bg-red-500 px-3 py-1.5 text-xs font-semibold text-white hover:bg-red-400" data-confirm="Excluir este jogo?">Excluir</button>
                                    </form>
                                @else
                                    <form method="POST" action="{{ route('admin.games.restore', $game->id) }}" class="inline">
                                        @csrf
                                        <button type="submit" class="rounded-lg bg-emerald-500 px-3 py-1.5 text-xs font-semibold text-white hover:bg-emerald-400" data-confirm="Restaurar este jogo?">Restaurar</button>
                                    </form>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="px-4 py-10 text-center text-slate-500">Nenhum jogo encontrado.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
        </div>

        @if ($games->hasPages())
            <div class="border-t border-slate-100 px-4 py-3">{{ $games->links() }}</div>
        @endif
    </div>
@endsection
