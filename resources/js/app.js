import './bootstrap';
import '../css/app.css';

import { createApp } from 'vue';
import { createRouter, createWebHistory } from 'vue-router';

// Layout Global & Shared
import AppLayout from './components/Layouts/AppLayout.vue';
import Tooltip from './components/Shared/Tooltip.vue';
import CustomDatePicker from './components/Shared/CustomDatePicker.vue';
import TagPicker from './components/Shared/TagPicker.vue';

// Restauration du token si présent
const token = localStorage.getItem('auth_token');
if (token) {
    window.axios.defaults.headers.common['Authorization'] = `Bearer ${token}`;
}

// Configuration des routes en lazy-loading (code splitting Vite)
const routes = [
    { path: '/', name: 'Landing', component: () => import('./components/Landing.vue') },
    { path: '/login', name: 'Login', component: () => import('./components/Auth/Login.vue') },
    { path: '/register', name: 'Register', component: () => import('./components/Auth/Register.vue') },
    { path: '/dashboard', name: 'Dashboard', component: () => import('./components/Dashboard/Dashboard.vue'), meta: { requiresAuth: true } },
    { path: '/catalog', name: 'Catalog', component: () => import('./components/Catalog/Catalog.vue'), meta: { requiresAuth: true } },
    { path: '/library', name: 'Library', component: () => import('./components/Library/LibraryHub.vue'), meta: { requiresAuth: true } },
    { path: '/tracker', name: 'Tracker', component: () => import('./components/Library/LibraryHub.vue'), meta: { requiresAuth: true } },
    { path: '/reviews', name: 'Reviews', component: () => import('./components/Library/LibraryHub.vue'), meta: { requiresAuth: true } },
    { path: '/favorites', name: 'Favorites', component: () => import('./components/Library/LibraryHub.vue'), meta: { requiresAuth: true } },
    { path: '/wishlist', name: 'Wishlist', component: () => import('./components/Library/LibraryHub.vue'), meta: { requiresAuth: true } },
    { path: '/tbr', name: 'TBR', component: () => import('./components/Library/LibraryHub.vue'), meta: { requiresAuth: true } },
    { path: '/sagas', name: 'Sagas', component: () => import('./components/Library/LibraryHub.vue'), meta: { requiresAuth: true } },
    { path: '/add-manual', name: 'AddManual', component: () => import('./components/AddManual.vue'), meta: { requiresAuth: true } },
    { path: '/settings', name: 'Settings', component: () => import('./components/Settings/Settings.vue'), meta: { requiresAuth: true } },
    { path: '/chronicle', name: 'Chronicle', component: () => import('./components/Chronicle/Chronicle.vue'), meta: { requiresAuth: true } },
    { path: '/reading', name: 'CurrentReading', component: () => import('./components/Library/LibraryHub.vue'), meta: { requiresAuth: true } },
    { path: '/support', name: 'Support', component: () => import('./components/Support/Support.vue'), meta: { requiresAuth: true } },
    { path: '/legal', name: 'Legal', component: () => import('./components/Legal.vue') },
    { path: '/500', name: 'ServerError', component: () => import('./components/Errors/ServerError.vue') },

    // Administration Routes
    {
        path: '/admin',
        component: () => import('./components/Admin/AdminLayout.vue'),
        meta: { requiresAuth: true, requiresAdminRole: true },
        children: [
            { path: '', name: 'AdminDashboard', component: () => import('./components/Admin/AdminDashboard.vue') },
            { path: 'users', name: 'AdminUsers', component: () => import('./components/Admin/AdminUsers.vue') },
            { path: 'settings', name: 'AdminSettings', component: () => import('./components/Admin/AdminSettings.vue') },
            { path: 'moderation/reviews', name: 'ModerationReviews', component: () => import('./components/Admin/ModerationReviews.vue') },
            { path: 'moderation/comments', name: 'ModerationComments', component: () => import('./components/Admin/ModerationComments.vue') },
            { path: 'catalog/works', name: 'AdminCatalogWorks', component: () => import('./components/Admin/CatalogWorks.vue') },
            { path: 'catalog/editions', name: 'AdminCatalogEditions', component: () => import('./components/Admin/CatalogEditions.vue') },
            { path: 'catalog/suggestions', name: 'AdminCatalogSuggestions', component: () => import('./components/Admin/CatalogSuggestions.vue') },
            { path: 'faq', name: 'AdminFaq', component: () => import('./components/Admin/AdminFaq.vue') },
            { path: 'support-tickets', name: 'AdminSupportTickets', component: () => import('./components/Admin/AdminSupportTickets.vue') },
            { path: 'feature-suggestions', name: 'AdminFeatureSuggestions', component: () => import('./components/Admin/AdminFeatureSuggestions.vue') },
        ],
    },

    // Catch-All 404
    { path: '/:pathMatch(.*)*', name: 'NotFound', component: () => import('./components/Errors/NotFound.vue') },
];

const router = createRouter({
    history: createWebHistory(),
    routes,
});

router.beforeEach(async (to, from, next) => {
    if (to.meta.requiresAuth) {
        if (!localStorage.getItem('auth_token')) {
            return next('/login');
        }
    }

    if (to.meta.requiresAdminRole) {
        try {
            const { data: user } = await window.axios.get('/api/user');
            if (!user || user.role === 'user') {
                return next('/dashboard');
            }
        } catch (e) {
            return next('/login');
        }
    }
    next();
});

const app = createApp(AppLayout);
app.component('Tooltip', Tooltip);
app.component('CustomDatePicker', CustomDatePicker);
app.component('TagPicker', TagPicker);
app.use(router);
app.mount('#app');
