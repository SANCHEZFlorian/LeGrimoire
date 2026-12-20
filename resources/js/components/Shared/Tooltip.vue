<template>
  <span
    ref="triggerRef"
    class="tooltip-wrapper"
    @mouseenter="showTooltip"
    @mouseleave="hideTooltip"
    @focusin="showTooltip"
    @focusout="hideTooltip"
  >
    <slot />

    <Teleport to="body">
      <Transition name="tooltip-fade">
        <div
          v-if="isVisible && text"
          ref="bubbleRef"
          class="tooltip-bubble"
          :class="`tooltip-${resolvedPlacement}`"
          :style="bubbleStyle"
          role="tooltip"
        >
          <span class="tooltip-content">{{ text }}</span>
          <span class="tooltip-arrow" :style="arrowStyle"></span>
        </div>
      </Transition>
    </Teleport>
  </span>
</template>

<script setup>
import { ref, nextTick, onUnmounted } from 'vue';

const props = defineProps({
  text: { type: String, required: true },
  position: {
    type: String,
    default: 'top',
    validator: (val) => ['top', 'bottom', 'left', 'right'].includes(val),
  },
  delay: { type: Number, default: 140 },
});

const triggerRef = ref(null);
const bubbleRef = ref(null);
const isVisible = ref(false);
const resolvedPlacement = ref(props.position);
const bubbleStyle = ref({});
const arrowStyle = ref({});

let timer = null;

function updatePosition() {
  const trigger = triggerRef.value;
  const bubble = bubbleRef.value;
  if (!trigger || !bubble) return;

  const rect = trigger.getBoundingClientRect();
  const bRect = bubble.getBoundingClientRect();
  const gap = 10;
  const margin = 12;
  const vw = window.innerWidth;
  const vh = window.innerHeight;

  let placement = props.position;
  if (placement === 'top' && rect.top - bRect.height - gap < margin) {
    placement = 'bottom';
  } else if (placement === 'bottom' && rect.bottom + bRect.height + gap > vh - margin) {
    placement = 'top';
  }
  resolvedPlacement.value = placement;

  let top = 0;
  let left = 0;

  if (placement === 'top') {
    top = rect.top - bRect.height - gap;
    left = rect.left + rect.width / 2 - bRect.width / 2;
  } else if (placement === 'bottom') {
    top = rect.bottom + gap;
    left = rect.left + rect.width / 2 - bRect.width / 2;
  } else if (placement === 'left') {
    top = rect.top + rect.height / 2 - bRect.height / 2;
    left = rect.left - bRect.width - gap;
  } else {
    top = rect.top + rect.height / 2 - bRect.height / 2;
    left = rect.right + gap;
  }

  // Clamping strict dans le viewport
  const clampedLeft = Math.max(margin, Math.min(vw - bRect.width - margin, left));
  const clampedTop = Math.max(margin, Math.min(vh - bRect.height - margin, top));

  bubbleStyle.value = {
    top: `${Math.round(clampedTop)}px`,
    left: `${Math.round(clampedLeft)}px`,
  };

  if (placement === 'top' || placement === 'bottom') {
    const triggerCenter = rect.left + rect.width / 2;
    const arrowOffset = Math.max(12, Math.min(bRect.width - 12, triggerCenter - clampedLeft));
    arrowStyle.value = { left: `${Math.round(arrowOffset)}px` };
  } else {
    arrowStyle.value = {};
  }
}

function showTooltip() {
  if (timer) clearTimeout(timer);
  timer = setTimeout(async () => {
    isVisible.value = true;
    await nextTick();
    updatePosition();
  }, props.delay);
}

function hideTooltip() {
  if (timer) clearTimeout(timer);
  isVisible.value = false;
}

onUnmounted(() => {
  if (timer) clearTimeout(timer);
});
</script>

<style scoped>
.tooltip-wrapper {
  display: inline-flex;
  align-items: center;
}
</style>

<style>
.tooltip-bubble {
  position: fixed;
  z-index: 99999;
  padding: 7px 12px;
  max-width: min(320px, calc(100vw - 24px));
  font-size: 0.82rem;
  font-weight: 500;
  line-height: 1.3;
  color: #f8fafc;
  background: rgba(15, 23, 42, 0.95);
  backdrop-filter: blur(8px);
  border: 1px solid rgba(255, 255, 255, 0.14);
  border-radius: 8px;
  box-shadow: 0 10px 26px -4px rgba(0, 0, 0, 0.45);
  white-space: normal;
  text-align: center;
  pointer-events: none;
  user-select: none;
}

.tooltip-bubble.tooltip-top .tooltip-arrow {
  position: absolute;
  top: 100%;
  transform: translateX(-50%);
  border-width: 5px 5px 0 5px;
  border-style: solid;
  border-color: rgba(15, 23, 42, 0.95) transparent transparent transparent;
}

.tooltip-bubble.tooltip-bottom .tooltip-arrow {
  position: absolute;
  bottom: 100%;
  transform: translateX(-50%);
  border-width: 0 5px 5px 5px;
  border-style: solid;
  border-color: transparent transparent rgba(15, 23, 42, 0.95) transparent;
}

.tooltip-bubble.tooltip-left .tooltip-arrow {
  position: absolute;
  left: 100%;
  top: 50%;
  transform: translateY(-50%);
  border-width: 5px 0 5px 5px;
  border-style: solid;
  border-color: transparent transparent transparent rgba(15, 23, 42, 0.95);
}

.tooltip-bubble.tooltip-right .tooltip-arrow {
  position: absolute;
  right: 100%;
  top: 50%;
  transform: translateY(-50%);
  border-width: 5px 5px 5px 0;
  border-style: solid;
  border-color: transparent rgba(15, 23, 42, 0.95) transparent transparent;
}

.tooltip-fade-enter-active,
.tooltip-fade-leave-active {
  transition: opacity 0.14s ease;
}
.tooltip-fade-enter-from,
.tooltip-fade-leave-to {
  opacity: 0;
}
</style>
