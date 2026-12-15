import { createBoard, updateBoard, renderHistory, playSuccessChime, playWinnerFanfare, isSoundEnabled, setSoundEnabled, setLoading } from './bingo.js';

const state = JSON.parse(document.getElementById('state-data').textContent);
const gameId = state.game.id;

const lastLetter = document.getElementById('last-letter');
const lastNumber = document.getElementById('last-number');
const board = document.getElementById('board');
const history = document.getElementById('history');
const prizeName = document.getElementById('prize-name');
const prizeRule = document.getElementById('prize-rule');
const prizePosition = document.getElementById('prize-position');
const remaining = document.getElementById('remaining-count');
const winnerOverlay = document.getElementById('winner-overlay');
const winnerMessage = document.getElementById('winner-message');
const waitingBanner = document.getElementById('waiting-banner');
const pausedBanner = document.getElementById('paused-banner');
const gameName = document.getElementById('game-name');
const fullscreenBtn = document.getElementById('fullscreen-btn');
const screenBlockInDispute = document.getElementById('screen-block-in-dispute');
const screenBlockLabel = document.getElementById('screen-block-label');
const screenBlockMeta = document.getElementById('screen-block-meta');
const winnersToggle = document.getElementById('winners-toggle');
let winnersVisible = true;

let lastSeenWinnerCount = state.winners.length;
let lastSeenDrawn = state.drawn.length;

function render(st) {
    Object.assign(state, st);
    gameName.textContent = state.game.name;

    lastLetter.textContent = state.last?.letter ?? '';
    lastNumber.textContent = state.last?.number ?? '--';
    lastLetter.classList.toggle('invisible', !state.last?.letter);

    updateBoard(board, state);
    renderHistory(history, state);
    remaining.textContent = state.remaining_count;

    prizeName.textContent = state.current_prize?.name ?? 'Todos os prêmios já foram ganhos';
    prizeRule.textContent = state.current_prize?.rule_label ?? '';
    prizePosition.textContent = state.current_prize
        ? `Prêmio ${state.current_prize.position} de ${state.current_prize.total}`
        : '';

    // Bloco em disputa
    const block = state.current_block_in_dispute;
    if (block) {
        screenBlockInDispute.classList.remove('hidden');
        screenBlockLabel.textContent = block.label;
        const metaParts = [];
        if (block.shares_prizes) {
            metaParts.push(`Disputa ${block.prize_count} prêmio(s)`);
        } else {
            metaParts.push('Bloco dedicado a este prêmio');
        }
        screenBlockMeta.textContent = metaParts.join(' · ');
    } else {
        screenBlockInDispute.classList.add('hidden');
    }

    const naBoaCount = document.getElementById('na-boa-count');
    if (naBoaCount) naBoaCount.textContent = state.cards_summary?.na_boa ?? 0;

    waitingBanner.classList.toggle('hidden', state.game.status !== 'setup');
    pausedBanner.classList.toggle('hidden', state.game.status !== 'paused');

    // Som de nova pedra
    if (state.drawn.length > lastSeenDrawn && state.game.status === 'in_progress') {
        playSuccessChime();
    }
    lastSeenDrawn = state.drawn.length;

    // Mensagem de ganhador validado (UX-07: respeita toggle)
    if (state.winners.length > lastSeenWinnerCount) {
        const winner = state.winners[state.winners.length - 1];
        winnerMessage.innerHTML = `
            <p class="text-xl font-black uppercase tracking-widest text-amber-300 sm:text-2xl">🏆 Temos um ganhador!</p>
            <p class="mt-3 text-3xl font-black sm:text-5xl">${winner.prize_name}</p>
            <p class="mt-4 text-xl font-bold text-white sm:text-3xl">Cartela ${winner.card_code}${winner.winner_name ? ' — ' + winner.winner_name : ''}</p>
        `;
        if (winnersVisible) {
            winnerOverlay.classList.remove('hidden');
            playWinnerFanfare();
            setTimeout(() => winnerOverlay.classList.add('hidden'), 12000);
        }
    }
    lastSeenWinnerCount = state.winners.length;
}

let pollInterval = null;

async function poll() {
    try {
        const response = await fetch(`/games/${gameId}/public-state${window.location.search}`, { headers: { Accept: 'application/json' } });
        if (response.ok) {
            const newState = await response.json();
            render(newState);
            // Parar polling se a partida foi finalizada
            if (newState.game?.status === 'finished' && pollInterval) {
                clearInterval(pollInterval);
                // Mostrar banner de partida encerrada
                const pausedBanner = document.getElementById('paused-banner');
                if (pausedBanner) {
                    pausedBanner.textContent = 'Partida encerrada — atualização automática parada';
                    pausedBanner.classList.remove('hidden');
                }
            }
        }
    } catch (e) { /* mantém o último estado conhecido */ }
}

fullscreenBtn?.addEventListener('click', () => {
    if (document.fullscreenElement) {
        document.exitFullscreen();
    } else {
        document.documentElement.requestFullscreen().catch(() => {});
    }
});

// --- Som do telão (persistido no navegador) ---
const soundToggle = document.getElementById('sound-toggle');

function updateSoundToggle() {
    if (soundToggle) {
        soundToggle.textContent = isSoundEnabled() ? '🔊' : '🔇';
        soundToggle.title = isSoundEnabled() ? 'Desativar sons' : 'Ativar sons';
    }
}

soundToggle?.addEventListener('click', () => {
    setSoundEnabled(!isSoundEnabled());
    updateSoundToggle();
});

updateSoundToggle();

// --- UX-07: Toggle ganhadores ---
function updateWinnersToggle() {
    if (winnersToggle) {
        winnersToggle.textContent = winnersVisible ? '🏆 Ocultar ganhadores' : '🏆 Mostrar ganhadores';
        winnersToggle.classList.toggle('bg-emerald-500', !winnersVisible);
        winnersToggle.classList.toggle('text-slate-900', !winnersVisible);
    }
}

winnersToggle?.addEventListener('click', () => {
    winnersVisible = !winnersVisible;
    updateWinnersToggle();
    // Re-render para aplicar visibilidade
    render(state);
});

updateWinnersToggle();

// Polling: o sistema é local/offline, então a latência é desprezível.
pollInterval = setInterval(poll, 2000);

createBoard(board, state);
render(state);
