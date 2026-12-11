@extends('layouts.app')
@section('title', 'Gerenciar Jogos')

@section('content')
    <div class="flex flex-wrap items-center justify-between gap-3">
        <h1 class="text-2xl font-bold">Gerenciar Jogos</h1>
    </div>

    {{-- Filtros --}}
    <div class="mt-4 rounded-2xl bg-white p-4 shadow">
        <form method="GET" class="flex flex-wrap gap-4">
            <div>
                <label for="search" class="sr-only">Pesquisar</label>
                <input type="text" name="search" id="search" value="{{ request('search') }}" placeholder="Pesquisar por nome..." class="rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-amber-500 focus:outline-none focus:ring-amber-500 w-64">
            </div>
            
            <div>
                <select name="status" class="rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-amber-500 focus:outline-none focus:ring-amber-500">
                    <option value="">Todos os status</option>
                    <option value="active" {{ request('status') === 'active' ? 'selected' : '' }}>Ativos</option>
                    <option value="finished" {{ request('status') === 'finished' ? 'selected' : '' }}>Encerrados</option>
                    <option value="deleted" {{ request('status') === 'deleted' ? 'selected' : '' }}>Excluídos</option>
                </select>
            </div>
            
            <button type="submit" class="rounded-lg bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-700">Filtrar</button>
            <a href="{{ route('admin.games.index') }}" class="rounded-lg bg-slate-200 px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-300">Limpar</a>
        </form>
    </div>

    {{-- Tabela de jogos --}}
    <div class="mt-6 overflow-hidden rounded-2xl bg-white shadow">
        <table class="w-full text-left text-sm">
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
                    <tr class="hover:bg-slate-50 {{ $game->trashed() ? 'opacity-50' : '' }}">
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
        
        {{ $games->links() }}
    </div>
@endsection
