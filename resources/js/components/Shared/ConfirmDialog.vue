<template>
  <dialog
    ref="dialogRef"
    class="confirm-dialog"
    closedby="any"
    aria-labelledby="confirm-dialog-title"
    aria-describedby="confirm-dialog-desc"
    @close="onClose"
    @pointerdown="onPointerDown"
    @pointerup="onPointerUp"
  >
    <div class="confirm-card">
      <div class="confirm-header">
        <div class="confirm-icon" :class="`variant-${state.confirm.variant}`" aria-hidden="true">
          <Icon :name="state.confirm.variant === 'danger' ? 'PhWarning' : 'PhQuestion'" weight="duotone" size="26" />
        </div>
        <h1 id="confirm-dialog-title" class="confirm-title">{{ state.confirm.title }}</h1>
      </div>

      <p id="confirm-dialog-desc" class="confirm-message">{{ state.confirm.message }}</p>

      <form method="dialog" class="confirm-actions">
        <button type="submit" value="cancel" class="btn-cancel" autofocus>
          {{ state.confirm.cancelLabel }}
        </button>
        <button
          type="submit"
          value="confirm"
          class="btn-confirm"
          :class="`variant-${state.confirm.variant}`"
        >
          {{ state.confirm.confirmLabel }}
        </button>
      </form>
    </div>
  </dialog>
</template>

<script setup>
import { ref, watch } from 'vue';
import Icon from './Icon.vue';
import { useFeedback } from '../../composables/useFeedback';

const { state, resolveConfirm } = useFeedback();
const dialogRef = ref(null);
let pressedOutside = false;

watch(
  () => state.confirm.open,
  (isOpen) => {
    const dialog = dialogRef.value;
    if (!dialog) return;
    if (isOpen && !dialog.open) {
      dialog.returnValue = '';
      dialog.showModal();
    } else if (!isOpen && dialog.open) {
      dialog.close('cancel');
    }
  }
);

const onClose = () => {
  const dialog = dialogRef.value;
  if (!dialog) return;
  const accepted = dialog.returnValue === 'confirm';
  dialog.returnValue = '';
  resolveConfirm(accepted);
};

// Fallback light-dismiss pour les navigateurs sans support natif de closedby="any"
const isOutside = (e, dialog) => {
  const r = dialog.getBoundingClientRect();
  return e.clientX < r.left || e.clientX > r.right || e.clientY < r.top || e.clientY > r.bottom;
};

const onPointerDown = (e) => {
  if ('closedBy' in HTMLDialogElement.prototype) return;
  const dialog = dialogRef.value;
  if (dialog) pressedOutside = isOutside(e, dialog);
};

const onPointerUp = (e) => {
  if ('closedBy' in HTMLDialogElement.prototype) return;
  const dialog = dialogRef.value;
  if (dialog && pressedOutside && isOutside(e, dialog)) {
    dialog.close('cancel');
  }
  pressedOutside = false;
};
</script>

<style scoped>
.confirm-dialog {
  padding: 0;
  border: none;
  border-radius: 16px;
  background: transparent;
  max-width: min(440px, calc(100vw - 2rem));
  width: 100%;
  margin: auto;
  overflow: visible;
}

.confirm-dialog::backdrop {
  background: rgba(15, 10, 8, 0.6);
  backdrop-filter: blur(4px);
}

.confirm-card {
  background: var(--color-bg, #faf6ee);
  color: var(--color-text, #2c1e16);
  border: 1px solid var(--color-border, rgba(44, 30, 22, 0.2));
  border-radius: 16px;
  padding: 1.5rem;
  box-shadow: 0 20px 50px rgba(0, 0, 0, 0.3);
}

.confirm-header {
  display: flex;
  align-items: center;
  gap: 0.85rem;
  margin-bottom: 0.85rem;
}

.confirm-icon {
  width: 44px;
  height: 44px;
  border-radius: 12px;
  display: flex;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
}

.confirm-icon.variant-danger {
  background: rgba(220, 38, 38, 0.12);
  color: #dc2626;
}

.confirm-icon.variant-primary {
  background: var(--color-primary-light, rgba(114, 28, 36, 0.1));
  color: var(--color-primary, #721c24);
}

.confirm-title {
  font-size: 1.35rem;
  margin: 0;
  color: var(--color-primary, #721c24);
}

.confirm-message {
  margin: 0 0 1.5rem 0;
  color: var(--color-text, #2c1e16);
  line-height: 1.55;
  font-size: 1.02rem;
}

.confirm-actions {
  display: flex;
  justify-content: flex-end;
  gap: 0.75rem;
  flex-wrap: wrap;
}

.btn-cancel,
.btn-confirm {
  padding: 0.6rem 1.2rem;
  border-radius: 10px;
  font-size: 0.98rem;
  font-weight: 600;
  cursor: pointer;
  transition: transform 0.15s ease, background-color 0.15s ease, box-shadow 0.15s ease;
}

.btn-cancel {
  background: transparent;
  color: var(--color-text, #2c1e16);
  border: 1px solid var(--color-border, rgba(44, 30, 22, 0.25));
}

.btn-cancel:hover {
  background: var(--color-primary-light, rgba(114, 28, 36, 0.08));
}

.btn-confirm {
  border: none;
  color: #ffffff;
}

.btn-confirm.variant-danger {
  background: #dc2626;
}

.btn-confirm.variant-danger:hover {
  background: #b91c1c;
}

.btn-confirm.variant-primary {
  background: var(--color-primary, #721c24);
}

.btn-confirm.variant-primary:hover {
  background: var(--color-primary-hover, #5a151c);
}

.btn-cancel:focus-visible,
.btn-confirm:focus-visible {
  outline: 2px solid var(--color-primary, #721c24);
  outline-offset: 2px;
}
</style>
