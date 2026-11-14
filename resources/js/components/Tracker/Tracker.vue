<template>
  <div class="tracker-container">
    <div class="tracker-header">
      <div>
        <h1 class="page-title"><Icon name="PhBooks" weight="duotone" /> Ma Bibliothèque</h1>
        <p class="page-subtitle">Suivi de vos lectures, de votre pile à lire (PAL) et de votre collection.</p>
      </div>

      <!-- Sélecteur de Mode d'Affichage -->
      <div class="view-mode-selector">
        <Tooltip text="Affichage en Grille de couvertures">
          <button
            type="button"
            class="view-btn"
            :class="{ active: viewMode === 'grid' }"
            @click="viewMode = 'grid'"
          >
            <Icon name="PhSquaresFour" weight="bold" />
            <span class="view-btn-label">Grille</span>
          </button>
        </Tooltip>

        <Tooltip text="Affichage en Liste détaillée">
          <button
            type="button"
            class="view-btn"
            :class="{ active: viewMode === 'list' }"
            @click="viewMode = 'list'"
          >
            <Icon name="PhListDashes" weight="bold" />
            <span class="view-btn-label">Liste</span>
          </button>
        </Tooltip>

        <Tooltip text="Affichage Étagère de bibliothèque">
          <button
            type="button"
            class="view-btn"
            :class="{ active: viewMode === 'shelf' }"
            @click="viewMode = 'shelf'"
          >
            <Icon name="PhBookshelf" weight="bold" />
            <span class="view-btn-label">Étagère</span>
          </button>
        </Tooltip>
      </div>
    </div>

    <div v-if="isLoading" class="loading-state">
      <div class="loading-pulse">Consultation de votre bibliothèque...</div>
    </div>

    <div v-else class="tracker-content">
      <!-- Recherche et Filtres -->
      <div class="search-and-filters">
        <div class="search-bar">
          <Icon name="PhMagnifyingGlass" weight="bold" class="search-icon" />
          <input 
            type="text" 
            v-model="searchQuery" 
            placeholder="Rechercher par titre, auteur, saga..." 
          />
          <button v-if="searchQuery" class="clear-btn" @click="searchQuery = ''" type="button" title="Effacer la recherche">
            <Icon name="PhX" weight="bold" />
          </button>
        </div>

        <div class="filters-bar">
          <div class="filter-group">
            <label>Statut</label>
            <CustomSelect v-model="filterStatus" :options="[
              { value: 'all', label: 'Tous les statuts' },
              { value: 'reading', label: '📖 En cours' },
              { value: 'finished', label: '✅ Lus (Terminés)' },
              { value: 'to_read', label: '⏳ À lire (PAL)' },
              { value: 'wishlist', label: '✨ Wishlist' },
              { value: 'dnf', label: '❌ Abandonnés (DNF)' }
            ]" />
          </div>

          <div class="filter-group">
            <label>Format</label>
            <CustomSelect v-model="filterFormat" :options="[
              { value: 'all', label: 'Tous formats' },
              { value: 'Broché', label: 'Broché' },
              { value: 'Relié', label: 'Relié' },
              { value: 'Poche', label: 'Poche' },
              { value: 'Numérique', label: 'Numérique' },
              { value: 'Audio', label: 'Audio' }
            ]" />
          </div>

          <div class="filter-group">
            <label>Genre</label>
            <CustomSelect v-model="filterGenre" :options="genreOptions" />
          </div>

          <div class="filter-group">
            <label>Trier par</label>
            <CustomSelect v-model="sortBy" :options="[
              { value: 'recent', label: '📅 Plus récents d\'abord' },
              { value: 'oldest', label: '📅 Plus anciens d\'abord' },
              { value: 'rating_desc', label: '⭐ Meilleures notes' },
              { value: 'title_asc', label: '🔤 Titre (A → Z)' },
              { value: 'author_asc', label: '✍️ Auteur (A → Z)' },
              { value: 'progress_desc', label: '📊 Progression (%)' }
            ]" />
          </div>
        </div>
      </div>

      <!-- Tops du mois -->
      <section v-if="topBooks.length > 0 && viewMode !== 'list'" class="tops-section">
        <h2 class="section-title"><Icon name="PhTrophy" weight="duotone" /> Coups de cœur & Tops du mois</h2>
        <div class="tops-grid">
          <div v-for="reading in topBooks" :key="reading.id" class="top-book-card" @click="openDetail(reading)">
            <div class="cover-wrapper">
              <img :src="getCover(reading)" alt="Couverture" class="book-cover" />
              <Icon name="PhStar" weight="fill" class="award-badge" />
            </div>
            <div class="book-info">
              <h3>{{ getTitle(reading) }}</h3>
              <p>{{ getAuthor(reading) }}</p>
            </div>
          </div>
        </div>
      </section>

      <!-- ════════ MODE 1 : GRILLE VISUELLE DE COUVERTURES ════════ -->
      <section v-if="viewMode === 'grid'" class="view-grid-section">
        <div class="section-header-info">
          <span class="count-badge">{{ sortedAndFilteredBooks.length }} livre(s) trouvé(s)</span>
        </div>

        <div class="library-cards-grid">
          <div
            v-for="reading in sortedAndFilteredBooks"
            :key="reading.id"
            class="library-card"
            @click="openDetail(reading)"
          >
            <!-- Colonne Couverture & Format -->
            <div class="card-cover-wrap">
              <img :src="getCover(reading)" alt="Couverture" class="card-cover-img" />
              <span class="format-tag">{{ reading.format || reading.edition?.format || 'Broché' }}</span>
              <Icon v-if="reading.is_favorite" name="PhHeart" weight="fill" class="card-fav-icon" />
            </div>

            <!-- Colonne Contenu -->
            <div class="card-content">
              <div class="card-top-row">
                <span class="status-pill" :class="'status-' + reading.status">
                  {{ getStatusLabel(reading.status) }}
                </span>
                <span v-if="reading.rating != null" class="card-rating">
                  ⭐ {{ formatRating(reading.rating) }}
                </span>
              </div>

              <h3 class="card-book-title">{{ getTitle(reading) }}</h3>
              <p class="card-book-author">Par {{ getAuthor(reading) }}</p>

              <p v-if="reading.work?.series_name" class="card-series-info">
                <Icon name="PhBooks" weight="duotone" /> Saga {{ reading.work.series_name }}
                <span v-if="reading.work.series_number">#{{ reading.work.series_number }}</span>
              </p>

              <!-- Barre de progression pour livres en cours -->
              <div v-if="reading.status === 'reading'" class="card-progress-wrap" @click.stop>
                <div class="progress-labels">
                  <span>{{ reading.current_page || 0 }} / {{ getPagesCount(reading) }} p.</span>
                  <strong>{{ getProgressPct(reading) }}%</strong>
                </div>
                <div class="progress-bar-track">
                  <div class="progress-bar-thumb" :style="{ width: getProgressPct(reading) + '%' }"></div>
                </div>

                <!-- Contrôles rapides en 1 clic -->
                <div class="quick-controls-row">
                  <button
                    type="button"
                    class="btn-quick-step"
                    @click="quickUpdatePages(reading, 10)"
                    title="Ajouter 10 pages lues"
                  >
                    +10 p.
                  </button>
                  <button
                    type="button"
                    class="btn-quick-step"
                    @click="quickUpdatePages(reading, 50)"
                    title="Ajouter 50 pages lues"
                  >
                    +50 p.
                  </button>
                  <button
                    type="button"
                    class="btn-quick-step finish-step"
                    @click="quickFinishBook(reading)"
                    title="Marquer comme lu"
                  >
                    <Icon name="PhCheckCircle" weight="bold" /> Lu
                  </button>
                </div>
              </div>

              <!-- Date de lecture / statut terminé -->
              <div v-else-if="reading.status === 'finished' && reading.end_date" class="card-finished-meta">
                <Icon name="PhCalendarCheck" weight="duotone" /> Terminé le {{ formatDate(reading.end_date) }}
              </div>
            </div>
          </div>
        </div>
      </section>

      <!-- ════════ MODE 2 : VUE LISTE ÉPURÉE ════════ -->
      <section v-else-if="viewMode === 'list'" class="view-list-section">
        <div class="section-header-info">
          <span class="count-badge">{{ sortedAndFilteredBooks.length }} livre(s) trouvé(s)</span>
        </div>

        <div class="list-table-wrapper">
          <table class="library-table">
            <thead>
              <tr>
                <th class="th-cover">Livre</th>
                <th>Titre & Saga</th>
                <th>Auteur</th>
                <th>Statut</th>
                <th>Format</th>
                <th>Progression</th>
                <th>Note</th>
                <th class="th-actions">Action</th>
              </tr>
            </thead>
            <tbody>
              <tr
                v-for="reading in sortedAndFilteredBooks"
                :key="reading.id"
                class="table-row"
                @click="openDetail(reading)"
              >
                <td class="td-cover">
                  <img :src="getCover(reading)" alt="Couverture" class="thumb-cover" />
                </td>
                <td class="td-title-col">
                  <div class="td-title">{{ getTitle(reading) }}</div>
                  <div v-if="reading.work?.series_name" class="td-series">
                    {{ reading.work.series_name }} (Tome {{ reading.work.series_number || 1 }})
                  </div>
                </td>
                <td class="td-author">{{ getAuthor(reading) }}</td>
                <td>
                  <span class="status-pill" :class="'status-' + reading.status">
                    {{ getStatusLabel(reading.status) }}
                  </span>
                </td>
                <td class="td-format">{{ reading.format || reading.edition?.format || 'Broché' }}</td>
                <td class="td-progress">
                  <div v-if="reading.status === 'reading'">
                    <div class="mini-progress-txt">{{ reading.current_page || 0 }} / {{ getPagesCount(reading) }} p. ({{ getProgressPct(reading) }}%)</div>
                    <div class="mini-progress-track">
                      <div class="mini-progress-thumb" :style="{ width: getProgressPct(reading) + '%' }"></div>
                    </div>
                  </div>
                  <span v-else-if="reading.status === 'finished'" class="txt-finished">100% ({{ getPagesCount(reading) }} p.)</span>
                  <span v-else class="text-muted">—</span>
                </td>
                <td class="td-rating">
                  <span v-if="reading.rating != null" class="table-rating-pill">⭐ {{ formatRating(reading.rating) }}</span>
                  <span v-else class="text-muted">—</span>
                </td>
                <td class="td-actions" @click.stop>
                  <button type="button" class="btn-table-view" @click="openDetail(reading)">
                    Détails →
                  </button>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </section>

      <!-- ════════ MODE 3 : ÉTAGÈRE EN BOIS HISTORIQUE ════════ -->
      <section v-else-if="viewMode === 'shelf'" class="shelf-section">
        <h2 class="section-title">
          <Icon name="PhBookshelf" weight="duotone" /> Étagère
          <span class="shelf-count">({{ sortedAndFilteredBooks.length }})</span>
        </h2>
        <div class="wood-shelf">
          <div class="books-container">
            <div
              v-for="reading in sortedAndFilteredBooks"
              :key="reading.id"
              class="book-spine"
              @click="openDetail(reading)"
              :style="{ backgroundColor: getSpineColor(reading) }"
              :title="getTitle(reading) + ' par ' + getAuthor(reading)"
            >
              <span class="book-title">{{ getTitle(reading) }}</span>
            </div>
          </div>
          <div class="shelf-plank"></div>
        </div>
      </section>

      <div v-if="sortedAndFilteredBooks.length === 0 && !isLoading" class="empty-state">
        <span v-if="searchQuery">Aucun livre ne correspond à votre recherche "{{ searchQuery }}".</span>
        <span v-else>Aucun livre ne correspond à vos filtres sélectionnés.</span>
      </div>
    </div>

    <!-- Modale -->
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
import BookDetailModal from '../Shared/BookDetailModal.vue';
import Icon from '../Shared/Icon.vue';
import CustomSelect from '../Shared/CustomSelect.vue';
import Tooltip from '../Shared/Tooltip.vue';

const placeholder = 'https://via.placeholder.com/128x192.png?text=Pas+de+couverture';
const isLoading = ref(true);
const readings = ref([]);
const searchQuery = ref('');
const filterStatus = ref('all');
const filterFormat = ref('all');
const filterGenre = ref('all');
const sortBy = ref('recent');
const viewMode = ref('grid'); // 'grid' | 'list' | 'shelf'
const modalOpen = ref(false);
const selectedReading = ref(null);
const ratingSystem = ref('20_points');

const fetchData = async () => {
  isLoading.value = true;
  try {
    const [readingsRes, prefsRes] = await Promise.all([
      axios.get('/api/readings'),
      axios.get('/api/user/preferences'),
    ]);
    readings.value = readingsRes.data;
    ratingSystem.value = prefsRes.data.rating_system || '20_points';
  } catch (e) {
    console.error("Erreur bibliothèque", e);
  } finally {
    isLoading.value = false;
  }
};

onMounted(fetchData);

const getCover = (r) => r.edition?.cover_url || r.work?.cover_url || r.book?.cover_url || placeholder;
const getTitle = (r) => r.work?.title || r.book?.title || 'Titre inconnu';
const getAuthor = (r) => r.work?.author || r.book?.author || 'Auteur inconnu';
const getSpineColor = (r) => r.edition?.spine_color || r.work?.spine_color || r.book?.spine_color || '#4A3525';
const getPagesCount = (r) => Number(r.pages_count || r.edition?.default_pages_count || 1);

const getProgressPct = (r) => {
  const current = Number(r.current_page || 0);
  const total = getPagesCount(r);
  if (total <= 0) return 0;
  return Math.min(100, Math.round((current / total) * 100));
};

const getStatusLabel = (status) => {
  switch (status) {
    case 'reading': return 'En cours';
    case 'finished': return 'Lu';
    case 'to_read': return 'À lire (PAL)';
    case 'wishlist': return 'Wishlist';
    case 'dnf': return 'DNF';
    default: return status || 'Inconnu';
  }
};

const formatRating = (rating) => {
  if (rating == null) return '';
  return ratingSystem.value === '5_stars' ? `${rating}/5` : `${rating}/20`;
};

const formatDate = (dateStr) => {
  if (!dateStr) return '';
  try {
    const d = new Date(dateStr);
    return d.toLocaleDateString('fr-FR', { day: 'numeric', month: 'short', year: 'numeric' });
  } catch {
    return dateStr;
  }
};

const getGenresList = (r) => {
  const g = r.work?.genres || r.book?.genres;
  if (Array.isArray(g)) return g;
  if (typeof g === 'string') return [g];
  if (r.book?.genre) return [r.book.genre];
  return [];
};

const genres = computed(() => {
  const set = new Set();
  readings.value.forEach(r => {
    getGenresList(r).forEach(g => set.add(g));
  });
  return [...set].sort();
});

const genreOptions = computed(() => [
  { value: 'all', label: 'Tous les genres' },
  ...genres.value.map(g => ({ value: g, label: g }))
]);

const topBooks = computed(() => {
  return readings.value.filter(r => {
    const awards = r.work?.custom_awards || r.book?.custom_awards;
    if (!awards || awards.length === 0) return false;
    if (searchQuery.value.trim()) {
      const q = searchQuery.value.trim().toLowerCase();
      const title = (getTitle(r) || '').toLowerCase();
      const author = (getAuthor(r) || '').toLowerCase();
      const saga = (r.work?.series_name || '').toLowerCase();
      return title.includes(q) || author.includes(q) || saga.includes(q);
    }
    return true;
  });
});

const sortedAndFilteredBooks = computed(() => {
  let list = [...readings.value];

  // Filtre texte
  if (searchQuery.value.trim()) {
    const q = searchQuery.value.trim().toLowerCase();
    list = list.filter(r => {
      const title = (getTitle(r) || '').toLowerCase();
      const author = (getAuthor(r) || '').toLowerCase();
      const saga = (r.work?.series_name || '').toLowerCase();
      return title.includes(q) || author.includes(q) || saga.includes(q);
    });
  }

  // Filtres statut, format, genre
  if (filterStatus.value !== 'all') {
    list = list.filter(r => r.status === filterStatus.value);
  }
  if (filterFormat.value !== 'all') {
    list = list.filter(r => (r.format || r.edition?.format) === filterFormat.value);
  }
  if (filterGenre.value !== 'all') {
    list = list.filter(r => getGenresList(r).includes(filterGenre.value));
  }

  // Tri dynamique
  list.sort((a, b) => {
    if (sortBy.value === 'recent') {
      const da = new Date(a.updated_at || a.created_at || 0).getTime();
      const db = new Date(b.updated_at || b.created_at || 0).getTime();
      return db - da;
    }
    if (sortBy.value === 'oldest') {
      const da = new Date(a.created_at || 0).getTime();
      const db = new Date(b.created_at || 0).getTime();
      return da - db;
    }
    if (sortBy.value === 'rating_desc') {
      return (Number(b.rating) || 0) - (Number(a.rating) || 0);
    }
    if (sortBy.value === 'title_asc') {
      return getTitle(a).localeCompare(getTitle(b), 'fr', { sensitivity: 'base' });
    }
    if (sortBy.value === 'author_asc') {
      return getAuthor(a).localeCompare(getAuthor(b), 'fr', { sensitivity: 'base' });
    }
    if (sortBy.value === 'progress_desc') {
      return getProgressPct(b) - getProgressPct(a);
    }
    return 0;
  });

  return list;
});

// Contrôles d'avancement rapide en 1 clic
const quickUpdatePages = async (reading, delta) => {
  const total = getPagesCount(reading);
  const current = Number(reading.current_page || 0);
  const newPage = Math.min(total, current + delta);
  const willFinish = newPage >= total;

  reading.current_page = newPage;
  if (willFinish) {
    reading.status = 'finished';
    reading.end_date = new Date().toISOString().substring(0, 10);
  }

  try {
    await axios.put(`/api/readings/${reading.id}`, {
      current_page: reading.current_page,
      status: reading.status,
      end_date: reading.end_date
    });
  } catch (err) {
    console.error("Erreur mise à jour rapide", err);
    fetchData();
  }
};

const quickFinishBook = async (reading) => {
  const total = getPagesCount(reading);
  reading.current_page = total;
  reading.status = 'finished';
  reading.end_date = new Date().toISOString().substring(0, 10);

  try {
    await axios.put(`/api/readings/${reading.id}`, {
      current_page: total,
      status: 'finished',
      end_date: reading.end_date
    });
  } catch (err) {
    console.error("Erreur finish", err);
    fetchData();
  }
};

const openDetail = (reading) => {
  selectedReading.value = reading;
  modalOpen.value = true;
};

const onSaved = (updated) => {
  const idx = readings.value.findIndex(r => r.id === updated.id);
  if (idx !== -1) readings.value[idx] = updated;
  else fetchData();
};

const onDeleted = (deletedId) => {
  readings.value = readings.value.filter(r => r.id !== deletedId);
};
</script>

<style scoped>
.tracker-container { width: 100%; }

.tracker-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  flex-wrap: wrap;
  gap: 1rem;
  margin-bottom: 1.5rem;
}

.page-title {
  font-size: 2.2rem;
  margin: 0;
  color: var(--color-primary);
  display: flex;
  align-items: center;
  gap: 0.6rem;
}

.page-subtitle {
  margin: 0.2rem 0 0;
  font-size: 0.95rem;
  color: var(--color-text-muted);
}

/* View Mode Selector */
.view-mode-selector {
  display: inline-flex;
  background: var(--color-surface);
  border: 1px solid var(--color-border);
  border-radius: 12px;
  padding: 4px;
  gap: 3px;
  box-shadow: 0 1px 3px rgba(0,0,0,0.04);
}

.view-btn {
  display: inline-flex;
  align-items: center;
  gap: 0.4rem;
  padding: 0.5rem 0.85rem;
  border-radius: 8px;
  border: none;
  background: transparent;
  color: var(--color-text-muted);
  font-size: 0.85rem;
  font-weight: 600;
  cursor: pointer;
  transition: all 0.2s;
}

.view-btn:hover {
  color: var(--color-text);
}

.view-btn.active {
  background: var(--color-primary);
  color: #fff;
  box-shadow: 0 1px 3px rgba(0,0,0,0.15);
}

.section-title { display: flex; align-items: center; gap: 0.5rem; color: var(--color-primary); }
.loading-state { text-align: center; padding: 4rem; color: var(--color-text-muted); font-style: italic; }

.search-and-filters {
  display: flex;
  flex-direction: column;
  gap: 1.2rem;
  margin-bottom: 2rem;
}

.search-bar {
  position: relative;
  display: flex;
  align-items: center;
  background: var(--color-surface);
  border: 1px solid var(--color-border);
  border-radius: 12px;
  padding: 0.6rem 1rem;
  box-shadow: var(--shadow-sm, 0 1px 3px rgba(0,0,0,0.05));
  max-width: 500px;
}

.search-icon {
  color: var(--color-text-muted);
  font-size: 1.2rem;
  margin-right: 0.75rem;
}

.search-bar input {
  flex: 1;
  border: none;
  background: transparent;
  font-size: 1rem;
  color: var(--color-text);
  font-family: inherit;
  outline: none;
}

.clear-btn {
  background: none;
  border: none;
  color: var(--color-text-muted);
  font-size: 1.1rem;
  cursor: pointer;
  padding: 0.2rem;
  display: flex;
  align-items: center;
  justify-content: center;
  transition: color 0.2s;
}

.clear-btn:hover {
  color: var(--color-text);
}

.filters-bar { display: flex; gap: 1rem; flex-wrap: wrap; }
.filter-group { display: flex; flex-direction: column; gap: 0.3rem; }
.filter-group label { font-size: 0.8rem; color: var(--color-text-muted); text-transform: uppercase; letter-spacing: 0.5px; }

.section-header-info {
  display: flex;
  justify-content: flex-end;
  margin-bottom: 1rem;
}

.count-badge {
  font-size: 0.85rem;
  font-weight: 600;
  color: var(--color-text-muted);
}

/* Tops */
.tops-section { margin-bottom: 2.5rem; }
.tops-grid { display: flex; flex-wrap: wrap; gap: 1.5rem; }
.top-book-card { width: 130px; cursor: pointer; transition: transform 0.2s; }
.top-book-card:hover { transform: translateY(-6px); }
.cover-wrapper { position: relative; border-radius: 8px; overflow: hidden; box-shadow: var(--shadow-card); }
.book-cover { width: 100%; height: 195px; object-fit: cover; display: block; border: 1px solid var(--color-border); }
.award-badge {
  position: absolute; bottom: -8px; right: -8px; background: var(--color-accent, #fbbf24);
  color: white; border-radius: 50%; width: 30px; height: 30px; display: flex;
  justify-content: center; align-items: center; font-size: 1rem;
  box-shadow: 0 2px 6px rgba(0,0,0,0.2); border: 2px solid var(--color-surface);
}
.book-info h3 { margin: 0.5rem 0 0.1rem; font-size: 0.9rem; font-weight: 600; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; color: var(--color-text); }
.book-info p { margin: 0; font-size: 0.8rem; color: var(--color-text-muted); }

/* ══ GRILLE DE COUVERTURES ══ */
.library-cards-grid {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(330px, 1fr));
  gap: 1.25rem;
  margin-bottom: 2.5rem;
}

.library-card {
  display: flex;
  gap: 1.1rem;
  padding: 1.1rem;
  border: 1px solid var(--color-border);
  border-radius: var(--border-radius, 14px);
  background: var(--color-surface);
  box-shadow: 0 1px 3px rgba(0,0,0,0.03);
  cursor: pointer;
  transition: transform 0.2s, box-shadow 0.2s;
}

.library-card:hover {
  transform: translateY(-3px);
  box-shadow: 0 8px 20px rgba(0,0,0,0.07);
}

.card-cover-wrap {
  position: relative;
  width: 90px;
  height: 135px;
  flex-shrink: 0;
  border-radius: 8px;
  overflow: hidden;
  box-shadow: 0 2px 8px rgba(0,0,0,0.12);
}

.card-cover-img {
  width: 100%;
  height: 100%;
  object-fit: cover;
  display: block;
}

.format-tag {
  position: absolute;
  bottom: 0;
  left: 0;
  right: 0;
  background: rgba(0,0,0,0.75);
  color: #fff;
  font-size: 0.65rem;
  font-weight: 600;
  text-align: center;
  padding: 2px 4px;
  backdrop-blur: 2px;
}

.card-fav-icon {
  position: absolute;
  top: 4px;
  right: 4px;
  color: #e11d48;
  font-size: 1.1rem;
  filter: drop-shadow(0 1px 2px rgba(0,0,0,0.3));
}

.card-content {
  flex: 1;
  min-width: 0;
  display: flex;
  flex-direction: column;
}

.card-top-row {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 0.4rem;
}

.status-pill {
  font-size: 0.7rem;
  font-weight: 700;
  padding: 2px 8px;
  border-radius: 9999px;
  text-transform: uppercase;
  letter-spacing: 0.3px;
}

.status-reading { background: rgba(16, 185, 129, 0.15); color: #059669; }
.status-finished { background: rgba(59, 130, 246, 0.15); color: #2563eb; }
.status-to_read { background: rgba(245, 158, 11, 0.15); color: #d97706; }
.status-wishlist { background: rgba(168, 85, 247, 0.15); color: #7c3aed; }
.status-dnf { background: rgba(239, 68, 68, 0.15); color: #dc2626; }

.card-rating {
  font-size: 0.8rem;
  font-weight: 700;
  color: #d97706;
}

.card-book-title {
  margin: 0 0 0.15rem;
  font-size: 1.05rem;
  font-weight: 700;
  color: var(--color-text);
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}

.card-book-author {
  margin: 0 0 0.3rem;
  font-size: 0.85rem;
  color: var(--color-text-muted);
  font-style: italic;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}

.card-series-info {
  margin: 0 0 0.5rem;
  font-size: 0.75rem;
  color: var(--color-primary);
  display: flex;
  align-items: center;
  gap: 0.3rem;
}

/* Progress bar inside card */
.card-progress-wrap {
  margin-top: auto;
  padding-top: 0.4rem;
  display: flex;
  flex-direction: column;
  gap: 0.35rem;
}

.progress-labels {
  display: flex;
  justify-content: space-between;
  font-size: 0.75rem;
  color: var(--color-text-muted);
}

.progress-bar-track {
  width: 100%;
  height: 6px;
  background: var(--color-border);
  border-radius: 9999px;
  overflow: hidden;
}

.progress-bar-thumb {
  height: 100%;
  background: var(--color-primary);
  border-radius: 9999px;
  transition: width 0.3s ease;
}

.quick-controls-row {
  display: flex;
  gap: 0.35rem;
  margin-top: 0.35rem;
}

.btn-quick-step {
  padding: 2px 7px;
  border-radius: 6px;
  border: 1px solid var(--color-border);
  background: var(--color-bg);
  color: var(--color-text);
  font-size: 0.75rem;
  font-weight: 600;
  cursor: pointer;
  transition: all 0.15s;
}

.btn-quick-step:hover {
  background: var(--color-primary);
  color: #fff;
  border-color: var(--color-primary);
}

.finish-step {
  margin-left: auto;
  background: rgba(16, 185, 129, 0.1);
  color: #059669;
  border-color: rgba(16, 185, 129, 0.3);
  display: inline-flex;
  align-items: center;
  gap: 0.2rem;
}

.finish-step:hover {
  background: #059669;
  color: #fff;
  border-color: #059669;
}

.card-finished-meta {
  margin-top: auto;
  font-size: 0.75rem;
  color: var(--color-text-muted);
  display: flex;
  align-items: center;
  gap: 0.3rem;
  padding-top: 0.4rem;
}

/* ══ VUE LISTE ÉPURÉE ══ */
.list-table-wrapper {
  background: var(--color-surface);
  border: 1px solid var(--color-border);
  border-radius: var(--border-radius, 14px);
  overflow-x: auto;
  box-shadow: 0 1px 3px rgba(0,0,0,0.03);
  margin-bottom: 2.5rem;
}

.library-table {
  width: 100%;
  border-collapse: collapse;
  text-align: left;
  font-size: 0.85rem;
}

.library-table th {
  padding: 0.9rem 1rem;
  background: var(--color-bg);
  color: var(--color-text-muted);
  font-size: 0.75rem;
  text-transform: uppercase;
  letter-spacing: 0.5px;
  border-bottom: 1px solid var(--color-border);
}

.library-table td {
  padding: 0.75rem 1rem;
  border-bottom: 1px solid var(--color-border);
  vertical-align: middle;
}

.table-row {
  cursor: pointer;
  transition: background 0.15s;
}

.table-row:hover {
  background: rgba(0,0,0,0.02);
}

.th-cover, .td-cover { width: 50px; text-align: center; }
.thumb-cover { width: 36px; height: 54px; object-fit: cover; border-radius: 4px; box-shadow: 0 1px 4px rgba(0,0,0,0.1); }
.td-title { font-weight: 700; color: var(--color-text); }
.td-series { font-size: 0.75rem; color: var(--color-primary); }
.td-author { color: var(--color-text-muted); font-style: italic; }
.td-format { color: var(--color-text-muted); }
.mini-progress-txt { font-size: 0.75rem; color: var(--color-text-muted); margin-bottom: 3px; }
.mini-progress-track { width: 120px; height: 5px; background: var(--color-border); border-radius: 9999px; overflow: hidden; }
.mini-progress-thumb { height: 100%; background: var(--color-primary); border-radius: 9999px; }
.txt-finished { color: #059669; font-weight: 600; font-size: 0.8rem; }
.table-rating-pill { font-weight: 700; color: #d97706; }
.btn-table-view {
  padding: 0.35rem 0.75rem;
  border: 1px solid var(--color-border);
  background: transparent;
  color: var(--color-primary);
  border-radius: 6px;
  font-size: 0.8rem;
  font-weight: 600;
  cursor: pointer;
  transition: all 0.2s;
  white-space: nowrap;
}
.btn-table-view:hover {
  background: var(--color-primary);
  color: #fff;
}

/* ══ ÉTAGÈRE EN BOIS HISTORIQUE ══ */
.shelf-section { margin-bottom: 3rem; }
.shelf-section h2 { margin-bottom: 1rem; }
.shelf-count { font-weight: 400; color: var(--color-text-muted); font-size: 1rem; }
.wood-shelf { padding: 2rem 2rem 0; }
.books-container {
  display: flex; align-items: flex-end; justify-content: flex-start;
  gap: 2px; padding: 0 20px; min-height: 220px; flex-wrap: wrap; position: relative; z-index: 1;
}
.shelf-plank {
  width: 100%; height: 15px; background: linear-gradient(to bottom, #6b4423, #3e2714);
  box-shadow: 0 5px 10px rgba(0,0,0,0.3); border-radius: 2px; margin-top: -2px; z-index: 0; position: relative;
}
.book-spine {
  width: 42px; height: 180px; border-radius: 3px 3px 0 0;
  box-shadow: inset 4px 0 10px rgba(0,0,0,0.2), inset -2px 0 5px rgba(255,255,255,0.1);
  display: flex; align-items: center; justify-content: center;
  cursor: pointer; transition: transform 0.2s ease; z-index: 1;
}
.book-spine:hover { transform: translateY(-10px); z-index: 10; }
.book-title {
  writing-mode: vertical-rl; text-orientation: mixed; transform: rotate(180deg);
  color: #fff; font-size: 0.8rem; text-shadow: 1px 1px 2px rgba(0,0,0,0.8);
  white-space: nowrap; overflow: hidden; text-overflow: ellipsis; max-height: 90%;
}

.empty-state {
  text-align: center; padding: 3rem; color: var(--color-text-muted); font-style: italic; font-size: 1.1rem;
  border: 1px dashed var(--color-border); border-radius: 12px;
}

@media (max-width: 700px) {
  .tracker-header { flex-direction: column; align-items: flex-start; }
  .filters-bar { flex-direction: column; }
  .library-cards-grid { grid-template-columns: 1fr; }
}
</style>
