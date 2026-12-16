@extends('layouts.app')
@section('title', 'Sorteio — ' . $game->name)

@section('content')
    <div id="state-data" hidden>{{ json_encode($state) }}</div>
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <div class="flex flex-wrap items-center justify-between gap-2">
        <div>
            <h1 class="text-lg font-bold leading-tight">{{ $game->name }}</h1>
            <p class="text-xs text-slate-500">Registro manual das pedras do globo físico</p>
        </div>
        <div class="flex flex-wrap items-center gap-1.5">
            <button id="sound-toggle" type="button" aria-label="Ativar ou desativar sons da tela"
                class="rounded-lg bg-slate-200 px-2.5 py-1 text-xs font-semibold text-slate-700 hover:bg-slate-300 focus-visible:ring-2 focus-visible:ring-amber-500 cursor-pointer" aria-pressed="false">🔊</button>
            <a href="{{ route('games.show', $game) }}"
                class="rounded-lg bg-slate-200 px-2.5 py-1 text-xs font-semibold text-slate-700 hover:bg-slate-300 focus-visible:ring-2 focus-visible:ring-amber-500 cursor-pointer">Voltar</a>
            <a href="{{ $game->screenUrl() }}" target="_blank" rel="noopener"
                class="rounded-lg bg-slate-900 px-2.5 py-1 text-xs font-semibold text-white hover:bg-slate-700 focus-visible:ring-2 focus-visible:ring-amber-500 cursor-pointer">Tela pública
                ↗</a>
            <button id="start-btn"
                class="hidden rounded-lg bg-emerald-600 px-2.5 py-1 text-xs font-bold text-white hover:bg-emerald-500 focus-visible:ring-2 focus-visible:ring-amber-500 cursor-pointer">Iniciar
                partida</button>
            <button id="pause-btn"
                class="hidden rounded-lg bg-amber-500 px-2.5 py-1 text-xs font-bold text-slate-900 hover:bg-amber-400 focus-visible:ring-2 focus-visible:ring-amber-500 cursor-pointer">Pausar</button>
            <button id="resume-btn"
                class="hidden rounded-lg bg-emerald-600 px-2.5 py-1 text-xs font-bold text-white hover:bg-emerald-500 focus-visible:ring-2 focus-visible:ring-amber-500 cursor-pointer">Retomar</button>
            <button id="finish-btn"
                class="hidden rounded-lg bg-red-600 px-2.5 py-1 text-xs font-bold text-white hover:bg-red-500 focus-visible:ring-2 focus-visible:ring-amber-500 cursor-pointer">Encerrar</button>
        </div>
    </div>

    <div id="alert-box" class="mt-2 hidden" role="alert" aria-live="assertive"></div>

    <div class="mt-2 grid items-start gap-3 lg:grid-cols-3">
        {{-- Coluna principal: registro da pedra, histórico e ganhador --}}
        <div class="space-y-3 lg:col-span-2">
            <div class="relative rounded-2xl bg-white p-3 shadow-sm">
                <div id="paused-overlay" class="absolute inset-0 z-10 hidden rounded-2xl bg-slate-900/80 backdrop-blur-sm" aria-hidden="true">
                    <div class="flex h-full flex-col items-center justify-center gap-2 text-white">
                        <p class="text-3xl font-black tracking-wide">⏸ PARTIDA PAUSADA</p>
                        <p class="text-sm text-slate-300">Retome a partida para registrar novas pedras.</p>
                    </div>
                </div>

                <div class="flex flex-wrap items-center justify-between gap-2">
                    <p class="text-[10px] font-bold uppercase tracking-widest text-slate-500">Última pedra registrada</p>
                    <div class="flex flex-wrap items-center gap-2">
                        <span id="prize-badge"
                            class="hidden items-center gap-1.5 rounded-full bg-amber-100 px-3 py-1 text-xs font-bold text-amber-800 ring-2 ring-amber-300" aria-live="polite" aria-atomic="true">
                            🏆 <span id="prize-badge-name">—</span>
                            <span id="prize-badge-meta" class="font-semibold text-amber-700"></span>
                        </span>
                        <button id="advance-btn" type="button"
                            class="hidden rounded-lg bg-slate-900 px-2.5 py-1 text-xs font-bold text-white hover:bg-slate-700 focus-visible:ring-2 focus-visible:ring-amber-500 cursor-pointer">
                            Avançar prêmio →
                        </button>
                    </div>
                </div>
                <div class="grid grid-cols-2 gap-2 sm:grid-cols-4">
                    <div id="last-display"
                        class="col-span-2 mt-2 flex items-center justify-center gap-2 rounded-xl bg-slate-900 px-3 py-2 sm:col-span-1" aria-live="polite" aria-atomic="true" aria-label="Última pedra sorteada">
                        <span id="last-letter" class="text-2xl font-black text-amber-400" aria-hidden="true">—</span>
                        <span id="last-number" class="text-3xl font-black leading-none text-white" aria-hidden="true">--</span>
                    </div>

                    <div class="rounded-xl bg-white gap-2 p-2 text-center shadow-sm mt-2 border border-slate-200" aria-live="polite" aria-atomic="true" aria-label="Pedras sorteadas">
                        <p class="text-[10px] font-semibold uppercase text-slate-500">Sorteadas</p>
                        <p id="drawn-count" class="text-xl font-black text-slate-900">0</p>
                    </div>
                    <div class="rounded-xl bg-white p-2 text-center shadow-sm mt-2 border border-slate-200" aria-live="polite" aria-atomic="true" aria-label="Pedras restantes">
                        <p class="text-[10px] font-semibold uppercase text-slate-500">Restantes</p>
                        <p id="remaining-count" class="text-xl font-black text-slate-900">0</p>
                    </div>
                    <div class="col-span-2 rounded-xl bg-white p-2 text-center shadow-sm mt-2 border border-slate-200 sm:col-span-1">
                        <p class="text-[10px] font-semibold uppercase text-slate-500">Possíveis</p>
                        <p class="text-xl font-black text-slate-900">{{ $state['total_numbers'] }}</p>
                    </div>
                </div>
                <label for="keypad" class="mt-3 block text-xs font-semibold text-slate-700">
                    Painel de números — clique na pedra sorteada
                </label>
                <div id="keypad" class="mt-2 w-full" role="grid" aria-label="Painel de números do bingo"></div>

                <div class="mt-2">
                    <button id="undo-btn" type="button"
                        class="w-full rounded-xl border-2 border-red-200 bg-red-50 py-1.5 text-xs font-bold text-red-700 transition hover:bg-red-100 focus-visible:ring-2 focus-visible:ring-amber-500 cursor-pointer">
                        ↩ Desfazer último registro
                    </button>
                </div>
            </div>

            <div class="rounded-xl bg-slate-900 p-3 shadow-sm">
                <p class="mb-1 text-[10px] font-bold uppercase tracking-widest text-slate-400">Histórico da rodada</p>
                <div id="history" class="flex max-h-24 flex-wrap gap-1.5 overflow-y-auto" aria-live="polite" aria-label="Histórico de pedras sorteadas"></div>
            </div>


            {{-- Validação de ganhador --}}
            <div id="winner-panel" class="rounded-2xl bg-white p-3 shadow-sm">
                <h2 class="text-sm font-bold">Verificar ganhador</h2>
                <p class="mt-0.5 text-xs text-slate-500">Prêmio em disputa: <strong id="current-prize-name">—</strong></p>
                <p class="mt-0.5 text-[11px] text-slate-400">
                    Informe o código da cartela (ou escaneie o QR Code impresso com 📷) e selecione o prêmio: o sistema valida
                    automaticamente o <strong>bloco numérico</strong> correspondente a esse prêmio.
                    Empates são permitidos: é possível validar mais de uma cartela para o mesmo prêmio.
                </p>

                <div class="mt-2 grid gap-2 sm:grid-cols-2">
                    <div class="flex gap-1.5">
                        <label for="card-code" class="sr-only">Código da cartela</label>
                        <input id="card-code" type="text" placeholder="Código da cartela (ex.: C-0001)"
                            class="w-full min-w-0 flex-1 rounded-xl border-slate-300 py-1.5 text-sm font-mono uppercase focus:border-amber-500 focus:ring-amber-500 focus-visible:ring-2 focus-visible:ring-amber-500" aria-describedby="card-code-desc">
                        <span id="card-code-desc" class="sr-only">Digite o código da cartela ou escaneie o QR Code</span>
                        <button id="scan-btn" type="button" aria-label="Escanear o QR Code da cartela com a câmera"
                            class="shrink-0 rounded-xl bg-slate-800 px-3 py-1.5 text-sm font-bold text-white hover:bg-slate-700 focus-visible:ring-2 focus-visible:ring-amber-500 cursor-pointer" aria-pressed="false">📷</button>
                    </div>
                    <label for="prize-select" class="sr-only">Selecionar prêmio</label>
                    <select id="prize-select" aria-label="Selecionar prêmio para validação"
                        class="w-full rounded-xl border-slate-300 py-1.5 text-sm focus:border-amber-500 focus:ring-amber-500 focus-visible:ring-2 focus-visible:ring-amber-500">
                        <option value="">Selecione o prêmio…</option>
                    </select>
                    <label for="winner-name" class="sr-only">Nome do ganhador</label>
                    <input id="winner-name" type="text"
                        placeholder="Nome do ganhador (opcional — usa o comprador se vazio)"
                        class="w-full rounded-xl border-slate-300 py-1.5 text-sm focus:border-amber-500 focus:ring-amber-500 focus-visible:ring-2 focus-visible:ring-amber-500" aria-describedby="winner-name-desc">
                    <span id="winner-name-desc" class="sr-only">Opcional: nome do ganhador. Se vazio, usa o comprador da cartela.</span>
                    <button id="validate-btn" type="button"
                        class="w-full rounded-xl bg-emerald-600 py-1.5 text-sm font-bold text-white hover:bg-emerald-500 focus-visible:ring-2 focus-visible:ring-amber-500 cursor-pointer">
                        Validar ganhador
                    </button>
                </div>

                <ul id="winners-list" class="mt-2 space-y-1.5" aria-live="polite" aria-label="Lista de ganhadores validados"></ul>
            </div>
        </div>


        {{-- Coluna lateral: contadores e cartelas na boa --}}
        <div class="space-y-3">
            <div class="rounded-xl bg-white p-3 shadow-sm">
                <div class="flex items-center justify-between gap-2">
                    <h2 class="text-sm font-bold">Cartelas na boa</h2>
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
            </div>

            <div class="rounded-2xl bg-slate-900 p-5 shadow hidden">
                <p class="mb-3 text-xs font-bold uppercase tracking-widest text-slate-400">Painel de números</p>
                <div id="board" role="grid" aria-label="Painel de números visual"></div>
            </div>
        </div>
    </div>

    {{-- Anúncio de ganhador validado --}}
    <div id="winner-overlay"
        class="pointer-events-none fixed inset-0 z-[60] hidden items-center justify-center bg-emerald-900/90 p-4" role="alert" aria-live="assertive" aria-modal="true">
        <div class="max-w-xl rounded-3xl bg-white p-10 text-center shadow-2xl">
            <p class="text-4xl font-black tracking-tight text-emerald-600">TEMOS UM GANHADOR!</p>
            <div id="winner-overlay-details" class="mt-4 space-y-1 text-lg text-slate-800"></div>
        </div>
    </div>

    {{-- Modal de confirmação: desfazer validação de ganhador --}}
    <div id="winner-undo-modal" class="fixed inset-0 z-50 hidden flex items-center justify-center bg-slate-900/70 p-4" role="dialog" aria-modal="true" aria-labelledby="winner-undo-title" aria-describedby="winner-undo-desc">
        <div class="w-full max-w-md rounded-2xl bg-white p-6 shadow-2xl">
            <h3 id="winner-undo-title" class="text-lg font-bold">Desfazer validação de ganhador</h3>
            <p id="winner-undo-desc" class="mt-2 text-sm text-slate-600">
                O prêmio voltará à disputa e a cartela/bloco retornarão ao jogo.
                Use quando a cartela não foi vendida ou a validação foi feita por engano.
                A correção ficará registrada no histórico da partida.
            </p>
            <label for="winner-undo-reason" class="mt-4 block text-sm font-semibold text-slate-700">Motivo da
                correção</label>
            <input id="winner-undo-reason" type="text" placeholder="Ex.: cartela não foi vendida"
                class="mt-1 w-full rounded-xl border-slate-300 focus:border-amber-500 focus:ring-amber-500 focus-visible:ring-2 focus-visible:ring-amber-500" aria-required="true">
            <div class="mt-5 flex justify-end gap-3">
                <button id="winner-undo-cancel" type="button"
                    class="rounded-xl px-4 py-2 font-semibold text-slate-600 hover:text-slate-900 focus-visible:ring-2 focus-visible:ring-amber-500 cursor-pointer">Cancelar</button>
                <button id="winner-undo-confirm" type="button"
                    class="rounded-xl bg-red-600 px-5 py-2 font-bold text-white hover:bg-red-500 focus-visible:ring-2 focus-visible:ring-amber-500 cursor-pointer">Desfazer
                    validação</button>
            </div>
        </div>
    </div>

    {{-- Modal: escanear QR da cartela com a câmera --}}
    <div id="scan-modal" class="fixed inset-0 z-50 hidden flex items-center justify-center bg-slate-900/70 p-4" role="dialog" aria-modal="true" aria-labelledby="scan-title" aria-describedby="scan-desc">
        <div class="w-full max-w-sm rounded-2xl bg-white p-4 shadow-2xl">
            <h3 id="scan-title" class="text-sm font-bold">Escanear QR da cartela</h3>
            <p id="scan-desc" class="mt-1 text-xs text-slate-500">Aponte a câmera para o QR Code da cartela…</p>
            <p id="scan-status" class="mt-1 text-xs text-slate-500" aria-live="polite">Aponte a câmera para o QR Code da cartela…</p>
            <video id="scan-video" class="mt-2 aspect-video w-full rounded-xl bg-slate-900 object-cover" autoplay playsinline
                muted aria-hidden="true"></video>
            <div class="mt-3 flex justify-end">
                <button id="scan-cancel" type="button"
                    class="rounded-xl bg-slate-200 px-4 py-2 font-semibold text-slate-700 hover:bg-slate-300 focus-visible:ring-2 focus-visible:ring-amber-500 cursor-pointer">Fechar</button>
            </div>
        </div>
    </div>

    {{-- Modal de confirmação: avançar prêmio em disputa --}}
    <div id="advance-modal" class="fixed inset-0 z-50 hidden flex items-center justify-center bg-slate-900/70 p-4" role="dialog" aria-modal="true" aria-labelledby="advance-title" aria-describedby="advance-desc">
        <div class="w-full max-w-md rounded-2xl bg-white p-6 shadow-2xl">
            <h3 id="advance-title" class="text-lg font-bold">Avançar prêmio em disputa</h3>
            <p id="advance-desc" class="mt-2 text-sm text-slate-600">
                O prêmio em disputa passará de
                <strong id="advance-from" class="text-slate-900"></strong> para
                <strong id="advance-to" class="text-slate-900"></strong>.
                O prêmio anterior <strong>não é cancelado</strong>: continua disponível para validação
                manual no formulário abaixo.
            </p>
            <div class="mt-5 flex justify-end gap-3">
                <button id="advance-cancel" type="button"
                    class="rounded-xl px-4 py-2 font-semibold text-slate-600 hover:text-slate-900 focus-visible:ring-2 focus-visible:ring-amber-500 cursor-pointer">Cancelar</button>
                <button id="advance-confirm" type="button"
                    class="rounded-xl bg-slate-900 px-5 py-2 font-bold text-white hover:bg-slate-700 focus-visible:ring-2 focus-visible:ring-amber-500 cursor-pointer">Avançar</button>
            </div>
        </div>
    </div>

    {{-- Modal de confirmação da correção --}}
    <div id="undo-modal" class="fixed inset-0 z-50 hidden flex items-center justify-center bg-slate-900/70 p-4" role="dialog" aria-modal="true" aria-labelledby="undo-title" aria-describedby="undo-desc">
        <div class="w-full max-w-md rounded-2xl bg-white p-6 shadow-2xl">
            <h3 id="undo-title" class="text-lg font-bold">Confirmar correção</h3>
            <p id="undo-desc" class="mt-2 text-sm text-slate-600">
                Você está desfazendo o registro da pedra
                <strong id="undo-target" class="text-slate-900"></strong>.
                A correção ficará registrada no histórico da partida.
            </p>
            <label for="undo-reason" class="mt-4 block text-sm font-semibold text-slate-700">Motivo da correção</label>
            <input id="undo-reason" type="text" placeholder="Ex.: pedra identificada incorretamente"
                class="mt-1 w-full rounded-xl border-slate-300 focus:border-amber-500 focus:ring-amber-500 focus-visible:ring-2 focus-visible:ring-amber-500" aria-required="true">
            <div class="mt-5 flex justify-end gap-3">
                <button id="undo-cancel" type="button"
                    class="rounded-xl px-4 py-2 font-semibold text-slate-600 hover:text-slate-900 focus-visible:ring-2 focus-visible:ring-amber-500 cursor-pointer">Cancelar</button>
                <button id="undo-confirm" type="button"
                    class="rounded-xl bg-red-600 px-5 py-2 font-bold text-white hover:bg-red-500 focus-visible:ring-2 focus-visible:ring-amber-500 cursor-pointer">Desfazer
                    registro</button>
            </div>
        </div>
    </div>

    {{-- Modal de confirmação: encerrar partida (UX-03) --}}
    <div id="finish-modal" class="fixed inset-0 z-50 hidden flex items-center justify-center bg-slate-900/70 p-4" role="dialog" aria-modal="true" aria-labelledby="finish-title" aria-describedby="finish-desc">
        <div class="w-full max-w-md rounded-2xl bg-white p-6 shadow-2xl">
            <h3 id="finish-title" class="text-lg font-bold">Encerrar a partida</h3>
            <p id="finish-desc" class="mt-2 text-sm text-slate-600">
                Tem certeza? Não será possível registrar novas pedras nem validar ganhadores.
                O motivo da encerramento ficará registrado no histórico.
            </p>
            <label for="finish-reason" class="mt-4 block text-sm font-semibold text-slate-700">Motivo do encerramento</label>
            <input id="finish-reason" type="text" placeholder="Ex.: todas as pedras sorteadas, fim do evento"
                class="mt-1 w-full rounded-xl border-slate-300 focus:border-amber-500 focus:ring-amber-500 focus-visible:ring-2 focus-visible:ring-amber-500" aria-required="true" minlength="3">
            <div class="mt-5 flex justify-end gap-3">
                <button id="finish-cancel" type="button"
                    class="rounded-xl px-4 py-2 font-semibold text-slate-600 hover:text-slate-900 focus-visible:ring-2 focus-visible:ring-amber-500 cursor-pointer">Cancelar</button>
                <button id="finish-confirm" type="button"
                    class="rounded-xl bg-red-600 px-5 py-2 font-bold text-white hover:bg-red-500 focus-visible:ring-2 focus-visible:ring-amber-500 cursor-pointer">Encerrar
                    partida</button>
            </div>
        </div>
    </div>
@endsection

@push('styles')
    <style>
        main {
            padding-top: 0.5rem;
            padding-bottom: 0.75rem;
        }

        /* Global focus-visible styles for accessibility */
        *:focus-visible {
            outline: none;
            ring: 2px;
            ring-offset: 2px;
        }

        /* UX-02: Shake animation para número já sorteado */
        @keyframes shake {
            0%, 100% { transform: translateX(0); }
            10%, 30%, 50%, 70%, 90% { transform: translateX(-4px); }
            20%, 40%, 60%, 80% { transform: translateX(4px); }
        }
        .animate-shake {
            animation: shake 0.5s ease-in-out;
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
    @vite('resources/js/draw.js')
@endpush
