<template>
  <div class="cdp-wrapper" ref="wrapperRef">
    <button
      type="button"
      class="cdp-trigger"
      :class="{ open: isOpen, 'has-value': Boolean(modelValue) }"
      :aria-expanded="isOpen"
      @click="toggle"
    >
      <span class="cdp-left">
        <Icon name="PhCalendarBlank" weight="duotone" size="18" class="cdp-icon" />
        <span class="cdp-text">{{ formattedDisplay || placeholder }}</span>
      </span>
      <span class="cdp-right">
        <span
          v-if="modelValue && clearable"
          role="button"
          tabindex="0"
          class="cdp-clear"
          aria-label="Effacer la date"
          @click.stop="clearDate"
          @keydown.enter.stop.prevent="clearDate"
        >
          <Icon name="PhX" weight="bold" size="13" />
        </span>
        <Icon name="PhCaretDown" weight="bold" size="14" class="cdp-caret" :class="{ rotated: isOpen }" />
      </span>
    </button>

    <Transition name="cdp-pop">
      <div v-if="isOpen" class="cdp-dropdown" role="dialog" aria-label="Sélecteur de date">
        <div class="cdp-nav">
          <button type="button" class="cdp-nav-btn" aria-label="Mois précédent" @click="prevMonth">
            <Icon name="PhCaretLeft" weight="bold" size="15" />
          </button>
          <div class="cdp-month-year">
            <span class="cdp-month-label">{{ monthLabel }}</span>
            <input
              type="number"
              class="cdp-year-input"
              v-model.number="viewYear"
              min="1800"
              max="2100"
              aria-label="Année"
            />
          </div>
          <button type="button" class="cdp-nav-btn" aria-label="Mois suivant" @click="nextMonth">
            <Icon name="PhCaretRight" weight="bold" size="15" />
          </button>
        </div>

        <div class="cdp-weekdays">
          <span v-for="d in weekdays" :key="d">{{ d }}</span>
        </div>

        <div class="cdp-days">
          <button
            v-for="(cell, i) in calendarCells"
            :key="i"
            type="button"
            class="cdp-day"
            :class="{
              muted: !cell.inMonth,
              today: cell.iso === todayIso,
              selected: cell.iso === normalizedValue,
            }"
            @click="selectIso(cell.iso)"
          >
            {{ cell.day }}
          </button>
        </div>

        <div class="cdp-footer">
          <button type="button" class="cdp-shortcut" @click="selectIso(todayIso)">Aujourd'hui</button>
          <button v-if="clearable && modelValue" type="button" class="cdp-shortcut muted-btn" @click="clearDate">Effacer</button>
        </div>
      </div>
    </Transition>
  </div>
</template>

<script setup>
import { ref, computed, watch, onMounted, onUnmounted } from 'vue';
import Icon from './Icon.vue';

const props = defineProps({
  modelValue: { type: String, default: '' },
  placeholder: { type: String, default: 'Sélectionner une date' },
  clearable: { type: Boolean, default: true },
});

const emit = defineEmits(['update:modelValue', 'change']);

const wrapperRef = ref(null);
const isOpen = ref(false);
const weekdays = ['Lu', 'Ma', 'Me', 'Je', 'Ve', 'Sa', 'Di'];

const now = new Date();
const pad = (n) => String(n).padStart(2, '0');
const toIso = (y, m, d) => `${y}-${pad(m + 1)}-${pad(d)}`;
const todayIso = toIso(now.getFullYear(), now.getMonth(), now.getDate());

const normalizedValue = computed(() => {
  if (!props.modelValue) return '';
  return String(props.modelValue).slice(0, 10);
});

const parseInitial = () => {
  const iso = normalizedValue.value;
  if (/^\d{4}-\d{2}-\d{2}$/.test(iso)) {
    const [y, m] = iso.split('-').map(Number);
    return { y, m: m - 1 };
  }
  return { y: now.getFullYear(), m: now.getMonth() };
};

const init = parseInitial();
const viewYear = ref(init.y);
const viewMonth = ref(init.m);

watch(normalizedValue, (val) => {
  if (/^\d{4}-\d{2}-\d{2}$/.test(val)) {
    const [y, m] = val.split('-').map(Number);
    viewYear.value = y;
    viewMonth.value = m - 1;
  }
});

const monthLabel = computed(() => {
  const d = new Date(viewYear.value, viewMonth.value, 1);
  const label = d.toLocaleDateString('fr-FR', { month: 'long' });
  return label.charAt(0).toUpperCase() + label.slice(1);
});

const formattedDisplay = computed(() => {
  const iso = normalizedValue.value;
  if (!/^\d{4}-\d{2}-\d{2}$/.test(iso)) return '';
  const [y, m, d] = iso.split('-').map(Number);
  const date = new Date(y, m - 1, d);
  return date.toLocaleDateString('fr-FR', { day: 'numeric', month: 'short', year: 'numeric' });
});

const calendarCells = computed(() => {
  const y = viewYear.value;
  const m = viewMonth.value;
  const firstDay = new Date(y, m, 1);
  // Lundi = 0 ... Dimanche = 6
  const startOffset = (firstDay.getDay() + 6) % 7;
  const daysInMonth = new Date(y, m + 1, 0).getDate();
  const daysInPrev = new Date(y, m, 0).getDate();

  const cells = [];
  for (let i = startOffset - 1; i >= 0; i--) {
    const d = daysInPrev - i;
    const prevDate = new Date(y, m - 1, d);
    cells.push({
      day: d,
      iso: toIso(prevDate.getFullYear(), prevDate.getMonth(), d),
      inMonth: false,
    });
  }
  for (let d = 1; d <= daysInMonth; d++) {
    cells.push({ day: d, iso: toIso(y, m, d), inMonth: true });
  }
  const remaining = 42 - cells.length;
  for (let d = 1; d <= remaining; d++) {
    const nextDate = new Date(y, m + 1, d);
    cells.push({
      day: d,
      iso: toIso(nextDate.getFullYear(), nextDate.getMonth(), d),
      inMonth: false,
    });
  }
  return cells;
});

const toggle = () => {
  isOpen.value = !isOpen.value;
};

const prevMonth = () => {
  if (viewMonth.value === 0) {
    viewMonth.value = 11;
    viewYear.value--;
  } else {
    viewMonth.value--;
  }
};

const nextMonth = () => {
  if (viewMonth.value === 11) {
    viewMonth.value = 0;
    viewYear.value++;
  } else {
    viewMonth.value++;
  }
};

const selectIso = (iso) => {
  emit('update:modelValue', iso);
  emit('change', iso);
  isOpen.value = false;
};

const clearDate = () => {
  emit('update:modelValue', '');
  emit('change', '');
  isOpen.value = false;
};

const handleOutsideClick = (e) => {
  if (isOpen.value && wrapperRef.value && !wrapperRef.value.contains(e.target)) {
    isOpen.value = false;
  }
};

const handleKeydown = (e) => {
  if (isOpen.value && e.key === 'Escape') {
    isOpen.value = false;
  }
};

onMounted(() => {
  document.addEventListener('mousedown', handleOutsideClick);
  document.addEventListener('keydown', handleKeydown);
});

onUnmounted(() => {
  document.removeEventListener('mousedown', handleOutsideClick);
  document.removeEventListener('keydown', handleKeydown);
});
</script>

<style scoped>
.cdp-wrapper {
  position: relative;
  width: 100%;
}

.cdp-trigger {
  width: 100%;
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 0.5rem;
  padding: 0.58rem 0.85rem;
  background: var(--color-bg, #faf6ee);
  color: var(--color-text-muted, #6e563a);
  border: 1px solid var(--color-border, rgba(44, 30, 22, 0.22));
  border-radius: 8px;
  font-size: 0.98rem;
  text-align: left;
  transition: border-color 0.2s ease, box-shadow 0.2s ease;
}

.cdp-trigger.has-value {
  color: var(--color-text, #2c1e16);
}

.cdp-trigger:hover,
.cdp-trigger.open {
  border-color: var(--color-primary, #721c24);
}

.cdp-trigger.open {
  box-shadow: 0 0 0 3px var(--color-primary-light, rgba(114, 28, 36, 0.12));
}

.cdp-left,
.cdp-right {
  display: inline-flex;
  align-items: center;
  gap: 0.45rem;
}

.cdp-icon {
  color: var(--color-primary, #721c24);
  flex-shrink: 0;
}

.cdp-clear {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  width: 20px;
  height: 20px;
  border-radius: 50%;
  color: var(--color-text-muted);
}

.cdp-clear:hover {
  background: var(--color-primary-light);
  color: var(--color-primary);
}

.cdp-caret {
  transition: transform 0.2s ease;
  color: var(--color-text-muted);
}

.cdp-caret.rotated {
  transform: rotate(180deg);
}

.cdp-dropdown {
  position: absolute;
  top: calc(100% + 6px);
  left: 0;
  z-index: 1200;
  width: 292px;
  max-width: calc(100vw - 2rem);
  padding: 0.9rem;
  border-radius: 12px;
  background: var(--color-bg, #faf6ee);
  border: 1px solid var(--color-border, rgba(44, 30, 22, 0.2));
  box-shadow: 0 14px 36px rgba(0, 0, 0, 0.22);
}

.cdp-nav {
  display: flex;
  align-items: center;
  justify-content: space-between;
  margin-bottom: 0.7rem;
  gap: 0.4rem;
}

.cdp-nav-btn {
  width: 30px;
  height: 30px;
  border-radius: 8px;
  border: 1px solid var(--color-border);
  background: var(--color-surface);
  color: var(--color-text);
  display: inline-flex;
  align-items: center;
  justify-content: center;
}

.cdp-nav-btn:hover {
  border-color: var(--color-primary);
  color: var(--color-primary);
}

.cdp-month-year {
  display: flex;
  align-items: center;
  gap: 0.35rem;
}

.cdp-month-label {
  font-weight: 700;
  font-size: 0.98rem;
  color: var(--color-primary);
}

.cdp-year-input {
  width: 64px;
  padding: 0.15rem 0.35rem;
  border: 1px solid var(--color-border);
  border-radius: 6px;
  background: var(--color-surface);
  color: var(--color-text);
  font-size: 0.9rem;
  font-weight: 600;
  text-align: center;
}

.cdp-weekdays {
  display: grid;
  grid-template-columns: repeat(7, 1fr);
  text-align: center;
  font-size: 0.78rem;
  font-weight: 700;
  color: var(--color-text-muted);
  margin-bottom: 0.35rem;
}

.cdp-days {
  display: grid;
  grid-template-columns: repeat(7, 1fr);
  gap: 2px;
}

.cdp-day {
  height: 34px;
  border-radius: 8px;
  border: none;
  background: transparent;
  color: var(--color-text);
  font-size: 0.9rem;
  font-weight: 500;
  transition: background-color 0.15s ease, color 0.15s ease;
}

.cdp-day:hover {
  background: var(--color-primary-light);
  color: var(--color-primary);
}

.cdp-day.muted {
  opacity: 0.38;
}

.cdp-day.today {
  border: 1px solid var(--color-primary);
  font-weight: 700;
}

.cdp-day.selected {
  background: var(--color-primary);
  color: #ffffff;
  font-weight: 700;
}

.cdp-footer {
  display: flex;
  justify-content: space-between;
  margin-top: 0.7rem;
  padding-top: 0.55rem;
  border-top: 1px solid var(--color-border);
}

.cdp-shortcut {
  background: transparent;
  border: none;
  color: var(--color-primary);
  font-size: 0.88rem;
  font-weight: 700;
  padding: 0.2rem 0.45rem;
  border-radius: 6px;
}

.cdp-shortcut:hover {
  background: var(--color-primary-light);
}

.cdp-shortcut.muted-btn {
  color: var(--color-text-muted);
}

.cdp-pop-enter-active,
.cdp-pop-leave-active {
  transition: opacity 0.16s ease, transform 0.16s ease;
}

.cdp-pop-enter-from,
.cdp-pop-leave-to {
  opacity: 0;
  transform: translateY(-4px);
}
</style>
