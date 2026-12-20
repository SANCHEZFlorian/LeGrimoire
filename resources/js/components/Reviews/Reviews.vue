<template>
  <div class="reviews-studio">
    <div v-if="isLoading" class="loading-state">Chargement de votre galerie de reviews...</div>

    <div v-else-if="allFinished.length === 0" class="empty-state">
      Aucun livre terminé pour le moment. Terminez un livre pour rédiger votre première chronique !
    </div>

    <div v-else class="studio-layout">
      <!-- ════════ COLONNE GAUCHE : FICHE CHRONIQUE ÉDITABLE (AUTO-SAVE) ════════ -->
      <section class="review-editor-pane" v-if="draft">
        <div class="editor-top">
          <div class="editor-cover-col">
            <img :src="getCover(selectedReading)" :alt="getTitle(selectedReading)" class="editor-cover" />
            <div class="editor-quick-flags">
              <label class="flag-pill" :class="{ active: draft.is_favorite }">
                <input type="checkbox" class="sr-only" v-model="draft.is_favorite" />
                <Icon name="PhHeart" :weight="draft.is_favorite ? 'fill' : 'regular'" size="15" />
                <span>Favori</span>
              </label>
              <label class="flag-pill" :class="{ active: draft.is_reread }">
                <input type="checkbox" class="sr-only" v-model="draft.is_reread" />
                <Icon name="PhArrowsClockwise" weight="bold" size="15" />
                <span>Relecture</span>
              </label>
            </div>
          </div>

          <div class="editor-meta-col">
            <div class="editor-title-row">
              <h2>{{ getTitle(selectedReading) }}</h2>
            </div>

            <p class="editor-author">
              {{ getAuthor(selectedReading) }}
              <span v-if="selectedReading.work?.series_name" class="editor-series">
                · {{ selectedReading.work.series_name }}<template v-if="selectedReading.work.series_number"> #{{ selectedReading.work.series_number }}</template>
              </span>
            </p>

            <div class="meta-chips">
              <span v-if="selectedReading.format || selectedReading.edition?.format" class="meta-chip">
                {{ selectedReading.format || selectedReading.edition?.format }}
              </span>
              <span v-if="selectedReading.pages_count" class="meta-chip">
                {{ selectedReading.pages_count }} p.
              </span>
              <span v-if="selectedReading.book?.genre" class="meta-chip">
                {{ selectedReading.book.genre }}
              </span>
              <span v-if="selectedReading.end_date" class="meta-chip">
                Lu le {{ formatDate(selectedReading.end_date) }}
              </span>
              <span v-if="selectedReading.price" class="meta-chip">
                {{ Number(selectedReading.price).toFixed(2) }} €
              </span>
            </div>

            <!-- Notation directe -->
            <div class="rating-strip">
              <div class="rating-block">
                <label>Note globale</label>
                <RatingInput v-model="draft.rating" :system="ratingSystem" />
              </div>
              <div class="rating-block">
                <label>Niveau Spicy</label>
                <SpiceRating v-model="draft.spice_rating" :editable="true" />
              </div>
            </div>

            <!-- Personnage préféré -->
            <div class="inline-field">
              <label for="rev-fav-char"><Icon name="PhUserFocus" weight="duotone" size="15" /> Personnage préféré</label>
              <input
                id="rev-fav-char"
                type="text"
                v-model="draft.favorite_character"
                placeholder="Ex: Ophélie, Paul Atréides, Edmond Dantès..."
              />
            </div>
          </div>
        </div>

        <!-- Sous-genres, Époque, Type & Moods éditables en direct -->
        <details class="studio-taxo-details">
          <summary>
            <Icon name="PhTag" weight="duotone" size="15" />
            <span>Sous-genres, Époque, Type d'ouvrage, Moods & Tropes</span>
            <span class="taxo-count-preview" v-if="activeTagsSummary">{{ activeTagsSummary }}</span>
          </summary>
          <div class="studio-taxo-body">
            <div class="editor-field">
              <label>Sous-genres</label>
              <TagPicker v-model="draft.sub_genres" category="sub_genres" :multiple="true" addPlaceholder="Nouveau sous-genre..." />
            </div>
            <div class="editor-field">
              <label>Époque</label>
              <TagPicker v-model="draft.era" category="eras" :multiple="false" addPlaceholder="Nouvelle époque..." />
            </div>
            <div class="editor-field">
              <label>Type d'ouvrage</label>
              <TagPicker v-model="draft.story_type" category="story_types" :multiple="false" addPlaceholder="Nouveau type (ex: Manga, Webtoon)..." />
            </div>
            <div class="editor-field">
              <label>Ambiances / Moods</label>
              <TagPicker v-model="draft.moods" category="moods" :multiple="true" addPlaceholder="Nouveau mood..." />
            </div>
            <div class="editor-field">
              <label>Tropes</label>
              <TagPicker v-model="draft.tropes" category="tropes" :multiple="true" addPlaceholder="Nouveau trope..." />
            </div>
          </div>
        </details>

        <!-- Avis détaillé -->
        <div class="editor-field">
          <label for="rev-text"><Icon name="PhNotePencil" weight="duotone" size="16" /> Mon avis détaillé</label>
          <textarea
            id="rev-text"
            v-model="draft.review"
            rows="4"
            placeholder="Notez ici vos impressions à chaud, ce qui vous a marqué, la plume de l'auteur..."
          ></textarea>
        </div>

        <!-- Citations marquantes -->
        <div class="editor-field">
          <div class="field-header-row">
            <label><Icon name="PhQuotes" weight="duotone" size="16" /> Citations marquantes</label>
            <button type="button" class="btn-mini-add" @click="addQuote">
              <Icon name="PhPlus" weight="bold" size="13" /> Ajouter
            </button>
          </div>
          <div v-if="draft.quotes.length === 0" class="empty-sub">Aucune citation enregistrée.</div>
          <div v-for="(q, idx) in draft.quotes" :key="idx" class="sub-entry">
            <textarea v-model="q.text" rows="2" placeholder="« Citation... »"></textarea>
            <div class="sub-entry-foot">
              <input type="text" v-model="q.attribution" placeholder="Personnage / Page (optionnel)" />
              <button type="button" class="btn-mini-rm" aria-label="Retirer la citation" @click="draft.quotes.splice(idx, 1)">
                <Icon name="PhTrash" weight="bold" size="14" />
              </button>
            </div>
          </div>
        </div>

        <!-- Moments favoris -->
        <div class="editor-field">
          <div class="field-header-row">
            <label><Icon name="PhSparkle" weight="duotone" size="16" /> Moments préférés</label>
            <button type="button" class="btn-mini-add" @click="addMoment">
              <Icon name="PhPlus" weight="bold" size="13" /> Ajouter
            </button>
          </div>
          <div v-if="draft.favorite_moments.length === 0" class="empty-sub">Aucun moment favori enregistré.</div>
          <div v-for="(m, idx) in draft.favorite_moments" :key="idx" class="sub-entry">
            <textarea v-model="m.text" rows="2" placeholder="Scène ou passage inoubliable..."></textarea>
            <div class="sub-entry-foot">
              <input type="text" v-model="m.attribution" placeholder="Chapitre / Contexte (optionnel)" />
              <button type="button" class="btn-mini-rm" aria-label="Retirer le moment" @click="draft.favorite_moments.splice(idx, 1)">
                <Icon name="PhTrash" weight="bold" size="14" />
              </button>
            </div>
          </div>
        </div>

        <div class="editor-footer">
          <button type="button" class="btn-open-full" @click="modalOpen = true">
            <Icon name="PhSlidersHorizontal" weight="duotone" size="16" /> Ouvrir la fiche complète
          </button>
        </div>
      </section>

      <!-- ════════ COLONNE DROITE : GALERIE FILTRABLE (MY LIBRARY) ════════ -->
      <aside class="gallery-pane">
        <div class="gallery-controls">
          <div class="search-box">
            <Icon name="PhMagnifyingGlass" weight="bold" size="16" />
            <input type="text" v-model="searchQuery" placeholder="Filtrer la galerie..." />
          </div>
          <div class="gallery-selects">
            <CustomSelect v-model="filterMode" :options="[
              { value: 'all', label: 'Tous les livres lus' },
              { value: 'needs_review', label: 'À noter / sans avis' },
              { value: 'with_review', label: 'Avec avis rédigé' },
              { value: 'favorites', label: 'Coups de cœur' }
            ]" />
            <CustomSelect v-model="sortBy" :options="[
              { value: 'recent', label: 'Récents' },
              { value: 'rating_desc', label: 'Notes ↓' },
              { value: 'title_asc', label: 'Titre A→Z' }
            ]" />
          </div>
        </div>

        <div class="gallery-count">{{ filteredBooks.length }} livre{{ filteredBooks.length > 1 ? 's' : '' }}</div>

        <div class="gallery-grid">
          <button
            v-for="book in filteredBooks"
            :key="book.id"
            type="button"
            class="gallery-tile"
            :class="{ selected: selectedReading?.id === book.id }"
            @click="selectBook(book)"
          >
            <div class="tile-cover-wrap">
              <img :src="getCover(book)" :alt="getTitle(book)" class="tile-cover" />
              <span v-if="book.rating != null" class="tile-rating">{{ formatRating(book.rating) }}</span>
              <span v-if="book.is_favorite" class="tile-fav"><Icon name="PhHeart" weight="fill" size="12" /></span>
              <span v-if="!book.review" class="tile-todo-dot" aria-label="Avis à rédiger"></span>
            </div>
            <span class="tile-title">{{ getTitle(book) }}</span>
            <span class="tile-author">{{ getAuthor(book) }}</span>
          </button>
        </div>
      </aside>
    </div>

    <BookDetailModal
      :visible="modalOpen"
      :reading="selectedReading"
      :ratingSystem="ratingSystem"
      @close="modalOpen = false"
      @saved="onModalSaved"
      @deleted="onDeleted"
    />
  </div>
</template>

<script setup>
import { ref, computed, watch, onMounted } from 'vue';
import axios from 'axios';
import BookDetailModal from '../Shared/BookDetailModal.vue';
import RatingInput from '../Shared/RatingInput.vue';
import SpiceRating from '../Shared/SpiceRating.vue';
import CustomSelect from '../Shared/CustomSelect.vue';
import Icon from '../Shared/Icon.vue';
import { toast } from '../../composables/useFeedback';

const placeholder = "data:image/svg+xml;utf8,<svg xmlns='http://www.w3.org/2000/svg' width='128' height='192' viewBox='0 0 128 192'><rect width='128' height='192' rx='6' fill='%232c1e16'/><rect x='8' y='8' width='112' height='176' rx='4' fill='none' stroke='%23b8860b' stroke-opacity='0.5'/><text x='64' y='100' text-anchor='middle' fill='%23faf6ee' font-family='Georgia,serif' font-size='12'>Couverture</text></svg>";

const isLoading = ref(true);
const readings = ref([]);
const ratingSystem = ref('20_points');
const searchQuery = ref('');
const filterMode = ref('all');
const sortBy = ref('recent');
const selectedReading = ref(null);
const draft = ref(null);
const modalOpen = ref(false);
const saveState = ref('idle');

let isHydrating = false;
let autoSaveTimer = null;
let savedClearTimer = null;

const getCover = (r) => r?.edition?.cover_url || r?.work?.cover_url || r?.book?.cover_url || placeholder;
const getTitle = (r) => r?.work?.title || r?.book?.title || 'Titre inconnu';
const getAuthor = (r) => r?.work?.author || r?.book?.author || 'Auteur inconnu';

const normalizeEntries = (arr, fallbackSingle) => {
  const out = [];
  if (Array.isArray(arr)) {
    for (const item of arr) {
      if (typeof item === 'string' && item.trim()) out.push({ text: item.trim(), attribution: '' });
      else if (item && item.text && item.text.trim()) out.push({ text: item.text.trim(), attribution: item.attribution || '' });
    }
  }
  if (out.length === 0 && fallbackSingle) {
    out.push({ text: fallbackSingle, attribution: '' });
  }
  return out;
};

const selectBook = (book) => {
  if (!book) return;
  isHydrating = true;
  clearTimeout(autoSaveTimer);
  saveState.value = 'idle';
  selectedReading.value = book;
  draft.value = {
    rating: book.rating ?? null,
    spice_rating: book.spice_rating ?? 0,
    is_favorite: Boolean(book.is_favorite),
    is_reread: Boolean(book.is_reread),
    favorite_character: book.favorite_character || '',
    review: book.review || '',
    sub_genres: Array.isArray(book.sub_genres) ? [...book.sub_genres] : [],
    era: book.era || '',
    story_type: book.story_type || '',
    moods: Array.isArray(book.moods) ? [...book.moods] : [],
    tropes: Array.isArray(book.tropes) ? [...book.tropes] : [],
    quotes: normalizeEntries(book.quotes, book.favorite_quote),
    favorite_moments: normalizeEntries(book.favorite_moments, book.favorite_moment),
  };
  setTimeout(() => { isHydrating = false; }, 60);
};

const saveDraft = async () => {
  if (!selectedReading.value || !draft.value) return;
  saveState.value = 'saving';
  try {
    const payload = {
      rating: draft.value.rating,
      spice_rating: draft.value.spice_rating,
      is_favorite: draft.value.is_favorite,
      is_reread: draft.value.is_reread,
      favorite_character: draft.value.favorite_character || null,
      review: draft.value.review || null,
      sub_genres: draft.value.sub_genres || [],
      era: draft.value.era || null,
      story_type: draft.value.story_type || null,
      moods: draft.value.moods || [],
      tropes: draft.value.tropes || [],
      quotes: draft.value.quotes.filter((q) => q.text.trim() !== ''),
      favorite_moments: draft.value.favorite_moments.filter((m) => m.text.trim() !== ''),
    };
    const res = await axios.put(`/api/readings/${selectedReading.value.id}`, payload);
    const updated = res.data;
    const idx = readings.value.findIndex((r) => r.id === updated.id);
    if (idx !== -1) readings.value[idx] = updated;
    selectedReading.value = updated;
    saveState.value = 'saved';
    clearTimeout(savedClearTimer);
    savedClearTimer = setTimeout(() => { saveState.value = 'idle'; }, 2200);
  } catch (e) {
    console.error('Erreur auto-save review', e);
    saveState.value = 'idle';
    toast.error('Impossible de sauvegarder la chronique.');
  }
};

watch(
  draft,
  () => {
    if (isHydrating || !selectedReading.value) return;
    clearTimeout(autoSaveTimer);
    saveState.value = 'saving';
    autoSaveTimer = setTimeout(saveDraft, 550);
  },
  { deep: true }
);

const addQuote = () => draft.value?.quotes.push({ text: '', attribution: '' });
const addMoment = () => draft.value?.favorite_moments.push({ text: '', attribution: '' });

const activeTagsSummary = computed(() => {
  if (!draft.value) return '';
  const items = [
    ...(draft.value.sub_genres || []),
    draft.value.era,
    draft.value.story_type,
    ...(draft.value.moods || []),
  ].filter(Boolean);
  return items.slice(0, 4).join(' · ');
});

const allFinished = computed(() =>
  readings.value.filter((r) => ['finished', 'past_read', 'dnf'].includes(r.status))
);

const filteredBooks = computed(() => {
  let list = [...allFinished.value];

  if (filterMode.value === 'with_review') {
    list = list.filter((r) => r.review && r.review.trim().length > 0);
  } else if (filterMode.value === 'needs_review') {
    list = list.filter((r) => !r.review || !r.review.trim() || r.rating == null);
  } else if (filterMode.value === 'favorites') {
    list = list.filter((r) => r.is_favorite);
  }

  const q = searchQuery.value.trim().toLowerCase();
  if (q) {
    list = list.filter((r) =>
      `${getTitle(r)} ${getAuthor(r)} ${r.review || ''} ${r.favorite_character || ''}`.toLowerCase().includes(q)
    );
  }

  return list.sort((a, b) => {
    if (sortBy.value === 'rating_desc') return (Number(b.rating) || -1) - (Number(a.rating) || -1);
    if (sortBy.value === 'title_asc') return getTitle(a).localeCompare(getTitle(b), 'fr');
    return new Date(b.end_date || b.updated_at || 0) - new Date(a.end_date || a.updated_at || 0);
  });
});

onMounted(async () => {
  try {
    const [readingsRes, prefsRes] = await Promise.all([
      axios.get('/api/readings'),
      axios.get('/api/user/preferences'),
    ]);
    readings.value = readingsRes.data;
    ratingSystem.value = prefsRes.data.rating_system || '20_points';
    if (filteredBooks.value.length > 0) {
      selectBook(filteredBooks.value[0]);
    }
  } catch (e) {
    console.error(e);
  } finally {
    isLoading.value = false;
  }
});

const formatRating = (r) => {
  if (r == null) return '';
  if (ratingSystem.value === '5_stars') return `${r}/5`;
  if (ratingSystem.value === '10_points') return `${r}/10`;
  return `${r}/20`;
};

const formatDate = (dateStr) => {
  if (!dateStr) return '';
  const d = new Date(dateStr);
  return isNaN(d.getTime()) ? dateStr : d.toLocaleDateString('fr-FR', { day: 'numeric', month: 'short', year: 'numeric' });
};

const onModalSaved = (updated) => {
  const idx = readings.value.findIndex((r) => r.id === updated.id);
  if (idx !== -1) readings.value[idx] = updated;
  if (selectedReading.value?.id === updated.id) {
    selectBook(updated);
  }
};

const onDeleted = (deletedId) => {
  readings.value = readings.value.filter((r) => r.id !== deletedId);
  if (selectedReading.value?.id === deletedId) {
    if (filteredBooks.value.length > 0) selectBook(filteredBooks.value[0]);
    else { selectedReading.value = null; draft.value = null; }
  }
};
</script>

<style scoped>
.reviews-studio { width: 100%; }

.studio-layout {
  display: grid;
  grid-template-columns: minmax(0, 1.35fr) minmax(300px, 0.95fr);
  gap: 1.5rem;
  align-items: start;
}

/* ── Colonne gauche : Fiche Chronique ── */
.review-editor-pane {
  background: var(--color-surface);
  border: 1px solid var(--color-border);
  border-radius: 16px;
  padding: 1.5rem;
  box-shadow: var(--shadow-card);
  display: flex;
  flex-direction: column;
  gap: 1.15rem;
}

.editor-top {
  display: flex;
  gap: 1.35rem;
  align-items: flex-start;
}

.editor-cover-col {
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 0.65rem;
  flex-shrink: 0;
}

.editor-cover {
  width: 124px;
  height: 186px;
  object-fit: cover;
  border-radius: 10px;
  border: 1px solid var(--color-border);
  box-shadow: 0 8px 20px rgba(0, 0, 0, 0.2);
}

.editor-quick-flags {
  display: flex;
  flex-direction: column;
  gap: 0.4rem;
  width: 100%;
}

.flag-pill {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: 0.35rem;
  padding: 0.32rem 0.6rem;
  border-radius: 8px;
  border: 1px solid var(--color-border);
  background: var(--color-bg);
  color: var(--color-text-muted);
  font-size: 0.82rem;
  font-weight: 600;
  cursor: pointer;
  transition: all 0.16s ease;
}

.flag-pill.active {
  background: var(--color-primary-light);
  border-color: var(--color-primary);
  color: var(--color-primary);
}

.editor-meta-col { flex: 1; min-width: 0; display: flex; flex-direction: column; gap: 0.55rem; }

.editor-title-row {
  display: flex;
  justify-content: space-between;
  align-items: flex-start;
  gap: 0.75rem;
  flex-wrap: wrap;
}
.editor-title-row h2 { margin: 0; font-size: 1.45rem; line-height: 1.2; }

.autosave-pill {
  display: inline-flex;
  align-items: center;
  gap: 0.35rem;
  padding: 0.2rem 0.65rem;
  border-radius: 9999px;
  font-size: 0.78rem;
  font-weight: 600;
  background: var(--color-bg);
  color: var(--color-text-muted);
  border: 1px solid var(--color-border);
}
.autosave-pill.saving { color: var(--color-primary); border-color: var(--color-primary); }
.autosave-pill.saved { color: #15803d; background: rgba(22, 163, 74, 0.12); border-color: rgba(22, 163, 74, 0.3); }

.editor-author { margin: 0; color: var(--color-text-muted); font-style: italic; font-size: 0.96rem; }
.editor-series { color: var(--color-primary); font-style: normal; font-weight: 600; }

.meta-chips { display: flex; flex-wrap: wrap; gap: 0.4rem; }
.meta-chip {
  font-size: 0.78rem; font-weight: 600;
  padding: 0.15rem 0.55rem; border-radius: 9999px;
  background: var(--color-bg); border: 1px solid var(--color-border); color: var(--color-text-muted);
}

.rating-strip {
  display: flex;
  flex-wrap: wrap;
  gap: 1.2rem;
  padding: 0.65rem 0.85rem;
  border-radius: 10px;
  background: var(--color-bg);
  border: 1px solid var(--color-border);
}
.rating-block { display: flex; flex-direction: column; gap: 0.25rem; }
.rating-block label { font-size: 0.8rem; font-weight: 700; color: var(--color-text-muted); text-transform: uppercase; letter-spacing: 0.4px; }

.inline-field,
.editor-field { display: flex; flex-direction: column; gap: 0.4rem; }
.inline-field label,
.editor-field label {
  display: inline-flex; align-items: center; gap: 0.4rem;
  font-size: 0.92rem; font-weight: 700; color: var(--color-text);
}

.inline-field input,
.editor-field textarea,
.sub-entry input,
.sub-entry textarea {
  width: 100%;
  padding: 0.58rem 0.8rem;
  border-radius: 8px;
  border: 1px solid var(--color-border);
  background: var(--color-bg);
  color: var(--color-text);
  font-size: 0.96rem;
  line-height: 1.5;
  box-sizing: border-box;
}
.inline-field input:focus,
.editor-field textarea:focus,
.sub-entry input:focus,
.sub-entry textarea:focus {
  outline: none;
  border-color: var(--color-primary);
  box-shadow: 0 0 0 3px var(--color-primary-light);
}

.studio-taxo-details {
  border: 1px solid var(--color-border);
  border-radius: 10px;
  background: var(--color-bg);
  padding: 0.65rem 0.9rem;
}
.studio-taxo-details summary {
  display: flex;
  align-items: center;
  gap: 0.45rem;
  font-weight: 700;
  font-size: 0.9rem;
  color: var(--color-primary);
  cursor: pointer;
  flex-wrap: wrap;
}
.taxo-count-preview {
  margin-left: auto;
  font-size: 0.78rem;
  font-weight: 500;
  color: var(--color-text-muted);
}
.studio-taxo-body {
  display: flex;
  flex-direction: column;
  gap: 0.8rem;
  margin-top: 0.8rem;
  padding-top: 0.75rem;
  border-top: 1px solid var(--color-border);
}

.field-header-row { display: flex; justify-content: space-between; align-items: center; }
.btn-mini-add {
  display: inline-flex; align-items: center; gap: 0.3rem;
  padding: 0.28rem 0.65rem; border-radius: 8px;
  border: 1px solid var(--color-primary); background: transparent; color: var(--color-primary);
  font-size: 0.82rem; font-weight: 700;
}
.btn-mini-add:hover { background: var(--color-primary); color: #ffffff; }

.empty-sub { font-size: 0.86rem; color: var(--color-text-muted); font-style: italic; }

.sub-entry {
  display: flex; flex-direction: column; gap: 0.4rem;
  padding: 0.65rem; border-radius: 10px;
  background: var(--color-bg); border: 1px solid var(--color-border);
}
.sub-entry-foot { display: flex; gap: 0.45rem; align-items: center; }
.btn-mini-rm {
  padding: 0.45rem; border-radius: 8px; border: 1px solid var(--color-border);
  background: transparent; color: #dc2626; display: inline-flex; align-items: center;
}
.btn-mini-rm:hover { background: rgba(220, 38, 38, 0.1); border-color: #dc2626; }

.editor-footer { display: flex; justify-content: flex-end; padding-top: 0.5rem; border-top: 1px solid var(--color-border); }
.btn-open-full {
  display: inline-flex; align-items: center; gap: 0.45rem;
  padding: 0.5rem 1rem; border-radius: 10px;
  border: 1px solid var(--color-border); background: var(--color-bg); color: var(--color-text);
  font-size: 0.9rem; font-weight: 600;
}
.btn-open-full:hover { border-color: var(--color-primary); color: var(--color-primary); }

/* ── Colonne droite : Galerie ── */
.gallery-pane {
  background: var(--color-surface);
  border: 1px solid var(--color-border);
  border-radius: 16px;
  padding: 1.15rem;
  box-shadow: var(--shadow-card);
  position: sticky;
  top: 86px;
  max-height: calc(100vh - 110px);
  display: flex;
  flex-direction: column;
  gap: 0.75rem;
}

.gallery-controls { display: flex; flex-direction: column; gap: 0.55rem; }
.search-box {
  display: flex; align-items: center; gap: 0.5rem;
  padding: 0.45rem 0.75rem; border-radius: 10px;
  background: var(--color-bg); border: 1px solid var(--color-border); color: var(--color-text-muted);
}
.search-box input {
  flex: 1; border: none; background: transparent; color: var(--color-text); outline: none; font-size: 0.92rem;
}
.gallery-selects { display: grid; grid-template-columns: 1fr 1fr; gap: 0.5rem; }
.gallery-count { font-size: 0.82rem; font-weight: 700; color: var(--color-text-muted); text-transform: uppercase; letter-spacing: 0.5px; }

.gallery-grid {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(98px, 1fr));
  gap: 0.75rem;
  overflow-y: auto;
  padding-right: 4px;
  scrollbar-width: thin;
}

.gallery-tile {
  display: flex; flex-direction: column; align-items: center; text-align: center;
  padding: 0.45rem; border-radius: 10px;
  border: 2px solid transparent; background: var(--color-bg);
  transition: transform 0.16s ease, border-color 0.16s ease;
}
.gallery-tile:hover { transform: translateY(-2px); border-color: var(--color-border); }
.gallery-tile.selected { border-color: var(--color-primary); background: var(--color-primary-light); }

.tile-cover-wrap { position: relative; width: 100%; aspect-ratio: 2/3; margin-bottom: 0.35rem; }
.tile-cover { width: 100%; height: 100%; object-fit: cover; border-radius: 6px; }
.tile-rating {
  position: absolute; bottom: 4px; left: 50%; transform: translateX(-50%);
  background: rgba(15, 23, 42, 0.85); color: #fde68a;
  font-size: 0.68rem; font-weight: 800; padding: 1px 6px; border-radius: 9999px; white-space: nowrap;
}
.tile-fav {
  position: absolute; top: 4px; right: 4px; color: #e11d48;
  background: rgba(255, 255, 255, 0.9); border-radius: 50%;
  width: 20px; height: 20px; display: inline-flex; align-items: center; justify-content: center;
}
.tile-todo-dot {
  position: absolute; top: 5px; left: 5px; width: 9px; height: 9px;
  border-radius: 50%; background: #f59e0b; border: 1.5px solid #ffffff;
}
.tile-title {
  font-size: 0.78rem; font-weight: 700; color: var(--color-text); line-height: 1.2;
  display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden;
}
.tile-author {
  font-size: 0.7rem; color: var(--color-text-muted); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; max-width: 100%;
}

.loading-state,
.empty-state {
  text-align: center; padding: 3.5rem; color: var(--color-text-muted);
  border: 1px dashed var(--color-border); border-radius: 14px; font-style: italic;
}

.sr-only {
  position: absolute; width: 1px; height: 1px; padding: 0; margin: -1px;
  overflow: hidden; clip: rect(0, 0, 0, 0); white-space: nowrap; border: 0;
}
.spin { animation: spin 0.9s linear infinite; }
@keyframes spin { from { transform: rotate(0deg); } to { transform: rotate(360deg); } }

@media (max-width: 980px) {
  .studio-layout { grid-template-columns: 1fr; }
  .gallery-pane { position: static; max-height: 420px; }
}
@media (max-width: 600px) {
  .editor-top { flex-direction: column; align-items: center; }
  .editor-meta-col { width: 100%; }
}
</style>
