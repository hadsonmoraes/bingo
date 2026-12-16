import { postJson, renderHistory, playErrorBeep, playSuccessChime, playWinnerFanfare, createBoard, updateBoard, isSoundEnabled, setSoundEnabled, setLoading } from './bingo.js';

const state = JSON.parse(document.getElementById('state-data').textContent);
const gameId = state.game.id;
const byId = (id) => document.getElementById(id);
const elements = Object.fromEntries([
    'alert-box', 'paused-banner', 'status-badge', 'last-letter', 'last-number', 'last-time',
    'current-prize-name', 'current-prize-meta', 'current-prize-description', 'current-prize-value',
    'current-block-in-dispute', 'block-in-dispute-label', 'block-in-dispute-meta',
    'drawn-count', 'remaining-count', 'next-btn', 'start-btn', 'pause-btn', 'resume-btn',
    'finish-btn', 'history', 'winners-list', 'prizes-list', 'winner-overlay',
    'winner-overlay-details', 'board', 'sound-toggle', 'threshold-select', 'na-boa-list',
    'cs-in-play', 'cs-blocks-in-play', 'cs-na-boa', 'cs-na-boa-blocks', 'cs-far',
    'cs-winners', 'cs-winning-blocks', 'cs-cancelled',
    'finish-modal', 'finish-reason', 'finish-confirm', 'finish-cancel',
].map((id) => [id, byId(id)]));
const statusLabels = { setup: 'Preparação', in_progress: 'Em andamento', paused: 'Pausada', finished: 'Finalizada' };
let requestBusy = false;

function showAlert(message, type = 'success') {
    const box = elements['alert-box'];
    box.textContent = message;
    box.className = `mt-3 rounded-xl px-4 py-3 font-semibold ${type === 'error' ? 'bg-red-100 text-red-800' : 'bg-emerald-100 text-emerald-800'}`;
    clearTimeout(box._timer);
    box._timer = setTimeout(() => box.classList.add('hidden'), 6000);
}

function appendTextElement(parent, tag, text, className) {
    const element = document.createElement(tag);
    element.textContent = text;
    element.className = className;
    parent.appendChild(element);
    return element;
}

function renderWinners() {
    const list = elements['winners-list'];
    list.replaceChildren();
    if (state.winners.length === 0) {
        appendTextElement(list, 'li', 'Nenhum ganhador identificado até o momento.', 'rounded-xl bg-slate-50 p-3 text-sm text-slate-500');
        return;
    }
    state.winners.forEach((winner) => {
        const item = document.createElement('li');
        item.className = 'rounded-xl bg-emerald-50 p-3 text-sm ring-1 ring-emerald-100';
        appendTextElement(item, 'p', winner.prize_name ?? 'Prêmio', 'font-bold text-emerald-900');
        appendTextElement(item, 'p', `${winner.card_code ?? '—'}${winner.block ? ` / ${winner.block}` : ''}`, 'mt-1 font-mono font-bold');
        appendTextElement(item, 'p', `${winner.winner_name || 'Ganhador sem nome informado'} · ${winner.validated_at ?? ''}`, 'mt-1 text-xs text-slate-600');
        list.appendChild(item);
    });
}

function renderPrizes() {
    const list = elements['prizes-list'];
    list.replaceChildren();
    state.prizes.forEach((prize) => {
        const item = document.createElement('li');
        const current = state.current_prize?.id === prize.id;
        item.className = `rounded-xl border p-3 text-sm ${current ? 'border-amber-300 bg-amber-50' : 'border-slate-100 bg-slate-50'}`;
        appendTextElement(item, 'p', `${prize.position}º em disputa · ${prize.name}`, 'font-bold');
        appendTextElement(item, 'p', prize.rule_label, 'mt-0.5 text-xs text-slate-500');
        if (prize.winner) appendTextElement(item, 'p', `✓ ${prize.winner.card_code ?? prize.winner.name ?? 'Premiado'}`, 'mt-1 text-xs font-bold text-emerald-700');
        list.appendChild(item);
    });
}

function renderCardsSummary() {
    const summary = state.cards_summary || {};
    elements['cs-in-play'].textContent = summary.total_in_play ?? 0;
    elements['cs-blocks-in-play'].textContent = summary.blocks_in_play ?? 0;
    elements['cs-na-boa'].textContent = summary.na_boa ?? 0;
    elements['cs-na-boa-blocks'].textContent = summary.na_boa_blocks ?? 0;
    elements['cs-far'].textContent = summary.far ?? 0;
    elements['cs-winners'].textContent = summary.winners ?? 0;
    elements['cs-winning-blocks'].textContent = summary.winning_blocks ?? 0;
    elements['cs-cancelled'].textContent = summary.cancelled ?? 0;

    const thresholdSelect = elements['threshold-select'];
    if (thresholdSelect && document.activeElement !== thresholdSelect) {
        thresholdSelect.value = String(summary.threshold ?? 1);
    }

    const naBoaBlocks = summary.na_boa_blocks_list || [];
    elements['na-boa-list'].innerHTML = naBoaBlocks.length === 0
        ? '<p class="py-4 text-center text-sm text-slate-400">Nenhum bloco na boa no momento.</p>'
        : naBoaBlocks.map((block) => `
            <div class="flex items-center justify-between gap-2 rounded-xl mb-1 px-3 py-2 text-sm ${block.missing === 0 ? 'bg-amber-200' : 'bg-amber-50'}">
                <span class="font-mono font-bold">${block.code}/${block.block}
                    <span class="font-sans font-normal text-slate-500">· ${block.prize}</span>
                </span>
                <span class="text-xs font-semibold text-amber-800">
                    ${block.missing === 0 ? 'COMPLETA — valide!' : 'Faltam ' + block.missing + ': ' + block.numbers.join(', ')}
                </span>
            </div>
        `).join('');
}

function render(nextState = state) {
    Object.assign(state, nextState);
    const prize = state.current_prize;
    elements['last-letter'].textContent = state.last?.letter ?? '—';
    elements['last-number'].textContent = state.last?.number ?? '--';
    elements['last-time'].textContent = state.last?.at ? `Sorteada às ${state.last.at}` : 'Aguardando a primeira pedra';
    elements['drawn-count'].textContent = state.drawn_count;
    elements['remaining-count'].textContent = state.remaining_count;
    elements['current-prize-name'].textContent = prize?.name ?? 'Todos os prêmios foram disputados';
    elements['current-prize-meta'].textContent = prize ? `${prize.position}/${prize.total} · ${prize.rule_label}` : '';
    elements['current-prize-description'].textContent = prize?.description ?? '';
    elements['current-prize-value'].textContent = prize?.estimated_value ?? '';
    elements['status-badge'].textContent = statusLabels[state.game.status] ?? state.game.status;
    elements['paused-banner'].classList.toggle('hidden', state.game.status !== 'paused');
    elements['start-btn'].classList.toggle('hidden', state.game.status !== 'setup');
    elements['pause-btn'].classList.toggle('hidden', state.game.status !== 'in_progress');
    elements['resume-btn'].classList.toggle('hidden', state.game.status !== 'paused');
    elements['finish-btn'].classList.toggle('hidden', !['in_progress', 'paused'].includes(state.game.status));
    elements['next-btn'].disabled = requestBusy || state.game.status !== 'in_progress' || !prize || state.remaining_count === 0;
    elements['next-btn'].textContent = requestBusy ? 'Sorteando no servidor…' : 'Sortear próxima pedra';

    // Bloco em disputa
    const block = state.current_block_in_dispute;
    if (block) {
        elements['current-block-in-dispute'].classList.remove('hidden');
        elements['block-in-dispute-label'].textContent = block.label;
        const metaParts = [];
        if (block.shares_prizes) {
            metaParts.push(`Disputa ${block.prize_count} prêmio(s)`);
        } else {
            metaParts.push('Bloco dedicado a este prêmio');
        }
        elements['block-in-dispute-meta'].textContent = metaParts.join(' · ');
    } else {
        elements['current-block-in-dispute'].classList.add('hidden');
    }

    renderHistory(elements.history, state, null, true);
    renderWinners();
    renderPrizes();
    renderCardsSummary();
    updateBoard(elements.board, state);
}

function showWinners(winners) {
    const details = elements['winner-overlay-details'];
    details.replaceChildren();
    winners.forEach((winner) => {
        appendTextElement(details, 'p', winner.prize_name ?? 'Prêmio', 'font-bold text-emerald-700');
        appendTextElement(details, 'p', `${winner.winner_name || 'Ganhador'} · ${winner.card_code}${winner.block ? ` / ${winner.block}` : ''}`);
    });
    const overlay = elements['winner-overlay'];
    overlay.classList.remove('hidden');
    overlay.classList.add('flex');
    clearTimeout(overlay._timer);
    overlay._timer = setTimeout(() => {
        overlay.classList.add('hidden');
        overlay.classList.remove('flex');
    }, 8000);
}

async function perform(url, fallbackMessage, button = null) {
    if (requestBusy) return { ok: false, data: {} };
    requestBusy = true;
    if (button) setLoading(button, true);
    render();
    try {
        const { ok, data } = await postJson(url);
        if (data.state) render(data.state);
        showAlert(data.message ?? (ok ? fallbackMessage : 'Não foi possível concluir a operação.'), ok ? 'success' : 'error');
        return { ok, data };
    } catch (error) {
        showAlert('Falha de comunicação com o servidor. O estado salvo será recuperado automaticamente.', 'error');
        return { ok: false, data: {} };
    } finally {
        requestBusy = false;
        if (button) setLoading(button, false);
        render();
    }
}

elements['next-btn'].addEventListener('click', async () => {
    const { ok, data } = await perform(`/games/${gameId}/online/draw`, 'Pedra sorteada.', elements['next-btn']);
    if (!ok) {
        playErrorBeep();
        return;
    }
    if (data.winners?.length) {
        playWinnerFanfare();
        showWinners(data.winners);
    } else {
        playSuccessChime();
    }
});

elements['start-btn'].addEventListener('click', async () => {
    const { ok } = await perform(`/games/${gameId}/start`, 'Sorteio iniciado.', elements['start-btn']);
    if (ok) window.location.reload();
});
elements['pause-btn'].addEventListener('click', () => perform(`/games/${gameId}/pause`, 'Sorteio pausado.', elements['pause-btn']));
elements['resume-btn'].addEventListener('click', () => perform(`/games/${gameId}/resume`, 'Sorteio retomado.', elements['resume-btn']));
// --- Modal confirmação finalizar rodada (UX-03) ---
const finishModal = elements['finish-modal'];
const finishReason = elements['finish-reason'];
const finishConfirm = elements['finish-confirm'];
const finishCancel = elements['finish-cancel'];

finishCancel?.addEventListener('click', () => finishModal.classList.add('hidden'));
finishModal?.addEventListener('click', (e) => { if (e.target === finishModal) finishModal.classList.add('hidden'); });

finishConfirm?.addEventListener('click', async () => {
    const reason = finishReason.value.trim();
    if (reason.length < 3) {
        finishReason.classList.add('ring-2', 'ring-red-400');
        finishReason.focus();
        return;
    }

    finishModal.classList.add('hidden');
    await perform(`/games/${gameId}/finish`, 'Rodada finalizada.', finishConfirm);
    finishReason.value = '';
});

finishReason?.addEventListener('input', () => finishReason.classList.remove('ring-2', 'ring-red-400'));

elements['finish-btn'].addEventListener('click', () => {
    finishModal.classList.remove('hidden');
    finishReason.focus();
});

// --- Som da tela (persistido no navegador) ---
function updateSoundToggle() {
    const soundToggle = elements['sound-toggle'];
    if (soundToggle) {
        soundToggle.textContent = isSoundEnabled() ? '🔊' : '🔇';
        soundToggle.title = isSoundEnabled() ? 'Desativar sons' : 'Ativar sons';
        soundToggle.classList.toggle('bg-slate-200', isSoundEnabled());
        soundToggle.classList.toggle('text-slate-700', isSoundEnabled());
        soundToggle.classList.toggle('bg-red-100', !isSoundEnabled());
        soundToggle.classList.toggle('text-red-700', !isSoundEnabled());
        soundToggle.classList.toggle('ring-2', !isSoundEnabled());
        soundToggle.classList.toggle('ring-red-300', !isSoundEnabled());
    }
}

elements['sound-toggle']?.addEventListener('click', () => {
    setSoundEnabled(!isSoundEnabled());
    updateSoundToggle();
});

updateSoundToggle();

// --- Limite de proximidade (cartelas na boa) — persiste no localStorage ---
const THRESHOLD_STORAGE_KEY = `bingo.threshold.${gameId}`;

// Inicializa threshold: usa valor do servidor (state) como fonte de verdade,
// localStorage apenas como fallback para preferência do usuário
const summary = state.cards_summary || {};
const serverThreshold = summary.threshold ?? 1;
const savedThreshold = localStorage.getItem(THRESHOLD_STORAGE_KEY);
const initialThreshold = savedThreshold ? parseInt(savedThreshold, 10) : serverThreshold;

if (elements['threshold-select']) {
    elements['threshold-select'].value = String(initialThreshold);
    // Se o valor do localStorage difere do servidor, sincroniza com servidor
    if (initialThreshold !== serverThreshold) {
        postJson(`/games/${gameId}/na-boa-threshold`, { threshold: initialThreshold });
    }
}

elements['threshold-select']?.addEventListener('change', async () => {
    const value = elements['threshold-select'].value;
    localStorage.setItem(THRESHOLD_STORAGE_KEY, value);

    const { ok, data } = await postJson(`/games/${gameId}/na-boa-threshold`, {
        threshold: parseInt(value, 10),
    });
    if (data.state) render(data.state);
    if (!ok) showAlert(data.message || 'Não foi possível atualizar o limite.', 'error');
});

let pollInterval = setInterval(async () => {
    if (requestBusy) return;
    try {
        const response = await fetch(`/games/${gameId}/state`, { headers: { Accept: 'application/json' } });
        if (response.ok) {
            const newState = await response.json();
            render(newState);
            // Parar polling se a partida foi finalizada
            if (newState.game?.status === 'finished') {
                clearInterval(pollInterval);
                // Mostrar banner de partida encerrada
                const pausedBanner = document.getElementById('paused-banner');
                if (pausedBanner) {
                    pausedBanner.textContent = 'Partida encerrada — atualização automática parada';
                    pausedBanner.classList.remove('hidden');
                }
            }
        }
    } catch (error) { /* O próximo polling tentará recuperar a sincronização. */ }
}, 5000);

// Criar painel de números (visual, não interativo)
createBoard(elements.board, state);

render();
