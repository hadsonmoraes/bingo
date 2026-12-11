@extends('layouts.app')
@section('title', 'Partidas')

@section('content')
    <div class="flex items-center justify-between">
        <h1 class="text-2xl font-bold">Partidas</h1>
        <a href="{{ route('games.create') }}" class="rounded-xl bg-slate-900 px-4 py-2 font-semibold text-white hover:bg-slate-700">Nova partida</a>
    </div>

    <div class="mt-4 rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900">
        <strong>Primeiros passos:</strong> Crie uma partida → configure prêmios → gere cartelas → inicie o sorteio → valide ganhadores. Use a tela de Sorteio para registrar pedras e a tela pública para transmissão.
    </div>

    {{-- Convites pendentes --}}
    @if($pendingInvites->isNotEmpty())
        <div class="mt-6 rounded-2xl border border-amber-200 bg-amber-50 p-6 shadow">
            <h2 class="mb-3 text-lg font-semibold text-amber-900">Convites pendentes</h2>
            <ul class="divide-y divide-amber-100">
                @foreach($pendingInvites as $invite)
                    <li class="flex flex-wrap items-center justify-between gap-3 py-3">
                        <div>
                            <p class="font-semibold text-slate-900">{{ $invite->game->name }}</p>
                            <p class="text-sm text-slate-600">
                                Proprietário: {{ $invite->game->owner?->name ?? '—' }} ·
                                Nível: <span class="font-semibold">{{ $invite->role->label() }}</span>
                            </p>
                        </div>
                        <form method="POST" action="{{ route('games.shares.accept', [$invite->game, $invite]) }}">
                            @csrf
                            <button type="submit" class="rounded-lg bg-emerald-600 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-500">
                                Aceitar Convite
                            </button>
                        </form>
                    </li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- Seção de Jogos Próprios --}}
    <div class="mt-8">
        <h2 class="mb-4 text-lg font-semibold text-slate-800">Meus Jogos</h2>
        
        @if($ownGames->isEmpty())
            <div class="rounded-xl border border-slate-200 bg-slate-50 p-8 text-center text-slate-500">
                <p class="mb-4">Você ainda não tem jogos criados.</p>
                <a href="{{ route('games.create') }}" class="inline-block rounded-lg bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-700">
                    Criar meu primeiro jogo
                </a>
            </div>
        @else
            <div class="overflow-hidden rounded-2xl bg-white shadow">
                <table class="w-full text-left text-sm">
                    <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                        <tr>
                            <th class="px-4 py-3">Partida</th>
                            <th class="px-4 py-3">Formato</th>
                            <th class="px-4 py-3">Status</th>
                            <th class="px-4 py-3">Pedras</th>
                            <th class="px-4 py-3">Cartelas</th>
                            <th class="px-4 py-3">Ganhadores</th>
                            <th class="px-4 py-3">Início</th>
                            <th class="px-4 py-3"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($ownGames as $game)
                            <tr class="hover:bg-slate-50">
                                <td class="px-4 py-3 font-semibold">
                                    <a href="{{ route('games.show', $game) }}" class="text-slate-900 hover:text-amber-600">{{ $game->name }}</a>
                                    <span class="ml-1 rounded-full bg-violet-50 px-2 py-0.5 text-xs font-semibold text-violet-700">{{ $game->modeLabel() }}</span>
                                    @if($game->owner_id === auth()->id())
                                        <span class="ml-1 rounded-full bg-emerald-50 px-2 py-0.5 text-xs font-semibold text-emerald-700">Proprietário</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3">
                                    @if ($game->card_format === '75')
                                        <span class="rounded-full bg-indigo-100 px-2 py-0.5 text-xs font-semibold text-indigo-700">75 bolas ({{ $game->use_letters ? implode('-', $game->letters()) : 'B-I-N-G-O' }})</span>
                                    @else
                                        <span class="rounded-full bg-slate-200 px-2 py-0.5 text-xs font-semibold text-slate-700">{{ $game->number_min }}–{{ $game->number_max }}</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3">
                                    @if ($game->status === 'setup')
                                        <span class="rounded-full bg-slate-200 px-2 py-0.5 text-xs font-semibold text-slate-700">Preparação</span>
                                    @elseif ($game->status === 'in_progress')
                                        <span class="rounded-full bg-emerald-100 px-2 py-0.5 text-xs font-semibold text-emerald-700">Em andamento</span>
                                    @elseif ($game->status === 'paused')
                                        <span class="rounded-full bg-amber-100 px-2 py-0.5 text-xs font-semibold text-amber-700">Pausada</span>
                                    @else
                                        <span class="rounded-full bg-slate-200 px-2 py-0.5 text-xs font-semibold text-slate-500">Encerrada</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3">{{ $game->draws_count }}</td>
                                <td class="px-4 py-3">{{ $game->cards_count }}</td>
                                <td class="px-4 py-3">{{ $game->winners_count }}</td>
                                <td class="px-4 py-3">{{ $game->started_at?->format('d/m/Y H:i') ?? '—' }}</td>
                                <td class="px-4 py-3 text-right">
                                    @if ($game->status === 'in_progress' || $game->status === 'paused')
                                        <a href="{{ route('games.draw', $game) }}" class="rounded-lg bg-emerald-600 px-3 py-1.5 text-xs font-bold text-white hover:bg-emerald-500">Sorteio</a>
                                    @endif
                                    <a href="{{ route('games.show', $game) }}" class="ml-1 rounded-lg bg-slate-200 px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-300">Abrir</a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="px-4 py-10 text-center text-slate-500">
                                    Nenhuma partida cadastrada ainda. <a href="{{ route('games.create') }}" class="font-semibold text-amber-600">Crie a primeira</a>.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        @endif
    </div>

    {{-- Seção de Jogos Compartilhados --}}
    <div class="mt-10">
        <h2 class="mb-4 text-lg font-semibold text-slate-800">Jogos Compartilhados Comigo</h2>
        
        @if($sharedGames->isEmpty())
            <div class="rounded-xl border border-slate-200 bg-slate-50 p-8 text-center text-slate-500">
                <p>Nenhum jogo foi compartilhado com você ainda.</p>
            </div>
        @else
            <div class="overflow-hidden rounded-2xl bg-white shadow">
                <table class="w-full text-left text-sm">
                    <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                        <tr>
                            <th class="px-4 py-3">Partida</th>
                            <th class="px-4 py-3">Proprietário</th>
                            <th class="px-4 py-3">Formato</th>
                            <th class="px-4 py-3">Status</th>
                            <th class="px-4 py-3">Pedras</th>
                            <th class="px-4 py-3">Cartelas</th>
                            <th class="px-4 py-3">Ganhadores</th>
                            <th class="px-4 py-3"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($sharedGames as $game)
                            <tr class="hover:bg-slate-50">
                                <td class="px-4 py-3 font-semibold">
                                    <a href="{{ route('games.show', $game) }}" class="text-slate-900 hover:text-amber-600">{{ $game->name }}</a>
                                    <span class="ml-1 rounded-full bg-violet-50 px-2 py-0.5 text-xs font-semibold text-violet-700">{{ $game->modeLabel() }}</span>
                                    <span class="ml-1 rounded-full bg-blue-50 px-2 py-0.5 text-xs font-semibold text-blue-700">Compartilhado</span>
                                </td>
                                <td class="px-4 py-3 text-sm text-slate-600">
                                    {{ $game->owner->name }}
                                </td>
                                <td class="px-4 py-3">
                                    @if ($game->card_format === '75')
                                        <span class="rounded-full bg-indigo-100 px-2 py-0.5 text-xs font-semibold text-indigo-700">75 bolas</span>
                                    @else
                                        <span class="rounded-full bg-slate-200 px-2 py-0.5 text-xs font-semibold text-slate-700">{{ $game->number_min }}–{{ $game->number_max }}</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3">
                                    @if ($game->status === 'setup')
                                        <span class="rounded-full bg-slate-200 px-2 py-0.5 text-xs font-semibold text-slate-700">Preparação</span>
                                    @elseif ($game->status === 'in_progress')
                                        <span class="rounded-full bg-emerald-100 px-2 py-0.5 text-xs font-semibold text-emerald-700">Em andamento</span>
                                    @elseif ($game->status === 'paused')
                                        <span class="rounded-full bg-amber-100 px-2 py-0.5 text-xs font-semibold text-amber-700">Pausada</span>
                                    @else
                                        <span class="rounded-full bg-slate-200 px-2 py-0.5 text-xs font-semibold text-slate-500">Encerrada</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3">{{ $game->draws_count }}</td>
                                <td class="px-4 py-3">{{ $game->cards_count }}</td>
                                <td class="px-4 py-3">{{ $game->winners_count }}</td>
                                <td class="px-4 py-3 text-right">
                                    @if ($game->status === 'in_progress' || $game->status === 'paused')
                                        <a href="{{ route('games.draw', $game) }}" class="rounded-lg bg-emerald-600 px-3 py-1.5 text-xs font-bold text-white hover:bg-emerald-500">Sorteio</a>
                                    @endif
                                    <a href="{{ route('games.show', $game) }}" class="ml-1 rounded-lg bg-slate-200 px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-300">Abrir</a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
@endsection
