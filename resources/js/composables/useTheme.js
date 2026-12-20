import { ref } from 'vue';
import axios from 'axios';

// État partagé globalement
const activeTheme = ref('grimoire');
const activeSeason = ref('printemps');
const themeMode = ref('auto'); // auto, fixed, chronicle_auto
const effectsEnabled = ref(true);

export function useTheme() {
  const getCurrentSeason = () => {
    const month = new Date().getMonth() + 1;
    if (month >= 3 && month <= 5) return 'printemps';
    if (month >= 6 && month <= 8) return 'ete';
    if (month >= 9 && month <= 11) return 'automne';
    return 'hiver';
  };

  const applyTheme = () => {
    document.documentElement.setAttribute('data-theme', activeTheme.value);
    document.documentElement.setAttribute('data-season', activeSeason.value);
  };

  const fetchTheme = async () => {
    try {
      const { data } = await axios.get('/api/theme');
      activeTheme.value = data.theme_name || 'grimoire';
      activeSeason.value = data.active_season || getCurrentSeason();
      themeMode.value = data.theme_mode || 'auto';
      applyTheme();

      if (localStorage.getItem('auth_token')) {
        try {
          const prefs = await axios.get('/api/user/preferences');
          if (typeof prefs.data.enable_theme_effects === 'boolean') {
            effectsEnabled.value = prefs.data.enable_theme_effects;
          }
        } catch {
          // Ignore silently
        }
      }
    } catch (e) {
      console.error('Erreur récupération thème', e);
      activeTheme.value = 'grimoire';
      activeSeason.value = getCurrentSeason();
      applyTheme();
    }
  };

  const updateTheme = async (mode, theme, season) => {
    try {
      await axios.post('/api/theme', {
        theme_mode: mode,
        theme_name: theme,
        fixed_season: season,
      });
      activeTheme.value = theme;
      activeSeason.value = mode === 'auto' ? getCurrentSeason() : season;
      themeMode.value = mode;
      applyTheme();
    } catch (e) {
      console.error('Erreur maj thème', e);
    }
  };

  const setEffectsEnabled = (enabled) => {
    effectsEnabled.value = Boolean(enabled);
  };

  return {
    activeTheme,
    activeSeason,
    themeMode,
    effectsEnabled,
    fetchTheme,
    applyTheme,
    updateTheme,
    setEffectsEnabled,
    getCurrentSeason,
  };
}
