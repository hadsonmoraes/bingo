// Acompanhamento público de uma cartela (destino do QR Code impresso).
// Marca os números sorteados na própria grade e atualiza via polling —
// o sistema é local/offline, então a latência é desprezível.
// Suporta marcação digital de números (cartela digital).

/**
 * FALHA-005: Loading states globais
 * Adiciona/remove estado de loading visual em botões e links
 */
function setLoading(element, loading = true) {
    if (!element) return;

    if (loading) {
        element.dataset.loading = 'true';
        element.classList.add('loading');
        if (element.tagName === 'BUTTON') {
            element.disabled = true;
        }
    } else {
        delete element.dataset.loading;
        element.classList.remove('loading');
        if (element.tagName === 'BUTTON') {
            element.disabled = false;
        }
    }
}

if ('serviceWorker' in navigator) {
    window.addEventListener('load', () => {
        navigator.serviceWorker.register('/sw.js').catch(() => {});
    });
}

function updatePublicCardConnectionStatus() {
    let banner = document.getElementById('public-card-connection-status');
    if (!banner) {
        banner = document.createElement('div');
        banner.id = 'public-card-connection-status';
        document.body.appendChild(banner);
    }

    if (navigator.onLine) {
        banner.className = 'hidden';
        banner.textContent = '';
        return;
    }

    banner.className = 'fixed inset-x-3 bottom-3 z-[70] rounded-xl bg-red-600 px-4 py-3 text-center text-sm font-bold text-white shadow-xl';
    banner.textContent = 'Sem conexao: este estado pode estar desatualizado.';
}

window.addEventListener('online', updatePublicCardConnectionStatus);
window.addEventListener('offline', updatePublicCardConnectionStatus);
updatePublicCardConnectionStatus();

let state = JSON.parse(document.getElementById('state-data').textContent);
const cardCode = document.querySelector('[data-card-code]')?.dataset.cardCode || window.location.pathname.split('/').pop();
const gameId = window.location.pathname.split('/')[2];

const statusBadge = document.getElementById('status-badge');
const lastLetter = document.getElementById('last-letter');
const lastNumber = document.getElementById('last-number');
const drawnCount = document.getElementById('drawn-count');
const remaining = document.getElementById('remaining-count');
const currentPrize = document.getElementById('current-prize-name');
const winnersList = document.getElementById('winners-list');
const winnersEmpty = document.getElementById('winners-empty');
const bingoOverlay = document.getElementById('bingo-overlay');

const statusLabels = {
    setup: 'Aguardando início',
    in_progress: 'Partida em andamento',
    paused: 'Partida pausada',
    finished: 'Partida encerrada',
};

let lastSeenDrawn = state.drawn.length;
let bingoShown = false;

// Vibração — só após o primeiro toque do usuário, porque o navegador
// bloqueia navigator.vibrate sem interação prévia.
function vibrate(pattern) {
    if (navigator.userActivation?.hasBeenActive) {
        navigator.vibrate?.(pattern);
    }
}

function renderWinners() {
    winnersList.innerHTML = '';
    winnersEmpty.classList.toggle('hidden', state.winners.length > 0);

    for (const winner of state.winners) {
        const item = document.createElement('li');
        item.className = 'font-semibold text-slate-200';
        item.innerHTML = `🏆 <strong>${winner.prize_name ?? 'Prêmio'}</strong> · cartela ${winner.card_code ?? ''}` +
            (winner.winner_name ? ` · ${winner.winner_name}` : '') +
            (winner.at ? ` · ${winner.at}` : '');
        winnersList.appendChild(item);
    }
}

function render(st) {
    Object.assign(state, st);

    statusBadge.textContent = statusLabels[state.status] ?? state.status;
    statusBadge.classList.toggle('bg-emerald-600', state.status === 'in_progress');
    statusBadge.classList.toggle('bg-slate-800', state.status !== 'in_progress');

    lastLetter.textContent = state.last?.letter ?? '';
    lastNumber.textContent = state.last?.number ?? '--';
    drawnCount.textContent = state.drawn_count;
    remaining.textContent = state.remaining_count;
    currentPrize.textContent = state.current_prize?.name ?? 'Todos os prêmios já foram ganhos';

    // Números sorteados marcados na grade
    const drawn = new Set(state.drawn);
    document.querySelectorAll('td[data-number]').forEach((cell) => {
        const isDrawn = drawn.has(parseInt(cell.dataset.number, 10));
        const blockPosition = parseInt(cell.closest('[data-block-position]')?.dataset.blockPosition, 10);
        const block = state.blocks.find(b => b.position === blockPosition || state.blocks.indexOf(b) + 1 === blockPosition);
        const isMarked = block?.marked?.includes(parseInt(cell.dataset.number, 10));

        // Reset classes
        cell.classList.remove('bg-emerald-500', 'bg-amber-500', 'text-slate-950', 'text-slate-300', 'ring-2', 'ring-amber-300');
        cell.setAttribute('role', 'button');
        cell.setAttribute('tabindex', '0');
        cell.setAttribute('aria-pressed', String(Boolean(isMarked)));
        cell.setAttribute('aria-label', `${cell.dataset.number}${isMarked ? ', marcada manualmente' : ', não marcada'}`);

        if (isDrawn) {
            cell.classList.add('bg-emerald-500', 'text-slate-950');
        } else if (isMarked) {
            cell.classList.add('bg-amber-500', 'text-slate-950');
        } else {
            cell.classList.add('text-slate-300');
        }
    });

    // Faltam quantos para cada bloco completar o seu prêmio
    let hasBingo = false;
    document.querySelectorAll('[data-block]').forEach((section) => {
        const block = state.blocks[parseInt(section.dataset.block, 10)];
        const badge = section.querySelector('[data-missing]');
        if (!block || !badge) {
            return;
        }

        if (block.missing === 0) {
            hasBingo = true;
            badge.textContent = 'BINGO!';
            badge.className = 'shrink-0 rounded-full bg-amber-400 px-2.5 py-0.5 text-[11px] font-black text-slate-950';
        } else {
            badge.textContent = `Faltam ${block.missing}`;
            badge.className = 'shrink-0 rounded-full bg-slate-800 px-2.5 py-0.5 text-[11px] font-black text-slate-300';
        }
    });

    // Destaque quando um bloco da própria cartela completa o prêmio
    if (hasBingo && !bingoShown) {
        bingoOverlay.classList.remove('hidden');
        vibrate([300, 150, 300]);
        setTimeout(() => bingoOverlay.classList.add('hidden'), 15000);
    }
    bingoShown = hasBingo;

    // Vibração curta a cada nova pedra
    if (state.drawn.length > lastSeenDrawn) {
        vibrate(120);
    }
    lastSeenDrawn = state.drawn.length;

    renderWinners();
}

// Marca ou desmarca um número digitalmente
async function toggleMark(cell) {
    const number = parseInt(cell.dataset.number, 10);
    const blockPosition = parseInt(cell.closest('[data-block-position]')?.dataset.blockPosition, 10);

    if (!blockPosition) return;

    // Verifica se a partida está encerrada
    if (state.status === 'finished') {
        alert('Não é possível marcar números em partidas encerradas.');
        return;
    }

    setLoading(cell, true);
    try {
        const response = await fetch(`/games/${gameId}/card/${cardCode}/mark${window.location.search}`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
            },
            body: JSON.stringify({
                block_position: blockPosition,
                number: number,
            }),
        });

        const data = await response.json();

        if (data.success) {
            // Atualiza o estado local
            const blockIndex = state.blocks.findIndex((b, i) => (i + 1) === blockPosition);
            if (blockIndex !== -1) {
                state.blocks[blockIndex].marked = data.marked_numbers;
            }

            // Re-renderiza para atualizar a visualização
            render(state);
            vibrate(data.marked ? 50 : 30);
        } else {
            alert(data.message || 'Erro ao marcar número.');
        }
    } catch (e) {
        console.error('Erro ao marcar número:', e);
        alert('Erro de conexão. Tente novamente.');
    } finally {
        setLoading(cell, false);
    }
}

// Limpa todas as marcações de um bloco
async function clearMarks(blockPosition, clearBtn = null) {
    if (!confirm('Deseja limpar todas as marcações deste bloco?')) return;

    if (clearBtn) setLoading(clearBtn, true);

    const section = document.querySelector(`[data-block-position="${blockPosition}"]`);
    const cells = section.querySelectorAll('td[data-number]');

    for (const cell of cells) {
        const number = parseInt(cell.dataset.number, 10);
        const blockIndex = state.blocks.findIndex((b, i) => (i + 1) === blockPosition);
        const isMarked = state.blocks[blockIndex]?.marked?.includes(number);

        if (isMarked) {
            await toggleMark(cell);
        }
    }

    if (clearBtn) setLoading(clearBtn, false);
}

// Event delegation para cliques nos números
document.addEventListener('click', function(e) {
    const cell = e.target.closest('td[data-number]');
    if (cell) {
        toggleMark(cell);
    }

    const clearBtn = e.target.closest('[data-clear-marks]');
    if (clearBtn) {
        const blockPosition = parseInt(clearBtn.dataset.clearMarks, 10);
        clearMarks(blockPosition, clearBtn);
    }
});

document.addEventListener('keydown', function(e) {
    if (! ['Enter', ' '].includes(e.key)) return;
    const cell = e.target.closest('td[data-number]');
    if (! cell) return;
    e.preventDefault();
    toggleMark(cell);
});

let pollInterval = null;

async function poll() {
    try {
        const response = await fetch(`${location.pathname.replace(/\/+$/, '')}/state${window.location.search}`, {
            headers: { Accept: 'application/json' },
        });
        if (response.ok) {
            const newState = await response.json();
            render(newState);
            // Parar polling se a partida foi finalizada
            if (newState.status === 'finished' && pollInterval) {
                clearInterval(pollInterval);
                // Mostrar banner de partida encerrada
                const statusBadge = document.getElementById('status-badge');
                if (statusBadge) {
                    statusBadge.textContent = 'Partida encerrada — atualização automática parada';
                    statusBadge.classList.remove('bg-emerald-600', 'bg-slate-800');
                    statusBadge.classList.add('bg-slate-800', 'text-slate-300');
                }
            }
        }
    } catch (e) { /* mantém o último estado conhecido */ }
}

render(state);
pollInterval = setInterval(poll, 3000);