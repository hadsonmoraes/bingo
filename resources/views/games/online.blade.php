@extends('layouts.app')
@section('title', 'Bingo Online — ' . $game->name)

@section('content')
    <div id="state-data" hidden>{{ json_encode($state) }}</div>
    <header class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <div class="flex flex-wrap items-center gap-2">
                <h1 class="text-xl font-black sm:text-2xl">{{ $game->name }}</h1>
                <span class="rounded-full bg-violet-100 px-3 py-1 text-xs font-bold text-violet-800">Bingo Online</span>
            </div>
            <p class="mt-1 text-sm text-slate-500">Sorteio automático, seguro e registrado pelo servidor</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <span id="status-badge" class="rounded-full bg-slate-200 px-3 py-1.5 text-xs font-bold text-slate-700" aria-live="polite" aria-atomic="true" aria-label="Status do sorteio">Preparação</span>
            <button id="sound-toggle" type="button" aria-label="Ativar ou desativar sons da tela"
                class="rounded-xl bg-slate-200 px-3 py-2 text-xs font-bold text-slate-700 hover:bg-slate-300 focus-visible:ring-2 focus-visible:ring-amber-500" aria-pressed="false">🔊</button>
            <x-primary-button variant="secondary" href="{{ $game->screenUrl() }}" target="_blank" rel="noopener">Tela pública ↗</x-primary-button>
            <x-primary-button variant="secondary" href="{{ route('games.show', $game) }}">Voltar</x-primary-button>
        </div>
    </header>
    {{-- Mensagem de inscrições encerradas --}}
    @if (! $game->isRegistrationOpen())
        <div class="mt-3 rounded-xl border border-red-200 bg-red-50 p-6 shadow">
            <h2 class="font-bold text-red-900">Inscrições encerradas</h2>
            <p class="mt-1 text-sm text-red-700">
                O último prêmio deste bingo já começou. Não é mais possível gerar novas cartelas ou participar desta edição.
            </p>
        </div>
    @endif

    <div id="alert-box" class="mt-3 hidden" role="alert" aria-live="assertive"></div>
    <div id="paused-banner" class="mt-3 hidden rounded-xl bg-amber-100 px-4 py-3 text-center font-bold text-amber-900" aria-live="assertive" aria-atomic="true">Sorteio pausado. Continue a partida para sortear a próxima pedra.</div>

    <div class="mt-4 grid items-start gap-4 xl:grid-cols-[minmax(0,2fr)_minmax(300px,1fr)]">
        <div class="space-y-4">
            <section class="overflow-hidden rounded-3xl bg-slate-950 text-white shadow-xl">
                <div class="grid gap-4 p-4 sm:p-5 lg:grid-cols-[minmax(180px,1fr)_minmax(240px,1.2fr)] lg:items-center">
                    <div class="text-center">
                        <p class="text-xs font-bold uppercase tracking-widest text-slate-400">Última pedra sorteada</p>
                        <div class="mx-auto mt-2 flex aspect-square max-w-44 items-center justify-center rounded-full border-4 border-amber-400 bg-white text-slate-950 shadow-xl" aria-live="polite" aria-atomic="true" aria-label="Última pedra sorteada">
                            <div><span id="last-letter" class="block text-2xl font-black text-amber-600 sm:text-3xl" aria-hidden="true">—</span><span id="last-number" class="block text-6xl font-black leading-none sm:text-7xl" aria-hidden="true">--</span></div>
                        </div>
                        <p id="last-time" class="mt-2 min-h-5 text-xs text-slate-400" aria-live="polite" aria-atomic="true"></p>
                    </div>
                    <div>
                        <p class="text-xs font-bold uppercase tracking-widest text-amber-300">Prêmio em disputa</p>
                        <h2 id="current-prize-name" class="mt-2 text-2xl font-black sm:text-3xl" aria-live="polite">—</h2>
                        <p id="current-prize-meta" class="mt-1 text-sm text-slate-300" aria-live="polite"></p>
                        <p id="current-prize-description" class="mt-2 text-sm text-slate-400"></p>
                        <p id="current-prize-value" class="mt-2 text-lg font-bold text-emerald-300" aria-live="polite"></p>
                        <div id="current-block-in-dispute" class="mt-3 hidden">
                            <p class="text-xs font-bold uppercase tracking-widest text-slate-400">Bloco em disputa</p>
                            <p id="block-in-dispute-label" class="mt-1 text-lg font-black text-amber-300" aria-live="polite"></p>
                            <p id="block-in-dispute-meta" class="mt-0.5 text-xs text-slate-400" aria-live="polite"></p>
                        </div>
                        <div class="mt-4 grid grid-cols-3 gap-2 text-center">
                            <div class="rounded-xl bg-white/10 p-2" aria-live="polite" aria-atomic="true" aria-label="Pedras sorteadas"><p class="text-[10px] uppercase text-slate-400">Sorteadas</p><p id="drawn-count" class="mt-1 text-xl font-black">0</p></div>
                            <div class="rounded-xl bg-white/10 p-2" aria-live="polite" aria-atomic="true" aria-label="Pedras restantes"><p class="text-[10px] uppercase text-slate-400">Restantes</p><p id="remaining-count" class="mt-1 text-xl font-black">0</p></div>
                            <div class="rounded-xl bg-white/10 p-2" aria-label="Total de pedras"><p class="text-[10px] uppercase text-slate-400">Total</p><p class="mt-1 text-xl font-black">{{ $state['total_numbers'] }}</p></div>
                        </div>
                    </div>
                </div>
                <div class="border-t border-white/10 p-3 sm:p-4">
                    <button id="next-btn" type="button" class="w-full rounded-2xl bg-amber-400 px-5 py-3 text-lg font-black text-slate-950 hover:bg-amber-300 disabled:cursor-not-allowed disabled:opacity-40 focus-visible:ring-2 focus-visible:ring-amber-500 cursor-pointer">Sortear próxima pedra</button>
                    <div class="mt-3 grid grid-cols-2 gap-2 sm:grid-cols-4">
                        <button id="start-btn" type="button" class="rounded-xl bg-emerald-500 px-3 py-2.5 text-sm font-bold text-white focus-visible:ring-2 focus-visible:ring-amber-500 cursor-pointer">Iniciar sorteio</button>
                        <button id="pause-btn" type="button" class="rounded-xl bg-amber-500 px-3 py-2.5 text-sm font-bold text-slate-950 focus-visible:ring-2 focus-visible:ring-amber-500 cursor-pointer">Pausar</button>
                        <button id="resume-btn" type="button" class="rounded-xl bg-emerald-500 px-3 py-2.5 text-sm font-bold text-white focus-visible:ring-2 focus-visible:ring-amber-500 cursor-pointer">Continuar</button>
                        <button id="finish-btn" type="button" class="rounded-xl bg-red-600 px-3 py-2.5 text-sm font-bold text-white focus-visible:ring-2 focus-visible:ring-amber-500 cursor-pointer">Finalizar rodada</button>
                    </div>
                </div>
            </section>
            <section class="rounded-2xl bg-white p-4 shadow-sm">
                <div class="flex items-center justify-between gap-2"><h2 class="font-bold">Histórico de pedras</h2><span class="text-xs text-slate-500">Mais recentes primeiro</span></div>
                <div id="history" class="mt-3 flex max-h-40 flex-wrap gap-2 overflow-y-auto" aria-live="polite" aria-label="Histórico de pedras sorteadas"></div>
            </section>
            {{-- Painel de números estilo B-I-N-G-O (visual, não clicável) --}}
            <section class="rounded-2xl bg-white p-4 shadow-sm">
                <h2 class="font-bold">Painel de números</h2>
                <p class="mt-0.5 text-xs text-slate-500">Pedras sorteadas em amarelo. Clique não registra pedra (sorteio automático).</p>
                <div id="board" class="mt-3" role="grid" aria-label="Painel de números visual"></div>
            </section>
        </div>
        <aside class="space-y-4">
            <section class="rounded-2xl bg-white p-4 shadow-sm">
                <div class="flex items-center justify-between gap-2">
                    <h2 class="font-bold">Cartelas na boa</h2>
                    <label for="threshold-select" class="flex items-center gap-1 text-xs font-semibold text-slate-500">
                        Faltam até
                        <select id="threshold-select" aria-label="Limite de números faltando para considerar na boa"
                            class="rounded-lg border-slate-300 py-0.5 text-xs font-semibold focus-visible:ring-2 focus-visible:ring-amber-500">
                            <option value="0">0</option>
                            <option value="1">1</option>
                            <option value="2">2</option>
                            <option value="3">3</option>
                        </select>
                        números
                    </label>
                </div>
                <p class="mt-0.5 text-[11px] text-slate-400">
                    Considera o prêmio em disputa e a melhor forma de completar a condição de vitória.
                </p>
                <div class="mt-2 grid grid-cols-2 gap-2">
                    <div class="rounded-xl bg-slate-100 p-2 text-center" aria-live="polite" aria-atomic="true" aria-label="Cartelas em jogo">
                        <p class="text-[10px] font-bold uppercase text-slate-500">Cartelas em jogo</p>
                        <p id="cs-in-play" class="text-xl font-black text-slate-900">0</p>
                    </div>
                    <div class="rounded-xl bg-slate-100 p-2 text-center" aria-live="polite" aria-atomic="true" aria-label="Blocos em jogo">
                        <p class="text-[10px] font-bold uppercase text-slate-500">Blocos em jogo</p>
                        <p id="cs-blocks-in-play" class="text-xl font-black text-slate-900">0</p>
                    </div>
                    <div class="rounded-xl bg-amber-100 p-2 text-center ring-2 ring-amber-300" aria-live="polite" aria-atomic="true" aria-label="Cartelas na boa">
                        <p class="text-[10px] font-bold uppercase text-amber-700">Cartelas na boa</p>
                        <p id="cs-na-boa" class="text-xl font-black text-amber-700">0</p>
                    </div>
                    <div class="rounded-xl bg-amber-100 p-2 text-center ring-2 ring-amber-300" aria-live="polite" aria-atomic="true" aria-label="Blocos na boa">
                        <p class="text-[10px] font-bold uppercase text-amber-700">Blocos na boa</p>
                        <p id="cs-na-boa-blocks" class="text-xl font-black text-amber-700">0</p>
                    </div>
                    <div class="rounded-xl bg-slate-100 p-2 text-center" aria-live="polite" aria-atomic="true" aria-label="Cartelas distantes">
                        <p class="text-[10px] font-bold uppercase text-slate-500">Distantes</p>
                        <p id="cs-far" class="text-xl font-black text-slate-900">0</p>
                    </div>
                    <div class="rounded-xl bg-emerald-100 p-2 text-center" aria-live="polite" aria-atomic="true" aria-label="Cartelas vencedoras">
                        <p class="text-[10px] font-bold uppercase text-emerald-700">Cartelas vencedoras</p>
                        <p id="cs-winners" class="text-xl font-black text-emerald-700">0</p>
                    </div>
                    <div class="rounded-xl bg-emerald-100 p-2 text-center" aria-live="polite" aria-atomic="true" aria-label="Blocos vencedores">
                        <p class="text-[10px] font-bold uppercase text-emerald-700">Blocos vencedores</p>
                        <p id="cs-winning-blocks" class="text-xl font-black text-emerald-700">0</p>
                    </div>
                    <div class="rounded-xl bg-red-50 p-2 text-center" aria-live="polite" aria-atomic="true" aria-label="Cartelas canceladas">
                        <p class="text-[10px] font-bold uppercase text-red-600">Canceladas</p>
                        <p id="cs-cancelled" class="text-xl font-black text-red-600">0</p>
                    </div>
                </div>
                <div class="mt-2 max-h-40 space-y-1.5 overflow-y-auto" aria-live="polite" aria-label="Lista de cartelas na boa">
                    <div id="na-boa-list"></div>
                </div>
            </section>
            <section class="rounded-2xl bg-white p-4 shadow-sm">
                <h2 class="font-bold">Ganhadores e resultados</h2>
                <p class="mt-1 text-xs text-slate-500">Cada prêmio mantém seu próprio resultado, cartela e bloco.</p>
                <ul id="winners-list" class="mt-3 space-y-2" aria-live="polite" aria-label="Lista de ganhadores validados"></ul>
            </section>
            <section class="rounded-2xl bg-white p-4 shadow-sm">
                <h2 class="font-bold">Ordem dos prêmios</h2>
                <ul id="prizes-list" class="mt-3 space-y-2" aria-live="polite" aria-label="Ordem dos prêmios em disputa"></ul>
            </section>
        </aside>
    </div>
    <div id="winner-overlay" class="pointer-events-none fixed inset-0 z-50 hidden items-center justify-center bg-emerald-950/90 p-5" role="alert" aria-live="assertive" aria-modal="true">
        <div class="w-full max-w-xl rounded-3xl bg-white p-8 text-center shadow-2xl">
            <p class="text-3xl font-black text-emerald-600">TEMOS UM GANHADOR!</p>
            <div id="winner-overlay-details" class="mt-4 space-y-2 text-lg text-slate-800"></div>
        </div>
    </div>

    {{-- Modal de confirmação: finalizar rodada online --}}
    <div id="finish-modal" class="fixed inset-0 z-50 hidden flex items-center justify-center bg-slate-900/70 p-4" role="dialog" aria-modal="true" aria-labelledby="finish-title" aria-describedby="finish-desc">
        <div class="w-full max-w-md rounded-2xl bg-white p-6 shadow-2xl">
            <h3 id="finish-title" class="text-lg font-bold">Finalizar a rodada</h3>
            <p id="finish-desc" class="mt-2 text-sm text-slate-600">
                Tem certeza? Não será possível sortear novas pedras nem validar ganhadores.
                O motivo do encerramento ficará registrado no histórico.
            </p>
            <label for="finish-reason" class="mt-4 block text-sm font-semibold text-slate-700">Motivo do encerramento</label>
            <input id="finish-reason" type="text" placeholder="Ex.: todas as pedras sorteadas, fim do evento"
                class="mt-1 w-full rounded-xl border-slate-300 focus:border-amber-500 focus:ring-amber-500 focus-visible:ring-2 focus-visible:ring-amber-500" aria-required="true" minlength="3">
            <div class="mt-5 flex justify-end gap-3">
                <button id="finish-cancel" type="button"
                    class="rounded-xl px-4 py-2 font-semibold text-slate-600 hover:text-slate-900 focus-visible:ring-2 focus-visible:ring-amber-500">Cancelar</button>
                <button id="finish-confirm" type="button"
                    class="rounded-xl bg-red-600 px-5 py-2 font-bold text-white hover:bg-red-500 focus-visible:ring-2 focus-visible:ring-amber-500">Finalizar
                    rodada</button>
            </div>
        </div>
    </div>
@endsection

@push('styles')
    <style>
        /* Global focus-visible styles for accessibility */
        *:focus-visible {
            outline: none;
            box-shadow: 0 0 0 2px #ffffff, 0 0 0 4px #3b82f6;
            outline-offset: 2px;
        }

        /* Skip link for keyboard navigation */
        .skip-link {
            position: absolute;
            top: -100%;
            left: 50%;
            transform: translateX(-50%);
            background: #0f172a;
            color: white;
            padding: 0.5rem 1rem;
            border-radius: 0.5rem;
            z-index: 100;
            transition: top 0.2s;
        }
        .skip-link:focus {
            top: 0.5rem;
        }

        /* Modal focus trap styles */
        .modal-open body {
            overflow: hidden;
        }
    </style>
@endpush

@push('scripts')
    @vite('resources/js/online.js')
@endpush
