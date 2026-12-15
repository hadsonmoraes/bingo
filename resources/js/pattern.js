// Editor de padrão personalizado usado nos formulários de prêmios.
// A posição [2][2] (centro de 5x5) é a casa livre (estrela) — sempre preenchida automaticamente.

export function setupPatternEditor(select, block, input, grid, rows, cols) {
    const cells = [];
    const FREE_SPACE_R = Math.floor(rows / 2);
    const FREE_SPACE_C = Math.floor(cols / 2);

    function renderCell(cell, selected, isFreeSpace = false) {
        cell.dataset.selected = String(selected);
        cell.setAttribute('aria-pressed', String(selected));

        // BUG-010: Aumentado de h-10 w-10 (40px) para h-11 w-11 (44px) para melhorar toque no mobile
        if (isFreeSpace) {
            cell.className = 'h-11 w-11 rounded-lg border-2 border-amber-400 bg-amber-100 text-amber-700 cursor-default flex items-center justify-center';
            cell.innerHTML = '<span aria-hidden="true" class="text-lg">★</span>';
            return;
        }

        cell.className = selected
            ? 'h-11 w-11 rounded-lg border-2 border-amber-500 bg-amber-400 text-slate-950 cursor-pointer flex items-center justify-center transition'
            : 'h-11 w-11 rounded-lg border border-slate-300 bg-white text-slate-300 cursor-pointer flex items-center justify-center transition hover:border-amber-400 hover:bg-amber-50';
        cell.innerHTML = selected
            ? '<span aria-hidden="true" class="text-lg font-black">✓</span>'
            : '<span aria-hidden="true"></span>';
    }

    for (let r = 0; r < rows; r++) {
        for (let c = 0; c < cols; c++) {
            const isFreeSpace = r === FREE_SPACE_R && c === FREE_SPACE_C;
            const cell = document.createElement('button');
            cell.type = 'button';
            cell.dataset.row = String(r);
            cell.dataset.column = String(c);
            cell.title = isFreeSpace
                ? 'Casa livre - conta automaticamente'
                : `Casa ${r + 1}, coluna ${c + 1}`;
            renderCell(cell, isFreeSpace, isFreeSpace);

            if (isFreeSpace) {
                cell.disabled = true;
            } else {
                cell.addEventListener('click', () => {
                    const selected = cell.dataset.selected !== 'true';
                    renderCell(cell, selected);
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
        let anyNonFreeSelected = false;
        for (let r = 0; r < rows; r++) {
            const row = [];
            for (let c = 0; c < cols; c++) {
                const isFreeSpace = r === FREE_SPACE_R && c === FREE_SPACE_C;
                const selected = isFreeSpace ? true : cells[r * cols + c].dataset.selected === 'true';
                row.push(selected);
                if (!isFreeSpace && selected) {
                    anyNonFreeSelected = true;
                }
            }
            pattern.push(row);
        }
        input.value = JSON.stringify(pattern);
        // Update data attribute for frontend validation (disable save button if no non-free cells)
        input.dataset.hasNonFreeSelection = String(anyNonFreeSelected);
    }

    // Carrega um padrão existente, se houver (edição)
    if (input.dataset.existingPattern) {
        try {
            const pattern = JSON.parse(input.dataset.existingPattern);
            for (let r = 0; r < rows; r++) {
                for (let c = 0; c < cols; c++) {
                    const isFreeSpace = r === FREE_SPACE_R && c === FREE_SPACE_C;
                    if (!isFreeSpace && pattern?.[r]?.[c]) {
                        renderCell(cells[r * cols + c], true);
                    }
                }
            }
        } catch (e) { /* padrão inválido — começa em branco */ }
    }

    sync();

    function toggle() {
        block.hidden = select.value !== 'custom_pattern';
    }

    select.addEventListener('change', toggle);
    toggle();
}
