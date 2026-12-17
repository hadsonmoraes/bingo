import { createBoard, updateBoard, renderHistory, playErrorBeep, playSuccessChime, postJson, isSoundEnabled, setSoundEnabled, setLoading } from './bingo.js';

const state = JSON.parse(document.getElementById('state-data').textContent);
const gameId = state.game.id;
const playingStatuses = ['in_progress', 'paused', 'finished'];

// --- Elementos ---
const keypad = document.getElementById('keypad');
const alertBox = document.getElementById('alert-box');
const board = document.getElementById('board');
const history = document.getElementById('history');
const lastDisplay = document.getElementById('last-display');
const lastLetter = document.getElementById('last-letter');
const lastNumber = document.getElementById('last-number');
const drawnCount = document.getElementById('drawn-count');
const remainingCount = document.getElementById('remaining-count');
const pauseBtn = document.getElementById('pause-btn');
const resumeBtn = document.getElementById('resume-btn');
const finishBtn = document.getElementById('finish-btn');
const startBtn = document.getElementById('start-btn');
const undoModal = document.getElementById('undo-modal');
const undoReason = document.getElementById('undo-reason');
const undoConfirm = document.getElementById('undo-confirm');
const undoCancel = document.getElementById('undo-cancel');
const undoTarget = document.getElementById('undo-target');
const pausedOverlay = document.getElementById('paused-overlay');
const winnerPanel = document.getElementById('winner-panel');
const cardCodeInput = document.getElementById('card-code');
const prizeSelect = document.getElementById('prize-select');
const winnerNameInput = document.getElementById('winner-name');
const validateBtn = document.getElementById('validate-btn');
const winnersList = document.getElementById('winners-list');
const currentPrizeName = document.getElementById('current-prize-name');
const soundToggle = document.getElementById('sound-toggle');
const prizeBadge = document.getElementById('prize-badge');
const prizeBadgeName = document.getElementById('prize-badge-name');
const prizeBadgeMeta = document.getElementById('prize-badge-meta');
const advanceBtn = document.getElementById('advance-btn');
const advanceModal = document.getElementById('advance-modal');
const advanceFrom = document.getElementById('advance-from');
const advanceTo = document.getElementById('advance-to');
const thresholdSelect = document.getElementById('threshold-select');
const naBoaList = document.getElementById('na-boa-list');
const csInPlay = document.getElementById('cs-in-play');
const csBlocksInPlay = document.getElementById('cs-blocks-in-play');
const csNaBoa = document.getElementById('cs-na-boa');
const csNaBoaBlocks = document.getElementById('cs-na-boa-blocks');
const csFar = document.getElementById('cs-far');
const csWinners = document.getElementById('cs-winners');
const csWinningBlocks = document.getElementById('cs-winning-blocks');
const csCancelled = document.getElementById('cs-cancelled');
const winnerOverlay = document.getElementById('winner-overlay');
const winnerOverlayDetails = document.getElementById('winner-overlay-details');
const winnerUndoModal = document.getElementById('winner-undo-modal');
const winnerUndoReason = document.getElementById('winner-undo-reason');
const winnerUndoConfirm = document.getElementById('winner-undo-confirm');
const winnerUndoCancel = document.getElementById('winner-undo-cancel');
const scanBtn = document.getElementById('scan-btn');
const scanModal = document.getElementById('scan-modal');
const scanVideo = document.getElementById('scan-video');
const scanStatus = document.getElementById('scan-status');
const scanCancel = document.getElementById('scan-cancel');

let entry = '';
let pendingWinnerId = null;

// Criar painel inicial no Keyboard
if (keypad) {
    createBoard(keypad, state);
}

// --- Keyboard de números clicável ---
if (keypad) {
    keypad.addEventListener('click', (e) => {
        const cell = e.target.closest('[data-number]');
        if (!cell) return;
        if (state.game.status !== 'in_progress') return;
        const n = parseInt(cell.dataset.number, 10);
        if (state.drawn && state.drawn.includes(n)) {
            // UX-02: Shake animation + alerta
            cell.classList.add('animate-shake');
            cell.addEventListener('animationend', () => cell.classList.remove('animate-shake'), { once: true });
            showAlert('Este número já foi sorteado.', 'error');
            playErrorBeep();
            return;
        }
        entry = String(n).padStart(2, '0');
        confirmDraw();
    });
}

// --- Renderização ---
function render(st) {
    Object.assign(state, st);
    updateBoard(keypad, state);
    renderHistory(history, state, null, true);

    lastDisplay.classList.toggle('opacity-30', !state.last);
    lastLetter.textContent = state.last?.letter ?? '—';
    lastNumber.textContent = state.last?.number ?? '--';
    drawnCount.textContent = state.drawn_count;
    remainingCount.textContent = state.remaining_count;

    const status = state.game.status;
    startBtn?.classList.toggle('hidden', status !== 'setup');
    pauseBtn?.classList.toggle('hidden', status !== 'in_progress');
    resumeBtn?.classList.toggle('hidden', status !== 'paused');
    finishBtn?.classList.toggle('hidden', !['in_progress', 'paused'].includes(status));
    pausedOverlay?.classList.toggle('hidden', status !== 'paused');
    // desabilita visualmente números do painel; createBoard/updateBoard já controla estados
    winnerPanel?.classList.toggle('hidden', !['in_progress', 'paused'].includes(status));

    // Seletor de prêmios — inclui os já ganhos (empates são permitidos),
    // marcados com o nome/cartela do primeiro ganhador validado.
    if (prizeSelect) {
        const current = prizeSelect.value;
        prizeSelect.innerHTML = '<option value="">Selecione o prêmio…</option>' + state.prizes
            .map((p) => {
                const label = p.winner
                    ? `${p.name} — ${p.rule_label} (✓ ${p.winner.name || p.winner.card_code || 'ganhador'})`
                    : `${p.name} — ${p.rule_label}`;
                return `<option value="${p.id}">${label}</option>`;
            })
            .join('');
        if ([...prizeSelect.options].some((o) => o.value === current)) prizeSelect.value = current;
    }

    currentPrizeName.textContent = state.current_prize
        ? `Prêmio ${state.current_prize.position ?? '?'}/${state.current_prize.total ?? '?'} — ${state.current_prize.name} (${state.current_prize.rule_label})`
        : 'Todos os prêmios já foram ganhos';

    // Destaque do prêmio em disputa no painel principal
    if (prizeBadge) {
        const hasPrize = Boolean(state.current_prize);
        prizeBadge.classList.toggle('hidden', !hasPrize);
        prizeBadge.classList.toggle('flex', hasPrize);
        if (hasPrize) {
            prizeBadgeName.textContent = state.current_prize.name;
            prizeBadgeMeta.textContent = `${state.current_prize.position}/${state.current_prize.total} · ${state.current_prize.rule_label}`;
        }
    }

    advanceBtn?.classList.toggle('hidden', !state.next_prize);

    if (winnersList) {
        winnersList.innerHTML = state.winners.map((w) => `
            <li class="flex items-center justify-between gap-2 rounded-lg bg-emerald-50 px-3 py-2 text-sm">
                <span><strong>${w.prize_name}</strong> · cartela ${w.card_code}${w.block ? ' · bloco ' + w.block : ''}${w.winner_name ? ' · ' + w.winner_name : ''}</span>
                <span class="flex items-center gap-2">
                    <span class="text-slate-500">${w.validated_at}</span>
                    <button data-winner-undo="${w.id}" title="Desfazer validação (ex.: cartela não vendida)"
                            class="rounded-lg bg-red-100 px-2 py-1 text-xs font-semibold text-red-700 hover:bg-red-200">Desfazer</button>
                </span>
            </li>
        `).join('');
    }

    // Painel de cartelas e blocos na boa — contabilizações separadas:
    // uma cartela física com N blocos continua sendo UMA cartela.
    const summary = state.cards_summary || {};
    if (csInPlay) {
        csInPlay.textContent = summary.total_in_play ?? 0;
        csBlocksInPlay.textContent = summary.blocks_in_play ?? 0;
        csNaBoa.textContent = summary.na_boa ?? 0;
        csNaBoaBlocks.textContent = summary.na_boa_blocks ?? 0;
        csFar.textContent = summary.far ?? 0;
        csWinners.textContent = summary.winners ?? 0;
        csWinningBlocks.textContent = summary.winning_blocks ?? 0;
        csCancelled.textContent = summary.cancelled ?? 0;

        if (thresholdSelect && document.activeElement !== thresholdSelect) {
            thresholdSelect.value = String(summary.threshold ?? 1);
        }

        const naBoaBlocks = summary.na_boa_blocks_list || [];
        naBoaList.innerHTML = naBoaBlocks.length === 0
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
}

function showAlert(message, type) {
    if (!alertBox) return;
    alertBox.textContent = message;
    alertBox.className = 'rounded-xl px-4 py-3 font-semibold ' + (type === 'error'
        ? 'bg-red-100 text-red-800 ring-2 ring-red-300 animate-pulse'
        : 'bg-emerald-100 text-emerald-800');
    alertBox.classList.remove('hidden');
    clearTimeout(alertBox._timer);
    alertBox._timer = setTimeout(() => alertBox.classList.add('hidden'), 5000);
}

// --- Ganhador completo pendente de validação ---
// Um bloco com missing === 0 em na_boa_blocks_list significa que a cartela
// já cumpre a regra do prêmio, mas o ganhador ainda não foi validado. O
// operador precisa ser avisado antes de registrar a próxima pedra para não
// "deixar passar" o vencedor.
function findUnvalidatedWinnerBlock() {
    const summary = state.cards_summary || {};
    const blocks = summary.na_boa_blocks_list || [];
    const wonPrizes = new Set((state.winners || []).map((winner) => winner.prize_name));

    return blocks.find((block) => block.missing === 0 && !wonPrizes.has(block.prize)) || null;
}

// --- Confirmar pedra ---
async function confirmDraw() {
    if (!entry) {
        showAlert('Selecione um número no painel.', 'error');
        playErrorBeep();
        return;
    }

    // Aviso obrigatório: existe bloco completo (possível ganhador) que ainda
    // não foi validado. Sem confirmar o alerta, a pedra não é registrada.
    const pendingWinner = findUnvalidatedWinnerBlock();
    if (pendingWinner) {
        const proceed = await window.confirmAction({
            title: 'Ganhador pendente de validação',
            text: `A cartela ${pendingWinner.code}/${pendingWinner.block} está completa para o prêmio "${pendingWinner.prize}" e ainda não foi validada. Valide pelo painel "Verificar ganhador" ou cancele para não registrar esta pedra.`,
            confirmText: 'Registrar pedra mesmo assim',
            cancelText: 'Cancelar',
            destructive: true,
        });

        if (!proceed.isConfirmed) {
            entry = '';
            return;
        }
    }

    const number = parseInt(entry, 10);
    entry = '';

    const { ok, data } = await postJson(`/games/${gameId}/draws`, { number });

    if (!ok) {
        showAlert(data.message || 'Não foi possível registrar a pedra.', 'error');
        if (data.code === 'duplicate') playErrorBeep();
        if (data.state) render(data.state);
        return;
    }

    playSuccessChime();
    render(data.state);
}

// --- Desfazer último registro ---
let undoModalOpen = false;

undoBtnSetup();
function undoBtnSetup() {
    const btn = document.getElementById('undo-btn');
    if (!btn) return;

    btn.addEventListener('click', () => {
        if (!state.last) {
            showAlert('Não há pedras registradas para desfazer.', 'error');
            return;
        }
        undoTarget.textContent = state.last.letter
            ? `${state.last.letter} · ${state.last.number}`
            : `${state.last.number}`;
        undoReason.value = '';
        undoModal.classList.remove('hidden');
        undoModalOpen = true;
        undoReason.focus();
    });
}

undoCancel.addEventListener('click', () => undoModal.classList.add('hidden'));
undoModal.addEventListener('click', (e) => { if (e.target === undoModal) undoModal.classList.add('hidden'); });

undoConfirm.addEventListener('click', async () => {
    const reason = undoReason.value.trim();
    if (reason.length < 3) {
        undoReason.classList.add('ring-2', 'ring-red-400');
        undoReason.focus();
        return;
    }

    setLoading(undoConfirm, true);
    const { ok, data } = await postJson(`/games/${gameId}/draws/undo`, { reason });
    setLoading(undoConfirm, false);

    if (!ok) {
        showAlert(data.message || 'Não foi possível desfazer o registro.', 'error');
        undoModal.classList.add('hidden');
        return;
    }

    undoModal.classList.add('hidden');
    showAlert(data.message, 'success');
    render(data.state);
});

undoReason.addEventListener('input', () => undoReason.classList.remove('ring-2', 'ring-red-400'));

// --- Pausar / retomar / encerrar / iniciar ---
async function lifecycle(url, message, button = null) {
    if (button) setLoading(button, true);
    const { ok, data } = await postJson(url);
    if (data.state) render(data.state);
    showAlert(data.message || message, ok ? 'success' : 'error');
    if (button) setLoading(button, false);
}

pauseBtn?.addEventListener('click', () => lifecycle(`/games/${gameId}/pause`, 'Partida pausada.', pauseBtn));
resumeBtn?.addEventListener('click', () => lifecycle(`/games/${gameId}/resume`, 'Partida retomada.', resumeBtn));
startBtn?.addEventListener('click', async () => {
    setLoading(startBtn, true);
    const { ok, data } = await postJson(`/games/${gameId}/start`);
    if (ok) window.location.reload();
    setLoading(startBtn, false);
});
finishBtn?.addEventListener('click', () => {
    finishModal.classList.remove('hidden');
    finishReason.focus();
});

// --- Modal confirmação encerrar partida (UX-03) ---
const finishModal = document.getElementById('finish-modal');
const finishReason = document.getElementById('finish-reason');
const finishConfirm = document.getElementById('finish-confirm');
const finishCancel = document.getElementById('finish-cancel');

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
    setLoading(finishConfirm, true);
    await lifecycle(`/games/${gameId}/finish`, 'Partida encerrada.', finishConfirm);
    setLoading(finishConfirm, false);
    finishReason.value = '';
});

finishReason?.addEventListener('input', () => finishReason.classList.remove('ring-2', 'ring-red-400'));

// --- Validação de ganhador ---
validateBtn?.addEventListener('click', async () => {
    const cardCode = cardCodeInput.value.trim().toUpperCase();
    const prizeId = prizeSelect.value;

    if (!cardCode || !prizeId) {
        showAlert('Informe o código da cartela e selecione o prêmio.', 'error');
        return;
    }

    setLoading(validateBtn, true);
    const { ok, data } = await postJson(`/games/${gameId}/winners/validate`, {
        card_code: cardCode,
        prize_id: prizeId,
        winner_name: winnerNameInput.value.trim() || null,
    });
    setLoading(validateBtn, false);

    showAlert(data.message, ok ? 'success' : 'error');
    if (ok) {
        cardCodeInput.value = '';
        winnerNameInput.value = '';
        prizeSelect.value = '';
        playSuccessChime();
        showWinnerOverlay(data.winner);
        if (data.state) render(data.state);
    }
});

// --- Anúncio "TEMOS UM GANHADOR!" ---
function showWinnerOverlay(winner) {
    if (!winnerOverlay || !winner) return;

    winnerOverlayDetails.innerHTML = `
        ${winner.name ? `<p class="font-bold">${winner.name}</p>` : ''}
        <p>Cartela <strong>${winner.card_code}</strong>${winner.block ? ' · bloco <strong>' + winner.block + '</strong>' : ''}</p>
        <p>Prêmio: <strong>${winner.prize}</strong> (${winner.rule_label})</p>
        <p class="text-sm text-slate-500">${winner.validated_at}</p>
    `;
    winnerOverlay.classList.remove('hidden');
    winnerOverlay.classList.add('flex');

    clearTimeout(winnerOverlay._timer);
    winnerOverlay._timer = setTimeout(() => {
        winnerOverlay.classList.add('hidden');
        winnerOverlay.classList.remove('flex');
    }, 8000);
}

// --- Escanear QR da cartela com a câmera ---
// Usa a BarcodeDetector do navegador (sem dependências). Requer contexto
// seguro: HTTPS ou acesso via localhost — na rede local via HTTP a câmera
// fica bloqueada pelo próprio navegador; nesse caso, digite o código ou
// use um leitor USB (que funciona como teclado).
let scanStream = null;
let scanDetector = null;
let scanActive = false;

function extractCardCode(raw) {
    // Aceita o código puro (C-0001) ou a URL completa do QR impresso
    const value = String(raw || '').trim();
    if (!value.includes('/')) {
        return value;
    }

    const path = value.split('?')[0].split('#')[0];

    return path.substring(path.lastIndexOf('/') + 1);
}

function closeScan() {
    scanActive = false;
    scanStream?.getTracks().forEach((track) => track.stop());
    scanStream = null;
    scanModal.classList.add('hidden');
}

async function scanLoop() {
    if (!scanActive) {
        return;
    }

    try {
        const codes = await scanDetector.detect(scanVideo);
        const code = codes.length > 0 ? extractCardCode(codes[0].rawValue) : '';

        if (code) {
            cardCodeInput.value = code;
            closeScan();
            playSuccessChime();
            prizeSelect.focus();

            return;
        }
    } catch (e) { /* tenta de novo no próximo ciclo */ }

    setTimeout(scanLoop, 250);
}

scanBtn?.addEventListener('click', async () => {
    // UX-05: Aviso para HTTP (não localhost)
    const isLocalhost = location.hostname === 'localhost' || location.hostname === '127.0.0.1';
    const isSecure = location.protocol === 'https:';
    if (!isLocalhost && !isSecure) {
        if (!confirm('⚠️ A câmera só funciona em HTTPS ou localhost.\n\nVocê está em HTTP — o navegador bloqueará o acesso à câmera.\n\nOpções:\n• Use HTTPS (certificado válido)\n• Acesse via localhost\n• Digite o código manualmente\n\nDeseja tentar mesmo assim?')) {
            return;
        }
    }

    if (!('BarcodeDetector' in window) || !navigator.mediaDevices) {
        showAlert('Este navegador não suporta leitura de QR pela câmera. Digite o código ou use um leitor USB.', 'error');

        return;
    }

    try {
        scanStream = await navigator.mediaDevices.getUserMedia({ video: { facingMode: 'environment' } });
    } catch (e) {
        showAlert('Não foi possível acessar a câmera — o navegador exige HTTPS ou acesso via localhost.', 'error');

        return;
    }

    scanDetector ??= new BarcodeDetector({ formats: ['qr_code'] });
    scanVideo.srcObject = scanStream;
    scanModal.classList.remove('hidden');
    scanStatus.textContent = 'Aponte a câmera para o QR Code da cartela…';
    scanActive = true;
    setTimeout(scanLoop, 300);
});

scanCancel?.addEventListener('click', closeScan);

// --- Desfazer validação de ganhador (ex.: cartela não vendida) ---
winnersList?.addEventListener('click', (e) => {
    const btn = e.target.closest('[data-winner-undo]');
    if (!btn) return;

    pendingWinnerId = btn.dataset.winnerUndo;
    winnerUndoReason.value = '';
    winnerUndoModal.classList.remove('hidden');
    winnerUndoReason.focus();
});

winnerUndoCancel?.addEventListener('click', () => winnerUndoModal.classList.add('hidden'));
winnerUndoModal?.addEventListener('click', (e) => {
    if (e.target === winnerUndoModal) winnerUndoModal.classList.add('hidden');
});

winnerUndoConfirm?.addEventListener('click', async () => {
    const reason = winnerUndoReason.value.trim();
    if (reason.length < 3) {
        winnerUndoReason.classList.add('ring-2', 'ring-red-400');
        winnerUndoReason.focus();
        return;
    }

    setLoading(winnerUndoConfirm, true);
    const { ok, data } = await postJson(`/games/${gameId}/winners/${pendingWinnerId}/undo`, { reason });
    setLoading(winnerUndoConfirm, false);

    if (!ok) {
        showAlert(data.message || 'Não foi possível desfazer a validação.', 'error');
        winnerUndoModal.classList.add('hidden');
        return;
    }

    winnerUndoModal.classList.add('hidden');
    showAlert(data.message, 'success');
    if (data.state) render(data.state);
});

winnerUndoReason?.addEventListener('input', () => winnerUndoReason.classList.remove('ring-2', 'ring-red-400'));

// --- Avançar prêmio em disputa ---
advanceBtn?.addEventListener('click', () => {
    if (!state.next_prize) return;

    advanceFrom.textContent = state.current_prize
        ? `${state.current_prize.name} (${state.current_prize.rule_label})`
        : '—';
    advanceTo.textContent = `${state.next_prize.name} (${state.next_prize.rule_label})`;
    advanceModal?.classList.remove('hidden');
});

document.getElementById('advance-cancel')?.addEventListener('click', () => advanceModal?.classList.add('hidden'));
advanceModal?.addEventListener('click', (e) => {
    if (e.target === advanceModal) advanceModal.classList.add('hidden');
});

document.getElementById('advance-confirm')?.addEventListener('click', async () => {
    const advanceConfirmBtn = document.getElementById('advance-confirm');
    setLoading(advanceConfirmBtn, true);
    const { ok, data } = await postJson(`/games/${gameId}/prizes/advance`);
    setLoading(advanceConfirmBtn, false);

    advanceModal.classList.add('hidden');
    showAlert(data.message || (ok ? 'Prêmio avançado.' : 'Não foi possível avançar o prêmio.'), ok ? 'success' : 'error');
    if (data.state) render(data.state);
});

// --- Som da tela (persistido no navegador) ---
function updateSoundToggle() {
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

soundToggle?.addEventListener('click', () => {
    setSoundEnabled(!isSoundEnabled());
    updateSoundToggle();
});

updateSoundToggle();

// --- Limite de proximidade (cartelas na boa) — UX-06: persiste no localStorage ---
const THRESHOLD_STORAGE_KEY = `bingo.threshold.${gameId}`;

// Inicializa threshold: usa valor do servidor (state) como fonte de verdade,
// localStorage apenas como fallback para preferência do usuário
const summary = state.cards_summary || {};
const serverThreshold = summary.threshold ?? 1;
const savedThreshold = localStorage.getItem(THRESHOLD_STORAGE_KEY);
const initialThreshold = savedThreshold ? parseInt(savedThreshold, 10) : serverThreshold;

if (thresholdSelect) {
    thresholdSelect.value = String(initialThreshold);
    // Se o valor do localStorage difere do servidor, sincroniza com servidor
    if (initialThreshold !== serverThreshold) {
        postJson(`/games/${gameId}/na-boa-threshold`, { threshold: initialThreshold });
    }
}

thresholdSelect?.addEventListener('change', async () => {
    const value = thresholdSelect.value;
    localStorage.setItem(THRESHOLD_STORAGE_KEY, value);

    const { ok, data } = await postJson(`/games/${gameId}/na-boa-threshold`, {
        threshold: parseInt(value, 10),
    });
    if (data.state) render(data.state);
    if (!ok) showAlert(data.message || 'Não foi possível atualizar o limite.', 'error');
});

// --- Polling leve para manter a tela do operador sincronizada ---
let pollInterval = setInterval(async () => {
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
                    pausedBanner.classList.remove('bg-amber-100', 'text-amber-800');
                    pausedBanner.classList.add('bg-slate-800', 'text-slate-300');
                }
            }
        }
    } catch (e) { /* offline momentâneo — mantém o estado atual */ }
}, 5000);

render(state);
