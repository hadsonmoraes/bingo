@extends('layouts.app')
@section('title', 'Modelos de arte — '.$game->name)

@section('content')
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold">Modelos de arte personalizada</h1>
            <p class="text-sm text-slate-500">{{ $game->name }}</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <x-primary-button href="{{ route('games.cards.art-model', $game) }}">⬇ Baixar modelo-base para editar</x-primary-button>
            <x-primary-button variant="secondary" href="{{ route('games.cards.index', $game) }}">Voltar às cartelas</x-primary-button>
        </div>
    </div>

    <div class="mt-4 rounded-xl border border-sky-200 bg-sky-50 px-4 py-3 text-sm text-sky-900">
        <strong>Fluxo:</strong> baixe o modelo-base (SVG vetorial A4), personalize no programa gráfico
        (Inkscape, Illustrator, CorelDRAW, Canva…), importe o arquivo abaixo e mapeie as áreas onde o
        sistema insere os dados dinâmicos. <strong>A arte nunca altera os números, o identificador da
        cartela ou a relação entre blocos e prêmios.</strong>
        Formatos aceitos: SVG, PNG e PDF (para gerar o PDF final a partir da arte, use PNG — SVG/PDF
        servem como base de edição e pré-visualização).
    </div>

    <div class="mt-6 grid gap-6 lg:grid-cols-[420px_1fr]">
        <form method="POST" action="{{ route('games.templates.store', $game) }}"
              enctype="multipart/form-data" class="h-fit rounded-2xl bg-white p-6 shadow">
            @csrf
            <h2 class="font-bold">Importar arte personalizada</h2>
            <label for="name" class="mt-4 block text-sm font-semibold text-slate-700">Nome do modelo</label>
            <input id="name" type="text" name="name" required value="{{ old('name') }}"
                   class="mt-1 w-full rounded-xl border-slate-300 focus:border-amber-500 focus:ring-amber-500"
                   placeholder="Ex.: Arte festa junina 2026">
            @error('name')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror

            <label for="art" class="mt-4 block text-sm font-semibold text-slate-700">Arquivo da arte (SVG, PNG ou PDF · máx. 4 MB)</label>
            <input id="art" type="file" name="art" required accept=".svg,.png,.jpg,.jpeg,.pdf"
                   class="mt-1 w-full rounded-xl border-slate-300 text-sm">
            @error('art')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror

            <x-primary-button type="submit" class="mt-4 w-full">Importar arte</x-primary-button>
            <p class="mt-2 text-xs text-slate-500">
                SVG com scripts ou arquivos corrompidos são rejeitados na validação.
            </p>
        </form>

        <div class="space-y-4">
            @forelse ($templates as $template)
                <div class="flex flex-wrap items-center justify-between gap-3 rounded-2xl bg-white p-5 shadow">
                    <div class="min-w-0">
                        <p class="font-bold">
                            {{ $template->name }}
                            @if ($template->is_default)
                                <span class="ml-1 rounded-full bg-emerald-100 px-2 py-0.5 text-xs font-bold text-emerald-700">Padrão</span>
                            @endif
                        </p>
                        <p class="text-xs text-slate-500">
                            {{ strtoupper(pathinfo($template->art_path, PATHINFO_EXTENSION)) }} ·
                            importado em {{ $template->created_at->format('d/m/Y H:i') }} ·
                            {{ count($template->areas['blocks'] ?? []) }} área(s) de bloco mapeada(s)
                            @if (! $template->supportsPdfEmbed())
                                · <span class="text-amber-700">não embutível no PDF final (use PNG para isso)</span>
                            @endif
                        </p>
                        @php $missing = $template->missingAreas($prizesCount); @endphp
                        @if ($missing)
                            <p class="mt-1 text-xs font-semibold text-red-600">⚠ Áreas faltando: {{ implode(', ', $missing) }}</p>
                        @endif
                    </div>
                    <div class="flex flex-wrap gap-2">
                        <x-primary-button variant="secondary" size="sm" href="{{ $template->artUrl() }}" target="_blank" rel="noopener">Ver arte</x-primary-button>
                        <x-primary-button variant="primary" size="sm" href="{{ route('games.templates.edit', [$game, $template]) }}">Mapear áreas</x-primary-button>
                        @if (! $template->is_default)
                            <form method="POST" action="{{ route('games.templates.default', [$game, $template]) }}">
                                @csrf
                                <x-primary-button variant="secondary" size="sm" type="submit">Definir padrão</x-primary-button>
                            </form>
                        @endif
                        <form method="POST" action="{{ route('games.templates.duplicate', [$game, $template]) }}">
                            @csrf
                            <x-primary-button variant="secondary" size="sm" type="submit">Duplicar</x-primary-button>
                        </form>
                        <form method="POST" action="{{ route('games.templates.destroy', [$game, $template]) }}"
                              data-confirm="Excluir o modelo “{{ $template->name }}”?">
                            @csrf @method('DELETE')
                            <x-primary-button variant="danger" size="sm" type="submit">Excluir</x-primary-button>
                        </form>
                    </div>
                </div>
            @empty
                <div class="rounded-2xl bg-white p-8 text-center text-sm text-slate-500 shadow">
                    Nenhum modelo importado ainda. Baixe o modelo-base, personalize e importe acima.
                </div>
            @endforelse
        </div>
    </div>
@endsection
