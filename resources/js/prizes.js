import { setupPatternEditor } from './pattern.js';

const select = document.querySelector('[data-rule-select]');
const block = document.querySelector('[data-pattern-block]');
const input = document.querySelector('[data-pattern-input]');
const grid = document.querySelector('[data-pattern-grid]');
const [rows, cols] = window.bingoCardDimensions;
const nameInput = document.getElementById('name');
const patternTitle = document.getElementById('pattern-prize-title');
const patternPrizeName = document.getElementById('pattern-prize-name');
const form = document.getElementById('prize-form');
const submitBtn = form?.querySelector('button[type="submit"]');

setupPatternEditor(select, block, input, grid, rows, cols);

// UX-09: Atualiza título do padrão com nome do prêmio
function updatePatternTitle() {
    const name = nameInput?.value?.trim();
    if (patternTitle && patternPrizeName) {
        if (name) {
            patternPrizeName.textContent = name;
            patternTitle.classList.remove('hidden');
        } else {
            patternTitle.classList.add('hidden');
        }
    }
}

nameInput?.addEventListener('input', updatePatternTitle);
updatePatternTitle(); // Inicializa

// FALHA-006: Validação padrão personalizado - desabilita botão Salvar se padrão vazio (sem células não-livres)
function updateSubmitButtonState() {
    if (!submitBtn) return;

    const isCustomPattern = select?.value === 'custom_pattern';
    const hasNonFreeSelection = input?.dataset?.hasNonFreeSelection === 'true';

    if (isCustomPattern && !hasNonFreeSelection) {
        submitBtn.disabled = true;
        submitBtn.classList.add('opacity-50', 'cursor-not-allowed');
        submitBtn.title = 'Selecione pelo menos uma célula não-livre no padrão';
    } else {
        submitBtn.disabled = false;
        submitBtn.classList.remove('opacity-50', 'cursor-not-allowed');
        submitBtn.title = '';
    }
}

// Observar mudanças no select de regra
select?.addEventListener('change', updateSubmitButtonState);

// Observar mudanças no padrão (o pattern.js atualiza o data attribute no sync())
const observer = new MutationObserver(updateSubmitButtonState);
if (input) {
    observer.observe(input, { attributes: true, attributeFilter: ['data-has-non-free-selection'] });
}

// Verificação inicial
updateSubmitButtonState();
