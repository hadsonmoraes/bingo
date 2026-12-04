// Editor de padrão personalizado usado nos formulários de prêmios.
// A posição [2][2] (centro de 5x5) é a casa livre (estrela) — sempre preenchida automaticamente.

export function setupPatternEditor(select, block, input, grid, rows, cols) {
    const cells = [];
    const FREE_SPACE_R = Math.floor(rows / 2);
    const FREE_SPACE_C = Math.floor(cols / 2);

    for (let r = 0; r < rows; r++) {
        for (let c = 0; c < cols; c++) {
            const isFreeSpace = r === FREE_SPACE_R && c === FREE_SPACE_C;
            const cell = document.createElement('button');
            cell.type = 'button';
            cell.dataset.selected = isFreeSpace ? 'true' : 'false';

            if (isFreeSpace) {
                // Casa livre (estrela) — sempre preenchida, não clicável
                cell.className = 'h-10 w-10 rounded-lg bg-amber-100 ring-2 ring-amber-400 cursor-default flex items-center justify-center';
                cell.innerHTML = '<span class="text-amber-600 text-lg">★</span>';
                cell.title = 'Casa livre — sempre conta como marcada (não precisa ser clicada)';
                cell.disabled = true;
            } else {
                // Casa normal — clicável para marcar/desmarcar
                cell.className = 'h-10 w-10 rounded-lg bg-white ring-1 ring-slate-300 transition hover:bg-amber-50';
                cell.addEventListener('click', () => {
                    const selected = cell.dataset.selected !== 'true';
                    cell.dataset.selected = String(selected);
                    cell.classList.toggle('bg-amber-400', selected);
                    cell.classList.toggle('ring-amber-500', selected);
                    sync();
                });
            }
            grid.appendChild(cell);
            cells.push(cell);
        }
    }

    grid.style.gridTemplateColumns = `repeat(${cols}, minmax(0, 1fr))`;

    function sync() {
        const pattern = [];
        for (let r = 0; r < rows; r++) {
            const row = [];
            for (let c = 0; c < cols; c++) {
                const isFreeSpace = r === FREE_SPACE_R && c === FREE_SPACE_C;
                row.push(isFreeSpace ? true : cells[r * cols + c].dataset.selected === 'true');
            }
            pattern.push(row);
        }
        input.value = JSON.stringify(pattern);
    }

    // Carrega um padrão existente, se houver (edição)
    if (input.dataset.existingPattern) {
        try {
            const pattern = JSON.parse(input.dataset.existingPattern);
            for (let r = 0; r < rows; r++) {
                for (let c = 0; c < cols; c++) {
                    const isFreeSpace = r === FREE_SPACE_R && c === FREE_SPACE_C;
                    if (!isFreeSpace && pattern?.[r]?.[c]) {
                        cells[r * cols + c].click();
                    }
                }
            }
        } catch (e) { /* padrão inválido — começa em branco */ }
    }

    function toggle() {
        block.hidden = select.value !== 'custom_pattern';
    }

    select.addEventListener('change', toggle);
    toggle();
}
