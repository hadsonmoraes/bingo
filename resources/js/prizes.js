import { setupPatternEditor } from './pattern.js';

const select = document.querySelector('[data-rule-select]');
const block = document.querySelector('[data-pattern-block]');
const input = document.querySelector('[data-pattern-input]');
const grid = document.querySelector('[data-pattern-grid]');
const [rows, cols] = window.bingoCardDimensions;
const nameInput = document.getElementById('name');
const patternTitle = document.getElementById('pattern-prize-title');
const patternPrizeName = document.getElementById('pattern-prize-name');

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
