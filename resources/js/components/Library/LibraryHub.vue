<template>
  <div class="library-hub">
    <!-- En-tête unifié de la Bibliothèque -->
    <header class="hub-header">
      <div class="hub-title-block">
        <h1 class="page-title"><Icon name="PhBooks" weight="duotone" /> Ma Bibliothèque</h1>
        <p class="hub-subtitle">Tous vos ouvrages, listes, sagas et chroniques réunis au même endroit.</p>
      </div>
      <router-link to="/catalog" class="btn-add-book">
        <Icon name="PhPlusCircle" weight="fill" size="19" />
        <span>Ajouter un livre</span>
      </router-link>
    </header>

    <!-- Barre d'onglets principale -->
    <nav class="hub-tabs" role="tablist" aria-label="Sections de Ma Bibliothèque">
      <button
        v-for="tab in tabs"
        :key="tab.id"
        type="button"
        role="tab"
        :aria-selected="activeTab === tab.id"
        class="hub-tab"
        :class="{ active: activeTab === tab.id }"
        @click="selectTab(tab)"
      >
        <Icon :name="tab.icon" :weight="activeTab === tab.id ? 'fill' : 'duotone'" size="18" />
        <span>{{ tab.label }}</span>
        <span v-if="counts[tab.id] != null" class="tab-badge">{{ counts[tab.id] }}</span>
      </button>
    </nav>

    <!-- Contenu de l'onglet actif -->
    <div class="hub-content" role="tabpanel">
      <CurrentReading v-if="activeTab === 'reading'" />
      <Tracker v-else-if="activeTab === 'all'" />
      <TBR v-else-if="activeTab === 'tbr'" />
      <Wishlist v-else-if="activeTab === 'wishlist'" />
      <SagaTracker v-else-if="activeTab === 'sagas'" />
      <Favorites v-else-if="activeTab === 'favorites'" />
      <Reviews v-else-if="activeTab === 'reviews'" />
    </div>
  </div>
</template>

<script setup>
import { ref, computed, onMounted, watch } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import axios from 'axios';
import Icon from '../Shared/Icon.vue';
import CurrentReading from '../Reading/CurrentReading.vue';
import Tracker from '../Tracker/Tracker.vue';
import TBR from '../TBR/TBR.vue';
import Wishlist from '../Wishlist/Wishlist.vue';
import SagaTracker from '../Sagas/SagaTracker.vue';
import Favorites from '../Favorites/Favorites.vue';
import Reviews from '../Reviews/Reviews.vue';

const route = useRoute();
const router = useRouter();

const tabs = [
  { id: 'reading', path: '/reading', label: 'En cours', icon: 'PhBookOpen' },
  { id: 'all', path: '/tracker', label: 'Tous mes livres', icon: 'PhBooks' },
  { id: 'tbr', path: '/tbr', label: 'Pile à lire', icon: 'PhBookmarks' },
  { id: 'wishlist', path: '/wishlist', label: 'Wishlist', icon: 'PhShoppingCart' },
  { id: 'sagas', path: '/sagas', label: 'Sagas', icon: 'PhStack' },
  { id: 'favorites', path: '/favorites', label: 'Favoris', icon: 'PhHeart' },
  { id: 'reviews', path: '/reviews', label: 'Reviews', icon: 'PhStar' },
];

const routeToTab = {
  '/reading': 'reading',
  '/tracker': 'all',
  '/library': 'all',
  '/tbr': 'tbr',
  '/wishlist': 'wishlist',
  '/sagas': 'sagas',
  '/favorites': 'favorites',
  '/reviews': 'reviews',
};

const activeTab = ref(routeToTab[route.path] || 'all');
const allReadings = ref([]);

watch(
  () => route.path,
  (newPath) => {
    if (routeToTab[newPath]) {
      activeTab.value = routeToTab[newPath];
    }
  }
);

const selectTab = (tab) => {
  activeTab.value = tab.id;
  if (route.path !== tab.path) {
    router.replace(tab.path);
  }
};

const counts = computed(() => {
  const list = allReadings.value;
  if (!list.length) return {};
  const sagaSet = new Set();
  list.forEach((r) => {
    const s = (r.work?.series_name || r.book?.series_name || '').trim();
    if (s) sagaSet.add(s);
  });
  return {
    reading: list.filter((r) => r.status === 'reading').length,
    all: list.length,
    tbr: list.filter((r) => r.status === 'to_read').length,
    wishlist: list.filter((r) => r.status === 'wishlist').length,
    sagas: sagaSet.size,
    favorites: list.filter((r) => r.is_favorite).length,
    reviews: list.filter((r) => ['finished', 'past_read', 'dnf'].includes(r.status)).length,
  };
});

onMounted(async () => {
  try {
    const res = await axios.get('/api/readings');
    allReadings.value = Array.isArray(res.data) ? res.data : [];
  } catch {
    // Silencieux : les sous-vues gèrent leur propre chargement
  }
});
</script>

<style scoped>
.library-hub {
  max-width: 1360px;
  margin: 0 auto;
  width: 100%;
}

.hub-header {
  display: flex;
  justify-content: space-between;
  align-items: flex-start;
  gap: 1rem;
  flex-wrap: wrap;
  margin-bottom: 1.25rem;
}

.hub-title-block .page-title {
  margin-bottom: 0.2rem;
  display: inline-flex;
  align-items: center;
  gap: 0.55rem;
}

.hub-subtitle {
  margin: 0;
  color: var(--color-text-muted);
  font-size: 0.96rem;
}

.btn-add-book {
  display: inline-flex;
  align-items: center;
  gap: 0.5rem;
  padding: 0.62rem 1.2rem;
  border-radius: 12px;
  background: var(--color-primary);
  color: #ffffff;
  font-weight: 700;
  font-size: 0.95rem;
  box-shadow: 0 6px 16px rgba(114, 28, 36, 0.22);
  transition: transform 0.16s ease, background-color 0.2s ease;
}

.btn-add-book:hover {
  background: var(--color-primary-hover, var(--color-primary));
  transform: translateY(-1px);
}

.hub-tabs {
  display: flex;
  align-items: center;
  gap: 0.45rem;
  padding: 0.5rem;
  margin-bottom: 1.75rem;
  border-radius: 14px;
  background: var(--color-surface);
  border: 1px solid var(--color-border);
  box-shadow: var(--shadow-card);
  overflow-x: auto;
  scrollbar-width: thin;
}

.hub-tab {
  display: inline-flex;
  align-items: center;
  gap: 0.48rem;
  padding: 0.58rem 1rem;
  border-radius: 10px;
  border: 1px solid transparent;
  background: transparent;
  color: var(--color-text);
  font-weight: 600;
  font-size: 0.94rem;
  white-space: nowrap;
  transition: all 0.18s ease;
}

.hub-tab:hover {
  background: var(--color-primary-light);
  color: var(--color-primary);
}

.hub-tab.active {
  background: var(--color-primary);
  color: #ffffff;
  box-shadow: 0 4px 12px rgba(0, 0, 0, 0.14);
}

.hub-tab.active span {
  color: #ffffff;
}

.tab-badge {
  font-size: 0.74rem;
  font-weight: 700;
  padding: 0.08rem 0.48rem;
  border-radius: 9999px;
  background: var(--color-bg);
  color: var(--color-text-muted);
  border: 1px solid var(--color-border);
}

.hub-tab.active .tab-badge {
  background: rgba(255, 255, 255, 0.22);
  color: #ffffff;
  border-color: transparent;
}

/* Masquer les titres H1 redondants des sous-vues dans le hub unifié */
.hub-content :deep(.page-title) {
  display: none;
}

@media (max-width: 640px) {
  .hub-tabs {
    padding: 0.4rem;
    gap: 0.35rem;
  }
  .hub-tab {
    padding: 0.5rem 0.8rem;
    font-size: 0.88rem;
  }
}
</style>
