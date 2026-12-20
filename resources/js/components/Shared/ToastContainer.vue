<template>
  <div
    ref="regionRef"
    class="toast-region"
    role="region"
    aria-label="Notifications"
    popover="manual"
  >
    <p class="sr-only">Annonces de notification</p>
    <div class="sr-only" aria-live="polite" aria-atomic="true">
      {{ latestAnnouncement }}
    </div>

    <TransitionGroup name="toast-slide" tag="div" class="toast-stack">
      <div
        v-for="item in state.toasts"
        :key="item.id"
        class="toast-item"
        :class="`toast-${item.type}`"
        @mouseenter="pauseToast(item.id)"
        @mouseleave="resumeToast(item.id, 2000)"
        @focusin="pauseToast(item.id)"
        @focusout="resumeToast(item.id, 2000)"
      >
        <div class="toast-icon" aria-hidden="true">
          <Icon :name="iconFor(item.type)" weight="fill" size="20" />
        </div>
        <div class="toast-body">{{ item.message }}</div>
        <button
          type="button"
          class="toast-close"
          aria-label="Fermer la notification"
          @click="dismissToast(item.id)"
        >
          <Icon name="PhX" weight="bold" size="16" />
        </button>
      </div>
    </TransitionGroup>
  </div>
</template>

<script setup>
import { ref, computed, watch } from 'vue';
import Icon from './Icon.vue';
import { useFeedback } from '../../composables/useFeedback';

const { state, dismissToast, pauseToast, resumeToast } = useFeedback();
const regionRef = ref(null);

const latestAnnouncement = computed(() => {
  const last = state.toasts[state.toasts.length - 1];
  return last ? last.message : '';
});

const iconFor = (type) => {
  switch (type) {
    case 'success': return 'PhCheckCircle';
    case 'error': return 'PhWarningCircle';
    case 'warning': return 'PhWarning';
    default: return 'PhInfo';
  }
};

watch(
  () => state.toasts.length,
  (len) => {
    const el = regionRef.value;
    if (!el || typeof el.showPopover !== 'function') return;
    try {
      if (len > 0 && !el.matches(':popover-open')) {
        el.showPopover();
      } else if (len === 0 && el.matches(':popover-open')) {
        el.hidePopover();
      }
    } catch {
      // Fallback CSS fixed positioning handles non-popover browsers
    }
  }
);
</script>

<style scoped>
.toast-region {
  position: fixed;
  inset: auto 1.25rem 1.25rem auto;
  margin: 0;
  padding: 0;
  border: none;
  background: transparent;
  overflow: visible;
  z-index: 9999;
  max-width: min(400px, calc(100vw - 2rem));
  pointer-events: none;
}

.toast-stack {
  display: flex;
  flex-direction: column;
  gap: 0.75rem;
}

.toast-item {
  pointer-events: auto;
  display: flex;
  align-items: flex-start;
  gap: 0.75rem;
  padding: 0.9rem 1rem;
  border-radius: 12px;
  background: var(--color-bg, #faf6ee);
  color: var(--color-text, #2c1e16);
  border: 1px solid var(--color-border, rgba(44, 30, 22, 0.2));
  border-left: 4px solid var(--color-primary, #721c24);
  box-shadow: 0 10px 28px rgba(0, 0, 0, 0.16);
  backdrop-filter: blur(10px);
  font-size: 0.98rem;
  line-height: 1.4;
}

.toast-success { border-left-color: #16a34a; }
.toast-success .toast-icon { color: #16a34a; }

.toast-error { border-left-color: #dc2626; }
.toast-error .toast-icon { color: #dc2626; }

.toast-warning { border-left-color: #d97706; }
.toast-warning .toast-icon { color: #d97706; }

.toast-info { border-left-color: #2563eb; }
.toast-info .toast-icon { color: #2563eb; }

.toast-icon {
  flex-shrink: 0;
  margin-top: 2px;
}

.toast-body {
  flex: 1;
  word-break: break-word;
}

.toast-close {
  flex-shrink: 0;
  background: transparent;
  border: none;
  color: var(--color-text-muted, #6e563a);
  padding: 0.2rem;
  border-radius: 6px;
  cursor: pointer;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  transition: background-color 0.15s ease, color 0.15s ease;
}

.toast-close:hover,
.toast-close:focus-visible {
  background: var(--color-primary-light, rgba(114, 28, 36, 0.08));
  color: var(--color-text, #2c1e16);
  outline: 2px solid var(--color-primary, #721c24);
  outline-offset: 1px;
}

.toast-slide-enter-active,
.toast-slide-leave-active {
  transition: opacity 0.22s ease, transform 0.22s ease;
}

.toast-slide-enter-from,
.toast-slide-leave-to {
  opacity: 0;
  transform: translateY(12px) scale(0.98);
}

@media (prefers-reduced-motion: reduce) {
  .toast-slide-enter-active,
  .toast-slide-leave-active {
    transition: none;
  }
}

.sr-only {
  position: absolute;
  width: 1px;
  height: 1px;
  padding: 0;
  margin: -1px;
  overflow: hidden;
  clip: rect(0, 0, 0, 0);
  white-space: nowrap;
  border: 0;
}
</style>
