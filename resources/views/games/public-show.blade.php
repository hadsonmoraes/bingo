@extends('layouts.app')
@section('title', $game->name)

@section('content')
    <div class="mx-auto w-full max-w-3xl">
        <a href="{{ route('public.games.index') }}" class="text-sm font-semibold text-amber-700 hover:text-amber-600">← Voltar aos bingos públicos</a>

        <article class="mt-4 rounded-2xl bg-white p-6 shadow">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <h1 class="text-2xl font-black text-slate-900">{{ $game->name }}</h1>
                    <p class="mt-1 text-sm text-slate-600">{{ $game->organization_name ?: 'Organização não informada' }}</p>
                </div>
                <span class="rounded-full bg-slate-100 px-3 py-1 text-xs font-bold text-slate-700">{{ $game->modeLabel() }}</span>
            </div>

            <dl class="mt-6 grid gap-4 text-sm sm:grid-cols-2">
                <div><dt class="font-semibold text-slate-500">Data</dt><dd class="mt-1 text-slate-900">{{ $game->event_date?->format('d/m/Y') ?: 'A definir' }}</dd></div>
                <div><dt class="font-semibold text-slate-500">Formato</dt><dd class="mt-1 text-slate-900">{{ $game->card_format === '75' ? '75 bolas · B–I–N–G–O' : 'Personalizado' }}</dd></div>
                <div><dt class="font-semibold text-slate-500">Inscrições</dt><dd class="mt-1 font-semibold {{ $game->isRegistrationOpen() ? 'text-emerald-700' : 'text-red-700' }}">{{ $game->isRegistrationOpen() ? 'Abertas' : 'Encerradas' }}</dd></div>
                <div><dt class="font-semibold text-slate-500">Participação</dt><dd class="mt-1 text-slate-900">{{ $game->requiresApproval() ? 'Sujeita à aprovação do organizador' : 'Aprovação automática' }}</dd></div>
            </dl>

            <section class="mt-6 border-t border-slate-100 pt-5">
                <h2 class="font-bold text-slate-900">Prêmios</h2>
                @if ($game->prizes->isEmpty())
                    <p class="mt-2 text-sm text-slate-500">Os prêmios serão divulgados pelo organizador.</p>
                @else
                    <ul class="mt-3 space-y-2 text-sm">
                        @foreach ($game->prizes as $prize)
                            <li class="rounded-xl bg-slate-50 p-3">
                                <strong>{{ $prize->name }}</strong>
                                <span class="text-slate-500"> · {{ $prize->ruleLabel() }}</span>
                                @if ($prize->estimated_value)<span class="block text-xs text-slate-500">{{ $prize->estimated_value }}</span>@endif
                            </li>
                        @endforeach
                    </ul>
                @endif
            </section>

            <div class="mt-6 flex flex-wrap gap-3 border-t border-slate-100 pt-5">
                <a href="{{ $game->screenUrl() }}" class="rounded-xl bg-slate-900 px-4 py-2.5 text-sm font-bold text-white hover:bg-slate-700">Acompanhar sorteio</a>
                @if ($game->isOnline() && $game->isRegistrationOpen())
                    @if ($game->online_participation_type === 'rapido')
                        <a href="{{ route('bingo-rapido.show', [$game, $game->public_token]) }}" class="rounded-xl bg-amber-500 px-4 py-2.5 text-sm font-bold text-slate-900 hover:bg-amber-400">Participar sem cadastro</a>
                    @elseif ($game->online_participation_type === 'cadastro')
                        @auth
                            <form method="POST" action="{{ route('games.participate', $game) }}">
                                @csrf
                                <input type="hidden" name="name" value="{{ auth()->user()->name }}">
                                <button class="rounded-xl bg-emerald-600 px-4 py-2.5 text-sm font-bold text-white hover:bg-emerald-500">Participar deste bingo</button>
                            </form>
                        @else
                            <a href="{{ route('login') }}" class="rounded-xl bg-emerald-600 px-4 py-2.5 text-sm font-bold text-white hover:bg-emerald-500">Entrar para participar</a>
                        @endauth
                    @endif
                @endif
            </div>
        </article>
    </div>
@endsection