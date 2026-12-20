<template>
  <div class="add-manual-page">
    <h1 class="page-title"><Icon name="PhFeather" weight="duotone" /> Enluminer une Nouvelle Œuvre</h1>
    <p class="intro-text">
      Inscrivez une œuvre et son édition dans les archives de <strong>THE Bibliothèque</strong>, puis ajoutez votre exemplaire personnalisé à votre carnet.
    </p>

    <!-- ══ BLOC AUTO-COMPLÉTION & RECHERCHE EN LIGNE (GOOGLE BOOKS & ISBN) ══ -->
    <div class="form-card-section autocomplete-section">
      <div class="autocomplete-header">
        <div class="autocomplete-icon-wrap">
          <Icon name="PhSparkle" weight="fill" class="sparkle-icon" />
        </div>
        <div>
          <h2 class="section-title">Recherche & Auto-complétion Magique</h2>
          <p class="section-desc">Saisissez un titre, un auteur ou un numéro ISBN pour pré-remplir instantanément la fiche de lecture.</p>
        </div>
      </div>

      <div class="autocomplete-input-row">
        <div class="search-input-wrap">
          <Icon name="PhMagnifyingGlass" weight="bold" class="search-input-icon" />
          <input
            type="text"
            v-model="apiSearchQuery"
            placeholder="Rechercher par titre, auteur ou code ISBN (ex: 9782747014403)..."
            @keydown.enter.prevent="searchGoogleBooks"
          />
          <button v-if="apiSearchQuery" type="button" class="clear-search-btn" @click="apiSearchQuery = ''">
            <Icon name="PhX" weight="bold" />
          </button>
        </div>
        <button
          type="button"
          class="btn-search-api"
          :disabled="isSearchingApi || !apiSearchQuery.trim()"
          @click="searchGoogleBooks"
        >
          <Icon name="PhMagnifyingGlass" weight="bold" />
          <span>{{ isSearchingApi ? 'Recherche...' : 'Rechercher' }}</span>
        </button>
      </div>

      <!-- Erreur ou Alerte feedback -->
      <div v-if="feedbackError" class="import-error-banner">
        <Icon name="PhWarningCircle" weight="fill" />
        <span>{{ feedbackError }}</span>
      </div>

      <!-- Succès d'importation -->
      <div v-if="searchSuccessMessage" class="import-success-banner">
        <Icon name="PhCheckCircle" weight="fill" />
        <span>{{ searchSuccessMessage }}</span>
      </div>

      <!-- Résultats de l'auto-complétion -->
      <div v-if="apiResults.length > 0" class="api-results-grid">
        <div
          v-for="item in apiResults"
          :key="item.id"
          class="api-result-card"
          @click="applyApiBook(item)"
        >
          <img :src="item.thumbnail || placeholderCover" alt="Couverture" class="api-result-cover" />
          <div class="api-result-info">
            <h4 class="api-result-title">{{ item.title }}</h4>
            <p class="api-result-author">{{ item.author }}</p>
            <div class="api-result-meta">
              <span v-if="item.publisher">{{ item.publisher }}</span>
              <span v-if="item.pageCount"> • {{ item.pageCount }} pages</span>
              <span v-if="item.publishedDate"> • {{ item.publishedDate.substring(0, 4) }}</span>
            </div>
          </div>
          <button type="button" class="btn-import-chip">
            <Icon name="PhDownloadSimple" weight="bold" /> Importer
          </button>
        </div>
      </div>
    </div>

    <form @submit.prevent="submit" class="manual-form">
      
      <!-- ══ BLOC 1 : L'Œuvre Universelle ══ -->
      <div class="form-card-section">
        <h2 class="section-title"><Icon name="PhBookOpen" weight="duotone" /> 1. L'Œuvre Universelle</h2>
        <p class="section-desc">Informations partagées de l'œuvre (communes à toutes les éditions).</p>

        <div class="form-row">
          <div class="form-group flex-2">
            <label>Titre de l'œuvre *</label>
            <input type="text" v-model="form.title" placeholder="Ex: Eragon" required />
          </div>
          <div class="form-group flex-2">
            <label>Auteur(s) *</label>
            <input type="text" v-model="form.author" placeholder="Ex: Christopher Paolini" required />
          </div>
        </div>

        <div class="form-row">
          <div class="form-group">
            <label>Titre original <span class="hint">(optionnel)</span></label>
            <input type="text" v-model="form.original_title" placeholder="Ex: Eragon" />
          </div>
          <div class="form-group">
            <label>Public cible</label>
            <CustomSelect v-model="form.audience" :options="[
              { value: '', label: 'Non spécifié' },
              { value: 'Jeunesse', label: 'Jeunesse' },
              { value: 'Young Adult', label: 'Young Adult (YA)' },
              { value: 'New Adult', label: 'New Adult' },
              { value: 'Adulte', label: 'Adulte' }
            ]" />
          </div>
        </div>

        <!-- Saga / Série -->
        <div class="form-row">
          <div class="form-group flex-2">
            <label>Nom de la saga / série</label>
            <input type="text" v-model="form.series_name" placeholder="Ex: L'Héritage" />
          </div>
          <div class="form-group flex-1">
            <label>Numéro de tome</label>
            <input type="text" v-model="form.series_number" placeholder="Ex: 1" />
          </div>
        </div>

        <!-- Genres multiples interactifs -->
        <div class="form-group">
          <label>Genres & Thèmes multiples <span class="hint">(appuyez sur Entrée pour ajouter un genre)</span></label>
          <div class="genres-input-container">
            <div class="active-genres-list" v-if="form.genres.length > 0">
              <span v-for="(g, gi) in form.genres" :key="gi" class="genre-tag-active">
                {{ g }}
                <button type="button" class="btn-remove-tag" @click="removeGenre(gi)">×</button>
              </span>
            </div>
            <div class="genre-entry-row">
              <input 
                type="text" 
                v-model="newGenreInput" 
                placeholder="Ajouter un genre (ex: Fantasy, Aventure, Dragon...)" 
                @keydown.enter.prevent="addGenre"
              />
              <button type="button" class="btn-add-tag" @click="addGenre">
                <Icon name="PhPlus" weight="bold" /> Ajouter
              </button>
            </div>
            
            <!-- Suggestions rapides -->
            <div class="genre-suggestions">
              <span class="sugg-label">Suggestions :</span>
              <button 
                type="button" 
                v-for="sugg in quickGenreSuggestions" 
                :key="sugg" 
                class="sugg-chip"
                @click="addSuggestedGenre(sugg)"
                :disabled="form.genres.includes(sugg)"
              >
                + {{ sugg }}
              </button>
            </div>
          </div>
        </div>
      </div>

      <!-- ══ BLOC 2 : L'Édition Spécifique ══ -->
      <div class="form-card-section">
        <h2 class="section-title"><Icon name="PhBookBookmark" weight="duotone" /> 2. L'Édition</h2>
        <p class="section-desc">Détails de la publication (éditeur, format, couverture et résumé propres à cette version).</p>

        <div class="form-row">
          <div class="form-group">
            <label>Format de l'édition</label>
            <CustomSelect v-model="form.format" :options="[
              { value: 'Broché', label: 'Broché (Collé)' },
              { value: 'Relié', label: 'Relié (Hardcover / Collector)' },
              { value: 'Poche', label: 'Poche' },
              { value: 'Ebook', label: 'E-book / Numérique' },
              { value: 'Audio', label: 'Livre audio' }
            ]" />
          </div>

          <div class="form-group">
            <label>Maison d'édition / Éditeur</label>
            <input type="text" v-model="form.publisher" placeholder="Ex: Bayard Jeunesse, Pocket, Audiolib..." />
          </div>
        </div>

        <div class="form-row">
          <div class="form-group">
            <label>Date de parution de l'édition</label>
            <CustomDatePicker v-model="form.publication_date" placeholder="Date de parution" />
          </div>

          <div class="form-group">
            <label>ISBN / Identifiant</label>
            <input type="text" v-model="form.isbn" placeholder="Ex: 9782747014403" />
          </div>
        </div>

        <!-- Couverture -->
        <div class="form-group">
          <label>Couverture de cette édition</label>
          <div class="cover-row">
            <input 
              type="file" 
              ref="fileInput" 
              accept="image/*" 
              @change="onFileChange" 
              style="display: none;" 
            />
            
            <div v-if="coverPreview" class="cover-preview-wrapper">
              <img :src="coverPreview" alt="Aperçu couverture" class="cover-preview" />
              <button type="button" class="btn-remove-file" @click="removeFile">Retirer l'image</button>
            </div>
            
            <div v-else class="cover-buttons-group">
              <input type="url" v-model="form.cover_url" placeholder="Lien URL de l'image (https://...)" class="cover-url-input" />
              <button type="button" class="btn-upload" @click="triggerFileInput">
                <Icon name="PhUploadSimple" weight="bold" /> Téléverser un fichier
              </button>
            </div>
          </div>
        </div>

        <!-- Résumé propre à l'édition -->
        <div class="form-group">
          <label>Résumé / 4ème de couverture de cette édition</label>
          <textarea v-model="form.summary" rows="4" placeholder="Résumé tel qu'il figure sur cette édition..."></textarea>
        </div>
      </div>

      <!-- ══ BLOC 3 : Mon Exemplaire (Lecteur) ══ -->
      <div class="form-card-section reader-section">
        <h2 class="section-title"><Icon name="PhBookmarkSimple" weight="duotone" /> 3. Mon Exemplaire & Ma Lecture</h2>
        <p class="section-desc">Vos informations personnelles de lecteur pour le suivi dans votre carnet.</p>

        <div class="form-row">
          <div class="form-group" v-if="form.format !== 'Audio'">
            <label>
              Nombre de pages de mon livre <span class="hint">(exact sur mon livre/liseuse) *</span>
            </label>
            <input type="number" v-model.number="form.pages_count" placeholder="Ex: 680" min="1" required />
          </div>
          <div class="form-group" v-else>
            <label>Durée audio de mon livre <span class="hint">(HH:MM:SS)</span></label>
            <input type="text" v-model="form.listening_hours" placeholder="Ex: 16:30:00" />
          </div>

          <div class="form-group">
            <label>Statut dans ma bibliothèque</label>
            <CustomSelect v-model="form.status" :options="[
              { value: 'to_read', label: 'À lire (Dans ma PAL)' },
              { value: 'reading', label: 'En cours de lecture' },
              { value: 'finished', label: 'Déjà lu (Terminé)' },
              { value: 'wishlist', label: 'Wishlist (Envie d\'achat)' },
              { value: 'dnf', label: 'DNF (Abandonné)' }
            ]" />
          </div>
        </div>

        <!-- Contrôles de pages et dates si en cours ou terminé -->
        <div class="form-row" v-if="form.status === 'reading'">
          <div class="form-group">
            <label>Page actuelle lue</label>
            <div class="flex items-center gap-2">
              <input type="number" v-model.number="form.current_page" min="0" :max="form.pages_count || 9999" placeholder="0" />
              <span class="text-xs text-slate-500 whitespace-nowrap">sur {{ form.pages_count || '?' }} p.</span>
            </div>
          </div>
          <div class="form-group">
            <label>Date de début de lecture</label>
            <CustomDatePicker v-model="form.start_date" placeholder="Début de lecture" />
          </div>
        </div>

        <div class="form-row" v-if="form.status === 'finished'">
          <div class="form-group">
            <label>Date de début</label>
            <CustomDatePicker v-model="form.start_date" placeholder="Début de lecture" />
          </div>
          <div class="form-group">
            <label>Date de fin (lecture terminée)</label>
            <CustomDatePicker v-model="form.end_date" placeholder="Fin de lecture" />
          </div>
        </div>
      </div>

      <!-- Soumission -->
      <div class="form-actions-bar">
        <button type="button" class="btn-cancel" @click="router.back()">
          Annuler
        </button>
        <button type="submit" class="btn-submit" :disabled="!isFormValid || isSaving">
          <Icon name="PhFloppyDisk" weight="duotone" />
          {{ isSaving ? 'Inscription en cours...' : 'Inscrire l\'œuvre et l\'ajouter à mon carnet' }}
        </button>
      </div>

      <p v-if="!isFormValid" class="validation-warning">
        * Veuillez renseigner au minimum le titre, l'auteur et le nombre de pages pour valider.
      </p>
    </form>
  </div>
</template>

<script setup>
import { ref, reactive, computed } from 'vue';
import { useRouter } from 'vue-router';
import axios from 'axios';
import Icon from './Shared/Icon.vue';
import CustomSelect from './Shared/CustomSelect.vue';

const router = useRouter();
const placeholderCover = 'https://via.placeholder.com/128x192.png?text=Pas+de+couverture';

const isSaving = ref(false);
const fileInput = ref(null);
const coverFile = ref(null);
const coverPreview = ref(null);

const apiSearchQuery = ref('');
const isSearchingApi = ref(false);
const apiResults = ref([]);
const searchSuccessMessage = ref('');
const feedbackError = ref('');

const newGenreInput = ref('');
const quickGenreSuggestions = [
  'Fantasy', 'Romance', 'Science-Fiction', 'Thriller', 'Policier', 
  'Jeunesse', 'Aventure', 'Historique', 'Manga', 'Contemporain', 'Dystopie'
];

const form = reactive({
  // Œuvre
  title: '',
  author: '',
  original_title: '',
  audience: '',
  series_name: '',
  series_number: '',
  genres: [],

  // Édition
  format: 'Broché',
  publisher: '',
  publication_date: '',
  isbn: '',
  cover_url: '',
  summary: '',
  language: 'fr',

  // Mon Exemplaire
  pages_count: null,
  current_page: 0,
  listening_hours: '',
  status: 'to_read',
  start_date: null,
  end_date: null,
});

const isFormValid = computed(() => {
  return form.title.trim().length > 0 && 
         form.author.trim().length > 0 && 
         (form.format === 'Audio' || (form.pages_count && form.pages_count > 0));
});

const searchGoogleBooks = async () => {
  const q = apiSearchQuery.value.trim();
  if (!q) return;
  isSearchingApi.value = true;
  apiResults.value = [];
  searchSuccessMessage.value = '';
  feedbackError.value = '';

  try {
    const isIsbn = /^[0-9Xx-]{10,17}$/.test(q.replace(/[-\s]/g, ''));
    const cleanQuery = isIsbn ? `isbn:${q.replace(/[-\s]/g, '')}` : q;
    const url = `https://www.googleapis.com/books/v1/volumes?q=${encodeURIComponent(cleanQuery)}&maxResults=6`;
    const res = await axios.get(url);
    const items = res.data.items || [];
    
    apiResults.value = items.map(item => {
      const info = item.volumeInfo || {};
      const img = info.imageLinks?.thumbnail || info.imageLinks?.smallThumbnail || '';
      const secureImg = img.replace(/^http:\/\//i, 'https://');
      const isbns = info.industryIdentifiers || [];
      const isbnObj = isbns.find(i => i.type === 'ISBN_13') || isbns.find(i => i.type === 'ISBN_10') || isbns[0];
      
      return {
        id: item.id,
        title: info.title || 'Titre inconnu',
        author: (info.authors || []).join(', ') || 'Auteur inconnu',
        publisher: info.publisher || '',
        publishedDate: info.publishedDate || '',
        pageCount: info.pageCount || null,
        isbn: isbnObj ? isbnObj.identifier : '',
        summary: info.description || '',
        categories: info.categories || [],
        thumbnail: secureImg
      };
    });

    if (apiResults.value.length === 0) {
      feedbackError.value = "Aucun ouvrage trouvé pour cette recherche.";
    }
  } catch (err) {
    console.error("Erreur Google Books API", err);
    feedbackError.value = "Impossible de contacter le service de recherche en ligne.";
  } finally {
    isSearchingApi.value = false;
  }
};

const applyApiBook = (book) => {
  form.title = book.title;
  form.author = book.author;
  if (book.publisher) form.publisher = book.publisher;
  if (book.publishedDate) {
    form.publication_date = book.publishedDate.length === 4 ? `${book.publishedDate}-01-01` : book.publishedDate.substring(0, 10);
  }
  if (book.isbn) form.isbn = book.isbn;
  if (book.pageCount) form.pages_count = book.pageCount;
  if (book.summary) form.summary = book.summary;
  if (book.thumbnail) {
    form.cover_url = book.thumbnail;
    coverPreview.value = book.thumbnail;
  }
  if (book.categories && book.categories.length > 0) {
    book.categories.forEach(cat => {
      const parts = cat.split(/[\/,]/).map(c => c.trim()).filter(Boolean);
      parts.forEach(p => {
        if (!form.genres.includes(p)) form.genres.push(p);
      });
    });
  }

  apiResults.value = [];
  searchSuccessMessage.value = `« ${book.title} » a été importé avec succès dans le formulaire !`;
  setTimeout(() => { searchSuccessMessage.value = ''; }, 5000);
};

const addGenre = () => {
  const g = newGenreInput.value.trim();
  if (g && !form.genres.includes(g)) {
    form.genres.push(g);
  }
  newGenreInput.value = '';
};

const addSuggestedGenre = (sugg) => {
  if (!form.genres.includes(sugg)) {
    form.genres.push(sugg);
  }
};

const removeGenre = (index) => {
  form.genres.splice(index, 1);
};

const triggerFileInput = () => fileInput.value?.click();

const onFileChange = (e) => {
  const file = e.target.files[0];
  if (!file) return;
  coverFile.value = file;
  const reader = new FileReader();
  reader.onload = (ev) => { coverPreview.value = ev.target.result; };
  reader.readAsDataURL(file);
};

const removeFile = () => {
  coverFile.value = null;
  coverPreview.value = null;
  if (fileInput.value) fileInput.value.value = '';
};

const submit = async () => {
  if (!isFormValid.value || isSaving.value) return;
  isSaving.value = true;

  try {
    const formData = new FormData();
    
    // Œuvre
    formData.append('title', form.title.trim());
    formData.append('author', form.author.trim());
    if (form.original_title) formData.append('original_title', form.original_title.trim());
    if (form.audience) formData.append('audience', form.audience);
    if (form.series_name) formData.append('series_name', form.series_name.trim());
    if (form.series_number) formData.append('series_number', form.series_number.trim());
    form.genres.forEach((g, idx) => {
      formData.append(`genres[${idx}]`, g);
    });

    // Édition
    formData.append('format', form.format);
    if (form.publisher) formData.append('publisher', form.publisher.trim());
    if (form.publication_date) formData.append('publication_date', form.publication_date);
    if (form.isbn) formData.append('isbn', form.isbn.trim());
    if (form.summary) formData.append('summary', form.summary);
    if (form.language) formData.append('language', form.language);
    if (form.cover_url && !coverFile.value) formData.append('cover_url', form.cover_url);
    if (coverFile.value) formData.append('cover_file', coverFile.value);

    // Mon Exemplaire
    if (form.pages_count) formData.append('pages_count', parseInt(form.pages_count));
    if (form.current_page) formData.append('current_page', parseInt(form.current_page));
    if (form.listening_hours) formData.append('listening_hours', form.listening_hours);
    formData.append('status', form.status);
    if (form.start_date) formData.append('start_date', form.start_date);
    if (form.end_date) formData.append('end_date', form.end_date);

    await axios.post('/api/readings', formData, {
      headers: { 'Content-Type': 'multipart/form-data' }
    });

    router.push('/tracker');
  } catch (error) {
    if (error.response && error.response.status === 409) {
      feedbackError.value = "Ce livre est déjà présent dans votre bibliothèque.";
    } else {
      console.error("Erreur lors de la création", error);
      feedbackError.value = "Une erreur est survenue lors de l'enregistrement de l'ouvrage.";
    }
  } finally {
    isSaving.value = false;
  }
};
</script>

<style scoped>
.add-manual-page {
  max-width: 850px;
  margin: 0 auto;
  padding-bottom: 4rem;
}

.page-title {
  font-size: 2.2rem;
  margin-bottom: 0.5rem;
  color: var(--color-primary);
  display: flex;
  align-items: center;
  gap: 0.75rem;
}

.intro-text {
  font-size: 1.05rem;
  color: var(--color-text-muted);
  margin-bottom: 2rem;
  line-height: 1.6;
}

/* ══ Auto-complétion ══ */
.autocomplete-section {
  background: linear-gradient(135deg, rgba(218, 165, 32, 0.08), rgba(114, 28, 36, 0.05)) !important;
  border: 1px solid rgba(218, 165, 32, 0.35) !important;
  margin-bottom: 2rem;
}

.autocomplete-header {
  display: flex;
  align-items: center;
  gap: 1rem;
  margin-bottom: 1.25rem;
}

.autocomplete-icon-wrap {
  width: 44px;
  height: 44px;
  border-radius: 12px;
  background: rgba(218, 165, 32, 0.2);
  display: flex;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
}

.sparkle-icon {
  font-size: 1.5rem;
  color: #d97706;
}

.autocomplete-input-row {
  display: flex;
  gap: 0.75rem;
  align-items: center;
  flex-wrap: wrap;
}

.search-input-wrap {
  position: relative;
  flex: 1;
  min-width: 280px;
  display: flex;
  align-items: center;
  background: var(--color-surface);
  border: 1px solid var(--color-border);
  border-radius: 10px;
  padding: 0.55rem 0.85rem;
}

.search-input-icon {
  color: var(--color-text-muted);
  font-size: 1.1rem;
  margin-right: 0.5rem;
}

.search-input-wrap input {
  flex: 1;
  border: none;
  background: transparent;
  font-size: 0.95rem;
  color: var(--color-text);
  outline: none;
}

.clear-search-btn {
  background: none;
  border: none;
  color: var(--color-text-muted);
  cursor: pointer;
  padding: 2px;
  display: flex;
}

.btn-search-api {
  display: inline-flex;
  align-items: center;
  gap: 0.4rem;
  padding: 0.65rem 1.2rem;
  border-radius: 10px;
  border: none;
  background: var(--color-primary);
  color: #fff;
  font-weight: 700;
  font-size: 0.9rem;
  cursor: pointer;
  transition: all 0.2s;
  box-shadow: 0 2px 6px rgba(0,0,0,0.12);
}

.btn-search-api:hover:not(:disabled) {
  filter: brightness(1.1);
  transform: translateY(-1px);
}

.btn-search-api:disabled {
  opacity: 0.5;
  cursor: not-allowed;
}

.import-success-banner {
  margin-top: 1rem;
  padding: 0.75rem 1rem;
  border-radius: 8px;
  background: rgba(16, 185, 129, 0.12);
  border: 1px solid rgba(16, 185, 129, 0.3);
  color: #065f46;
  font-weight: 600;
  font-size: 0.85rem;
  display: flex;
  align-items: center;
  gap: 0.5rem;
}

.import-error-banner {
  margin-top: 1rem;
  padding: 0.75rem 1rem;
  border-radius: 8px;
  background: rgba(239, 68, 68, 0.12);
  border: 1px solid rgba(239, 68, 68, 0.3);
  color: #991b1b;
  font-weight: 600;
  font-size: 0.85rem;
  display: flex;
  align-items: center;
  gap: 0.5rem;
}

.api-results-grid {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(240px, 1fr));
  gap: 0.85rem;
  margin-top: 1.25rem;
}

.api-result-card {
  display: flex;
  gap: 0.75rem;
  align-items: center;
  padding: 0.75rem;
  border: 1px solid var(--color-border);
  border-radius: 10px;
  background: var(--color-surface);
  cursor: pointer;
  transition: all 0.2s;
}

.api-result-card:hover {
  transform: translateY(-2px);
  box-shadow: 0 4px 12px rgba(0,0,0,0.06);
  border-color: var(--color-primary);
}

.api-result-cover {
  width: 44px;
  height: 66px;
  object-fit: cover;
  border-radius: 4px;
  flex-shrink: 0;
}

.api-result-info {
  flex: 1;
  min-width: 0;
}

.api-result-title {
  margin: 0 0 0.15rem;
  font-size: 0.85rem;
  font-weight: 700;
  color: var(--color-text);
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}

.api-result-author {
  margin: 0 0 0.2rem;
  font-size: 0.75rem;
  color: var(--color-text-muted);
  font-style: italic;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}

.api-result-meta {
  font-size: 0.7rem;
  color: var(--color-text-muted);
}

.btn-import-chip {
  padding: 0.3rem 0.6rem;
  border-radius: 6px;
  border: 1px solid var(--color-primary);
  background: transparent;
  color: var(--color-primary);
  font-size: 0.75rem;
  font-weight: 700;
  display: inline-flex;
  align-items: center;
  gap: 0.25rem;
  cursor: pointer;
  transition: all 0.15s;
}

.api-result-card:hover .btn-import-chip {
  background: var(--color-primary);
  color: #fff;
}

/* Sections */
.form-card-section {
  background: var(--color-surface);
  border: 1px solid var(--color-border);
  border-radius: var(--border-radius, 14px);
  padding: 1.75rem;
  margin-bottom: 2rem;
  box-shadow: 0 1px 3px rgba(0,0,0,0.03);
}

.section-title {
  font-size: 1.35rem;
  margin-top: 0;
  margin-bottom: 0.4rem;
  color: var(--color-primary);
  display: flex;
  align-items: center;
  gap: 0.5rem;
}

.section-desc {
  font-size: 0.9rem;
  color: var(--color-text-muted);
  margin-top: 0;
  margin-bottom: 1.5rem;
}

.form-row {
  display: flex;
  gap: 1.25rem;
  margin-bottom: 1.25rem;
  flex-wrap: wrap;
}

.form-group {
  display: flex;
  flex-direction: column;
  flex: 1;
  min-width: 220px;
}

.flex-1 { flex: 1; }
.flex-2 { flex: 2; }

label {
  font-size: 0.85rem;
  font-weight: 600;
  margin-bottom: 0.4rem;
  color: var(--color-text);
}

.hint {
  font-weight: normal;
  color: var(--color-text-muted);
  font-size: 0.8rem;
}

input[type="text"],
input[type="url"],
input[type="number"],
input[type="date"],
textarea {
  padding: 0.65rem 0.85rem;
  border: 1px solid var(--color-border);
  border-radius: 8px;
  background: var(--color-bg);
  color: var(--color-text);
  font-family: inherit;
  font-size: 0.95rem;
  outline: none;
  transition: border-color 0.2s;
}

input:focus, textarea:focus {
  border-color: var(--color-primary);
}

/* Genres */
.genres-input-container {
  display: flex;
  flex-direction: column;
  gap: 0.75rem;
}

.active-genres-list {
  display: flex;
  flex-wrap: wrap;
  gap: 0.5rem;
}

.genre-tag-active {
  display: inline-flex;
  align-items: center;
  gap: 0.3rem;
  padding: 0.35rem 0.7rem;
  background: var(--color-primary);
  color: white;
  border-radius: 9999px;
  font-size: 0.85rem;
  font-weight: 600;
}

.btn-remove-tag {
  background: none;
  border: none;
  color: white;
  font-weight: bold;
  cursor: pointer;
  padding: 0;
  font-size: 1rem;
  line-height: 1;
}

.genre-entry-row {
  display: flex;
  gap: 0.5rem;
}

.genre-entry-row input {
  flex: 1;
}

.btn-add-tag {
  padding: 0.65rem 1rem;
  background: var(--color-surface);
  border: 1px solid var(--color-border);
  color: var(--color-text);
  border-radius: 8px;
  font-weight: 600;
  cursor: pointer;
  display: flex;
  align-items: center;
  gap: 0.3rem;
}

.btn-add-tag:hover {
  background: var(--color-bg);
}

.genre-suggestions {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: 0.4rem;
  font-size: 0.8rem;
}

.sugg-label {
  color: var(--color-text-muted);
  font-weight: 600;
}

.sugg-chip {
  padding: 0.2rem 0.5rem;
  background: transparent;
  border: 1px dashed var(--color-border);
  color: var(--color-text-muted);
  border-radius: 6px;
  cursor: pointer;
  font-size: 0.75rem;
  transition: all 0.15s;
}

.sugg-chip:hover:not(:disabled) {
  border-color: var(--color-primary);
  color: var(--color-primary);
}

.sugg-chip:disabled {
  opacity: 0.4;
  cursor: default;
}

/* Couverture */
.cover-row {
  display: flex;
  align-items: center;
  gap: 1rem;
}

.cover-preview-wrapper {
  display: flex;
  align-items: center;
  gap: 1.5rem;
}

.cover-preview {
  width: 90px;
  height: 135px;
  object-fit: cover;
  border-radius: 8px;
  border: 1px solid var(--color-border);
  box-shadow: 0 4px 10px rgba(0,0,0,0.1);
}

.btn-remove-file {
  padding: 0.4rem 0.8rem;
  background: none;
  border: 1px solid #ef4444;
  color: #ef4444;
  border-radius: 6px;
  font-size: 0.85rem;
  cursor: pointer;
}

.cover-buttons-group {
  display: flex;
  gap: 0.75rem;
  width: 100%;
}

.cover-url-input {
  flex: 1;
}

.btn-upload {
  display: flex;
  align-items: center;
  gap: 0.4rem;
  padding: 0.65rem 1rem;
  background: var(--color-surface);
  border: 1px solid var(--color-border);
  border-radius: 8px;
  cursor: pointer;
  font-weight: 600;
  color: var(--color-text);
  white-space: nowrap;
}

.btn-upload:hover {
  background: var(--color-bg);
}

/* Actions */
.form-actions-bar {
  display: flex;
  justify-content: flex-end;
  gap: 1rem;
  margin-top: 2rem;
}

.btn-cancel {
  padding: 0.75rem 1.5rem;
  border: 1px solid var(--color-border);
  background: transparent;
  color: var(--color-text);
  border-radius: 10px;
  font-weight: 600;
  cursor: pointer;
}

.btn-submit {
  display: flex;
  align-items: center;
  gap: 0.5rem;
  padding: 0.75rem 1.8rem;
  background: var(--color-primary);
  border: none;
  color: white;
  border-radius: 10px;
  font-size: 1rem;
  font-weight: 700;
  cursor: pointer;
  box-shadow: 0 4px 14px rgba(0,0,0,0.15);
  transition: all 0.2s;
}

.btn-submit:hover:not(:disabled) {
  transform: translateY(-2px);
  filter: brightness(1.1);
}

.btn-submit:disabled {
  opacity: 0.5;
  cursor: not-allowed;
}

.validation-warning {
  text-align: right;
  color: #ef4444;
  font-size: 0.85rem;
  margin-top: 0.75rem;
}

@media (max-width: 768px) {
  .form-row { flex-direction: column; gap: 0.85rem; }
  .cover-buttons-group { flex-direction: column; }
  .form-actions-bar { flex-direction: column; }
  .form-actions-bar button { width: 100%; justify-content: center; }
}
</style>
