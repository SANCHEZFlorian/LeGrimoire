import { reactive } from 'vue';

let nextToastId = 1;

const state = reactive({
  toasts: [],
  confirm: {
    open: false,
    title: 'Confirmation',
    message: '',
    confirmLabel: 'Confirmer',
    cancelLabel: 'Annuler',
    variant: 'danger', // 'danger' | 'primary'
    resolve: null,
  },
});

const toastTimers = new Map();

function announce(message) {
  if (typeof document !== 'undefined' && typeof document.ariaNotify === 'function') {
    try {
      document.ariaNotify(message);
    } catch {
      // Fallback via aria-live region in ToastContainer
    }
  }
}

export function dismissToast(id) {
  const timer = toastTimers.get(id);
  if (timer) {
    clearTimeout(timer);
    toastTimers.delete(id);
  }
  const idx = state.toasts.findIndex((t) => t.id === id);
  if (idx !== -1) {
    state.toasts.splice(idx, 1);
  }
}

export function pauseToast(id) {
  const timer = toastTimers.get(id);
  if (timer) {
    clearTimeout(timer);
    toastTimers.delete(id);
  }
}

export function resumeToast(id, duration = 2500) {
  const exists = state.toasts.some((t) => t.id === id);
  if (!exists) return;
  pauseToast(id);
  const timer = setTimeout(() => dismissToast(id), duration);
  toastTimers.set(id, timer);
}

export function pushToast(message, type = 'info', duration = 4500) {
  const id = nextToastId++;
  state.toasts.push({ id, message, type, duration });
  announce(message);

  if (duration > 0) {
    const timer = setTimeout(() => dismissToast(id), duration);
    toastTimers.set(id, timer);
  }
  return id;
}

export const toast = {
  success: (msg, duration = 4000) => pushToast(msg, 'success', duration),
  error: (msg, duration = 6000) => pushToast(msg, 'error', duration),
  warning: (msg, duration = 5000) => pushToast(msg, 'warning', duration),
  info: (msg, duration = 4500) => pushToast(msg, 'info', duration),
};

export function confirmAction(options) {
  const opts = typeof options === 'string' ? { message: options } : options;
  return new Promise((resolve) => {
    state.confirm.title = opts.title || 'Confirmation requise';
    state.confirm.message = opts.message || 'Voulez-vous vraiment continuer ?';
    state.confirm.confirmLabel = opts.confirmLabel || 'Confirmer';
    state.confirm.cancelLabel = opts.cancelLabel || 'Annuler';
    state.confirm.variant = opts.variant || 'danger';
    state.confirm.resolve = resolve;
    state.confirm.open = true;
  });
}

export function resolveConfirm(result) {
  const resolver = state.confirm.resolve;
  state.confirm.open = false;
  state.confirm.resolve = null;
  if (typeof resolver === 'function') {
    resolver(Boolean(result));
  }
}

export function useFeedback() {
  return {
    state,
    toast,
    dismissToast,
    pauseToast,
    resumeToast,
    confirmAction,
    resolveConfirm,
  };
}
