@extends('layouts.app')
@section('title', 'Bingos públicos')

@section('content')
    <div class="mx-auto w-full max-w-6xl">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-3xl font-black text-slate-900">Bingos públicos</h1>
                <p class="mt-1 text-sm text-slate-600">Encontre eventos abertos e acompanhe ou participe pelo link seguro.</p>
            </div>
            <a href="{{ route('login') }}" class="rounded-xl bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-700">Área do organizador</a>
        </div>

        <form method="GET" class="mt-6 grid gap-3 rounded-2xl bg-white p-4 shadow sm:grid-cols-2 lg:grid-cols-5">
            <div class="sm:col-span-2">
                <label for="search" class="block text-xs font-semibold text-slate-600">Pesquisar</label>
                <input id="search" type="search" name="search" value="{{ $filters['search'] ?? '' }}" placeholder="Evento ou instituição" class="mt-1 h-11 w-full rounded-xl border-slate-300 text-sm">
            </div>
            <div>
                <label for="mode" class="block text-xs font-semibold text-slate-600">Modalidade</label>
                <select id="mode" name="mode" class="mt-1 h-11 w-full rounded-xl border-slate-300 text-sm">
                    <option value="">Todas</option>
                    @foreach (\App\Models\Game::MODES as $value => $label)
                        <option value="{{ $value }}" @selected(($filters['mode'] ?? '') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="registration" class="block text-xs font-semibold text-slate-600">Inscrições</label>
                <select id="registration" name="registration" class="mt-1 h-11 w-full rounded-xl border-slate-300 text-sm">
                    <option value="">Todas</option>
                    <option value="open" @selected(($filters['registration'] ?? '') === 'open')>Abertas</option>
                    <option value="closed" @selected(($filters['registration'] ?? '') === 'closed')>Encerradas</option>
                </select>
            </div>
            <div class="flex items-end gap-2">
                <select name="sort" aria-label="Ordenação" class="h-11 min-w-0 flex-1 rounded-xl border-slate-300 text-sm">
                    <option value="date" @selected(($filters['sort'] ?? 'date') === 'date')>Mais recentes</option>
                    <option value="name" @selected(($filters['sort'] ?? '') === 'name')>Nome A–Z</option>
                </select>
                <button class="h-11 rounded-xl bg-amber-500 px-4 text-sm font-bold text-slate-900 hover:bg-amber-400">Filtrar</button>
            </div>
        </form>

        <div class="mt-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            @forelse ($games as $game)
                <article class="flex flex-col rounded-2xl bg-white p-5 shadow">
                    <div class="flex items-start justify-between gap-2">
                        <h2 class="text-lg font-bold text-slate-900">{{ $game->name }}</h2>
                        @if ($game->requiresApproval())
                            <span class="rounded-full bg-amber-100 px-2 py-1 text-[11px] font-bold text-amber-800">Com aprovação</span>
                        @else
                            <span class="rounded-full bg-emerald-100 px-2 py-1 text-[11px] font-bold text-emerald-800">Público</span>
                        @endif
                    </div>
                    <p class="mt-2 text-sm text-slate-600">{{ $game->organization_name ?: 'Organização não informada' }}</p>
                    <p class="mt-1 text-xs text-slate-500">{{ $game->modeLabel() }} · {{ $game->event_date?->format('d/m/Y') ?: 'Data a definir' }}</p>
                    <p class="mt-3 text-xs text-slate-500">{{ $game->prizes_count }} prêmio(s) · {{ $game->cards_count }} cartela(s)</p>
                    <p class="mt-2 text-xs font-semibold {{ $game->isRegistrationOpen() ? 'text-emerald-700' : 'text-red-700' }}">{{ $game->isRegistrationOpen() ? 'Inscrições abertas' : 'Inscrições encerradas' }}</p>
                    <a href="{{ route('public.games.show', $game) }}" class="mt-auto pt-4 text-sm font-bold text-amber-700 hover:text-amber-600">Ver detalhes →</a>
                </article>
            @empty
                <div class="rounded-2xl bg-white p-8 text-center text-slate-500 sm:col-span-2 lg:col-span-3">Nenhum bingo público encontrado com esses filtros.</div>
            @endforelse
        </div>

        <div class="mt-6">{{ $games->links() }}</div>
    </div>
@endsection