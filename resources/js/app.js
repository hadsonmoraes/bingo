import './notifications.js';

// Exportações de PDF em fila — painel na página de cartelas.// Lotes grandes são gerados fora da requisição HTTP; o painel acompanha
// o andamento via polling e só continua atualizando enquanto houver
// exportações pendentes.

const pdfExportsPanel = document.getElementById('pdf-exports-panel');

const statusBadgeStyles = {
    pending: 'bg-slate-100 text-slate-600',
    processing: 'bg-amber-100 text-amber-800 animate-pulse',
    completed: 'bg-emerald-100 text-emerald-700',
    failed: 'bg-red-100 text-red-700',
};

function pdfExportRow(item) {
    const badgeClass = statusBadgeStyles[item.status] ?? statusBadgeStyles.pending;

    return `
        <li class="flex flex-wrap items-center gap-3 py-2.5 text-sm">
            <span class="rounded-full px-2.5 py-0.5 text-xs font-bold ${badgeClass}">${item.status_label}</span>
            <span class="font-semibold">${item.cards_count} cartela(s)</span>
            <span class="text-slate-500">${item.created_at ?? ''}</span>
            ${item.status === 'failed' && item.error
                ? `<span class="text-xs text-red-600" title="${item.error.replace(/"/g, '&quot;')}">Erro: ${item.error}</span>`
                : ''}
            <span class="ml-auto flex items-center gap-2">
                ${item.download_url
                    ? `<a href="${item.download_url}" class="rounded-lg bg-red-700 px-3 py-1 text-xs font-semibold text-white hover:bg-red-600">⬇ Baixar</a>`
                    : ''}
                <form method="POST" action="${item.destroy_url}" class="inline"
                      data-confirm="Remover esta exportação${item.file_name ? ' (o arquivo será apagado)' : ''}?">
                    <input type="hidden" name="_method" value="DELETE">
                    <input type="hidden" name="_token" value="${document.querySelector('meta[name=csrf-token]').content}">
                    <button class="rounded-lg bg-slate-200 px-3 py-1 text-xs font-semibold text-slate-700 hover:bg-slate-300">Remover</button>
                </form>
            </span>
        </li>
    `;
}

async function pollPdfExports(url, followUp) {
    // O painel de exportações só existe na página de cartelas; sem ele,
    // não há o que acompanhar (e nada a requisitar).
    if (!url) {
        return;
    }

    try {
        const response = await fetch(url, { headers: { Accept: 'application/json' } });
        if (!response.ok) {
            return;
        }

        const { exports } = await response.json();
        const list = document.getElementById('pdf-exports-list');

        if (exports.length === 0) {
            pdfExportsPanel.classList.add('hidden');

            return;
        }

        pdfExportsPanel.classList.remove('hidden');
        list.innerHTML = exports.map(pdfExportRow).join('');

        // Continua atualizando apenas enquanto algo está na fila.
        const pending = exports.some((item) => item.status === 'pending' || item.status === 'processing');
        if (pending && followUp) {
            setTimeout(() => pollPdfExports(url, true), 3000);
        }
    } catch (e) { /* mantém o último estado conhecido */ }
}

pdfExportsPanel?.addEventListener('click', (event) => {
    // Reagenda o polling depois de ações no painel (ex.: remover exportação)
    if (event.target.matches('button, a')) {
        setTimeout(() => pollPdfExports(pdfExportsPanel.dataset.pollUrl, true), 500);
    }
});

if (pdfExportsPanel?.dataset.pollUrl) {
    pollPdfExports(pdfExportsPanel.dataset.pollUrl, true);
}

// Geração de lotes grandes de cartelas pela fila — acompanha o lote
// até a última cartela e recarrega a lista quando termina.
const cardsGenerationPanel = document.getElementById('cards-generation-panel');

async function pollCardsGeneration() {
    if (!cardsGenerationPanel) {
        return;
    }

    const { pollUrl, batch, quantity } = cardsGenerationPanel.dataset;
    const total = Number(quantity);

    try {
        const response = await fetch(`${pollUrl}?batch=${batch}`, { headers: { Accept: 'application/json' } });
        if (response.ok) {
            const { generated } = await response.json();
            const progress = document.getElementById('cards-generation-progress');

            progress.textContent = `${generated} de ${total} cartela(s) gerada(s)…`;

            if (generated >= total) {
                progress.textContent = `Lote ${batch} concluído: ${total} cartela(s) gerada(s).`;
                setTimeout(() => window.location.reload(), 800);

                return;
            }
        }
    } catch (e) { /* mantém o último estado conhecido */ }

    setTimeout(pollCardsGeneration, 2000);
}

pollCardsGeneration();

if ('serviceWorker' in navigator) {
    window.addEventListener('load', () => {
        navigator.serviceWorker.register('/sw.js').catch(() => {
            // O aplicativo continua funcional sem PWA em navegadores sem suporte.
        });
    });
}

function updateConnectionStatus() {
    let banner = document.getElementById('connection-status-banner');

    if (!banner) {
        banner = document.createElement('div');
        banner.id = 'connection-status-banner';
        banner.setAttribute('role', 'status');
        banner.className = 'fixed inset-x-3 bottom-3 z-[70] hidden rounded-xl px-4 py-3 text-center text-sm font-bold shadow-xl';
        document.body.appendChild(banner);
    }

    if (navigator.onLine) {
        banner.classList.add('hidden');
        banner.className = 'fixed inset-x-3 bottom-3 z-[70] hidden rounded-xl px-4 py-3 text-center text-sm font-bold shadow-xl';
    } else {
        banner.className = 'fixed inset-x-3 bottom-3 z-[70] rounded-xl bg-red-600 px-4 py-3 text-center text-sm font-bold text-white shadow-xl';
        banner.textContent = 'Sem conexao: o sistema nao pode confirmar sorteios ou validacoes.';
    }
}

window.addEventListener('online', updateConnectionStatus);
window.addEventListener('offline', updateConnectionStatus);
updateConnectionStatus();

document.addEventListener('change', (event) => {
    const field = event.target instanceof HTMLElement ? event.target : null;

    if (field?.matches('[data-submit-on-change]')) {
        field.closest('form')?.requestSubmit();
    }
});

document.addEventListener('click', (event) => {
    const action = event.target instanceof Element
        ? event.target.closest('[data-action="print"]')
        : null;

    if (action) {
        window.print();
    }
});

document.addEventListener('click', (event) => {
    const toggle = event.target instanceof Element
        ? event.target.closest('[data-password-toggle]')
        : null;

    if (!(toggle instanceof HTMLButtonElement)) {
        return;
    }

    const input = document.getElementById(toggle.dataset.passwordToggle);
    if (!(input instanceof HTMLInputElement)) {
        return;
    }

    const isVisible = input.type === 'password';

    input.type = isVisible ? 'text' : 'password';
    toggle.setAttribute('aria-pressed', String(isVisible));
    toggle.setAttribute('aria-label', isVisible ? toggle.dataset.hideLabel : toggle.dataset.showLabel);
    toggle.querySelector('[data-eye-open]')?.classList.toggle('hidden', !isVisible);
    toggle.querySelector('[data-eye-closed]')?.classList.toggle('hidden', isVisible);
});

document.addEventListener('submit', (event) => {
    const form = event.target;
    if (!(form instanceof HTMLFormElement) || !form.matches('[data-auth-form]')) {
        return;
    }

    if (form.dataset.submitting === 'true') {
        event.preventDefault();

        return;
    }

    const submitButton = form.querySelector('[data-loading-button]');
    if (!(submitButton instanceof HTMLButtonElement)) {
        return;
    }

    form.dataset.submitting = 'true';
    submitButton.disabled = true;
    submitButton.classList.add('loading');
    submitButton.setAttribute('aria-busy', 'true');
});
