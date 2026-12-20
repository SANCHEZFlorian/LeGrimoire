<template>
  <div class="tp-select" ref="wrapperRef">
    <div
      class="tp-trigger"
      :class="{ open: isOpen }"
      role="combobox"
      :aria-expanded="isOpen"
      tabindex="0"
      @click="toggleOpen"
      @keydown.enter.prevent="toggleOpen"
    >
      <div class="tp-selected-list" v-if="selectedList.length > 0">
        <span v-for="val in selectedList" :key="val" class="tp-pill">
          {{ val }}
          <button type="button" class="tp-pill-rm" :aria-label="`Retirer ${val}`" @click.stop="removeValue(val)">
            <Icon name="PhX" weight="bold" size="11" />
          </button>
        </span>
      </div>
      <span v-else class="tp-placeholder">{{ placeholder }}</span>
      <Icon name="PhCaretDown" weight="bold" size="14" class="tp-caret" :class="{ rotated: isOpen }" />
    </div>

    <Transition name="tp-drop">
      <div v-if="isOpen" class="tp-dropdown">
        <div class="tp-search-row">
          <Icon name="PhMagnifyingGlass" weight="bold" size="14" class="tp-search-ico" />
          <input
            ref="searchRef"
            type="text"
            v-model="query"
            :placeholder="addPlaceholder"
            @keydown.enter.prevent="onEnter"
            @keydown.esc.stop="isOpen = false"
          />
        </div>

        <div class="tp-options">
          <button
            v-if="canCreate"
            type="button"
            class="tp-option tp-create-option"
            @click="createAndSelect"
          >
            <Icon name="PhPlusCircle" weight="fill" size="16" />
            <span>Ajouter « {{ query.trim() }} »</span>
          </button>

          <button
            v-for="opt in filteredOptions"
            :key="opt"
            type="button"
            class="tp-option"
            :class="{ selected: isSelected(opt) }"
            @click="selectOption(opt)"
          >
            <span>{{ opt }}</span>
            <Icon v-if="isSelected(opt)" name="PhCheck" weight="bold" size="14" class="tp-check" />
          </button>

          <div v-if="filteredOptions.length === 0 && !canCreate" class="tp-empty">
            Aucune option correspondante.
          </div>
        </div>
      </div>
    </Transition>
  </div>
</template>

<script setup>
import { ref, computed, nextTick, onMounted, onUnmounted } from 'vue';
import Icon from './Icon.vue';
import { useTaxonomies } from '../../composables/useTaxonomies';

const props = defineProps({
  modelValue: { type: [Array, String], default: null },
  category: { type: String, required: true },
  multiple: { type: Boolean, default: true },
  placeholder: { type: String, default: 'Sélectionner ou ajouter...' },
  addPlaceholder: { type: String, default: 'Rechercher ou ajouter à la main...' },
});

const emit = defineEmits(['update:modelValue']);
const { loadTaxonomies, getOptions, addCustomOption } = useTaxonomies();

const wrapperRef = ref(null);
const searchRef = ref(null);
const isOpen = ref(false);
const query = ref('');

const selectedList = computed(() => {
  if (props.multiple) {
    return Array.isArray(props.modelValue) ? props.modelValue.filter(Boolean) : [];
  }
  return props.modelValue ? [props.modelValue] : [];
});

const allOptions = computed(() => {
  const base = getOptions(props.category);
  const seen = new Set(base.map((x) => x.toLowerCase()));
  const extras = selectedList.value.filter((x) => !seen.has(String(x).toLowerCase()));
  return [...base, ...extras];
});

const filteredOptions = computed(() => {
  const q = query.value.trim().toLowerCase();
  if (!q) return allOptions.value;
  return allOptions.value.filter((o) => o.toLowerCase().includes(q));
});

const canCreate = computed(() => {
  const q = query.value.trim();
  if (!q) return false;
  return !allOptions.value.some((o) => o.toLowerCase() === q.toLowerCase());
});

const isSelected = (opt) => selectedList.value.includes(opt);

const toggleOpen = async () => {
  isOpen.value = !isOpen.value;
  if (isOpen.value) {
    query.value = '';
    await nextTick();
    searchRef.value?.focus();
  }
};

const selectOption = (opt) => {
  if (props.multiple) {
    const arr = [...selectedList.value];
    const idx = arr.indexOf(opt);
    if (idx !== -1) arr.splice(idx, 1);
    else arr.push(opt);
    emit('update:modelValue', arr);
  } else {
    emit('update:modelValue', props.modelValue === opt ? '' : opt);
    isOpen.value = false;
  }
};

const removeValue = (val) => {
  if (props.multiple) {
    emit('update:modelValue', selectedList.value.filter((x) => x !== val));
  } else {
    emit('update:modelValue', '');
  }
};

const createAndSelect = async () => {
  const val = query.value.trim();
  if (!val) return;
  const saved = await addCustomOption(props.category, val);
  if (props.multiple) {
    const arr = [...selectedList.value];
    if (!arr.includes(saved)) arr.push(saved);
    emit('update:modelValue', arr);
  } else {
    emit('update:modelValue', saved);
    isOpen.value = false;
  }
  query.value = '';
};

const onEnter = () => {
  if (canCreate.value) {
    createAndSelect();
  } else if (filteredOptions.value.length === 1) {
    selectOption(filteredOptions.value[0]);
    query.value = '';
  }
};

const onOutsideClick = (e) => {
  if (isOpen.value && wrapperRef.value && !wrapperRef.value.contains(e.target)) {
    isOpen.value = false;
  }
};

onMounted(() => {
  loadTaxonomies();
  document.addEventListener('mousedown', onOutsideClick);
});

onUnmounted(() => {
  document.removeEventListener('mousedown', onOutsideClick);
});
</script>

<style scoped>
.tp-select {
  position: relative;
  width: 100%;
}

.tp-trigger {
  min-height: 40px;
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 0.5rem;
  padding: 0.38rem 0.75rem;
  border-radius: 8px;
  border: 1px solid var(--color-border);
  background: var(--color-bg);
  cursor: pointer;
  transition: border-color 0.18s ease, box-shadow 0.18s ease;
}

.tp-trigger:hover,
.tp-trigger.open {
  border-color: var(--color-primary);
}

.tp-trigger.open {
  box-shadow: 0 0 0 3px var(--color-primary-light);
}

.tp-selected-list {
  display: flex;
  flex-wrap: wrap;
  gap: 0.35rem;
  flex: 1;
}

.tp-pill {
  display: inline-flex;
  align-items: center;
  gap: 0.3rem;
  padding: 0.14rem 0.55rem;
  border-radius: 9999px;
  background: var(--color-primary);
  color: #ffffff;
  font-size: 0.8rem;
  font-weight: 600;
}

.tp-pill-rm {
  background: transparent;
  border: none;
  color: #ffffff;
  opacity: 0.85;
  display: inline-flex;
  align-items: center;
  padding: 0;
}
.tp-pill-rm:hover { opacity: 1; }

.tp-placeholder {
  flex: 1;
  color: var(--color-text-muted);
  font-size: 0.92rem;
}

.tp-caret {
  color: var(--color-text-muted);
  transition: transform 0.18s ease;
  flex-shrink: 0;
}
.tp-caret.rotated { transform: rotate(180deg); }

.tp-dropdown {
  position: absolute;
  top: calc(100% + 5px);
  left: 0;
  right: 0;
  z-index: 1200;
  border-radius: 10px;
  background: var(--color-bg);
  border: 1px solid var(--color-border);
  box-shadow: 0 14px 32px rgba(0, 0, 0, 0.22);
  overflow: hidden;
}

.tp-search-row {
  display: flex;
  align-items: center;
  gap: 0.45rem;
  padding: 0.5rem 0.7rem;
  border-bottom: 1px solid var(--color-border);
  background: var(--color-surface);
}
.tp-search-ico { color: var(--color-text-muted); flex-shrink: 0; }
.tp-search-row input {
  flex: 1;
  border: none !important;
  background: transparent !important;
  padding: 0 !important;
  color: var(--color-text);
  font-size: 0.9rem !important;
  outline: none;
}

.tp-options {
  max-height: 210px;
  overflow-y: auto;
  padding: 0.3rem;
  display: flex;
  flex-direction: column;
  gap: 2px;
}

.tp-option {
  width: 100%;
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 0.5rem;
  padding: 0.45rem 0.65rem;
  border-radius: 7px;
  border: none;
  background: transparent;
  color: var(--color-text);
  font-size: 0.9rem;
  text-align: left;
  transition: background-color 0.14s ease;
}

.tp-option:hover {
  background: var(--color-primary-light);
  color: var(--color-primary);
}

.tp-option.selected {
  background: var(--color-primary-light);
  color: var(--color-primary);
  font-weight: 700;
}

.tp-create-option {
  justify-content: flex-start;
  color: var(--color-primary);
  font-weight: 700;
  border-bottom: 1px solid var(--color-border);
  margin-bottom: 2px;
}

.tp-check { color: var(--color-primary); }

.tp-empty {
  padding: 0.85rem;
  text-align: center;
  font-size: 0.86rem;
  color: var(--color-text-muted);
  font-style: italic;
}

.tp-drop-enter-active,
.tp-drop-leave-active { transition: opacity 0.14s ease, transform 0.14s ease; }
.tp-drop-enter-from,
.tp-drop-leave-to { opacity: 0; transform: translateY(-4px); }
</style>
