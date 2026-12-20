<template>
  <div class="settings-container">
    <h1 class="page-title"><Icon name="PhGearSix" weight="duotone" /> Paramètres</h1>

    <div v-if="isLoading" class="loading-state">Chargement...</div>

    <div v-else class="settings-content">
      
      <!-- Thème et Design -->
      <section class="setting-section">
        <h2>Apparence & Thème</h2>
        <p class="setting-description">Personnalisez l'esthétique de votre carnet.</p>
        
        <div class="theme-options">
          <div class="form-group">
            <label>Mode du thème</label>
            <CustomSelect v-model="form.theme_mode" @change="autoSaveTheme" :options="[
              { value: 'auto', label: 'Automatique (Saisons auto)' },
              { value: 'fixed', label: 'Fixé (Toujours le même)' },
              { value: 'chronicle_auto', label: 'Fixé, Saisons auto sur Chronique' }
            ]" />
          </div>

          <div class="form-group">
            <label>Thème principal</label>
            <CustomSelect v-model="form.theme_name" @change="autoSaveTheme" :options="[
              { value: 'grimoire', label: 'Grimoire (par défaut)' },
              { value: 'moderne', label: 'Moderne' },
              { value: 'romantique', label: 'Romantique' },
              { value: 'cottagecore', label: 'Cottagecore' },
              { value: 'dark-academia', label: 'Dark Academia' },
              { value: 'florale', label: 'Florale' },
              { value: 'nature', label: 'Nature' },
              { value: 'animaux', label: 'Animaux' }
            ]" />
          </div>

          <div class="form-group" v-if="form.theme_mode !== 'auto'">
            <label>Saison (Variations)</label>
            <CustomSelect v-model="form.fixed_season" @change="autoSaveTheme" :options="[
              { value: 'printemps', label: 'Printemps' },
              { value: 'ete', label: 'Été' },
              { value: 'automne', label: 'Automne' },
              { value: 'hiver', label: 'Hiver' }
            ]" />
          </div>

          <label class="effects-toggle-row">
            <input type="checkbox" class="sr-only" v-model="form.enable_theme_effects" @change="autoSavePreferences" />
            <span class="custom-switch" :class="{ checked: form.enable_theme_effects }">
              <span class="switch-thumb"></span>
            </span>
            <span class="effects-toggle-text">
              <strong>Effets d'ambiance synchronisés au thème</strong>
              <small>Particules douces (poussière d'or, flocons, pétales, lucioles) adaptées au thème et à la saison.</small>
            </span>
          </label>
        </div>
      </section>

      <!-- Système de notation -->
      <section class="setting-section">
        <h2>Système de notation</h2>
        <p class="setting-description">Choisissez comment vous souhaitez noter vos livres.</p>
        <div class="rating-options">
          <label
            v-for="opt in ratingOptions"
            :key="opt.value"
            class="rating-option"
            :class="{ selected: form.rating_system === opt.value }"
          >
            <input type="radio" v-model="form.rating_system" :value="opt.value" @change="autoSavePreferences" />
            <div class="option-content">
              <span class="option-icon"><Icon :name="opt.icon" weight="duotone" /></span>
              <span class="option-label">{{ opt.label }}</span>
              <span class="option-desc">{{ opt.description }}</span>
            </div>
          </label>
        </div>
      </section>

      <!-- Objectif annuel -->
      <section class="setting-section">
        <h2>Objectif annuel</h2>
        <p class="setting-description">Combien de livres souhaitez-vous lire cette année ?</p>
        <div class="goal-input-wrapper">
          <input
            type="number"
            v-model.number="form.reading_goal_annual"
            @input="debouncedSavePreferences"
            min="1"
            max="999"
            placeholder="Ex: 24"
            class="goal-input"
          />
          <span class="goal-suffix">livres</span>
        </div>
      </section>
    </div>
  </div>
</template>

<script setup>
import { ref, reactive, onMounted } from 'vue';
import axios from 'axios';
import Icon from '../Shared/Icon.vue';
import CustomSelect from '../Shared/CustomSelect.vue';
import { useTheme } from '../../composables/useTheme';
import { toast } from '../../composables/useFeedback';
import { useTaxonomies } from '../../composables/useTaxonomies';

const { updateTheme, setEffectsEnabled } = useTheme();
const { customTaxonomies, loadTaxonomies, addCustomOption, removeCustomOption } = useTaxonomies();

const taxonomyCategories = [
  { key: 'sub_genres', label: 'Sous-genres personnalisés', placeholder: 'Ex: Romantasy gothique, Cozy Mystery...' },
  { key: 'eras', label: 'Époques personnalisées', placeholder: 'Ex: Années folles, Victorien...' },
  { key: 'story_types', label: "Types d'ouvrage personnalisés", placeholder: 'Ex: Webtoon, Manhwa, Light Novel...' },
  { key: 'moods', label: 'Ambiances / Moods personnalisés', placeholder: 'Ex: Feel-good, Poétique, Tension...' },
  { key: 'tropes', label: 'Tropes personnalisés', placeholder: 'Ex: Touch her and you die, Royal...' },
];
const newTaxoInputs = reactive({ sub_genres: '', eras: '', story_types: '', moods: '', tropes: '' });

const addTaxoFromSettings = async (key) => {
  const val = (newTaxoInputs[key] || '').trim();
  if (!val) return;
  await addCustomOption(key, val);
  newTaxoInputs[key] = '';
  markSaved();
};

const isLoading = ref(true);
const saveState = ref('idle'); // 'idle' | 'saving' | 'saved'
let goalTimer = null;
let savedHideTimer = null;

const markSaved = () => {
  saveState.value = 'saved';
  clearTimeout(savedHideTimer);
  savedHideTimer = setTimeout(() => { saveState.value = 'idle'; }, 2500);
};

const autoSaveTheme = async () => {
  saveState.value = 'saving';
  try {
    await updateTheme(form.theme_mode, form.theme_name, form.fixed_season);
    markSaved();
  } catch (e) {
    console.error(e);
    saveState.value = 'idle';
    toast.error('Erreur lors de la mise à jour du thème.');
  }
};

const autoSavePreferences = async () => {
  setEffectsEnabled(form.enable_theme_effects);
  saveState.value = 'saving';
  try {
    await axios.put('/api/user/preferences', {
      rating_system: form.rating_system,
      reading_goal_annual: form.reading_goal_annual,
      enable_theme_effects: form.enable_theme_effects,
    });
    markSaved();
  } catch (e) {
    console.error(e);
    saveState.value = 'idle';
    toast.error('Erreur lors de la sauvegarde des préférences.');
  }
};

const debouncedSavePreferences = () => {
  clearTimeout(goalTimer);
  goalTimer = setTimeout(() => {
    autoSavePreferences();
  }, 500);
};

const form = reactive({
  rating_system: '20_points',
  reading_goal_annual: null,
  theme_mode: 'auto',
  theme_name: 'grimoire',
  fixed_season: 'printemps',
  enable_theme_effects: true,
});

const ratingOptions = [
  { value: '5_stars', icon: 'PhStar', label: '5 étoiles', description: 'Pas de 0.5 — Ex: 4 étoiles' },
  { value: '10_points', icon: 'PhNumberCircleOne', label: 'Note sur 10', description: 'Pas de 0.5 — Ex: 8.5/10' },
  { value: '20_points', icon: 'PhPencilLine', label: 'Note sur 20', description: 'Pas de 1 — Ex: 18/20' },
];

onMounted(async () => {
  try {
    loadTaxonomies();
    const res = await axios.get('/api/user/preferences');
    form.rating_system = res.data.rating_system || '20_points';
    form.reading_goal_annual = res.data.reading_goal_annual;
    form.enable_theme_effects = res.data.enable_theme_effects ?? true;
    setEffectsEnabled(form.enable_theme_effects);
    
    // On récupère aussi les infos de thème si elles y sont, ou on refait un appel spécifique
    const themeRes = await axios.get('/api/theme');
    form.theme_mode = themeRes.data.theme_mode || 'auto';
    form.theme_name = themeRes.data.theme_name || 'grimoire';
    form.fixed_season = themeRes.data.active_season || 'printemps';

  } catch (e) {
    console.error(e);
  } finally {
    isLoading.value = false;
  }
});

// Auto-save géré en direct via autoSaveTheme / autoSavePreferences / debouncedSavePreferences
</script>

<style scoped>
.settings-container { width: 100%; max-width: 800px; margin: 0 auto; }
.page-title { font-size: 2.2rem; margin-bottom: 2rem; color: var(--color-primary); font-family: var(--font-heading); }
.loading-state { text-align: center; padding: 4rem; color: var(--color-text-muted); font-style: italic; }

.setting-section { margin-bottom: 2.5rem; background: var(--color-surface); padding: 1.5rem; border-radius: var(--border-radius, 12px); border: 1px solid var(--color-border); }
.setting-section h2 { font-size: 1.3rem; margin: 0 0 0.3rem; color: var(--color-primary); }
.setting-description { color: var(--color-text-muted); margin: 0 0 1.5rem; font-size: 0.95rem; }

/* Theme options */
.theme-options { display: flex; flex-direction: column; gap: 1rem; }
.form-group { display: flex; flex-direction: column; gap: 0.4rem; }
.form-group label { font-weight: 600; font-size: 0.95rem; color: var(--color-text); }


/* Rating options */
.rating-options { display: flex; flex-direction: column; gap: 0.75rem; }
.rating-option {
  display: flex; align-items: center; gap: 0.75rem;
  padding: 1rem 1.2rem; border: 2px solid var(--color-border); border-radius: 12px;
  cursor: pointer; transition: all 0.2s;
}
.rating-option:hover { border-color: var(--color-primary-light); }
.rating-option.selected { border-color: var(--color-primary); background: var(--color-primary-light); }
.rating-option input { display: none; }

.option-content { display: flex; flex-direction: column; }
.option-icon { font-size: 1.4rem; margin-bottom: 0.2rem; }
.option-label { font-weight: 700; font-size: 1.05rem; color: var(--color-text); }
.option-desc { font-size: 0.85rem; color: var(--color-text-muted); }

/* Goal */
.goal-input-wrapper { display: flex; align-items: center; gap: 0.5rem; }
.goal-input {
  width: 100px; padding: 0.6rem 0.75rem; border: 1px solid var(--color-border);
  border-radius: 8px; font-size: 1.1rem; text-align: center; background: transparent;
  color: var(--color-text);
}
.goal-input:focus { outline: none; border-color: var(--color-primary); box-shadow: 0 0 0 2px var(--color-primary-light); }
.goal-suffix { font-size: 1rem; color: var(--color-text-muted); }

/* Autosave status */
.autosave-status { min-height: 2rem; display: flex; align-items: center; margin-top: 0.5rem; }
.status-pill {
  display: inline-flex; align-items: center; gap: 0.45rem;
  font-size: 0.92rem; font-weight: 600; padding: 0.35rem 0.85rem;
  border-radius: 9999px;
}
.status-pill.saving { background: var(--color-primary-light); color: var(--color-primary); }
.status-pill.saved { background: rgba(22, 163, 74, 0.14); color: #15803d; }
.spin { animation: spin 0.9s linear infinite; }
@keyframes spin { from { transform: rotate(0deg); } to { transform: rotate(360deg); } }

.effects-toggle-row {
  display: flex;
  align-items: center;
  gap: 0.85rem;
  padding: 0.9rem 1rem;
  border-radius: 10px;
  border: 1px solid var(--color-border);
  background: var(--color-bg);
  cursor: pointer;
  margin-top: 0.35rem;
}
.effects-toggle-text {
  display: flex;
  flex-direction: column;
  gap: 0.15rem;
}
.effects-toggle-text strong { font-size: 0.96rem; color: var(--color-text); }
.effects-toggle-text small { font-size: 0.84rem; color: var(--color-text-muted); }

.custom-switch {
  width: 40px;
  height: 22px;
  border-radius: 9999px;
  background: var(--color-border);
  position: relative;
  transition: background-color 0.2s ease;
  flex-shrink: 0;
}
.custom-switch.checked { background: var(--color-primary); }
.switch-thumb {
  position: absolute;
  top: 2px;
  left: 2px;
  width: 18px;
  height: 18px;
  border-radius: 50%;
  background: #ffffff;
  transition: transform 0.2s ease;
  box-shadow: 0 1px 3px rgba(0, 0, 0, 0.25);
}
.custom-switch.checked .switch-thumb { transform: translateX(18px); }

.taxo-manager-list { display: flex; flex-direction: column; gap: 1rem; }
.taxo-manager-block { display: flex; flex-direction: column; gap: 0.45rem; }
.taxo-cat-label { font-weight: 700; font-size: 0.92rem; color: var(--color-text); }
.custom-tags-row { display: flex; flex-wrap: wrap; gap: 0.4rem; }
.custom-tag-pill {
  display: inline-flex; align-items: center; gap: 0.35rem;
  padding: 0.2rem 0.6rem; border-radius: 9999px;
  background: var(--color-primary-light); color: var(--color-primary);
  font-size: 0.82rem; font-weight: 600;
}
.custom-tag-pill button {
  background: transparent; border: none; color: inherit; display: inline-flex; align-items: center; padding: 0;
}
.taxo-add-row { display: flex; gap: 0.5rem; }
.taxo-add-row input {
  flex: 1; padding: 0.48rem 0.75rem; border-radius: 8px;
  border: 1px solid var(--color-border); background: var(--color-bg); color: var(--color-text);
  font-size: 0.92rem;
}
.btn-taxo-add {
  display: inline-flex; align-items: center; gap: 0.35rem;
  padding: 0.48rem 0.9rem; border-radius: 8px;
  border: 1px solid var(--color-primary); background: transparent; color: var(--color-primary);
  font-size: 0.88rem; font-weight: 700;
}
.btn-taxo-add:hover { background: var(--color-primary); color: #ffffff; }

.sr-only {
  position: absolute; width: 1px; height: 1px; padding: 0; margin: -1px;
  overflow: hidden; clip: rect(0, 0, 0, 0); white-space: nowrap; border: 0;
}
</style>
