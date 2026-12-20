<template>
  <div class="theme-decorations" aria-hidden="true">
    <!-- Image de fond thématique et saisonnière -->
    <div
      v-if="bgImage"
      class="bg-overlay"
      :style="{ backgroundImage: `url(${bgImage})` }"
    ></div>

    <!-- Voile lumineux saisonnier subtil -->
    <div class="season-tint" :class="`tint-${season}`"></div>

    <!-- Coins décoratifs adaptés au thème -->
    <div v-if="corners" class="decor-corner top-left" v-html="corners.tl"></div>
    <div v-if="corners" class="decor-corner top-right" v-html="corners.tr"></div>
    <div v-if="corners" class="decor-corner bottom-left" v-html="corners.bl"></div>
    <div v-if="corners" class="decor-corner bottom-right" v-html="corners.br"></div>

    <!-- Moteur de particules Canvas 2D synchronisé Thème + Saison -->
    <SeasonParticles :theme="theme" :season="season" :enabled="effectsEnabled" />
  </div>
</template>

<script setup>
import { computed } from 'vue';
import SeasonParticles from './SeasonParticles.vue';
import { useTheme } from '../../composables/useTheme';

const props = defineProps({
  theme: { type: String, required: true },
  season: { type: String, required: true },
});

const { effectsEnabled } = useTheme();

const jpgThemes = new Set(['cottagecore', 'dark-academia', 'florale', 'moderne', 'romantique']);
const natureSeasons = new Set(['printemps', 'ete']);

const bgImage = computed(() => {
  const { theme, season } = props;
  if (theme === 'grimoire') {
    return `/images/themes/grimoire/bg-${season}.webp`;
  }
  // Overrides propres pour les anciens fonds qui contenaient du texte/UI
  if (theme === 'romantique' && season === 'printemps') {
    return '/images/themes/florale_bg_printemps.jpg';
  }
  if (theme === 'cottagecore' && season === 'printemps') {
    return '/images/themes/nature_bg_printemps.jpg';
  }
  if (theme === 'moderne' && season === 'printemps') {
    return '/images/themes/moderne_bg_printemps_clean.svg';
  }
  if (theme === 'moderne' && season === 'hiver') {
    return '/images/themes/moderne_bg_hiver_clean.svg';
  }
  if (jpgThemes.has(theme)) {
    return `/images/themes/${theme}_bg_${season}.jpg`;
  }
  if (theme === 'nature') {
    const s = natureSeasons.has(season) ? season : 'printemps';
    return `/images/themes/nature_bg_${s}.jpg`;
  }
  return null;
});

const themeCorners = {
  grimoire: {
    tl: '<svg width="56" height="56" viewBox="0 0 100 100"><path d="M0 0 L100 0 C50 0 0 50 0 100 Z" fill="var(--color-primary-light)"/></svg>',
    tr: '<svg width="56" height="56" viewBox="0 0 100 100"><path d="M100 0 L0 0 C50 0 100 50 100 100 Z" fill="var(--color-primary-light)"/></svg>',
    bl: '<svg width="56" height="56" viewBox="0 0 100 100"><path d="M0 100 L100 100 C50 100 0 50 0 0 Z" fill="var(--color-primary-light)"/></svg>',
    br: '<svg width="56" height="56" viewBox="0 0 100 100"><path d="M100 100 L0 100 C50 100 100 50 100 0 Z" fill="var(--color-primary-light)"/></svg>',
  },
  'dark-academia': {
    tl: '<svg width="56" height="56" viewBox="0 0 100 100"><path d="M0 0 L100 0 C50 0 0 50 0 100 Z" fill="var(--color-primary-light)"/></svg>',
    tr: '<svg width="56" height="56" viewBox="0 0 100 100"><path d="M100 0 L0 0 C50 0 100 50 100 100 Z" fill="var(--color-primary-light)"/></svg>',
    bl: '<svg width="56" height="56" viewBox="0 0 100 100"><path d="M0 100 L100 100 C50 100 0 50 0 0 Z" fill="var(--color-primary-light)"/></svg>',
    br: '<svg width="56" height="56" viewBox="0 0 100 100"><path d="M100 100 L0 100 C50 100 100 50 100 0 Z" fill="var(--color-primary-light)"/></svg>',
  },
  romantique: {
    tl: '<svg width="36" height="36" viewBox="0 0 24 24"><path d="M12 21.35l-1.45-1.32C5.4 15.36 2 12.28 2 8.5 2 5.42 4.42 3 7.5 3c1.74 0 3.41.81 4.5 2.09C13.09 3.81 14.76 3 16.5 3 19.58 3 22 5.42 22 8.5c0 3.78-3.4 6.86-8.55 11.54L12 21.35z" fill="var(--color-primary-light)"/></svg>',
    tr: '<svg width="36" height="36" viewBox="0 0 24 24"><path d="M12 21.35l-1.45-1.32C5.4 15.36 2 12.28 2 8.5 2 5.42 4.42 3 7.5 3c1.74 0 3.41.81 4.5 2.09C13.09 3.81 14.76 3 16.5 3 19.58 3 22 5.42 22 8.5c0 3.78-3.4 6.86-8.55 11.54L12 21.35z" fill="var(--color-primary-light)"/></svg>',
    bl: '<svg width="36" height="36" viewBox="0 0 24 24"><path d="M12 21.35l-1.45-1.32C5.4 15.36 2 12.28 2 8.5 2 5.42 4.42 3 7.5 3c1.74 0 3.41.81 4.5 2.09C13.09 3.81 14.76 3 16.5 3 19.58 3 22 5.42 22 8.5c0 3.78-3.4 6.86-8.55 11.54L12 21.35z" fill="var(--color-primary-light)"/></svg>',
    br: '<svg width="36" height="36" viewBox="0 0 24 24"><path d="M12 21.35l-1.45-1.32C5.4 15.36 2 12.28 2 8.5 2 5.42 4.42 3 7.5 3c1.74 0 3.41.81 4.5 2.09C13.09 3.81 14.76 3 16.5 3 19.58 3 22 5.42 22 8.5c0 3.78-3.4 6.86-8.55 11.54L12 21.35z" fill="var(--color-primary-light)"/></svg>',
  },
};

const corners = computed(() => themeCorners[props.theme] || null);
</script>

<style scoped>
.theme-decorations {
  position: fixed;
  top: 0;
  left: 0;
  width: 100vw;
  height: 100vh;
  pointer-events: none;
  z-index: 0;
}

.bg-overlay {
  position: absolute;
  inset: 0;
  background-size: cover;
  background-position: center;
  background-repeat: no-repeat;
  opacity: 0.22;
  transition: background-image 0.8s ease-in-out, opacity 0.5s ease;
  mask-image: linear-gradient(to bottom, rgba(0, 0, 0, 0.95) 0%, rgba(0, 0, 0, 0.35) 75%, rgba(0, 0, 0, 0.08) 100%);
  -webkit-mask-image: linear-gradient(to bottom, rgba(0, 0, 0, 0.95) 0%, rgba(0, 0, 0, 0.35) 75%, rgba(0, 0, 0, 0.08) 100%);
}

.season-tint {
  position: absolute;
  inset: 0;
  transition: background 0.8s ease;
}
.tint-printemps {
  background: radial-gradient(circle at 15% 15%, rgba(163, 217, 119, 0.14), transparent 55%),
              radial-gradient(circle at 85% 20%, rgba(253, 164, 175, 0.12), transparent 50%);
}
.tint-ete {
  background: radial-gradient(circle at 50% 0%, rgba(251, 191, 36, 0.16), transparent 60%);
}
.tint-automne {
  background: radial-gradient(circle at 20% 10%, rgba(234, 88, 12, 0.14), transparent 55%),
              radial-gradient(circle at 80% 80%, rgba(180, 83, 9, 0.12), transparent 55%);
}
.tint-hiver {
  background: radial-gradient(circle at 50% 0%, rgba(56, 189, 248, 0.14), transparent 60%),
              radial-gradient(circle at 85% 85%, rgba(186, 230, 253, 0.12), transparent 55%);
}

.decor-corner {
  position: absolute;
  opacity: 0.85;
}
.decor-corner.top-left { top: 0; left: 0; }
.decor-corner.top-right { top: 0; right: 0; }
.decor-corner.bottom-left { bottom: 0; left: 0; }
.decor-corner.bottom-right { bottom: 0; right: 0; }
</style>
