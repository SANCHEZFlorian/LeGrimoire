<template>
  <div class="chronicle-container">

    <!-- Header -->
    <div class="chronicle-header">
      <h1 class="page-title"><Icon name="PhCalendarDots" weight="duotone" /> Chronique de Lecture</h1>
      <div class="chronicle-header-controls">
        <button
          v-if="data && data.total_books > 0"
          type="button"
          class="btn-export-recap"
          :disabled="isExporting"
          @click="exportAnnualRecap"
        >
          <Icon name="PhDownloadSimple" weight="bold" size="17" />
          <span>{{ isExporting ? 'Export...' : `Exporter ${selectedYear} (PNG)` }}</span>
        </button>
        <div class="year-selector">
          <button type="button" class="year-nav-btn" @click="prevYear" :disabled="!canGoPrev" aria-label="Année précédente">‹</button>
          <span class="year-label">{{ selectedYear }}</span>
          <button type="button" class="year-nav-btn" @click="nextYear" :disabled="!canGoNext" aria-label="Année suivante">›</button>
        </div>
      </div>
    </div>

    <!-- Loading -->
    <div v-if="isLoading" class="loading-state">
      <div class="loading-ornament"><Icon name="PhSparkle" weight="duotone" /></div>
      Chargement de votre chronique...
    </div>

    <template v-else-if="data">
      <!-- Barre de sélection du mois -->
      <nav class="month-picker-bar" aria-label="Filtrer la chronique par mois">
        <button
          type="button"
          class="month-chip"
          :class="{ active: selectedMonth === null }"
          @click="selectedMonth = null"
        >
          <span>Année {{ selectedYear }}</span>
          <span class="chip-count">{{ data.total_books }}</span>
        </button>
        <button
          v-for="m in allMonthsSummary"
          :key="m.month_number"
          type="button"
          class="month-chip"
          :class="{ active: selectedMonth === m.month_number, empty: m.total_books === 0 }"
          :disabled="m.total_books === 0"
          @click="selectedMonth = m.month_number"
        >
          <span>{{ m.short_name }}</span>
          <span class="chip-count" v-if="m.total_books > 0">{{ m.total_books }}</span>
        </button>
      </nav>

      <!-- VUE FOCUS MOIS (harmonisée avec la vue Année) -->
      <div v-if="selectedMonthData" ref="focusedMonthRef" class="month-focus-sheet" :data-season="getSeason(selectedMonthData.month_number)">
        <div class="mf-header-bar">
          <div>
            <span class="mf-season-tag">{{ seasonLabel(selectedMonthData.month_number) }} · {{ selectedYear }}</span>
            <h2 class="mf-title-hero">{{ capitalize(selectedMonthData.month_name) }} {{ selectedYear }}</h2>
          </div>
          <div class="mf-header-actions">
            <button type="button" class="btn-back-year" @click="selectedMonth = null">
              <Icon name="PhArrowLeft" weight="bold" size="15" />
              <span>Vue annuelle</span>
            </button>
            <button
              type="button"
              class="btn-export-recap"
              :disabled="isExporting"
              @click="exportFocusedMonth"
            >
              <Icon name="PhCamera" weight="duotone" size="17" />
              <span>{{ isExporting ? 'Export...' : 'Exporter ce mois (PNG)' }}</span>
            </button>
          </div>
        </div>

        <!-- Mêmes badges stat-pill que la vue annuelle -->
        <section class="annual-stats">
          <div class="stats-row">
            <div class="stat-pill">
              <span class="stat-pill-icon"><Icon name="PhBookOpen" weight="duotone" /></span>
              <div>
                <div class="stat-pill-value">{{ selectedMonthData.total_books }}</div>
                <div class="stat-pill-label">livre{{ selectedMonthData.total_books > 1 ? 's' : '' }} lu{{ selectedMonthData.total_books > 1 ? 's' : '' }}</div>
              </div>
            </div>
            <div class="stat-pill">
              <span class="stat-pill-icon"><Icon name="PhFileText" weight="duotone" /></span>
              <div>
                <div class="stat-pill-value">{{ (selectedMonthData.total_pages || 0).toLocaleString('fr-FR') }}</div>
                <div class="stat-pill-label">pages</div>
              </div>
            </div>
            <div class="stat-pill" v-if="selectedMonthData.top_genre">
              <span class="stat-pill-icon"><Icon name="PhTag" weight="duotone" /></span>
              <div>
                <div class="stat-pill-value">{{ selectedMonthData.top_genre }}</div>
                <div class="stat-pill-label">genre principal</div>
              </div>
            </div>
            <div class="stat-pill" v-if="focusedMonthTopAuthor">
              <span class="stat-pill-icon"><Icon name="PhPenNib" weight="duotone" /></span>
              <div>
                <div class="stat-pill-value">{{ focusedMonthTopAuthor }}</div>
                <div class="stat-pill-label">auteur principal</div>
              </div>
            </div>
            <div class="stat-pill" v-if="selectedMonthData.avg_rating !== null">
              <span class="stat-pill-icon"><Icon name="PhStar" weight="duotone" /></span>
              <div>
                <div class="stat-pill-value">{{ formatRating(selectedMonthData.avg_rating) }}</div>
                <div class="stat-pill-label">note moyenne</div>
              </div>
            </div>
          </div>
        </section>

        <!-- Coup de cœur du mois (même mise en scène que le Coup de cœur annuel) -->
        <section class="year-favorite-section" v-if="focusedMonthFavorite">
          <div class="section-ornament">✦ ✦ ✦</div>
          <h2>Coup de cœur de {{ selectedMonthData.month_name }}</h2>
          <div class="year-favorite-card" @click="openDetail(focusedMonthFavorite)">
            <div class="fav-cover-wrapper">
              <img
                :src="focusedMonthFavorite.book.cover_url || placeholder"
                :alt="focusedMonthFavorite.book.title"
                class="fav-cover"
              />
              <div class="fav-crown"><Icon name="PhCrown" weight="fill" /></div>
            </div>
            <div class="fav-info">
              <div class="fav-badge-label">Coup de cœur du mois</div>
              <h3>{{ focusedMonthFavorite.book.title }}</h3>
              <p class="fav-author">{{ focusedMonthFavorite.book.author }}</p>
              <p class="fav-genre" v-if="focusedMonthFavorite.book.genre">{{ focusedMonthFavorite.book.genre }}</p>
              <p class="fav-rating" v-if="focusedMonthFavorite.rating !== null">
                {{ formatRating(focusedMonthFavorite.rating) }}
              </p>
              <p class="fav-date">
                Terminé le {{ formatDate(focusedMonthFavorite.end_date) }}
              </p>
              <p class="fav-review" v-if="focusedMonthFavorite.review">
                « {{ truncate(focusedMonthFavorite.review, 220) }} »
              </p>
            </div>
          </div>
          <div class="section-ornament">✦ ✦ ✦</div>
        </section>

        <!-- Liste harmonieuse des lectures du mois -->
        <section class="mf-gallery-section">
          <h2 class="podium-title">
            <Icon name="PhBooks" weight="duotone" />
            Lectures de {{ selectedMonthData.month_name }} ({{ selectedMonthData.books.length }})
          </h2>
          <div class="mf-books-detailed">
            <div
              v-for="reading in selectedMonthData.books"
              :key="reading.id"
              class="mf-book-card"
              @click="openDetail(reading)"
            >
              <img :src="reading.book.cover_url || placeholder" :alt="reading.book.title" class="mf-book-cover" />
              <div class="mf-book-info">
                <div class="mf-book-top">
                  <h3>{{ reading.book.title }}</h3>
                  <span class="mf-book-rating" v-if="reading.rating !== null">{{ formatRating(reading.rating) }}</span>
                </div>
                <p class="mf-book-author">{{ reading.book.author }}</p>
                <div class="mf-book-tags">
                  <span v-if="reading.format || reading.book.format" class="mf-tag">{{ reading.format || reading.book.format }}</span>
                  <span v-if="reading.book.genre" class="mf-tag">{{ reading.book.genre }}</span>
                  <span v-if="reading.is_favorite" class="mf-tag fav"><Icon name="PhHeart" weight="fill" size="12" /> Coup de cœur</span>
                  <span v-if="reading.is_reread" class="mf-tag">Relecture</span>
                  <span v-if="reading.favorite_character" class="mf-tag"><Icon name="PhUserFocus" weight="duotone" size="12" /> {{ reading.favorite_character }}</span>
                </div>
                <p class="mf-book-review" v-if="reading.review">« {{ truncate(reading.review, 160) }} »</p>
                <p class="mf-book-quote" v-if="getFirstQuote(reading)">
                  <Icon name="PhQuotes" weight="duotone" size="13" /> {{ truncate(getFirstQuote(reading), 120) }}
                </p>
                <span class="mf-book-date">Terminé le {{ formatDate(reading.end_date) }}</span>
              </div>
            </div>
          </div>
        </section>
      </div>

      <!-- VUE ANNÉE COMPLÈTE -->
      <template v-else>
      <!-- Zone exportable du récapitulatif annuel -->
      <div ref="annualRecapRef" class="annual-recap-sheet">
      <!-- Stats annuelles -->
      <section class="annual-stats">
        <div class="stats-row">
          <div class="stat-pill">
            <span class="stat-pill-icon"><Icon name="PhBookOpen" weight="duotone" /></span>
            <div>
              <div class="stat-pill-value">{{ data.total_books }}</div>
              <div class="stat-pill-label">livres lus</div>
            </div>
          </div>
          <div class="stat-pill">
            <span class="stat-pill-icon"><Icon name="PhFileText" weight="duotone" /></span>
            <div>
              <div class="stat-pill-value">{{ data.total_pages.toLocaleString('fr-FR') }}</div>
              <div class="stat-pill-label">pages</div>
            </div>
          </div>
          <div class="stat-pill" v-if="hasListening">
            <span class="stat-pill-icon"><Icon name="PhHeadphones" weight="duotone" /></span>
            <div>
              <div class="stat-pill-value">{{ data.total_listening }}</div>
              <div class="stat-pill-label">heures écoutées</div>
            </div>
          </div>
          <div class="stat-pill" v-if="data.top_genre">
            <span class="stat-pill-icon"><Icon name="PhTag" weight="duotone" /></span>
            <div>
              <div class="stat-pill-value">{{ data.top_genre }}</div>
              <div class="stat-pill-label">genre principal</div>
            </div>
          </div>
          <div class="stat-pill" v-if="data.top_author">
            <span class="stat-pill-icon"><Icon name="PhPenNib" weight="duotone" /></span>
            <div>
              <div class="stat-pill-value">{{ data.top_author }}</div>
              <div class="stat-pill-label">auteur principal</div>
            </div>
          </div>
          <div class="stat-pill" v-if="data.avg_rating !== null">
            <span class="stat-pill-icon"><Icon name="PhStar" weight="duotone" /></span>
            <div>
              <div class="stat-pill-value">{{ formatRating(data.avg_rating) }}</div>
              <div class="stat-pill-label">note moyenne</div>
            </div>
          </div>
        </div>
      </section>

      <!-- Coup de cœur de l'année -->
      <section class="year-favorite-section" v-if="data.year_favorite">
        <div class="section-ornament">✦ ✦ ✦</div>
        <h2>Coup de cœur {{ selectedYear }}</h2>
        <div class="year-favorite-card" @click="openDetail(data.year_favorite)">
          <div class="fav-cover-wrapper">
            <img
              :src="data.year_favorite.book.cover_url || placeholder"
              :alt="data.year_favorite.book.title"
              class="fav-cover"
            />
            <div class="fav-crown"><Icon name="PhCrown" weight="fill" /></div>
          </div>
          <div class="fav-info">
            <div class="fav-badge-label">Coup de cœur de l'année</div>
            <h3>{{ data.year_favorite.book.title }}</h3>
            <p class="fav-author">{{ data.year_favorite.book.author }}</p>
            <p class="fav-genre" v-if="data.year_favorite.book.genre">{{ data.year_favorite.book.genre }}</p>
            <p class="fav-rating" v-if="data.year_favorite.rating !== null">
              {{ formatRating(data.year_favorite.rating) }}
            </p>
            <p class="fav-date">
              Terminé le {{ formatDate(data.year_favorite.end_date) }}
            </p>
            <p class="fav-review" v-if="data.year_favorite.review">
              « {{ truncate(data.year_favorite.review, 200) }} »
            </p>
          </div>
        </div>
        <div class="section-ornament">✦ ✦ ✦</div>
      </section>

      <!-- Podium Top 3 de l'année -->
      <section class="podium-section" v-if="topThreeBooks.length >= 2">
        <h2 class="podium-title"><Icon name="PhTrophy" weight="duotone" /> Podium de {{ selectedYear }}</h2>
        <div class="podium-grid">
          <div
            v-for="(item, idx) in topThreeBooks"
            :key="item.id"
            class="podium-card"
            :class="'podium-rank-' + (idx + 1)"
            @click="openDetail(item)"
          >
            <div class="podium-medal">#{{ idx + 1 }}</div>
            <img :src="item.book.cover_url || placeholder" :alt="item.book.title" class="podium-cover" />
            <div class="podium-meta">
              <h3>{{ item.book.title }}</h3>
              <p>{{ item.book.author }}</p>
              <span class="podium-rating" v-if="item.rating !== null">{{ formatRating(item.rating) }}</span>
            </div>
          </div>
        </div>
      </section>
      </div>

      <!-- Message si aucune lecture -->
      <div v-if="data.total_books === 0" class="empty-year">
        <div class="empty-icon"><Icon name="PhMailbox" weight="duotone" /></div>
        <p>Aucune lecture terminée en {{ selectedYear }}.</p>
      </div>

      <!-- Frise chronologique horizontale alternée (en dessous / au-dessus) -->
      <section class="timeline-section" v-if="data.total_books > 0">
        <div class="timeline-header-row">
          <h2><Icon name="PhPath" weight="duotone" /> Frise chronologique {{ selectedYear }}</h2>
          <div class="htimeline-nav">
            <button type="button" class="ht-nav-btn" @click="scrollTimeline(-320)" aria-label="Défiler vers la gauche">
              <Icon name="PhCaretLeft" weight="bold" size="16" />
            </button>
            <button type="button" class="ht-nav-btn" @click="scrollTimeline(320)" aria-label="Défiler vers la droite">
              <Icon name="PhCaretRight" weight="bold" size="16" />
            </button>
          </div>
        </div>

        <div ref="timelineScrollRef" class="htimeline-scroll">
          <div class="htimeline-track">
            <div class="htimeline-axis" aria-hidden="true"></div>

            <div
              v-for="(month, idx) in activeMonths"
              :key="month.month_number"
              class="ht-column"
              :class="idx % 2 === 0 ? 'is-below' : 'is-above'"
              :data-season="getSeason(month.month_number)"
            >
              <!-- Carte au-dessus (mois pairs : Février, Avril, Juin...) -->
              <div class="ht-slot ht-slot-top">
                <article v-if="idx % 2 === 1" class="ht-card">
                  <div class="ht-card-head">
                    <button type="button" class="ht-month-link" @click="selectedMonth = month.month_number">
                      {{ capitalize(month.month_name) }}
                    </button>
                    <Tooltip text="Exporter le récap de ce mois en PNG">
                      <button
                        type="button"
                        class="btn-export-month"
                        :aria-label="`Exporter ${capitalize(month.month_name)} ${selectedYear} en PNG`"
                        :disabled="isExporting"
                        @click="exportMonthCard($event, month)"
                      >
                        <Icon name="PhCamera" weight="duotone" size="15" />
                      </button>
                    </Tooltip>
                  </div>
                  <div class="ht-card-meta">
                    <strong>{{ month.total_books }} livre{{ month.total_books > 1 ? 's' : '' }}</strong>
                    <span v-if="month.total_pages > 0"> · {{ month.total_pages.toLocaleString('fr-FR') }} p.</span>
                    <span v-if="month.avg_rating !== null"> · {{ formatRating(month.avg_rating) }}</span>
                  </div>
                  <div class="ht-books-row">
                    <Tooltip
                      v-for="reading in month.books"
                      :key="reading.id"
                      :text="`${reading.book.title} — ${reading.book.author}${reading.rating !== null ? ' (' + formatRating(reading.rating) + ')' : ''}`"
                    >
                      <div
                        class="book-thumb ht-thumb"
                        :class="{ 'is-fav': isFavorite(reading, month) }"
                        @click="openDetail(reading)"
                      >
                        <img :src="reading.book.cover_url || placeholder" :alt="reading.book.title" class="book-thumb-img" />
                        <div class="thumb-crown" v-if="isFavorite(reading, month)"><Icon name="PhCrown" weight="fill" /></div>
                        <div class="thumb-heart" v-else-if="reading.is_favorite"><Icon name="PhHeart" weight="fill" /></div>
                        <div class="thumb-rating" v-if="reading.rating !== null">{{ formatRating(reading.rating) }}</div>
                      </div>
                    </Tooltip>
                  </div>
                </article>
                <div v-else class="ht-opposite-label">
                  <span>{{ capitalize(month.month_name) }}</span>
                  <small>{{ seasonLabel(month.month_number) }}</small>
                </div>
              </div>

              <!-- Noeud central sur la ligne horizontale -->
              <div class="ht-center">
                <div class="ht-stem" :class="idx % 2 === 0 ? 'stem-down' : 'stem-up'"></div>
                <Tooltip :text="`Ouvrir le bilan de ${capitalize(month.month_name)}`">
                  <button
                    type="button"
                    class="ht-node"
                    @click="selectedMonth = month.month_number"
                  >
                    {{ padMonth(month.month_number) }}
                  </button>
                </Tooltip>
              </div>

              <!-- Carte en dessous (mois impairs : Janvier, Mars, Mai...) -->
              <div class="ht-slot ht-slot-bottom">
                <article v-if="idx % 2 === 0" class="ht-card">
                  <div class="ht-card-head">
                    <button type="button" class="ht-month-link" @click="selectedMonth = month.month_number">
                      {{ capitalize(month.month_name) }}
                    </button>
                    <Tooltip text="Exporter le récap de ce mois en PNG">
                      <button
                        type="button"
                        class="btn-export-month"
                        :aria-label="`Exporter ${capitalize(month.month_name)} ${selectedYear} en PNG`"
                        :disabled="isExporting"
                        @click="exportMonthCard($event, month)"
                      >
                        <Icon name="PhCamera" weight="duotone" size="15" />
                      </button>
                    </Tooltip>
                  </div>
                  <div class="ht-card-meta">
                    <strong>{{ month.total_books }} livre{{ month.total_books > 1 ? 's' : '' }}</strong>
                    <span v-if="month.total_pages > 0"> · {{ month.total_pages.toLocaleString('fr-FR') }} p.</span>
                    <span v-if="month.avg_rating !== null"> · {{ formatRating(month.avg_rating) }}</span>
                  </div>
                  <div class="ht-books-row">
                    <Tooltip
                      v-for="reading in month.books"
                      :key="reading.id"
                      :text="`${reading.book.title} — ${reading.book.author}${reading.rating !== null ? ' (' + formatRating(reading.rating) + ')' : ''}`"
                    >
                      <div
                        class="book-thumb ht-thumb"
                        :class="{ 'is-fav': isFavorite(reading, month) }"
                        @click="openDetail(reading)"
                      >
                        <img :src="reading.book.cover_url || placeholder" :alt="reading.book.title" class="book-thumb-img" />
                        <div class="thumb-crown" v-if="isFavorite(reading, month)"><Icon name="PhCrown" weight="fill" /></div>
                        <div class="thumb-heart" v-else-if="reading.is_favorite"><Icon name="PhHeart" weight="fill" /></div>
                        <div class="thumb-rating" v-if="reading.rating !== null">{{ formatRating(reading.rating) }}</div>
                      </div>
                    </Tooltip>
                  </div>
                </article>
                <div v-else class="ht-opposite-label">
                  <span>{{ capitalize(month.month_name) }}</span>
                  <small>{{ seasonLabel(month.month_number) }}</small>
                </div>
              </div>
            </div>
          </div>
        </div>
      </section>
      </template>

    </template>

    <!-- Modale -->
    <BookDetailModal
      :visible="modalOpen"
      :reading="selectedReading"
      :ratingSystem="ratingSystem"
      @close="modalOpen = false"
      @saved="onSaved"
    />
  </div>
</template>

<script setup>
import { ref, computed, onMounted, watch } from 'vue';
import { useRouter } from 'vue-router';
import axios from 'axios';
import BookDetailModal from '../Shared/BookDetailModal.vue';
import Icon from '../Shared/Icon.vue';
import { toast } from '../../composables/useFeedback';
import { exportRecapPoster } from '../../utils/recapExporter';

const router = useRouter();
const placeholder = "data:image/svg+xml;utf8,<svg xmlns='http://www.w3.org/2000/svg' width='100' height='150' viewBox='0 0 100 150'><rect width='100' height='150' rx='6' fill='%232c1e16'/><rect x='6' y='6' width='88' height='138' rx='4' fill='none' stroke='%23b8860b' stroke-opacity='0.5'/><text x='50' y='80' text-anchor='middle' fill='%23faf6ee' font-family='Georgia,serif' font-size='11'>Livre</text></svg>";

const isLoading   = ref(true);
const isExporting = ref(false);
const annualRecapRef = ref(null);
const focusedMonthRef = ref(null);
const timelineScrollRef = ref(null);
const selectedMonth = ref(null);
const data        = ref(null);
const selectedYear = ref(new Date().getFullYear());
const modalOpen   = ref(false);
const selectedReading = ref(null);
const ratingSystem = ref('20_points');

// ───── Fetch ─────
const fetchChronicle = async () => {
  isLoading.value = true;
  try {
    const res = await axios.get('/api/chronicle', { params: { year: selectedYear.value } });
    data.value = res.data;
    ratingSystem.value = res.data.rating_system || '20_points';
  } catch (err) {
    if (err.response?.status === 401) router.push('/login');
    else console.error('Erreur chronicle', err);
  } finally {
    isLoading.value = false;
  }
};

onMounted(fetchChronicle);

// ───── Navigation années ─────
const availableYears = computed(() => data.value?.available_years ?? [new Date().getFullYear()]);
const canGoPrev = computed(() => {
  const idx = availableYears.value.indexOf(selectedYear.value);
  return idx > 0;
});
const canGoNext = computed(() => {
  const idx = availableYears.value.indexOf(selectedYear.value);
  return idx < availableYears.value.length - 1;
});

const prevYear = () => {
  const idx = availableYears.value.indexOf(selectedYear.value);
  if (idx > 0) { selectedYear.value = availableYears.value[idx - 1]; }
};
const nextYear = () => {
  const idx = availableYears.value.indexOf(selectedYear.value);
  if (idx < availableYears.value.length - 1) { selectedYear.value = availableYears.value[idx + 1]; }
};

watch(selectedYear, () => {
  selectedMonth.value = null;
  fetchChronicle();
});

// ───── Computed ─────
const shortMonthNames = ['Janv.', 'Févr.', 'Mars', 'Avr.', 'Mai', 'Juin', 'Juil.', 'Août', 'Sept.', 'Oct.', 'Nov.', 'Déc.'];

const allMonthsSummary = computed(() => {
  const months = data.value?.months ?? [];
  return months.map((m) => ({
    ...m,
    short_name: shortMonthNames[(m.month_number || 1) - 1] || m.month_name,
  }));
});

const selectedMonthData = computed(() => {
  if (selectedMonth.value === null) return null;
  return (data.value?.months ?? []).find((m) => m.month_number === selectedMonth.value) || null;
});

const focusedMonthFavorite = computed(() => {
  const m = selectedMonthData.value;
  if (!m) return null;
  return m.favorite || (m.books && m.books.length > 0 ? m.books[0] : null);
});

const focusedMonthTopAuthor = computed(() => {
  const books = selectedMonthData.value?.books || [];
  if (books.length === 0) return null;
  const counts = {};
  for (const r of books) {
    const a = r.book?.author;
    if (a) counts[a] = (counts[a] || 0) + 1;
  }
  const sorted = Object.entries(counts).sort((a, b) => b[1] - a[1]);
  return sorted[0]?.[0] || null;
});

const scrollTimeline = (delta) => {
  if (!timelineScrollRef.value) return;
  timelineScrollRef.value.scrollBy({ left: delta, behavior: 'smooth' });
};

const seasonLabel = (monthNumber) => {
  const s = getSeason(monthNumber);
  if (s === 'printemps') return 'Printemps';
  if (s === 'ete') return 'Été';
  if (s === 'automne') return 'Automne';
  return 'Hiver';
};

const activeMonths = computed(() =>
  (data.value?.months ?? []).filter((m) => m.total_books > 0)
);

const topThreeBooks = computed(() => {
  const all = activeMonths.value.flatMap((m) => m.books || []);
  return [...all]
    .filter((b) => b.rating !== null && b.rating !== undefined)
    .sort((a, b) => Number(b.rating) - Number(a.rating) || (b.is_favorite ? 1 : 0) - (a.is_favorite ? 1 : 0))
    .slice(0, 3);
});

const getFirstQuote = (reading) => {
  if (Array.isArray(reading.quotes) && reading.quotes.length > 0) {
    const q = reading.quotes[0];
    return typeof q === 'string' ? q : q?.text || '';
  }
  return reading.favorite_quote || '';
};

const exportAnnualRecap = async () => {
  if (!data.value) return;
  isExporting.value = true;
  try {
    const allBooks = activeMonths.value.flatMap((m) => m.books || []);
    const kpis = [
      { value: data.value.total_books, label: 'Livres lus' },
      { value: (data.value.total_pages || 0).toLocaleString('fr-FR'), label: 'Pages lues' },
      { value: data.value.avg_rating != null ? formatRating(data.value.avg_rating) : '—', label: 'Note moyenne' },
      { value: data.value.top_genre || '—', label: 'Genre phare' },
    ];
    await exportRecapPoster({
      title: `Bilan de Lecture ${selectedYear.value}`,
      subtitle: `${data.value.total_books} ouvrages savourés tout au long de l'année`,
      kpis,
      books: allBooks,
      favoriteBook: data.value.year_favorite,
      ratingFormatter: formatRating,
      filename: `carnet-lecture-bilan-${selectedYear.value}.png`,
    });
    toast.success(`Affiche HD ${selectedYear.value} téléchargée.`);
  } catch (e) {
    console.error('Erreur export HD', e);
    toast.error("Impossible de générer l'affiche PNG.");
  } finally {
    isExporting.value = false;
  }
};

const exportMonthPoster = async (month) => {
  if (!month) return;
  isExporting.value = true;
  try {
    const monthLabel = capitalize(month.month_name);
    const kpis = [
      { value: month.total_books, label: month.total_books > 1 ? 'Livres lus' : 'Livre lu' },
      { value: (month.total_pages || 0).toLocaleString('fr-FR'), label: 'Pages lues' },
      { value: month.avg_rating != null ? formatRating(month.avg_rating) : '—', label: 'Note moyenne' },
      { value: month.top_genre || seasonLabel(month.month_number), label: month.top_genre ? 'Genre phare' : 'Saison' },
    ];
    await exportRecapPoster({
      title: `${monthLabel} ${selectedYear.value}`,
      subtitle: `Chronique mensuelle · ${seasonLabel(month.month_number)}`,
      kpis,
      books: month.books || [],
      favoriteBook: month.favorite || (month.books && month.books[0]) || null,
      ratingFormatter: formatRating,
      filename: `carnet-lecture-${selectedYear.value}-${padMonth(month.month_number)}.png`,
    });
    toast.success(`Affiche HD de ${monthLabel} téléchargée.`);
  } catch (e) {
    console.error('Erreur export mois HD', e);
    toast.error("Impossible de générer l'affiche du mois.");
  } finally {
    isExporting.value = false;
  }
};

const exportFocusedMonth = () => exportMonthPoster(selectedMonthData.value);
const exportMonthCard = (_event, month) => exportMonthPoster(month);

const hasListening = computed(() => {
  const t = data.value?.total_listening;
  return t && t !== '0:00:00';
});

// ───── Helpers ─────
const isFavorite = (reading, month) => {
  return month.favorite && reading.id === month.favorite.id;
};

const formatRating = (r) => {
  if (r === null || r === undefined) return '';
  if (ratingSystem.value === '5_stars') return r + '/5';
  if (ratingSystem.value === '10_points') return r + '/10';
  return r + '/20';
};

const formatDate = (d) => {
  if (!d) return '—';
  return new Date(d).toLocaleDateString('fr-FR', { day: 'numeric', month: 'long', year: 'numeric' });
};

const capitalize = (s) => s ? s.charAt(0).toUpperCase() + s.slice(1) : s;

const padMonth = (m) => String(m).padStart(2, '0');

const truncate = (s, n) => s && s.length > n ? s.slice(0, n).trimEnd() + '…' : s;

const openDetail = (reading) => {
  selectedReading.value = reading;
  modalOpen.value = true;
};

const getSeason = (monthNumber) => {
  const m = parseInt(monthNumber);
  if (m >= 3 && m <= 5) return 'printemps';
  if (m >= 6 && m <= 8) return 'ete';
  if (m >= 9 && m <= 11) return 'automne';
  return 'hiver';
};

const onSaved = () => { fetchChronicle(); };
</script>

<style scoped>
/* ── Container ── */
.chronicle-container {
  width: 100%;
}

/* ── Header ── */
.chronicle-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 2.5rem;
  border-bottom: 2px solid var(--color-border);
  padding-bottom: 1.5rem;
}
.page-title {
  font-size: 2.2rem;
  margin: 0;
  color: var(--color-primary);
}
.year-selector {
  display: flex;
  align-items: center;
  gap: 1rem;
}
.year-nav-btn {
  background: none;
  border: 1.5px solid var(--color-border);
  color: var(--color-primary);
  width: 36px; height: 36px;
  border-radius: 50%;
  font-size: 1.4rem;
  line-height: 1;
  cursor: pointer;
  transition: all 0.2s;
  display: flex; align-items: center; justify-content: center;
}
.year-nav-btn:hover:not(:disabled) {
  background: var(--color-primary-light);
}
.year-nav-btn:disabled { opacity: 0.3; cursor: default; }
.year-label {
  font-size: 1.8rem;
  font-family: var(--font-heading);
  color: var(--color-primary);
  min-width: 80px;
  text-align: center;
}

/* ── Loading ── */
.loading-state {
  text-align: center;
  padding: 5rem;
  font-size: 1.2rem;
  color: var(--color-text-muted);
  font-style: italic;
}
.loading-ornament {
  font-size: 3rem;
  color: var(--color-primary);
  margin-bottom: 1rem;
  animation: spin 3s linear infinite;
}
@keyframes spin { to { transform: rotate(360deg); } }

/* ── Stats annuelles ── */
.annual-stats {
  margin-bottom: 2.5rem;
}
.stats-row {
  display: flex;
  flex-wrap: wrap;
  gap: 1rem;
}
.stat-pill {
  display: flex;
  align-items: center;
  gap: 0.75rem;
  background: var(--color-surface);
  border: 1px solid var(--color-border);
  border-radius: 50px;
  padding: 0.6rem 1.2rem;
  transition: box-shadow 0.2s;
}
.stat-pill:hover { box-shadow: var(--shadow-card); }
.stat-pill-icon { font-size: 1.3rem; color: var(--color-primary); }
.stat-pill-value { font-size: 1.1rem; font-weight: 700; color: var(--color-primary); line-height: 1.2; }
.stat-pill-label { font-size: 0.75rem; color: var(--color-text-muted); text-transform: uppercase; letter-spacing: 0.4px; }

/* ── Coup de cœur de l'année ── */
.year-favorite-section {
  margin-bottom: 3rem;
  text-align: center;
}
.section-ornament {
  color: var(--color-border);
  letter-spacing: 0.8rem;
  font-size: 0.9rem;
  margin: 0.5rem 0;
}
.year-favorite-section h2 { margin: 0.5rem 0 1.2rem; color: var(--color-primary); }
.year-favorite-card {
  display: inline-flex;
  gap: 2rem;
  align-items: flex-start;
  background: var(--color-surface);
  border: 1.5px solid var(--color-border);
  border-radius: var(--border-radius);
  padding: 1.5rem 2rem;
  cursor: pointer;
  transition: box-shadow 0.25s, transform 0.25s;
  text-align: left;
  max-width: 680px;
  width: 100%;
}
.year-favorite-card:hover {
  box-shadow: var(--shadow-card);
  transform: translateY(-3px);
}
.fav-cover-wrapper {
  position: relative;
  flex-shrink: 0;
}
.fav-cover {
  width: 110px;
  height: 165px;
  object-fit: cover;
  border-radius: 8px;
  box-shadow: 0 6px 20px rgba(0,0,0,0.2);
}
.fav-crown {
  position: absolute;
  top: -14px; left: 50%;
  transform: translateX(-50%);
  font-size: 1.6rem;
  filter: drop-shadow(0 2px 4px rgba(0,0,0,0.3));
}
.fav-info { flex: 1; min-width: 0; }
.fav-badge-label {
  display: inline-block;
  font-size: 0.72rem;
  text-transform: uppercase;
  letter-spacing: 1px;
  color: var(--color-primary);
  border: 1px solid var(--color-border);
  border-radius: 20px;
  padding: 0.15rem 0.6rem;
  margin-bottom: 0.6rem;
}
.fav-info h3 { margin: 0 0 0.2rem; font-size: 1.4rem; color: var(--color-primary); }
.fav-author { margin: 0 0 0.2rem; color: var(--color-text-muted); font-style: italic; }
.fav-genre { margin: 0 0 0.3rem; font-size: 0.9rem; color: var(--color-text-muted); }
.fav-rating { font-size: 1.1rem; font-weight: 700; color: var(--color-primary); margin: 0 0 0.3rem; }
.fav-date { font-size: 0.85rem; color: var(--color-text-muted); margin: 0 0 0.6rem; }
.fav-review { font-style: italic; color: var(--color-text); font-size: 0.95rem; line-height: 1.5; margin: 0; }

/* ── Empty year ── */
.empty-year {
  text-align: center;
  padding: 4rem;
  color: var(--color-text-muted);
}
.empty-icon { font-size: 3rem; margin-bottom: 1rem; }

/* ── Frise chronologique horizontale alternée ── */
.timeline-section { margin-top: 2rem; }
.timeline-header-row {
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 1rem;
  margin-bottom: 1.25rem;
}
.timeline-header-row h2 {
  margin: 0;
  color: var(--color-primary);
  display: inline-flex;
  align-items: center;
  gap: 0.5rem;
  font-size: 1.45rem;
}
.htimeline-nav {
  display: inline-flex;
  gap: 0.4rem;
}
.ht-nav-btn {
  width: 34px;
  height: 34px;
  border-radius: 50%;
  border: 1px solid var(--color-border);
  background: var(--color-surface);
  color: var(--color-text);
  display: inline-flex;
  align-items: center;
  justify-content: center;
  cursor: pointer;
  transition: all 0.18s ease;
}
.ht-nav-btn:hover {
  border-color: var(--color-primary);
  color: var(--color-primary);
  background: var(--color-primary-light);
}

.htimeline-scroll {
  overflow-x: auto;
  overflow-y: visible;
  padding: 0.75rem 0.25rem 1.25rem;
  scroll-snap-type: x proximity;
}
.htimeline-track {
  position: relative;
  display: flex;
  align-items: stretch;
  gap: 1.15rem;
  min-width: max-content;
  padding: 0 0.75rem;
}
.htimeline-axis {
  position: absolute;
  left: 0;
  right: 0;
  top: 50%;
  height: 3px;
  transform: translateY(-50%);
  background: linear-gradient(90deg, transparent, var(--color-border) 4%, var(--color-border) 96%, transparent);
  border-radius: 9999px;
  z-index: 0;
}

.ht-column {
  display: grid;
  grid-template-rows: minmax(195px, 1fr) 54px minmax(195px, 1fr);
  width: 268px;
  flex-shrink: 0;
  position: relative;
  z-index: 1;
  scroll-snap-align: start;
}

.ht-slot {
  display: flex;
  flex-direction: column;
  justify-content: center;
  padding: 0.35rem 0;
}
.ht-slot-top { justify-content: flex-end; padding-bottom: 0.85rem; }
.ht-slot-bottom { justify-content: flex-start; padding-top: 0.85rem; }

.ht-center {
  position: relative;
  display: flex;
  align-items: center;
  justify-content: center;
}
.ht-stem {
  position: absolute;
  left: 50%;
  width: 2px;
  height: 22px;
  background: var(--color-border);
  transform: translateX(-50%);
  z-index: 0;
}
.ht-stem.stem-up { bottom: 50%; }
.ht-stem.stem-down { top: 50%; }

.ht-node {
  position: relative;
  z-index: 2;
  width: 42px;
  height: 42px;
  border-radius: 50%;
  border: 3px solid var(--color-bg);
  background: var(--color-primary);
  color: #ffffff;
  font-family: var(--font-body);
  font-weight: 800;
  font-size: 0.92rem;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  cursor: pointer;
  box-shadow: 0 3px 10px rgba(0, 0, 0, 0.16);
  transition: transform 0.2s ease, box-shadow 0.2s ease;
}
.ht-node:hover {
  transform: scale(1.12);
  box-shadow: 0 5px 14px rgba(0, 0, 0, 0.25);
}
.ht-column[data-season="printemps"] .ht-node { background: #16a34a; }
.ht-column[data-season="ete"] .ht-node { background: #d97706; }
.ht-column[data-season="automne"] .ht-node { background: #c2410c; }
.ht-column[data-season="hiver"] .ht-node { background: #0284c7; }

.ht-opposite-label {
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  gap: 0.12rem;
  opacity: 0.65;
  padding: 0.4rem;
}
.ht-opposite-label span {
  font-family: var(--font-heading);
  font-size: 1rem;
  font-weight: 700;
  color: var(--color-primary);
}
.ht-opposite-label small {
  font-size: 0.72rem;
  text-transform: uppercase;
  letter-spacing: 0.6px;
  color: var(--color-text-muted);
}

.ht-card {
  background: var(--color-surface);
  border: 1px solid var(--color-border);
  border-radius: 14px;
  padding: 0.85rem 0.95rem;
  box-shadow: var(--shadow-card);
  transition: transform 0.2s ease, border-color 0.2s ease;
}
.ht-card:hover {
  border-color: var(--color-primary);
  transform: translateY(-2px);
}
.ht-card-head {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 0.5rem;
  margin-bottom: 0.2rem;
}
.ht-month-link {
  border: none;
  background: transparent;
  padding: 0;
  font-family: var(--font-heading);
  font-size: 1.18rem;
  font-weight: 700;
  color: var(--color-primary);
  cursor: pointer;
  text-align: left;
}
.ht-month-link:hover { text-decoration: underline; }
.ht-card-meta {
  font-size: 0.78rem;
  color: var(--color-text-muted);
  margin-bottom: 0.65rem;
}
.ht-card-meta strong { color: var(--color-text); }

.ht-books-row {
  display: flex;
  flex-wrap: wrap;
  gap: 0.5rem;
}
.ht-thumb {
  width: 52px;
  height: 78px;
}

/* ── Vue Focus Mois harmonisée ── */
.month-focus-sheet {
  margin-bottom: 2.5rem;
}
.mf-header-bar {
  display: flex;
  justify-content: space-between;
  align-items: flex-end;
  gap: 1rem;
  flex-wrap: wrap;
  margin-bottom: 1.5rem;
}
.mf-header-actions {
  display: flex;
  align-items: center;
  gap: 0.65rem;
  flex-wrap: wrap;
}
.btn-back-year {
  display: inline-flex;
  align-items: center;
  gap: 0.4rem;
  padding: 0.5rem 0.9rem;
  border-radius: 10px;
  border: 1px solid var(--color-border);
  background: var(--color-surface);
  color: var(--color-text);
  font-weight: 600;
  font-size: 0.88rem;
  cursor: pointer;
  transition: all 0.18s ease;
}
.btn-back-year:hover {
  border-color: var(--color-primary);
  color: var(--color-primary);
}
.mf-gallery-section {
  margin-top: 2rem;
}

/* ── Book thumbnail ── */
.book-thumb {
  position: relative;
  width: 70px; height: 105px;
  cursor: pointer;
  border-radius: 5px;
  overflow: visible;
  transition: transform 0.2s;
  flex-shrink: 0;
}
.book-thumb:hover { transform: translateY(-6px) scale(1.05); z-index: 10; }
.book-thumb.is-fav .book-thumb-img {
  box-shadow: 0 0 0 2.5px var(--color-accent), 0 6px 20px rgba(0,0,0,0.2);
}
.book-thumb-img {
  width: 100%; height: 100%;
  object-fit: cover;
  border-radius: 5px;
  border: 1px solid var(--color-border);
  display: block;
}
.thumb-crown {
  position: absolute;
  top: -12px; left: 50%;
  transform: translateX(-50%);
  font-size: 1.1rem;
  filter: drop-shadow(0 1px 3px rgba(0,0,0,0.3));
}
.thumb-heart {
  position: absolute;
  top: -8px; right: -6px;
  font-size: 0.9rem;
}
.thumb-rating {
  position: absolute;
  bottom: -8px; left: 50%;
  transform: translateX(-50%);
  background: rgba(0,0,0, 0.8);
  color: #fff;
  font-size: 0.62rem;
  padding: 1px 5px;
  border-radius: 8px;
  font-weight: 700;
  white-space: nowrap;
  pointer-events: none;
}

/* ── Tooltip ── */
.book-tooltip {
  display: none;
  position: absolute;
  bottom: calc(100% + 16px);
  left: 50%;
  transform: translateX(-50%);
  background: var(--color-surface);
  backdrop-filter: blur(10px);
  border: 1px solid var(--color-border);
  color: var(--color-text);
  border-radius: 8px;
  padding: 0.6rem 0.9rem;
  min-width: 160px;
  max-width: 220px;
  z-index: 50;
  pointer-events: none;
  flex-direction: column;
  gap: 0.15rem;
  box-shadow: var(--shadow-card);
}
.book-tooltip strong { font-size: 0.9rem; font-family: var(--font-heading); color: var(--color-primary); }
.book-tooltip span { font-size: 0.78rem; color: var(--color-text-muted); }
.book-thumb:hover .book-tooltip { display: flex; }

/* ── Month favorite strip ── */
.month-favorite-strip {
  display: inline-flex;
  align-items: center;
  gap: 0.6rem;
  background: var(--color-surface);
  border: 1px solid var(--color-accent);
  border-radius: 50px;
  padding: 0.35rem 1rem 0.35rem 0.6rem;
  cursor: pointer;
  transition: background 0.2s;
  margin-top: 0.5rem;
}
.month-favorite-strip:hover { background: var(--color-primary-light); }
.mf-label { font-size: 0.8rem; color: var(--color-text); font-weight: 600; white-space: nowrap; }
.mf-cover { width: 28px; height: 42px; object-fit: cover; border-radius: 3px; flex-shrink: 0; }
.mf-title { font-size: 0.85rem; font-weight: 700; color: var(--color-text); max-width: 200px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
.mf-author { font-size: 0.78rem; color: var(--color-text-muted); font-style: italic; white-space: nowrap; }
.mf-rating { font-size: 0.8rem; font-weight: 700; color: var(--color-primary); white-space: nowrap; }

/* ── Barre de sélection de mois & Vue Focus Mois ── */
.month-picker-bar {
  display: flex;
  flex-wrap: wrap;
  gap: 0.45rem;
  margin-bottom: 1.75rem;
  padding: 0.65rem;
  border-radius: 14px;
  background: var(--color-surface);
  border: 1px solid var(--color-border);
}

.month-chip {
  display: inline-flex;
  align-items: center;
  gap: 0.4rem;
  padding: 0.42rem 0.85rem;
  border-radius: 9999px;
  border: 1px solid var(--color-border);
  background: var(--color-bg);
  color: var(--color-text);
  font-size: 0.88rem;
  font-weight: 600;
  transition: all 0.18s ease;
}

.month-chip:hover:not(:disabled) {
  border-color: var(--color-primary);
  color: var(--color-primary);
}

.month-chip.active,
.month-chip.active span {
  background: var(--color-primary);
  border-color: var(--color-primary);
  color: #ffffff;
}

.month-chip.active .chip-count {
  background: rgba(255, 255, 255, 0.22);
  color: #ffffff;
}

.month-chip.empty {
  opacity: 0.42;
  cursor: not-allowed;
}

.chip-count {
  font-size: 0.74rem;
  font-weight: 700;
  padding: 0.05rem 0.42rem;
  border-radius: 9999px;
  background: rgba(0, 0, 0, 0.1);
}

.month-chip.active .chip-count {
  background: rgba(255, 255, 255, 0.25);
}

.month-focus-card {
  background: var(--color-surface);
  border: 1px solid var(--color-border);
  border-radius: 18px;
  padding: 1.75rem;
  box-shadow: var(--shadow-card);
  margin-bottom: 2rem;
}

.mf-hero {
  display: flex;
  justify-content: space-between;
  align-items: flex-start;
  gap: 1rem;
  flex-wrap: wrap;
  margin-bottom: 1.5rem;
}

.mf-season-tag {
  display: inline-block;
  font-size: 0.8rem;
  font-weight: 700;
  text-transform: uppercase;
  letter-spacing: 0.8px;
  color: var(--color-primary);
  margin-bottom: 0.25rem;
}

.mf-title-hero {
  margin: 0;
  font-size: 1.9rem;
}

.mf-kpis {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
  gap: 0.85rem;
  margin-bottom: 1.75rem;
}

.mf-kpi {
  padding: 0.9rem 1rem;
  border-radius: 12px;
  background: var(--color-bg);
  border: 1px solid var(--color-border);
  display: flex;
  flex-direction: column;
  align-items: center;
  text-align: center;
}

.mf-kpi strong {
  font-size: 1.35rem;
  color: var(--color-primary);
}

.mf-kpi span {
  font-size: 0.82rem;
  color: var(--color-text-muted);
}

.mf-books-detailed {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(310px, 1fr));
  gap: 1.15rem;
}

.mf-book-card {
  display: flex;
  gap: 1rem;
  padding: 1.1rem;
  border-radius: 14px;
  background: var(--color-surface);
  border: 1px solid var(--color-border);
  box-shadow: var(--shadow-card);
  cursor: pointer;
  transition: transform 0.18s ease, box-shadow 0.18s ease, border-color 0.18s ease;
}

.mf-book-card:hover {
  transform: translateY(-3px);
  border-color: var(--color-primary);
  box-shadow: 0 12px 24px rgba(0, 0, 0, 0.12);
}

.mf-book-cover {
  width: 74px;
  height: 112px;
  object-fit: cover;
  border-radius: 6px;
  flex-shrink: 0;
}

.mf-book-info {
  flex: 1;
  min-width: 0;
  display: flex;
  flex-direction: column;
  gap: 0.25rem;
}

.mf-book-top {
  display: flex;
  justify-content: space-between;
  align-items: flex-start;
  gap: 0.5rem;
}

.mf-book-top h3 {
  margin: 0;
  font-size: 1.05rem;
  color: var(--color-text);
}

.mf-book-rating {
  font-weight: 800;
  color: var(--color-primary);
  font-size: 0.95rem;
  white-space: nowrap;
}

.mf-book-author {
  margin: 0;
  font-size: 0.88rem;
  color: var(--color-text-muted);
  font-style: italic;
}

.mf-book-tags {
  display: flex;
  flex-wrap: wrap;
  gap: 0.35rem;
  margin: 0.2rem 0;
}

.mf-tag {
  font-size: 0.74rem;
  font-weight: 600;
  padding: 0.12rem 0.5rem;
  border-radius: 9999px;
  background: var(--color-surface);
  border: 1px solid var(--color-border);
  color: var(--color-text-muted);
  display: inline-flex;
  align-items: center;
  gap: 0.25rem;
}

.mf-tag.fav {
  color: #e11d48;
  border-color: rgba(225, 29, 72, 0.3);
}

.mf-book-review {
  margin: 0.25rem 0 0;
  font-size: 0.9rem;
  color: var(--color-text);
  line-height: 1.48;
}

.mf-book-quote {
  margin: 0.2rem 0 0;
  font-size: 0.84rem;
  font-style: italic;
  color: var(--color-primary);
  display: flex;
  align-items: flex-start;
  gap: 0.3rem;
}

.mf-book-date {
  margin-top: auto;
  font-size: 0.78rem;
  color: var(--color-text-muted);
}

/* ── Export & Podium Top 3 ── */
.chronicle-header-controls {
  display: flex;
  align-items: center;
  gap: 0.85rem;
  flex-wrap: wrap;
}

.btn-export-recap {
  display: inline-flex;
  align-items: center;
  gap: 0.45rem;
  padding: 0.52rem 1rem;
  border-radius: 10px;
  border: 1.5px solid var(--color-primary);
  background: var(--color-surface);
  color: var(--color-primary);
  font-weight: 700;
  font-size: 0.92rem;
  transition: all 0.2s ease;
}

.btn-export-recap:hover:not(:disabled) {
  background: var(--color-primary);
  color: #ffffff;
}

.btn-export-month {
  margin-left: auto;
  width: 34px;
  height: 34px;
  border-radius: 8px;
  border: 1px solid var(--color-border);
  background: var(--color-surface);
  color: var(--color-text-muted);
  display: inline-flex;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
  transition: all 0.2s ease;
}

.btn-export-month:hover:not(:disabled) {
  border-color: var(--color-primary);
  color: var(--color-primary);
  background: var(--color-primary-light);
}

.annual-recap-sheet {
  border-radius: 16px;
}

.podium-section {
  margin: 2rem 0 2.5rem;
}

.podium-title {
  display: inline-flex;
  align-items: center;
  gap: 0.5rem;
  font-size: 1.4rem;
  margin-bottom: 1.1rem;
}

.podium-grid {
  display: grid;
  grid-template-columns: repeat(3, 1fr);
  gap: 1.15rem;
}

.podium-card {
  position: relative;
  display: flex;
  gap: 1rem;
  padding: 1.1rem;
  border-radius: 14px;
  background: var(--color-surface);
  border: 1px solid var(--color-border);
  box-shadow: var(--shadow-card);
  cursor: pointer;
  transition: transform 0.2s ease, box-shadow 0.2s ease;
}

.podium-card:hover {
  transform: translateY(-4px);
  box-shadow: 0 12px 26px rgba(0, 0, 0, 0.14);
}

.podium-rank-1 { border-top: 4px solid #d97706; }
.podium-rank-2 { border-top: 4px solid #64748b; }
.podium-rank-3 { border-top: 4px solid #b45309; }

.podium-medal {
  position: absolute;
  top: 0.65rem;
  right: 0.75rem;
  font-size: 0.85rem;
  font-weight: 800;
  padding: 0.15rem 0.5rem;
  border-radius: 9999px;
  color: #ffffff;
  background: var(--color-primary);
}
.podium-rank-1 .podium-medal { background: #d97706; }
.podium-rank-2 .podium-medal { background: #64748b; }
.podium-rank-3 .podium-medal { background: #b45309; }

.podium-cover {
  width: 68px;
  height: 102px;
  object-fit: cover;
  border-radius: 6px;
  flex-shrink: 0;
  box-shadow: 0 4px 10px rgba(0, 0, 0, 0.2);
}

.podium-meta {
  display: flex;
  flex-direction: column;
  justify-content: center;
  min-width: 0;
}

.podium-meta h3 {
  margin: 0 0 0.2rem;
  font-size: 1.05rem;
  color: var(--color-text);
  padding-right: 2rem;
}

.podium-meta p {
  margin: 0 0 0.45rem;
  font-size: 0.88rem;
  color: var(--color-text-muted);
  font-style: italic;
}

.podium-rating {
  font-weight: 800;
  color: var(--color-primary);
  font-size: 0.96rem;
}

/* ── Responsive ── */
@media (max-width: 820px) {
  .podium-grid { grid-template-columns: 1fr; }
}
@media (max-width: 700px) {
  .chronicle-header { flex-direction: column; gap: 1rem; align-items: flex-start; }
  .year-favorite-card { flex-direction: column; align-items: center; text-align: center; }
  .ht-column { width: 236px; grid-template-rows: minmax(175px, 1fr) 48px minmax(175px, 1fr); }
  .ht-thumb { width: 46px; height: 69px; }
}
</style>
