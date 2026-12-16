@extends('layouts.app')
@section('title', 'Nova partida')

@section('content')
    <h1 class="text-2xl font-bold">Nova partida</h1>

    <form method="POST" action="{{ route('games.store') }}" enctype="multipart/form-data"
        class="mt-6 w-full space-y-5 rounded-2xl bg-white p-6 shadow">
        @csrf

        <div class="border-b border-slate-200 pb-4">
            <p class="text-sm font-bold uppercase tracking-wide text-slate-400">Identidade do evento</p>

            <div class="mt-3">
                <label for="name" class="block text-sm font-semibold text-slate-700">Nome do evento *</label>
                <input id="name" type="text" name="name" value="{{ old('name') }}" required
                    class="mt-1 w-full rounded-xl border-slate-300 focus:border-amber-500 focus:ring-amber-500 h-11"
                    placeholder="Ex.: Bingo Beneficente">
                @error('name')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div class="border-b border-slate-200 pb-5" id="online-participation-options">
                <p class="text-sm font-bold uppercase tracking-wide text-slate-400">Participação online</p>
                <p class="mt-1 text-xs text-slate-500">Esta configuração é aplicada ao bingo online.</p>
                <div class="mt-3 grid gap-3 sm:grid-cols-2">
                    <label class="cursor-pointer rounded-xl border-2 border-slate-200 p-4 hover:border-amber-400 has-[:checked]:border-amber-500 has-[:checked]:bg-amber-50">
                        <input type="radio" name="online_participation_type" value="rapido" class="sr-only"
                            {{ old('online_participation_type') === 'rapido' ? 'checked' : '' }}>
                        <span class="block font-bold text-slate-900">Bingo Rápido</span>
                        <span class="text-sm text-slate-500">Nome obrigatório, sem cadastro ou e-mail.</span>
                    </label>
                    <label class="cursor-pointer rounded-xl border-2 border-slate-200 p-4 hover:border-emerald-400 has-[:checked]:border-emerald-500 has-[:checked]:bg-emerald-50">
                        <input type="radio" name="online_participation_type" value="cadastro" class="sr-only"
                            {{ old('online_participation_type') === 'cadastro' ? 'checked' : '' }}>
                        <span class="block font-bold text-slate-900">Bingo com Cadastro</span>
                        <span class="text-sm text-slate-500">Exige conta autenticada reutilizável.</span>
                    </label>
                </div>
                @error('online_participation_type')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror

                <div class="mt-4">
                    <label for="visibility" class="block text-sm font-semibold text-slate-700">Visibilidade do evento</label>
                    <select id="visibility" name="visibility" class="mt-1 h-11 w-full rounded-xl border-slate-300 focus:border-amber-500 focus:ring-amber-500">
                        @foreach (\App\Models\Game::VISIBILITIES as $value => $label)
                            <option value="{{ $value }}" @selected(old('visibility', \App\Models\Game::VISIBILITY_PUBLIC) === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                    <p class="mt-1 text-xs text-slate-500">Privado exige token nas telas públicas. Público com aprovação também exige aprovação das participações.</p>
                    @error('visibility')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                </div>

                <label class="mt-4 flex items-start gap-3">
                    <input type="checkbox" name="requires_approval" value="1" class="mt-1 rounded border-slate-300 text-amber-600 focus:ring-amber-500" @checked(old('requires_approval'))>
                    <span>
                        <span class="block text-sm font-semibold text-slate-700">Exigir aprovação manual das participações</span>
                        <span class="mt-1 block text-xs text-slate-500">A cartela só será gerada depois que o organizador aprovar o participante.</span>
                    </span>
                </label>
            </div>

            <div class="mt-4">
                <label for="organization_name" class="block text-sm font-semibold text-slate-700">Instituição
                    responsável</label>
                <input id="organization_name" type="text" name="organization_name" value="{{ old('organization_name') }}"
                    maxlength="150"
                    class="mt-1 w-full rounded-xl border-slate-300 focus:border-amber-500 focus:ring-amber-500 h-11"
                    placeholder="Ex.: Instituição beneficente">
            </div>

            <div class="mt-4 grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="event_date" class="block text-sm font-semibold text-slate-700">Data do evento</label>
                    <input id="event_date" type="date" name="event_date" value="{{ old('event_date') }}"
                        class="mt-1 w-full rounded-xl border-slate-300 focus:border-amber-500 focus:ring-amber-500">
                    @error('event_date')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>
                <div>
                    <label for="card_price" class="block text-sm font-semibold text-slate-700">Valor da cartela (R$)</label>
                    <input id="card_price" type="text" name="card_price"
                        value="{{ old('card_price') }}"
                        class="mt-1 w-full rounded-xl border-slate-300 focus:border-amber-500 focus:ring-amber-500 h-11"
                        placeholder="0,00"
                        data-mask="money">
                    @error('card_price')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <div class="mt-4">
                <label for="logo" class="block text-sm font-semibold text-slate-700">Logotipo da instituição
                    (opcional)</label>
                <input id="logo" type="file" name="logo" accept="image/*"
                    class="mt-1 w-full rounded-xl border-slate-300 text-sm file:mr-3 file:rounded-lg file:border-0 file:bg-slate-900 file:px-3 file:py-2 file:text-white">
                <p class="mt-1 text-xs text-slate-500">PNG ou JPG até 2MB. Sem logotipo, a cartela usa um cabeçalho
                    tipográfico elegante.</p>
                @error('logo')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>
        </div>

        <div class="border-b border-slate-200 pb-5">
            <p class="text-sm font-bold uppercase tracking-wide text-slate-400">Tipo de operação</p>
            <div class="mt-3 grid gap-3 sm:grid-cols-2">
                @foreach (\App\Models\Game::MODES as $value => $label)
                    <label tabindex="0"
                        class="relative cursor-pointer rounded-xl border-2 border-slate-200 p-4 transition hover:border-violet-400 has-[:checked]:border-violet-500 has-[:checked]:bg-violet-50 has-[:checked]:ring-2 has-[:checked]:ring-violet-200 focus-visible:ring-2 focus-visible:ring-amber-500">
                        <input type="radio" name="mode" value="{{ $value }}" class="sr-only peer"
                            {{ old('mode') === $value ? 'checked' : '' }}>
                        <div class="flex items-start gap-3">
                            <!-- Indicador visual de seleção -->
                            <div
                                class="flex-shrink-0 mt-0.5 w-5 h-5 rounded-full border-2 border-slate-300 peer-checked:border-violet-500 peer-checked:bg-violet-500 transition-colors relative after:content-[''] after:absolute after:top-1/2 after:left-1/2 after:-translate-x-1/2 after:-translate-y-1/2 after:w-2 after:h-2 after:rounded-full after:bg-white after:opacity-0 after:scale-50 peer-checked:after:opacity-100 peer-checked:after:scale-100 after:transition-all">
                            </div>
                            <div class="flex-1 min-w-0">
                                <span
                                    class="block font-bold text-slate-900 peer-checked:text-violet-700">{{ $label }}</span>
                                <span
                                    class="text-sm text-slate-500">{{ $value === \App\Models\Game::MODE_ONLINE ? 'O servidor sorteia e registra as pedras automaticamente.' : 'O operador informa as pedras retiradas do globo físico.' }}</span>
                            </div>
                        </div>
                    </label>
                @endforeach
            </div>
            @error('mode')
                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
            @enderror
        </div>

        <div class="border-b border-slate-200 pb-5">
            <p class="text-sm font-bold uppercase tracking-wide text-slate-400">Aparência</p>

            <div class="mt-3 grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="theme_color" class="block text-sm font-semibold text-slate-700">Cor do tema</label>
                    <select id="theme_color" name="theme_color"
                        class="mt-1 w-full rounded-xl border-slate-300 focus:border-amber-500 focus:ring-amber-500 h-11">
                        @foreach (\App\Models\Game::THEME_COLORS as $value => $label)
                            <option value="{{ $value }}"
                                {{ old('theme_color', 'amber') === $value ? 'selected' : '' }}>{{ $label }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="letters_word" class="block text-sm font-semibold text-slate-700">Palavra do painel e das
                        cartelas</label>
                    <input id="letters_word" type="text" name="letters_word" value="{{ old('letters_word') }}"
                        maxlength="10" placeholder="BINGO"
                        class="mt-1 w-full rounded-xl border-slate-300 uppercase focus:border-amber-500 focus:ring-amber-500 h-11">
                    <p class="mt-1 text-xs text-slate-500">Tema com exatamente 5 letras (ex.: FESTA) — substitui o "BINGO"
                        no painel de números e nas cartelas. Vazio mantém BINGO.</p>
                    @error('letters_word')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>
            </div>
        </div>

        <div class="border-b border-slate-200 pb-5">
            <p class="text-sm font-bold uppercase tracking-wide text-slate-400">Cartelas impressas</p>

            <div class="mt-3">
                <label for="stub_code_type" class="block text-sm font-semibold text-slate-700">Código impresso no
                    canhoto</label>
                <select id="stub_code_type" name="stub_code_type"
                    class="mt-1 w-full rounded-xl border-slate-300 focus:border-amber-500 focus:ring-amber-500 h-11">
                    @foreach (\App\Models\Game::STUB_CODE_TYPES as $value => $label)
                        <option value="{{ $value }}"
                            {{ old('stub_code_type', 'barcode') === $value ? 'selected' : '' }}>{{ $label }}
                        </option>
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
                           {{ old('check_global_card_uniqueness') ? 'checked' : '' }}>
                    <span class="text-sm font-semibold text-slate-700">Verificar duplicidade de cartelas globalmente</span>
                </label>
                <p class="mt-1 text-xs text-slate-500">Quando ativado, impede que cartelas com a mesma combinação de números sejam geradas em QUALQUER partida do sistema (não apenas nesta). Útil se você usa o mesmo intervalo de números (ex.: 1-75) em várias partidas.</p>
            </div>

            <div class="mt-4">
                <label for="prize_order_direction" class="block text-sm font-semibold text-slate-700">Ordem dos prêmios na
                    disputa</label>
                <select id="prize_order_direction" name="prize_order_direction"
                    class="mt-1 w-full rounded-xl border-slate-300 focus:border-amber-500 focus:ring-amber-500 h-11">
                    @foreach (\App\Models\Game::PRIZE_ORDER_DIRECTIONS as $value => $label)
                        <option value="{{ $value }}"
                            {{ old('prize_order_direction', 'desc') === $value ? 'selected' : '' }}>{{ $label }}
                        </option>
                    @endforeach
                </select>
                <p class="mt-1 text-xs text-slate-500">Define a sequência em que os prêmios entram em disputa. "Maior para menor" começa pelo prêmio principal (sort_order maior). "Menor para maior" começa pelos prêmios menores (sort_order menor).</p>
                @error('prize_order_direction')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>
        </div>

        <div class="border-b border-slate-200 pb-4">
            <p class="text-sm font-bold uppercase tracking-wide text-slate-400">Formato do bingo</p>
            <div class="mt-3 grid gap-3 sm:grid-cols-2" data-format-cards>
                <label tabindex="0"
                    class="cursor-pointer rounded-xl border-2 border-slate-200 p-4 transition hover:border-amber-400 has-[:checked]:border-amber-500 has-[:checked]:bg-amber-50 focus-visible:ring-2 focus-visible:ring-amber-500">
                    <input type="radio" name="card_format" value="75" class="sr-only"
                        {{ old('card_format', '75') === '75' ? 'checked' : '' }} data-format="75">
                    <span class="block font-bold">75 bolas</span>
                    <span class="text-sm text-slate-500">Colunas B-I-N-G-O, cartela 5×5 com casa livre.</span>
                </label>
                <label tabindex="0"
                    class="cursor-pointer rounded-xl border-2 border-slate-200 p-4 transition hover:border-amber-400 has-[:checked]:border-amber-500 has-[:checked]:bg-amber-50 focus-visible:ring-2 focus-visible:ring-amber-500">
                    <input type="radio" name="card_format" value="custom" class="sr-only"
                        {{ old('card_format') === 'custom' ? 'checked' : '' }} data-format="custom">
                    <span class="block font-bold">Personalizado</span>
                    <span class="text-sm text-slate-500">Defina o intervalo de números. Cartela 5×5.</span>
                </label>
            </div>
        </div>

        <div class="grid gap-4 sm:grid-cols-2" data-custom-range hidden>
            <div>
                <label for="number_min" class="block text-sm font-semibold text-slate-700">Número mínimo</label>
                <input id="number_min" type="number" name="number_min" value="{{ old('number_min', 1) }}"
                    min="1" max="200"
                    class="mt-1 w-full rounded-xl border-slate-300 focus:border-amber-500 focus:ring-amber-500 h-11">
                @error('number_min')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>
            <div>
                <label for="number_max" class="block text-sm font-semibold text-slate-700">Número máximo</label>
                <input id="number_max" type="number" name="number_max" value="{{ old('number_max', 50) }}"
                    min="2" max="200"
                    class="mt-1 w-full rounded-xl border-slate-300 focus:border-amber-500 focus:ring-amber-500 h-11">
                @error('number_max')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>
        </div>

        <div class="flex justify-end gap-3 pt-2">
            <x-primary-button variant="ghost" href="{{ route('games.index') }}">Cancelar</x-primary-button>
            <x-primary-button type="submit">Criar partida</x-primary-button>
        </div>
    </form>
@endsection

@push('scripts')
    <script nonce="{{ Vite::cspNonce() }}">
        const cards = document.querySelectorAll('[data-format-cards] input[name="card_format"]');
        const customRange = document.querySelector('[data-custom-range]');
        const sync = () => customRange.hidden = !document.querySelector('[data-format-cards] input[value="custom"]')
            .checked;
        cards.forEach((card) => card.addEventListener('change', sync));
        sync();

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
