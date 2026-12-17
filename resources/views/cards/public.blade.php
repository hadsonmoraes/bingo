<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#020617">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <link rel="manifest" href="{{ url('/manifest.webmanifest') }}">
    <link rel="icon" href="{{ url('/icons/icon.svg') }}" type="image/svg+xml">
    <title>Cartela {{ $card->code }} — {{ $game->name }}</title>
    @vite(['resources/css/app.css', 'resources/js/card-digital-v3.js'])
</head>
<body class="min-h-screen bg-slate-950 text-white">
    <a href="#main-content" class="skip-link cursor-pointer">Pular para o conteúdo principal</a>
    <div id="state-data" hidden>{{ json_encode($state) }}</div>

    @php
        $blocks = $card->effectiveBlocks();
        $useLetters = $game->card_format === '75';
        $statusLabels = [
            'setup' => 'Aguardando início',
            'in_progress' => 'Partida em andamento',
            'paused' => 'Partida pausada',
            'finished' => 'Partida encerrada',
        ];
        $theme = [
            'amber' => '#fbbf24',
            'emerald' => '#34d399',
            'sky' => '#38bdf8',
            'rose' => '#fb7185',
            'violet' => '#a78bfa',
            'slate' => '#94a3b8',
        ][$game->theme_color] ?? '#fbbf24';
    @endphp

    <main class="mx-auto max-w-lg px-4 pb-10 pt-5" data-card-code="{{ $card->code }}">
        {{-- Cabeçalho --}}
        <header class="flex items-start justify-between gap-3">
            <div class="min-w-0">
                @if ($game->organization_name)
                    <p class="truncate text-[11px] font-bold uppercase tracking-widest" style="color: {{ $theme }}">{{ $game->organization_name }}</p>
                @endif
                <h1 class="truncate text-lg font-black leading-tight">{{ $game->name }}</h1>
                <p class="mt-0.5 text-xs font-bold text-slate-400">Sua cartela: <span class="text-white">{{ $card->code }}</span></p>
            </div>
            <span id="status-badge"
                class="shrink-0 rounded-full px-2.5 py-1 text-[10px] font-black uppercase tracking-wider {{ ($state['status'] ?? 'setup') === 'in_progress' ? 'bg-emerald-600 text-white' : 'bg-slate-800 text-slate-300' }}" aria-live="polite" aria-atomic="true" aria-label="Status da partida">
                {{ $statusLabels[$state['status'] ?? 'setup'] ?? '' }}
            </span>
        </header>

        {{-- Última pedra e contadores --}}
        <div class="mt-4 grid grid-cols-[auto_1fr] items-center gap-4 rounded-2xl bg-slate-900 p-4 ring-1 ring-slate-800">
            <div class="text-center" aria-live="polite" aria-atomic="true" aria-label="Última pedra sorteada">
                <p class="text-[10px] font-bold uppercase tracking-widest text-slate-500">Última pedra</p>
                <p class="leading-none">
                    <span id="last-letter" class="text-2xl font-black" style="color: {{ $theme }}" aria-hidden="true"></span>
                    <span id="last-number" class="text-6xl font-black tracking-tight" aria-hidden="true">--</span>
                </p>
            </div>
            <div class="text-right text-sm leading-6" aria-live="polite" aria-atomic="true" aria-label="Contadores da partida">
                <p><span class="font-bold text-slate-400">Sorteadas:</span> <span id="drawn-count" class="font-black">0</span></p>
                <p><span class="font-bold text-slate-400">Restam:</span> <span id="remaining-count" class="font-black">{{ $state['remaining_count'] ?? 0 }}</span></p>
                <p class="mt-1 border-t border-slate-800 pt-1"><span class="font-bold text-slate-400">Prêmio em disputa:</span>
                    <span id="current-prize-name" class="font-black" style="color: {{ $theme }}">—</span></p>
            </div>
        </div>

        {{-- Blocos numéricos: um por prêmio --}}
        @foreach ($blocks as $index => $block)
            <section data-block="{{ $index }}" data-block-position="{{ $block->position }}" class="mt-4 overflow-hidden rounded-2xl bg-slate-900 ring-1 ring-slate-800" aria-labelledby="block-label-{{ $index }}">
                <div class="flex items-center justify-between gap-2 border-b border-slate-800 bg-slate-900 px-3 py-2">
                    <p id="block-label-{{ $index }}" class="min-w-0 truncate text-xs font-bold">
                        <strong>{{ $block->label() }}</strong>
                        <span class="text-slate-400">· {{ $block->displayPrizeName() }} · {{ $block->displayRuleLabel() }}</span>
                    </p>
                    <span data-missing
                        class="shrink-0 rounded-full bg-slate-800 px-2.5 py-0.5 text-[11px] font-black text-slate-300" aria-live="polite" aria-atomic="true" aria-label="Números faltando para completar"></span>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full table-fixed border-collapse" role="grid" aria-label="Grade de números do {{ $block->label() }}">
                    @if ($useLetters)
                        <tr>
                            @foreach ($game->letters() as $letter)
                                <th class="border border-slate-800 py-1 text-sm font-black" style="background: {{ $theme }}; color: #020617;">{{ $letter }}</th>
                            @endforeach
                        </tr>
                    @endif
                    @for ($r = 0; $r < count($block->grid); $r++)
                        <tr>
                            @for ($c = 0; $c < count($block->grid[0]); $c++)
                                @php $value = $block->grid[$r][$c] ?? null; @endphp
                                @if ($value === null)
                                    <td class="border border-slate-800 bg-slate-800/60 py-2.5 text-center text-base font-black text-slate-500" aria-label="Casa livre" role="gridcell">★</td>
                                @else
                                    <td data-number="{{ $value }}"
                                        class="cell border border-slate-800 bg-slate-950 py-2.5 text-center text-xl font-black text-slate-300 transition-colors cursor-pointer hover:bg-slate-800 active:scale-95 focus-visible:ring-2 focus-visible:ring-amber-500"
                                        role="gridcell" tabindex="0" aria-label="Número {{ $value }}, não marcado" aria-pressed="false">{{ $value }}</td>
                                @endif
                            @endfor
                        </tr>
                    @endfor
                </table>
                </div>
                <div class="border-t border-slate-800 px-3 py-2 text-center">
                    <button type="button" data-clear-marks="{{ $block->position }}"
                        class="text-[10px] font-bold uppercase tracking-wider text-slate-500 hover:text-slate-300 transition-colors cursor-pointer focus-visible:ring-2 focus-visible:ring-amber-500"
                        aria-label="Limpar todas as marcações do {{ $block->label() }}">
                        Limpar marcações
                    </button>
                </div>
            </section>
        @endforeach

        {{-- Ganhadores --}}
        <section class="mt-4 rounded-2xl bg-slate-900 p-3 ring-1 ring-slate-800" aria-labelledby="winners-heading">
            <p id="winners-heading" class="text-[10px] font-bold uppercase tracking-widest text-slate-500">Ganhadores validados</p>
            <ul id="winners-list" class="mt-1.5 space-y-1 text-sm" aria-live="polite" aria-label="Lista de ganhadores validados"></ul>
            <p id="winners-empty" class="mt-1.5 text-sm text-slate-500" aria-live="polite">Nenhum ganhador até agora.</p>
        </section>

        <p class="mt-4 text-center text-[11px] text-slate-600">
            Esta página atualiza sozinha — deixe aberta no celular para acompanhar o sorteio.
        </p>
    </div>

    {{-- Destaque quando um dos seus blocos completa o prêmio --}}
    <div id="bingo-overlay" class="hidden fixed inset-0 z-50 flex flex-col items-center justify-center bg-emerald-950/95 text-center" role="alert" aria-live="assertive" aria-modal="true" aria-label="Bingo! Um bloco completou o prêmio">
        <p class="text-5xl" aria-hidden="true">🎉</p>
        <p class="mt-2 text-3xl font-black uppercase tracking-widest text-amber-300">Bingo!</p>
        <p class="mt-2 px-6 text-lg font-bold">Um bloco da sua cartela completou o prêmio. Chame o operador para validar!</p>
    </div>
</body>
</html>
