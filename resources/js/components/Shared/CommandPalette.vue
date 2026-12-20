<template>
  <Teleport to="body">
    <Transition name="cmd-fade">
      <div v-if="isOpen" class="cmd-overlay" @click.self="close" role="dialog" aria-label="Recherche rapide">
        <div class="cmd-panel">
          <div class="cmd-search-row">
            <Icon name="PhMagnifyingGlass" weight="bold" size="20" class="cmd-ico" />
            <input
              ref="inputRef"
              type="text"
              v-model="query"
              placeholder="Rechercher un livre, un auteur ou une page..."
              @keydown.esc="close"
            />
            <kbd class="cmd-kbd">Échap</kbd>
          </div>

          <div class="cmd-body">
            <!-- Raccourcis de navigation -->
            <div class="cmd-group" v-if="filteredNav.length > 0">
              <div class="cmd-group-title">Navigation rapide</div>
              <button
                v-for="item in filteredNav"
                :key="item.path"
                type="button"
                class="cmd-item"
                @click="goTo(item.path)"
              >
                <Icon :name="item.icon" weight="duotone" size="18" />
                <span class="cmd-item-label">{{ item.label }}</span>
                <span class="cmd-item-hint">{{ item.hint }}</span>
              </button>
            </div>

            <!-- Livres de la bibliothèque -->
            <div class="cmd-group" v-if="filteredBooks.length > 0">
              <div class="cmd-group-title">Ma Bibliothèque ({{ filteredBooks.length }})</div>
              <div v-for="r in filteredBooks" :key="r.id" class="cmd-book-row" @click="openBook(r)">
                <div class="cmd-book-main">
                  <strong>{{ r.work?.title || r.book?.title }}</strong>
                  <span>{{ r.work?.author || r.book?.author }} · {{ statusLabel(r.status) }}</span>
                </div>
                <div class="cmd-book-actions" v-if="r.status === 'reading'" @click.stop>
                  <button type="button" class="cmd-step-btn" @click="quickStep(r, 10)">+10 p.</button>
                  <button type="button" class="cmd-step-btn" @click="quickStep(r, 50)">+50 p.</button>
                </div>
              </div>
            </div>

            <div v-if="filteredNav.length === 0 && filteredBooks.length === 0" class="cmd-empty">
              Aucun résultat pour « {{ query }} ».
            </div>
          </div>
        </div>
      </div>
    </Transition>

    <BookDetailModal
      :visible="modalOpen"
      :reading="selectedReading"
      :ratingSystem="ratingSystem"
      @close="modalOpen = false"
      @saved="onSaved"
    />
  </Teleport>
</template>

<script setup>
import { ref, computed, nextTick, onMounted, onUnmounted } from 'vue';
import { useRouter } from 'vue-router';
import axios from 'axios';
import Icon from './Icon.vue';
import BookDetailModal from './BookDetailModal.vue';
import { toast } from '../../composables/useFeedback';

const router = useRouter();
const isOpen = ref(false);
const query = ref('');
const inputRef = ref(null);
const readings = ref([]);
const ratingSystem = ref('20_points');
const modalOpen = ref(false);
const selectedReading = ref(null);

const navItems = [
  { path: '/dashboard', label: 'Tableau de Bord & Stats', hint: 'Accueil', icon: 'PhGauge' },
  { path: '/reading', label: 'Lectures en cours', hint: 'Bibliothèque', icon: 'PhBookOpen' },
  { path: '/tracker', label: 'Tous mes livres & Étagère', hint: 'Bibliothèque', icon: 'PhBooks' },
  { path: '/reviews', label: 'Studio Reviews & Galerie', hint: 'Bibliothèque', icon: 'PhStar' },
  { path: '/sagas', label: 'Saga Tracker', hint: 'Bibliothèque', icon: 'PhStack' },
  { path: '/chronicle', label: 'Chronique & Exports PNG', hint: 'Bilan', icon: 'PhCalendarDots' },
  { path: '/catalog', label: 'Ajouter un livre', hint: 'Catalogue / Manuel', icon: 'PhPlusCircle' },
  { path: '/settings', label: 'Paramètres & Catégories', hint: 'Préférences', icon: 'PhGearSix' },
];

const filteredNav = computed(() => {
  const q = query.value.trim().toLowerCase();
  if (!q) return navItems.slice(0, 5);
  return navItems.filter((n) => `${n.label} ${n.hint}`.toLowerCase().includes(q));
});

const filteredBooks = computed(() => {
  const q = query.value.trim().toLowerCase();
  if (!q) return readings.value.filter((r) => r.status === 'reading').slice(0, 5);
  return readings.value
    .filter((r) => `${r.work?.title || r.book?.title || ''} ${r.work?.author || r.book?.author || ''} ${r.work?.series_name || ''}`.toLowerCase().includes(q))
    .slice(0, 8);
});

const statusLabel = (s) => ({ reading: 'En cours', finished: 'Lu', to_read: 'PAL', wishlist: 'Wishlist', dnf: 'DNF' }[s] || s);

const open = async () => {
  if (!localStorage.getItem('auth_token')) return;
  isOpen.value = true;
  query.value = '';
  await nextTick();
  inputRef.value?.focus();
  if (readings.value.length === 0) {
    try {
      const [rRes, pRes] = await Promise.all([axios.get('/api/readings'), axios.get('/api/user/preferences')]);
      readings.value = Array.isArray(rRes.data) ? rRes.data : [];
      ratingSystem.value = pRes.data?.rating_system || '20_points';
    } catch {
      // Ignore
    }
  }
};

const close = () => {
  isOpen.value = false;
};

const goTo = (path) => {
  close();
  router.push(path);
};

const openBook = (reading) => {
  close();
  selectedReading.value = reading;
  modalOpen.value = true;
};

const quickStep = async (reading, delta) => {
  const total = Number(reading.pages_count || reading.book?.pages_count || 0);
  const nextPage = total > 0 ? Math.min(total, Number(reading.current_page || 0) + delta) : Number(reading.current_page || 0) + delta;
  try {
    const res = await axios.put(`/api/readings/${reading.id}`, { current_page: nextPage });
    reading.current_page = res.data.current_page;
    toast.success(`+${delta} pages sur « ${reading.work?.title || reading.book?.title} » (${nextPage} p.).`);
  } catch {
    toast.error('Impossible de mettre à jour la progression.');
  }
};

const onSaved = (updated) => {
  const idx = readings.value.findIndex((r) => r.id === updated.id);
  if (idx !== -1) readings.value[idx] = updated;
};

const onKeydown = (e) => {
  if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'k') {
    e.preventDefault();
    if (isOpen.value) close();
    else open();
  }
};

const onCustomOpen = () => open();

onMounted(() => {
  window.addEventListener('keydown', onKeydown);
  window.addEventListener('open-command-palette', onCustomOpen);
});

onUnmounted(() => {
  window.removeEventListener('keydown', onKeydown);
  window.removeEventListener('open-command-palette', onCustomOpen);
});
</script>

<style scoped>
.cmd-overlay {
  position: fixed;
  inset: 0;
  z-index: 9998;
  background: rgba(15, 10, 8, 0.55);
  backdrop-filter: blur(5px);
  display: flex;
  justify-content: center;
  align-items: flex-start;
  padding: 10vh 1rem 2rem;
}

.cmd-panel {
  width: 100%;
  max-width: 580px;
  border-radius: 16px;
  background: var(--color-bg, #faf6ee);
  border: 1px solid var(--color-border);
  box-shadow: 0 24px 60px rgba(0, 0, 0, 0.35);
  overflow: hidden;
}

.cmd-search-row {
  display: flex;
  align-items: center;
  gap: 0.75rem;
  padding: 0.95rem 1.15rem;
  border-bottom: 1px solid var(--color-border);
}

.cmd-ico { color: var(--color-primary); flex-shrink: 0; }

.cmd-search-row input {
  flex: 1;
  border: none;
  background: transparent;
  color: var(--color-text);
  font-size: 1.05rem;
  outline: none;
}

.cmd-kbd {
  font-size: 0.72rem;
  font-weight: 700;
  padding: 0.15rem 0.45rem;
  border-radius: 6px;
  border: 1px solid var(--color-border);
  color: var(--color-text-muted);
  background: var(--color-surface);
}

.cmd-body {
  max-height: 60vh;
  overflow-y: auto;
  padding: 0.65rem;
  display: flex;
  flex-direction: column;
  gap: 0.75rem;
}

.cmd-group-title {
  font-size: 0.74rem;
  font-weight: 700;
  text-transform: uppercase;
  letter-spacing: 0.6px;
  color: var(--color-text-muted);
  padding: 0.25rem 0.6rem;
}

.cmd-item,
.cmd-book-row {
  width: 100%;
  display: flex;
  align-items: center;
  gap: 0.75rem;
  padding: 0.6rem 0.75rem;
  border-radius: 10px;
  border: none;
  background: transparent;
  color: var(--color-text);
  text-align: left;
  cursor: pointer;
  transition: background-color 0.15s ease;
}

.cmd-item:hover,
.cmd-book-row:hover {
  background: var(--color-primary-light);
  color: var(--color-primary);
}

.cmd-item-label { flex: 1; font-weight: 600; font-size: 0.96rem; }
.cmd-item-hint { font-size: 0.8rem; color: var(--color-text-muted); }

.cmd-book-main { flex: 1; display: flex; flex-direction: column; min-width: 0; }
.cmd-book-main strong { font-size: 0.95rem; color: var(--color-text); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
.cmd-book-main span { font-size: 0.8rem; color: var(--color-text-muted); }

.cmd-book-actions { display: flex; gap: 0.35rem; }
.cmd-step-btn {
  padding: 0.25rem 0.55rem;
  border-radius: 6px;
  border: 1px solid var(--color-primary);
  background: var(--color-surface);
  color: var(--color-primary);
  font-size: 0.78rem;
  font-weight: 700;
}
.cmd-step-btn:hover { background: var(--color-primary); color: #ffffff; }

.cmd-empty {
  text-align: center;
  padding: 2rem 1rem;
  color: var(--color-text-muted);
  font-style: italic;
}

.cmd-fade-enter-active,
.cmd-fade-leave-active { transition: opacity 0.15s ease; }
.cmd-fade-enter-from,
.cmd-fade-leave-to { opacity: 0; }
</style>
