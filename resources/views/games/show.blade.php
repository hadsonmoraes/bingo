@extends('layouts.app')
@section('title', $game->name)

@section('content')
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold">{{ $game->name }}</h1>
            <p class="mt-1 text-sm text-slate-500">
                <span class="font-semibold text-violet-700">{{ $game->modeLabel() }}</span> ·
                @if ($game->organization_name)<strong>{{ $game->organization_name }}</strong> · @endif
                @if ($game->event_date){{ $game->event_date->format('d/m/Y') }} · @endif
                @if ($game->card_price)Cartela R$ {{ number_format((float) $game->card_price, 2, ',', '.') }} · @endif
                @if ($game->card_format === '75')
                    75 bolas · {{ $game->use_letters ? implode('-', $game->letters()) : 'B-I-N-G-O' }} · cartela 5×5
                @else
                    Números {{ $game->number_min }} a {{ $game->number_max }} · cartela 5×5
                @endif
            </p>
        </div>
        <div class="flex flex-wrap gap-2">
            <x-primary-button variant="secondary" href="{{ route('games.edit', $game) }}">Editar evento</x-primary-button>
            @if ($game->status === 'setup')
                <form method="POST" action="{{ route('games.start', $game) }}">
                    @csrf
                    <x-primary-button type="submit">Iniciar partida</x-primary-button>
                </form>
            @endif
            @if (in_array($game->status, ['in_progress', 'paused']))
                <x-primary-button href="{{ route('games.draw', $game) }}">Tela de sorteio</x-primary-button>
                <x-primary-button variant="secondary" href="{{ $game->screenUrl() }}" target="_blank" rel="noopener">Tela pública</x-primary-button>
                <form method="POST" action="{{ route('games.finish', $game) }}"
                      data-confirm="Encerrar a partida? Não será possível registrar novas pedras.">
                    @csrf
                    <x-primary-button variant="danger" type="submit">Encerrar</x-primary-button>
                </form>
            @endif
        </div>
    </div>

    {{-- Mensagem de status das inscrições e prêmio atual --}}
    @if ($game->status === 'in_progress' || $game->status === 'paused')
        @php
            $currentPrize = $game->prizes()->where('id', $game->current_prize_id)->first();
            $nextEligiblePrize = $game->getNextEligiblePrize();
            $registrationsClosed = ! $game->isRegistrationOpen();
        @endphp

        @if ($registrationsClosed)
            <div class="mt-6 rounded-xl border border-red-200 bg-red-50 p-6 shadow">
                <div class="flex flex-wrap items-start gap-3">
                    <div class="flex-1 min-w-0">
                        <h2 class="font-bold text-red-900">Inscrições encerradas</h2>
                        <p class="mt-1 text-sm text-red-700">
                            O último prêmio deste bingo já começou. Não é mais possível gerar novas cartelas ou participar desta edição.
                        </p>
                    </div>
                </div>
            </div>
        @elseif ($currentPrize)
            <div class="mt-6 rounded-xl border border-amber-200 bg-amber-50 p-6 shadow">
                <div class="flex flex-wrap items-start gap-3">
                    <div class="flex-1 min-w-0">
                        <h2 class="font-bold text-amber-900">Prêmio em disputa: {{ $currentPrize->name }}</h2>
                        <p class="mt-1 text-sm text-amber-700">
                            @if ($nextEligiblePrize)
                                Se você gerar sua cartela agora, ela não participará dos prêmios anteriores nem do prêmio que já está em andamento.
                                Sua cartela será válida a partir do prêmio <strong>{{ $nextEligiblePrize->name }}</strong>.
                            @else
                                Este é o último prêmio. Não é mais possível gerar novas cartelas.
                            @endif
                        </p>
                    </div>
                    <div class="flex flex-col items-end gap-2">
                        @if ($game->canUserManage(auth()->user()) || $game->shareFor(auth()->user()))
                            @if ($game->isRegistrationOpen())
                                <x-primary-button href="{{ route('games.cards.index', $game) }}">Gerar cartelas</x-primary-button>
                            @else
                                <span class="text-xs text-slate-500">Encerrado</span>
                            @endif
                        @endif
                    </div>
                </div>
            </div>
        @endif
    @endif

    <div class="mt-6 grid gap-4 sm:grid-cols-3 lg:grid-cols-{{ $game->isOnline() ? '5' : '4' }}">
        <div class="rounded-2xl bg-white p-5 shadow">
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Pedras sorteadas</p>
            <p class="mt-1 text-3xl font-black">{{ $game->draws_count }}</p>
        </div>

        @if ($game->isOnline())
            <div class="rounded-2xl bg-white p-5 shadow lg:col-span-2">
                <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Participação online</p>
                <p class="mt-1 text-sm text-slate-500">
                    @if ($game->online_participation_type === 'rapido')
                        Bingo Rápido — participante entra apenas com nome.
                    @elseif ($game->online_participation_type === 'cadastro')
                        Bingo com cadastro — participante entra com conta autenticada.
                    @else
                        Modalidade ainda não definida.
                    @endif
                </p>

                {{-- Ação de participação — só para quem não é o organizador/admin --}}
                @php
                    $user = auth()->user();
                    $isOwnerOrAdmin = $user && ($game->isOwner($user) || $user->isAdmin());
                    $hasActiveShare = $user && $game->shareFor($user);
                @endphp
                @if (! $isOwnerOrAdmin && ! $hasActiveShare)
                    <div class="mt-4 flex flex-wrap gap-2">
                        @if ($game->online_participation_type === 'rapido')
                            <x-primary-button variant="secondary" href="{{ route('bingo-rapido.show', [$game, $game->public_token]) }}" target="_blank" rel="noopener">
                                Abrir link de participação
                            </x-primary-button>
                        @elseif ($game->online_participation_type === 'cadastro')
                            @if ($game->isRegistrationOpen())
                                <form method="POST" action="{{ route('games.participate', $game) }}" class="flex items-center gap-2 w-full max-w-xs">
                                    @csrf
                                    <input type="text" name="name" value="{{ $user->name }}" required
                                        class="flex-1 min-w-0 rounded-xl border-slate-300 px-3 py-2 text-sm" placeholder="Seu nome">
                                    <x-primary-button type="submit">Participar</x-primary-button>
                                </form>
                            @else
                                <span class="text-sm text-slate-500">As inscrições estão encerradas</span>
                            @endif
                        @endif
                    </div>
                @endif
            </div>
        @endif
        <div class="rounded-2xl bg-white p-5 shadow">
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Cartelas geradas</p>
            <p class="mt-1 text-3xl font-black">{{ $game->cards_count }}</p>
        </div>
        <div class="rounded-2xl bg-white p-5 shadow">
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Prêmios</p>
            <p class="mt-1 text-3xl font-black">{{ $prizes->count() }}</p>
        </div>
        <div class="rounded-2xl bg-white p-5 shadow">
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Ganhadores validados</p>
            <p class="mt-1 text-3xl font-black">{{ $game->winners_count }}</p>
        </div>
    </div>

    <div class="mt-6 grid gap-6 lg:grid-cols-2">
        <div class="rounded-2xl bg-white p-6 shadow">
            <div class="flex items-center justify-between">
                <h2 class="font-bold">Prêmios</h2>
                <a href="{{ route('games.prizes.index', $game) }}" class="text-sm font-semibold text-amber-600 hover:text-amber-700 cursor-pointer">Gerenciar →</a>
            </div>
            @if ($prizes->isEmpty())
                <p class="mt-3 text-sm text-slate-500">Nenhum prêmio cadastrado. Cadastre os prêmios antes de iniciar.</p>
            @else
                <ul class="mt-3 divide-y divide-slate-100 text-sm">
                    @foreach ($prizes as $prize)
                        <li class="flex items-center justify-between gap-3 py-2">
                            <div>
                                <p class="font-semibold">{{ $prize->name }}</p>
                                <p class="text-slate-500">{{ $prize->ruleLabel() }}</p>
                            </div>
                            @if ($prize->winner)
                                <span class="rounded-full bg-emerald-100 px-2 py-0.5 text-xs font-bold text-emerald-700">
                                    Ganho — {{ $prize->winner->card?->code }}
                                </span>
                            @else
                                <span class="rounded-full bg-slate-100 px-2 py-0.5 text-xs font-semibold text-slate-500">Em disputa</span>
                            @endif
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>

        <div class="rounded-2xl bg-white p-6 shadow">
            <div class="flex items-center justify-between">
                <h2 class="font-bold">Cartelas</h2>
                <a href="{{ route('games.cards.index', $game) }}" class="text-sm font-semibold text-amber-600 hover:text-amber-700 cursor-pointer">Gerenciar →</a>
            </div>
            @if ($game->cards_count === 0)
                <p class="mt-3 text-sm text-slate-500">Nenhuma cartela gerada. Gere e imprima as cartelas antes de iniciar.</p>
            @else
                <p class="mt-3 text-sm text-slate-600">{{ $game->cards_count }} cartela(s) gerada(s). Use a página de cartelas para imprimir.</p>
                <div class="mt-3 flex flex-wrap gap-2">
                    <x-primary-button href="{{ route('games.cards.print', $game) }}" target="_blank" rel="noopener">Imprimir cartelas</x-primary-button>
                    <x-primary-button href="{{ route('games.check', $game) }}" target="_blank" rel="noopener">Conferir cartelas</x-primary-button>
                </div>
            @endif
        </div>
    </div>

    @if ($winners->isNotEmpty())
        <div class="mt-6 rounded-2xl bg-white p-6 shadow">
            <h2 class="font-bold">Ganhadores</h2>
            <ul class="mt-3 divide-y divide-slate-100 text-sm">
                @foreach ($winners as $winner)
                    <li class="flex items-center justify-between py-2">
                        <span>
                            <strong>{{ $winner->prize?->name }}</strong> — cartela {{ $winner->card?->code }}
                            @if ($winner->winner_name) · {{ $winner->winner_name }} @endif
                        </span>
                        <span class="text-slate-500">{{ $winner->validated_at?->format('d/m/Y H:i:s') }}</span>
                    </li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="mt-6">
        <a href="{{ route('games.report', $game) }}" class="font-semibold text-slate-600 hover:text-slate-900 cursor-pointer">Ver histórico completo da partida →</a>
        
        @if($game->owner_id === auth()->id())
            <a href="{{ route('games.shares.index', $game) }}" class="ml-6 font-semibold text-amber-600 hover:text-amber-700 cursor-pointer">
                Gerenciar acessos →
            </a>
        @endif
    </div>
@endsection
