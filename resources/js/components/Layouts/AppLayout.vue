<template>
  <div class="app-layout">
    <ThemeDecorations :theme="activeTheme" :season="activeSeason" />

    <Navbar v-if="showNavbar" @toggle-menu="mobileMenuOpen = true" />
    <MobileMenu v-if="showNavbar" :is-open="mobileMenuOpen" @close="mobileMenuOpen = false" />

    <!-- Contenu Principal -->
    <main class="main-content" :class="{ 'public-main': !showNavbar }">
      <router-view />
    </main>

    <!-- Pied de page avec Mentions Légales & CGU -->
    <footer class="app-footer" v-if="showFooter">
      <div class="footer-container">
        <span>© 2026 Carnet de Lecture — Le Grimoire</span>
        <div class="footer-links">
          <router-link to="/legal">Mentions Légales & CGU</router-link>
          <template v-if="isAuthenticated">
            <span aria-hidden="true">•</span>
            <router-link to="/support">Support</router-link>
          </template>
        </div>
      </div>
    </footer>

    <!-- Système global de notifications, confirmation et recherche rapide (Ctrl+K) -->
    <ToastContainer />
    <ConfirmDialog />
    <CommandPalette v-if="isAuthenticated" />
  </div>
</template>

<script setup>
import { ref, onMounted, computed, watch } from 'vue';
import { useRoute } from 'vue-router';
import Navbar from './Navbar.vue';
import MobileMenu from './MobileMenu.vue';
import ThemeDecorations from '../Shared/ThemeDecorations.vue';
import ToastContainer from '../Shared/ToastContainer.vue';
import ConfirmDialog from '../Shared/ConfirmDialog.vue';
import CommandPalette from '../Shared/CommandPalette.vue';
import { useTheme } from '../../composables/useTheme';

const route = useRoute();
const { activeTheme, activeSeason, fetchTheme } = useTheme();

const mobileMenuOpen = ref(false);
const isAuthenticated = ref(Boolean(localStorage.getItem('auth_token')));

watch(
  () => route.fullPath,
  () => {
    isAuthenticated.value = Boolean(localStorage.getItem('auth_token'));
    mobileMenuOpen.value = false;
  }
);

// Ne pas afficher la navbar connectée sur Landing, Login, Register, Admin, ni sur Legal hors connexion
const showNavbar = computed(() => {
  if (['Landing', 'Login', 'Register'].includes(route.name)) return false;
  if (route.path.startsWith('/admin')) return false;
  if (route.name === 'Legal' && !isAuthenticated.value) return false;
  return true;
});

const showFooter = computed(() => {
  if (route.path.startsWith('/admin')) return false;
  if (['Login', 'Register'].includes(route.name)) return false;
  return true;
});

onMounted(async () => {
  await fetchTheme();
});
</script>

<style>
.app-layout {
  position: relative;
  min-height: 100vh;
  display: flex;
  flex-direction: column;
}

.main-content {
  flex: 1;
  position: relative;
  z-index: 1;
  padding: 2rem;
  width: 100%;
  max-width: 1600px;
  margin: 0 auto;
}

.main-content.public-main {
  padding: 1.5rem;
}

@media (max-width: 640px) {
  .main-content {
    padding: 1.25rem 1rem;
  }
}

.app-footer {
  position: relative;
  z-index: 2;
  margin-top: auto;
  padding: 1.25rem 2rem;
  border-top: 1px solid var(--color-border, rgba(44, 30, 22, 0.15));
  background: var(--color-surface, rgba(255, 252, 245, 0.85));
  backdrop-filter: blur(8px);
}

.footer-container {
  max-width: 1600px;
  margin: 0 auto;
  display: flex;
  justify-content: space-between;
  align-items: center;
  font-size: 0.92rem;
  color: var(--color-text-muted, #6e563a);
  flex-wrap: wrap;
  gap: 1rem;
}

.footer-links {
  display: flex;
  align-items: center;
  gap: 0.75rem;
}

.footer-links a {
  color: var(--color-text-muted, #6e563a);
  text-decoration: none;
  transition: color 0.2s ease;
}

.footer-links a:hover {
  color: var(--color-primary, #721c24);
  text-decoration: underline;
}
</style>
