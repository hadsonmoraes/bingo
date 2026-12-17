@extends('layouts.app')
@section('title', 'Partidas')

@section('content')
    @php($canCreateGames = auth()->user()->can('create', \App\Models\Game::class))

    <div class="flex items-center justify-between">
        <h1 class="text-2xl font-bold">Partidas</h1>
        @if ($canCreateGames)
            <x-primary-button href="{{ route('games.create') }}">Nova partida</x-primary-button>
        @endif
    </div>

    @if ($canCreateGames)
        <div class="mt-4 rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900">
            <strong>Primeiros passos:</strong> Crie uma partida → configure prêmios → gere cartelas → inicie o sorteio → valide ganhadores. Use a tela de Sorteio para registrar pedras e a tela pública para transmissão.
        </div>
    @else
        <div class="mt-4 rounded-xl border border-slate-200 bg-slate-50 p-4 text-sm text-slate-700">
            Esta é a área de gestão de partidas. Como participante, explore os
            <a href="{{ route('public.games.index') }}" class="font-semibold text-amber-600 hover:text-amber-500 cursor-pointer">bingos públicos</a>
            ou acesse a sua <a href="{{ route('participant.index') }}" class="font-semibold text-amber-600 hover:text-amber-500 cursor-pointer">área de participante</a>
            para acompanhar suas cartelas.
        </div>
    @endif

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
                            <x-primary-button type="submit">Aceitar Convite</x-primary-button>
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
                @if ($canCreateGames)
                    <x-primary-button href="{{ route('games.create') }}">Criar meu primeiro jogo</x-primary-button>
                @endif
            </div>
        @else
            <div class="overflow-x-auto border border-slate-200 rounded-2xl bg-white shadow-sm">
                <table class="w-full text-left text-sm">
                    <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                        <tr>
                            <th class="px-4 py-3 min-w-0">Partida</th>
                            <th class="px-4 py-3 min-w-0">Formato</th>
                            <th class="px-4 py-3 min-w-0">Status</th>
                            <th class="px-4 py-3 text-center">Pedras</th>
                            <th class="px-4 py-3 text-center">Cartelas</th>
                            <th class="px-4 py-3 text-center">Ganhadores</th>
                            <th class="px-4 py-3 whitespace-nowrap">Início</th>
                            <th class="px-4 py-3 text-right">Ações</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($ownGames as $game)
                            <tr class="transition hover:bg-slate-50">
                                <td class="px-4 py-3 min-w-0">
                                    <div class="min-w-0">
                                        <a href="{{ route('games.show', $game) }}" class="block font-semibold text-slate-900 hover:text-amber-600 truncate cursor-pointer">{{ $game->name }}</a>
                                        <div class="flex flex-wrap gap-1 mt-1">
                                            <span class="rounded-full bg-violet-50 px-2 py-0.5 text-xs font-semibold text-violet-700 whitespace-nowrap">{{ $game->modeLabel() }}</span>
                                            @if($game->owner_id === auth()->id())
                                                <span class="rounded-full bg-emerald-50 px-2 py-0.5 text-xs font-semibold text-emerald-700 whitespace-nowrap">Proprietário</span>
                                            @endif
                                        </div>
                                    </div>
                                </td>
                                <td class="px-4 py-3 min-w-0">
                                    <span class="block whitespace-nowrap truncate rounded-full @if ($game->card_format === '75') bg-indigo-100 text-indigo-700 @else bg-slate-200 text-slate-700 @endif px-2 py-0.5 text-xs font-semibold">
                                        @if ($game->card_format === '75')
                                            75 bolas ({{ $game->use_letters ? implode('-', $game->letters()) : 'B-I-N-G-O' }})
                                        @else
                                            {{ $game->number_min }}–{{ $game->number_max }}
                                        @endif
                                    </span>
                                </td>
                                <td class="px-4 py-3 min-w-0">
                                    <span class="block whitespace-nowrap truncate rounded-full px-2 py-0.5 text-xs font-semibold @if ($game->status === 'setup') bg-slate-200 text-slate-700 @elseif ($game->status === 'in_progress') bg-emerald-100 text-emerald-700 @elseif ($game->status === 'paused') bg-amber-100 text-amber-700 @else bg-slate-200 text-slate-500 @endif">
                                        @if ($game->status === 'setup')
                                            Preparação
                                        @elseif ($game->status === 'in_progress')
                                            Em andamento
                                        @elseif ($game->status === 'paused')
                                            Pausada
                                        @else
                                            Encerrada
                                        @endif
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-center">{{ $game->draws_count }}</td>
                                <td class="px-4 py-3 text-center">{{ $game->cards_count }}</td>
                                <td class="px-4 py-3 text-center">{{ $game->winners_count }}</td>
                                <td class="px-4 py-3 whitespace-nowrap">{{ $game->started_at?->format('d/m/Y H:i') ?? '—' }}</td>
                                <td class="px-4 py-3 text-right">
                                    <div class="flex flex-wrap justify-end gap-1">
                                        @if ($game->status === 'in_progress' || $game->status === 'paused')
                                            <x-primary-button size="sm" href="{{ route('games.draw', $game) }}">Sorteio</x-primary-button>
                                        @endif
                                        <x-primary-button variant="secondary" size="sm" href="{{ route('games.show', $game) }}">Abrir</x-primary-button>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="px-4 py-10 text-center text-slate-500">
                                    Nenhuma partida cadastrada ainda. <a href="{{ route('games.create') }}" class="font-semibold text-amber-600 cursor-pointer">Crie a primeira</a>.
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
            <div class="overflow-x-auto rounded-2xl border border-slate-200 bg-white shadow-sm">
                <table class="w-full text-left text-sm">
                    <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                        <tr>
                            <th class="min-w-0 px-4 py-3">Partida</th>
                            <th class="min-w-0 px-4 py-3">Proprietário</th>
                            <th class="min-w-0 px-4 py-3">Formato</th>
                            <th class="min-w-0 px-4 py-3">Status</th>
                            <th class="px-4 py-3 text-center">Pedras</th>
                            <th class="px-4 py-3 text-center">Cartelas</th>
                            <th class="px-4 py-3 text-center">Ganhadores</th>
                            <th class="px-4 py-3 text-right">Ações</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($sharedGames as $game)
                            <tr class="transition hover:bg-slate-50">
                                <td class="min-w-0 px-4 py-3">
                                    <a href="{{ route('games.show', $game) }}" class="block truncate font-semibold text-slate-900 hover:text-amber-600 cursor-pointer">{{ $game->name }}</a>
                                    <div class="mt-1 flex flex-wrap gap-1">
                                        <span class="whitespace-nowrap rounded-full bg-violet-50 px-2 py-0.5 text-xs font-semibold text-violet-700">{{ $game->modeLabel() }}</span>
                                        <span class="whitespace-nowrap rounded-full bg-blue-50 px-2 py-0.5 text-xs font-semibold text-blue-700">Compartilhado</span>
                                    </div>
                                </td>
                                <td class="min-w-0 px-4 py-3 text-sm text-slate-600"><span class="block truncate">{{ $game->owner->name }}</span></td>
                                <td class="min-w-0 px-4 py-3">
                                    <span class="block truncate whitespace-nowrap rounded-full px-2 py-0.5 text-xs font-semibold @if ($game->card_format === '75') bg-indigo-100 text-indigo-700 @else bg-slate-200 text-slate-700 @endif">
                                        @if ($game->card_format === '75')
                                            75 bolas
                                        @else
                                            {{ $game->number_min }}–{{ $game->number_max }}
                                        @endif
                                    </span>
                                </td>
                                <td class="min-w-0 px-4 py-3">
                                    <span class="block truncate whitespace-nowrap rounded-full px-2 py-0.5 text-xs font-semibold @if ($game->status === 'setup') bg-slate-200 text-slate-700 @elseif ($game->status === 'in_progress') bg-emerald-100 text-emerald-700 @elseif ($game->status === 'paused') bg-amber-100 text-amber-700 @else bg-slate-200 text-slate-500 @endif">
                                        @if ($game->status === 'setup')
                                            Preparação
                                        @elseif ($game->status === 'in_progress')
                                            Em andamento
                                        @elseif ($game->status === 'paused')
                                            Pausada
                                        @else
                                            Encerrada
                                        @endif
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-center">{{ $game->draws_count }}</td>
                                <td class="px-4 py-3 text-center">{{ $game->cards_count }}</td>
                                <td class="px-4 py-3 text-center">{{ $game->winners_count }}</td>
                                <td class="px-4 py-3 text-right">
                                    <div class="flex flex-wrap justify-end gap-1">
                                        @if ($game->status === 'in_progress' || $game->status === 'paused')
                                            <x-primary-button size="sm" href="{{ route('games.draw', $game) }}">Sorteio</x-primary-button>
                                        @endif
                                        <x-primary-button variant="secondary" size="sm" href="{{ route('games.show', $game) }}">Abrir</x-primary-button>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
@endsection
