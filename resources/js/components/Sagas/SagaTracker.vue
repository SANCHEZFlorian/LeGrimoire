<template>
  <div class="sagas-container">
    <div class="sagas-header">
      <div>
        <h1 class="page-title"><Icon name="PhBooks" weight="duotone" /> Saga Tracker</h1>
        <p class="sagas-subtitle">Suivez l'avancement de toutes vos séries et cycles littéraires tome par tome.</p>
      </div>
      <div class="sagas-filter">
        <CustomSelect v-model="statusFilter" :options="[
          { value: 'all', label: 'Toutes les sagas' },
          { value: 'in_progress', label: 'En cours' },
          { value: 'completed', label: 'Terminées' },
          { value: 'not_started', label: 'À commencer' }
        ]" />
      </div>
    </div>

    <!-- KPIs Sagas -->
    <section class="sagas-kpis" v-if="!isLoading && sagas.length > 0">
      <div class="kpi-pill">
        <strong>{{ sagas.length }}</strong>
        <span>Sagas suivies</span>
      </div>
      <div class="kpi-pill">
        <strong>{{ completedCount }}</strong>
        <span>Terminées</span>
      </div>
      <div class="kpi-pill">
        <strong>{{ inProgressCount }}</strong>
        <span>En cours</span>
      </div>
      <div class="kpi-pill">
        <strong>{{ totalFinishedVolumes }} / {{ totalVolumes }}</strong>
        <span>Tomes lus</span>
      </div>
    </section>

    <div v-if="isLoading" class="loading-state">Chargement de vos sagas...</div>

    <div v-else-if="filteredSagas.length === 0" class="empty-state">
      Aucune saga trouvée. Ajoutez un nom de saga et un numéro de tome sur vos ouvrages pour les suivre ici !
    </div>

    <div v-else class="sagas-list">
      <article v-for="saga in filteredSagas" :key="saga.name" class="saga-card">
        <div class="saga-top">
          <div>
            <div class="saga-title-row">
              <h2>{{ saga.name }}</h2>
              <span class="saga-status-badge" :class="'st-' + saga.state">
                {{ sagaStateLabel(saga.state) }}
              </span>
            </div>
            <p class="saga-author">
              {{ saga.author }}
              <span v-if="saga.genres.length"> · {{ saga.genres.slice(0, 3).join(', ') }}</span>
            </p>
          </div>

          <div class="saga-progress-summary">
            <span class="progress-nums">{{ saga.finishedCount }} / {{ saga.volumes.length }} tome{{ saga.volumes.length > 1 ? 's' : '' }}</span>
            <strong class="progress-pct">{{ saga.progressPct }}%</strong>
          </div>
        </div>

        <div class="saga-bar-track">
          <div class="saga-bar-fill" :style="{ width: saga.progressPct + '%' }"></div>
        </div>

        <div class="volumes-strip">
          <Tooltip
            v-for="vol in saga.volumes"
            :key="vol.id"
            :text="`#${vol.work?.series_number || '?'} ${vol.work?.title || vol.book?.title} — ${statusLabel(vol.status)}`"
          >
            <div class="volume-card" :class="'vol-' + vol.status" @click="openDetail(vol)">
              <div class="vol-cover-wrap">
                <img :src="getCover(vol)" :alt="vol.work?.title || vol.book?.title" class="vol-cover" />
                <span class="vol-num">#{{ vol.work?.series_number || '?' }}</span>
                <span class="vol-status-dot" :class="'dot-' + vol.status"></span>
              </div>
              <div class="vol-title">{{ vol.work?.title || vol.book?.title }}</div>
              <div class="vol-meta">{{ statusLabel(vol.status) }}</div>
            </div>
          </Tooltip>
        </div>
      </article>
    </div>

    <BookDetailModal
      :visible="modalOpen"
      :reading="selectedReading"
      :ratingSystem="ratingSystem"
      @close="modalOpen = false"
      @saved="onSaved"
      @deleted="onDeleted"
    />
  </div>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue';
import axios from 'axios';
import Icon from '../Shared/Icon.vue';
import CustomSelect from '../Shared/CustomSelect.vue';
import BookDetailModal from '../Shared/BookDetailModal.vue';

const placeholder = "data:image/svg+xml;utf8,<svg xmlns='http://www.w3.org/2000/svg' width='128' height='192' viewBox='0 0 128 192'><rect width='128' height='192' rx='6' fill='%232c1e16'/><rect x='8' y='8' width='112' height='176' rx='4' fill='none' stroke='%23b8860b' stroke-opacity='0.5'/><text x='64' y='100' text-anchor='middle' fill='%23faf6ee' font-family='Georgia,serif' font-size='12'>Tome</text></svg>";

const isLoading = ref(true);
const readings = ref([]);
const statusFilter = ref('all');
const modalOpen = ref(false);
const selectedReading = ref(null);
const ratingSystem = ref('20_points');

onMounted(async () => {
  try {
    const [readingsRes, prefsRes] = await Promise.all([
      axios.get('/api/readings'),
      axios.get('/api/user/preferences'),
    ]);
    readings.value = readingsRes.data;
    ratingSystem.value = prefsRes.data.rating_system || '20_points';
  } catch (e) {
    console.error('Erreur chargement sagas', e);
  } finally {
    isLoading.value = false;
  }
});

const getCover = (r) => r.edition?.cover_url || r.work?.cover_url || r.book?.cover_url || placeholder;

const sagas = computed(() => {
  const map = new Map();

  for (const r of readings.value) {
    const seriesName = (r.work?.series_name || r.book?.series_name || '').trim();
    if (!seriesName) continue;

    if (!map.has(seriesName)) {
      map.set(seriesName, {
        name: seriesName,
        author: r.work?.author || r.book?.author || 'Auteur inconnu',
        genresSet: new Set(),
        volumes: [],
      });
    }
    const entry = map.get(seriesName);
    entry.volumes.push(r);
    const gList = Array.isArray(r.work?.genres) ? r.work.genres : [];
    gList.forEach((g) => entry.genresSet.add(g));
  }

  return Array.from(map.values())
    .map((s) => {
      const volumes = [...s.volumes].sort((a, b) => {
        const na = parseFloat(a.work?.series_number || a.book?.series_number || 999);
        const nb = parseFloat(b.work?.series_number || b.book?.series_number || 999);
        return na - nb;
      });
      const finishedCount = volumes.filter((v) => ['finished', 'past_read'].includes(v.status)).length;
      const readingCount = volumes.filter((v) => v.status === 'reading').length;
      const progressPct = volumes.length > 0 ? Math.round((finishedCount / volumes.length) * 100) : 0;

      let state = 'not_started';
      if (finishedCount === volumes.length && volumes.length > 0) state = 'completed';
      else if (finishedCount > 0 || readingCount > 0) state = 'in_progress';

      return {
        name: s.name,
        author: s.author,
        genres: Array.from(s.genresSet),
        volumes,
        finishedCount,
        progressPct,
        state,
      };
    })
    .sort((a, b) => b.volumes.length - a.volumes.length || a.name.localeCompare(b.name, 'fr'));
});

const filteredSagas = computed(() => {
  if (statusFilter.value === 'all') return sagas.value;
  return sagas.value.filter((s) => s.state === statusFilter.value);
});

const completedCount = computed(() => sagas.value.filter((s) => s.state === 'completed').length);
const inProgressCount = computed(() => sagas.value.filter((s) => s.state === 'in_progress').length);
const totalVolumes = computed(() => sagas.value.reduce((acc, s) => acc + s.volumes.length, 0));
const totalFinishedVolumes = computed(() => sagas.value.reduce((acc, s) => acc + s.finishedCount, 0));

const sagaStateLabel = (state) => {
  if (state === 'completed') return 'Terminée';
  if (state === 'in_progress') return 'En cours';
  return 'À commencer';
};

const statusLabel = (st) => {
  switch (st) {
    case 'finished': return 'Lu';
    case 'reading': return 'En cours';
    case 'to_read': return 'PAL';
    case 'wishlist': return 'Wishlist';
    case 'dnf': return 'DNF';
    default: return st || '';
  }
};

const openDetail = (reading) => {
  selectedReading.value = reading;
  modalOpen.value = true;
};

const onSaved = (updated) => {
  const idx = readings.value.findIndex((r) => r.id === updated.id);
  if (idx !== -1) readings.value[idx] = updated;
};

const onDeleted = (deletedId) => {
  readings.value = readings.value.filter((r) => r.id !== deletedId);
};
</script>

<style scoped>
.sagas-container { max-width: 1180px; margin: 0 auto; width: 100%; }
.sagas-header {
  display: flex; justify-content: space-between; align-items: flex-start;
  gap: 1rem; flex-wrap: wrap; margin-bottom: 1.5rem;
}
.page-title { display: inline-flex; align-items: center; gap: 0.55rem; margin-bottom: 0.25rem; }
.sagas-subtitle { margin: 0; color: var(--color-text-muted); font-size: 0.96rem; }
.sagas-filter { min-width: 200px; }

.sagas-kpis {
  display: grid; grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
  gap: 0.85rem; margin-bottom: 1.75rem;
}
.kpi-pill {
  padding: 0.9rem 1rem; border-radius: 12px;
  background: var(--color-surface); border: 1px solid var(--color-border);
  display: flex; flex-direction: column; align-items: center; text-align: center;
}
.kpi-pill strong { font-size: 1.4rem; color: var(--color-primary); }
.kpi-pill span { font-size: 0.84rem; color: var(--color-text-muted); }

.sagas-list { display: flex; flex-direction: column; gap: 1.35rem; }

.saga-card {
  padding: 1.35rem 1.5rem; border-radius: 16px;
  background: var(--color-surface); border: 1px solid var(--color-border);
  box-shadow: var(--shadow-card);
}

.saga-top {
  display: flex; justify-content: space-between; align-items: flex-start;
  gap: 1rem; flex-wrap: wrap; margin-bottom: 0.8rem;
}
.saga-title-row { display: flex; align-items: center; gap: 0.65rem; flex-wrap: wrap; }
.saga-title-row h2 { margin: 0; font-size: 1.35rem; }
.saga-author { margin: 0.2rem 0 0; font-size: 0.92rem; color: var(--color-text-muted); font-style: italic; }

.saga-status-badge {
  font-size: 0.76rem; font-weight: 700; padding: 0.16rem 0.6rem; border-radius: 9999px;
}
.st-completed { background: rgba(22, 163, 74, 0.14); color: #15803d; }
.st-in_progress { background: rgba(217, 119, 6, 0.16); color: #b45309; }
.st-not_started { background: var(--color-primary-light); color: var(--color-primary); }

.saga-progress-summary { display: flex; align-items: baseline; gap: 0.65rem; }
.progress-nums { font-size: 0.9rem; color: var(--color-text-muted); }
.progress-pct { font-size: 1.25rem; color: var(--color-primary); }

.saga-bar-track {
  width: 100%; height: 8px; border-radius: 9999px;
  background: var(--color-border); overflow: hidden; margin-bottom: 1.15rem;
}
.saga-bar-fill {
  height: 100%; border-radius: 9999px;
  background: linear-gradient(90deg, #b8860b, var(--color-primary));
  transition: width 0.5s ease;
}

.volumes-strip {
  display: flex; gap: 0.9rem; overflow-x: auto; padding-bottom: 0.35rem;
  scrollbar-width: thin;
}

.volume-card {
  width: 96px; flex-shrink: 0; cursor: pointer;
  display: flex; flex-direction: column; align-items: center; text-align: center;
  transition: transform 0.18s ease;
}
.volume-card:hover { transform: translateY(-4px); }

.vol-cover-wrap { position: relative; width: 84px; height: 126px; margin-bottom: 0.4rem; }
.vol-cover {
  width: 100%; height: 100%; object-fit: cover; border-radius: 6px;
  border: 1px solid var(--color-border); box-shadow: 0 4px 10px rgba(0, 0, 0, 0.18);
}
.vol-to_read .vol-cover,
.vol-wishlist .vol-cover { opacity: 0.72; }

.vol-num {
  position: absolute; top: 4px; left: 4px;
  background: rgba(15, 23, 42, 0.85); color: #fde68a;
  font-size: 0.7rem; font-weight: 800; padding: 1px 6px; border-radius: 6px;
}

.vol-status-dot {
  position: absolute; bottom: 5px; right: 5px;
  width: 11px; height: 11px; border-radius: 50%; border: 2px solid #ffffff;
}
.dot-finished { background: #16a34a; }
.dot-reading { background: #f59e0b; }
.dot-to_read { background: #64748b; }
.dot-wishlist { background: #a855f7; }
.dot-dnf { background: #dc2626; }

.vol-title {
  font-size: 0.8rem; font-weight: 600; color: var(--color-text);
  display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden;
  line-height: 1.25;
}
.vol-meta { font-size: 0.72rem; color: var(--color-text-muted); margin-top: 0.15rem; }

.loading-state,
.empty-state {
  text-align: center; padding: 3.5rem; color: var(--color-text-muted);
  border: 1px dashed var(--color-border); border-radius: 14px; font-style: italic;
}
</style>
