import Swal from 'sweetalert2';
import 'sweetalert2/dist/sweetalert2.min.css';

const activeToasts = new Map();

const Toast = Swal.mixin({
    toast: true,
    position: 'top-end',
    showConfirmButton: false,
    showCloseButton: true,
    closeButtonAriaLabel: 'Fechar notificação',
    timer: 4500,
    timerProgressBar: true,
    customClass: {
        popup: 'bingo-toast',
        title: 'bingo-toast-title',
        closeButton: 'bingo-toast-close',
        timerProgressBar: 'bingo-toast-progress',
    },
});

function notify(type, message, options = {}) {
    if (!message) return Promise.resolve(null);

    const text = String(message);
    const key = `${type}:${text}`;
    if (activeToasts.has(key)) return activeToasts.get(key);

    const toast = Toast.fire({
        icon: type,
        title: text,
        timer: type === 'error' ? 6500 : 4500,
        ...options,
    });
    activeToasts.set(key, toast);
    toast.finally(() => activeToasts.delete(key));

    return toast;
}

export const notifySuccess = (message, options) => notify('success', message, options);
export const notifyError = (message, options) => notify('error', message, options);
export const notifyWarning = (message, options) => notify('warning', message, options);
export const notifyInfo = (message, options) => notify('info', message, options);

export function confirmAction({
    title = 'Confirmar ação',
    text = 'Deseja continuar?',
    confirmText = 'Confirmar',
    cancelText = 'Cancelar',
    destructive = false,
} = {}) {
    return Swal.fire({
        icon: destructive ? 'warning' : 'question',
        title,
        text,
        showCancelButton: true,
        confirmButtonText: confirmText,
        cancelButtonText: cancelText,
        confirmButtonAriaLabel: confirmText,
        cancelButtonAriaLabel: cancelText,
        reverseButtons: true,
        focusCancel: destructive,
        returnFocus: true,
        buttonsStyling: false,
        customClass: {
            popup: 'bingo-confirm',
            title: 'bingo-confirm-title',
            htmlContainer: 'bingo-confirm-text',
            actions: 'bingo-confirm-actions',
            confirmButton: destructive ? 'bingo-button bingo-button-danger' : 'bingo-button bingo-button-primary',
            cancelButton: 'bingo-button bingo-button-secondary',
        },
    });
}

export function notifyResponse(data, fallbackMessage = 'Não foi possível concluir a operação.') {
    if (!data) return notifyError(fallbackMessage);

    const message = data.message || fallbackMessage;
    const type = data.type || (data.success === false ? 'error' : 'success');

    return notify(type, message);
}

Object.assign(window, {
    notifySuccess,
    notifyError,
    notifyWarning,
    notifyInfo,
    confirmAction,
    notifyResponse,
    Swal,
});

document.addEventListener('submit', async (event) => {
    const form = event.target instanceof HTMLFormElement ? event.target : null;
    if (!form) return;

    const submitter = event.submitter instanceof HTMLElement
        ? event.submitter
        : form.querySelector('[type="submit"]');
    const confirmText = form.dataset.confirm
        ?? submitter?.dataset.confirm
        ?? null;

    if (!confirmText || form.dataset.confirmAccepted === 'true') return;

    event.preventDefault();
    const result = await confirmAction({
        title: form.dataset.confirmTitle ?? submitter?.dataset.confirmTitle ?? 'Confirma esta ação?',
        text: confirmText,
        confirmText: form.dataset.confirmButton ?? submitter?.dataset.confirmButton ?? 'Confirmar',
        cancelText: form.dataset.cancelButton ?? submitter?.dataset.cancelButton ?? 'Cancelar',
        destructive: (form.dataset.confirmDestructive ?? submitter?.dataset.confirmDestructive ?? 'true') !== 'false',
    });

    if (result.isConfirmed) {
        form.dataset.confirmAccepted = 'true';
        HTMLFormElement.prototype.submit.call(form);
    }
});
