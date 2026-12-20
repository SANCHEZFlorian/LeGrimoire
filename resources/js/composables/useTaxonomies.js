import { reactive, ref } from 'vue';
import axios from 'axios';

export const DEFAULT_TAXONOMIES = {
  sub_genres: [
    'Romantasy',
    'Romance contemporaine',
    'Romance historique',
    'Dark Romance',
    'New Romance',
    'High Fantasy',
    'Urban Fantasy',
    'Cozy Fantasy',
    'Space Opera',
    'Dystopie',
    'Solarpunk / Cozy SF',
    'Thriller psychologique',
    'Cosy Mystery',
    'Fiction historique',
  ],
  eras: [
    'Contemporain',
    'Antiquité / Mythologie',
    'Médiéval / Historique',
    'Renaissance',
    'Régence / XIXe',
    'XXe siècle',
    'Futuriste / Spatial',
    'Monde imaginaire',
  ],
  story_types: [
    'Roman',
    'Novella',
    'Nouvelle',
    'Manga',
    'Webtoon',
    'BD / Roman graphique',
    'Poésie',
    'Essai / Biographie',
  ],
  moods: [
    'Émouvant',
    'Romantique',
    'Sombre',
    'Drôle',
    'Haletant',
    'Doux / Cozy',
    'Mystérieux',
    'Épique',
    'Réflexif',
    'Dépaysant',
  ],
  tropes: [
    'Enemies to lovers',
    'Slow burn',
    'Found family',
    'Friends to lovers',
    'Fake dating',
    'Proximité forcée',
    'Grumpy x sunshine',
    'Mariage arrangé',
    'Élu',
    'Intrigues politiques',
    'Anti-héros',
    'Casse',
  ],
};

const customTaxonomies = reactive({
  sub_genres: [],
  eras: [],
  story_types: [],
  moods: [],
  tropes: [],
});

const loaded = ref(false);

export function useTaxonomies() {
  const loadTaxonomies = async () => {
    if (loaded.value || !localStorage.getItem('auth_token')) return;
    loaded.value = true;
    try {
      const res = await axios.get('/api/user/preferences');
      const saved = res.data?.custom_taxonomies || {};
      for (const key of Object.keys(DEFAULT_TAXONOMIES)) {
        if (Array.isArray(saved[key])) {
          customTaxonomies[key] = saved[key];
        }
      }
    } catch {
      loaded.value = false;
    }
  };

  const getOptions = (category) => {
    const defaults = DEFAULT_TAXONOMIES[category] || [];
    const customs = customTaxonomies[category] || [];
    const seen = new Set();
    const merged = [];
    for (const item of [...defaults, ...customs]) {
      const clean = String(item || '').trim();
      if (clean && !seen.has(clean.toLowerCase())) {
        seen.add(clean.toLowerCase());
        merged.push(clean);
      }
    }
    return merged;
  };

  const persist = async () => {
    try {
      await axios.put('/api/user/preferences', {
        custom_taxonomies: {
          sub_genres: [...customTaxonomies.sub_genres],
          eras: [...customTaxonomies.eras],
          story_types: [...customTaxonomies.story_types],
          moods: [...customTaxonomies.moods],
          tropes: [...customTaxonomies.tropes],
        },
      });
    } catch (e) {
      console.error('Erreur sauvegarde taxonomies', e);
    }
  };

  const addCustomOption = async (category, label) => {
    const clean = String(label || '').trim();
    if (!clean || !customTaxonomies[category]) return clean;
    const exists = getOptions(category).some((o) => o.toLowerCase() === clean.toLowerCase());
    if (!exists) {
      customTaxonomies[category].push(clean);
      await persist();
    }
    return clean;
  };

  const removeCustomOption = async (category, label) => {
    if (!customTaxonomies[category]) return;
    customTaxonomies[category] = customTaxonomies[category].filter((x) => x !== label);
    await persist();
  };

  return {
    customTaxonomies,
    loadTaxonomies,
    getOptions,
    addCustomOption,
    removeCustomOption,
  };
}
