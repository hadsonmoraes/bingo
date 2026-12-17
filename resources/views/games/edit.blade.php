@extends('layouts.app')
@section('title', 'Editar evento — ' . $game->name)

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
            <x-primary-button variant="secondary" href="{{ route('games.show', $game) }}">Voltar</x-primary-button>
        </div>
    </div>

    <form method="POST" action="{{ route('games.update', $game) }}" enctype="multipart/form-data"
        class="mt-6 w-full space-y-5 rounded-2xl bg-white p-6 shadow">
        @csrf @method('PUT')

        @if ($game->isOnline())
            <div class="border-b border-slate-200 pb-5">
                <p class="text-sm font-bold uppercase tracking-wide text-slate-400">Participação online</p>
                <select name="online_participation_type"
                    class="mt-3 w-full rounded-xl border-slate-300 focus:border-amber-500 focus:ring-amber-500">
                    <option value="rapido" @selected(old('online_participation_type', $game->online_participation_type) === 'rapido')>Bingo Rápido</option>
                    <option value="cadastro" @selected(old('online_participation_type', $game->online_participation_type) === 'cadastro')>Bingo com Cadastro</option>
                </select>
                <p class="mt-1 text-xs text-slate-500">Alterações após participantes existentes devem ser confirmadas pelo organizador.</p>
            </div>
        @endif

        <div class="border-b border-slate-200 pb-5">
            <label for="visibility" class="block text-sm font-semibold text-slate-700">Visibilidade do evento</label>
            <select id="visibility" name="visibility" class="mt-1 h-11 w-full rounded-xl border-slate-300 focus:border-amber-500 focus:ring-amber-500">
                @foreach (\App\Models\Game::VISIBILITIES as $value => $label)
                    <option value="{{ $value }}" @selected(old('visibility', $game->visibility) === $value)>{{ $label }}</option>
                @endforeach
            </select>
            <p class="mt-1 text-xs text-slate-500">Privado exige token nas telas públicas. Público com aprovação também exige aprovação das participações.</p>
            @error('visibility')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror

            <label class="mt-4 flex items-start gap-3">
                <input type="checkbox" name="requires_approval" value="1" class="mt-1 rounded border-slate-300 text-amber-600 focus:ring-amber-500" @checked(old('requires_approval', $game->requires_approval))>
                <span>
                    <span class="block text-sm font-semibold text-slate-700">Exigir aprovação manual das participações</span>
                    <span class="mt-1 block text-xs text-slate-500">A cartela só será gerada depois que o organizador aprovar o participante.</span>
                </span>
            </label>
        </div>

        {{-- ── Identidade do evento ─────────────────────────────── --}}
        <div class="border-b border-slate-200 pb-5">
            <p class="text-sm font-bold uppercase tracking-wide text-slate-400">Identidade do evento</p>

            <div class="mt-3">
                <label for="name" class="block text-sm font-semibold text-slate-700">Nome do evento *</label>
                <input id="name" type="text" name="name" value="{{ old('name', $game->name) }}" required
                    class="mt-1 w-full rounded-xl border-slate-300 focus:border-amber-500 focus:ring-amber-500">
                @error('name')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div class="mt-4">
                <label for="organization_name" class="block text-sm font-semibold text-slate-700">Instituição
                    responsável</label>
                <input id="organization_name" type="text" name="organization_name"
                    value="{{ old('organization_name', $game->organization_name) }}" maxlength="150"
                    class="mt-1 w-full rounded-xl border-slate-300 focus:border-amber-500 focus:ring-amber-500">
            </div>

            <div class="mt-4 grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="event_date" class="block text-sm font-semibold text-slate-700">Data do evento</label>
                    <input id="event_date" type="date" name="event_date"
                        value="{{ old('event_date', $game->event_date?->format('Y-m-d')) }}"
                        class="mt-1 w-full rounded-xl border-slate-300 focus:border-amber-500 focus:ring-amber-500">
                    @error('event_date')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>
                <div>
                    <label for="card_price" class="block text-sm font-semibold text-slate-700">Valor da cartela (R$)</label>
                    <input id="card_price" type="text" name="card_price"
                        value="{{ old('card_price', $game->card_price) }}"
                        class="mt-1 w-full rounded-xl border-slate-300 focus:border-amber-500 focus:ring-amber-500"
                        placeholder="0,00"
                        data-mask="money">
                    @error('card_price')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <div class="mt-4">
                <label for="logo" class="block text-sm font-semibold text-slate-700">Logotipo da instituição</label>
                @if ($game->logoUrl())
                    <div class="mt-2 flex items-center gap-3">
                        <img src="{{ $game->logoUrl() }}" alt="Logotipo atual"
                            class="h-14 rounded-lg bg-slate-100 object-contain px-2">
                        <label class="flex items-center gap-2 text-sm text-slate-600">
                            <input type="checkbox" name="remove_logo" value="1"> Remover logotipo atual
                        </label>
                    </div>
                @endif
                <input id="logo" type="file" name="logo" accept="image/*"
                    class="mt-1 w-full rounded-xl border-slate-300 text-sm file:mr-3 file:rounded-lg file:border-0 file:bg-slate-900 file:px-3 file:py-2 file:text-white">
                @error('logo')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>
        </div>



        {{-- ── Aparência ─────────────────────────────────────────── --}}
        <div class="border-b border-slate-200 pb-5">
            <label for="mode" class="block text-sm font-bold uppercase tracking-wide text-slate-400">Tipo de
                bingo</label>
            <select id="mode" name="mode"
                class="mt-3 w-full rounded-xl border-slate-300 focus:border-violet-500 focus:ring-violet-500" disabled>
                @foreach (\App\Models\Game::MODES as $value => $label)
                    <option value="{{ $value }}" @selected(old('mode', $game->mode) === $value)>{{ $label }}</option>
                @endforeach
            </select>
            <p class="mt-1 text-xs text-slate-500">O tipo de bingo só pode ser definido na criação do evento.</p>
        </div>

        <div class="border-b border-slate-200 pb-5">
            <p class="text-sm font-bold uppercase tracking-wide text-slate-400">Aparência</p>

            <div class="mt-3 grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="theme_color" class="block text-sm font-semibold text-slate-700">Cor do tema</label>
                    <select id="theme_color" name="theme_color"
                        class="mt-1 w-full rounded-xl border-slate-300 focus:border-amber-500 focus:ring-amber-500">
                        @foreach (\App\Models\Game::THEME_COLORS as $value => $label)
                            <option value="{{ $value }}"
                                {{ old('theme_color', $game->theme_color) === $value ? 'selected' : '' }}>
                                {{ $label }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="letters_word" class="block text-sm font-semibold text-slate-700">Palavra do painel e das
                        cartelas</label>
                    <input id="letters_word" type="text" name="letters_word"
                        value="{{ old('letters_word', $game->letters_word) }}" maxlength="10" placeholder="BINGO"
                        class="mt-1 w-full rounded-xl border-slate-300 uppercase focus:border-amber-500 focus:ring-amber-500">
                    <p class="mt-1 text-xs text-slate-500">Tema com exatamente 5 letras (ex.: FESTA) — substitui o "BINGO"
                        no
                        painel de números e nas cartelas. Vazio mantém BINGO.</p>
                    @error('letters_word')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>
            </div>
        </div>

        {{-- ── Cartelas impressas ────────────────────────────────── --}}
        <div>
            <p class="text-sm font-bold uppercase tracking-wide text-slate-400">Cartelas impressas</p>

            <div class="mt-3">
                <label for="stub_code_type" class="block text-sm font-semibold text-slate-700">Código impresso no
                    canhoto</label>
                <select id="stub_code_type" name="stub_code_type"
                    class="mt-1 w-full rounded-xl border-slate-300 focus:border-amber-500 focus:ring-amber-500">
                    @foreach (\App\Models\Game::STUB_CODE_TYPES as $value => $label)
                        <option value="{{ $value }}"
                            {{ old('stub_code_type', $game->stub_code_type ?? 'barcode') === $value ? 'selected' : '' }}>
                            {{ $label }}</option>
                    @endforeach
                </select>
                <p class="mt-1 text-xs text-slate-500">Código de barras: melhor para leitor de caixa. QR Code: melhor para
                    ler com a câmera do celular. Somente o número: sem código legível por máquina — a conferência é feita
                    digitando o código.</p>
                @error('stub_code_type')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div class="mt-4">
                <label class="flex items-center gap-3">
                    <input type="checkbox" name="check_global_card_uniqueness" value="1"
                        class="rounded border-slate-300 text-amber-600 focus:ring-amber-500"
                        {{ old('check_global_card_uniqueness', $game->check_global_card_uniqueness) ? 'checked' : '' }}>
                    <span class="text-sm font-semibold text-slate-700">Verificar duplicidade de cartelas globalmente</span>
                </label>
                <p class="mt-1 text-xs text-slate-500">Quando ativado, impede que cartelas com a mesma combinação de
                    números sejam geradas em QUALQUER partida do sistema (não apenas nesta). Útil se você usa o mesmo
                    intervalo de números (ex.: 1-75) em várias partidas.</p>
            </div>

            <div class="mt-4">
                <label for="prize_order_direction" class="block text-sm font-semibold text-slate-700">Ordem dos prêmios na
                    disputa</label>
                <select id="prize_order_direction" name="prize_order_direction"
                    class="mt-1 w-full rounded-xl border-slate-300 focus:border-amber-500 focus:ring-amber-500">
                    @foreach (\App\Models\Game::PRIZE_ORDER_DIRECTIONS as $value => $label)
                        <option value="{{ $value }}"
                            {{ old('prize_order_direction', $game->prize_order_direction ?? 'desc') === $value ? 'selected' : '' }}>
                            {{ $label }}
                        </option>
                    @endforeach
                </select>
                <p class="mt-1 text-xs text-slate-500">Define a sequência em que os prêmios entram em disputa. "Maior para
                    menor" começa pelo prêmio principal (sort_order maior). "Menor para maior" começa pelos prêmios menores
                    (sort_order menor).</p>
                @error('prize_order_direction')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>
        </div>

        <div class="flex justify-end gap-3 pt-2">
            <x-primary-button variant="ghost" href="{{ route('games.show', $game) }}">Cancelar</x-primary-button>
            <x-primary-button type="submit">Salvar</x-primary-button>
        </div>
    </form>
@endsection

@push('scripts')
    <script nonce="{{ Vite::cspNonce() }}">
        // Máscara de moeda brasileira para o campo Valor da cartela
        const moneyInputs = document.querySelectorAll('[data-mask="money"]');
        const formatMoney = (value) => {
            if (!value) return '';
            const num = value.replace(/\D/g, '');
            if (!num) return '';
            return (parseInt(num, 10) / 100).toLocaleString('pt-BR', {
                minimumFractionDigits: 2,
                maximumFractionDigits: 2,
            });
        };
        const parseMoney = (value) => {
            if (!value) return '';
            return value.replace('.', '').replace(',', '.');
        };
        moneyInputs.forEach((input) => {
            input.addEventListener('input', (e) => {
                e.target.value = formatMoney(e.target.value);
            });
            input.addEventListener('blur', (e) => {
                if (e.target.value && !e.target.value.includes(',')) {
                    e.target.value = formatMoney(e.target.value);
                }
            });
            // Converte para decimal antes de enviar o formulário
            input.form.addEventListener('submit', () => {
                input.value = parseMoney(input.value);
            });
        });
    </script>
@endpush
