<template>
  <div class="legal-page">
    <div class="legal-top-nav" v-if="!isAuthenticated">
      <router-link to="/" class="back-link">
        <Icon name="PhArrowLeft" weight="bold" size="16" />
        <span>Retour à l'accueil</span>
      </router-link>
      <router-link to="/login" class="login-shortcut">Me connecter</router-link>
    </div>

    <div class="legal-header">
      <h1 class="page-title"><Icon name="PhScales" weight="duotone" /> Informations Légales & Confidentialité</h1>
      <p class="page-subtitle">Transparence, respect de votre vie privée et cadre d'utilisation du Carnet de Lecture.</p>
    </div>

    <!-- Navigation par Onglets -->
    <div class="legal-tabs">
      <button 
        class="tab-btn" 
        :class="{ active: activeTab === 'mentions' }"
        @click="activeTab = 'mentions'"
      >
        <Icon name="PhIdentificationBadge" weight="duotone" /> Mentions Légales
      </button>
      <button 
        class="tab-btn" 
        :class="{ active: activeTab === 'cgu' }"
        @click="activeTab = 'cgu'"
      >
        <Icon name="PhFileText" weight="duotone" /> Conditions Générales d'Utilisation
      </button>
      <button 
        class="tab-btn" 
        :class="{ active: activeTab === 'privacy' }"
        @click="activeTab = 'privacy'"
      >
        <Icon name="PhShieldCheck" weight="duotone" /> Protection des Données (RGPD)
      </button>
    </div>

    <!-- Contenu des Onglets -->
    <div class="legal-content card">
      <!-- 1. Mentions Légales -->
      <section v-if="activeTab === 'mentions'" class="legal-section">
        <h2>1. Éditeur de l'Application</h2>
        <p>
          Le présent service <strong>Carnet de Lecture</strong> est un projet personnel développé et édité par :<br />
          <strong>Florian Sanchez</strong> — Développeur Web & Créateur de solutions logicielles.<br />
          Contact : <a href="mailto:contact@sanchez-florian.fr" class="legal-link">contact@sanchez-florian.fr</a>
        </p>

        <h2>2. Hébergement de la Plateforme</h2>
        <p>
          L'application et sa base de données sont hébergées sur un serveur dédié sécurisé :<br />
          <strong>Hébergeur :</strong> Serveur VPS Debian sécurisé (France / Union Européenne).<br />
          Protocoles de chiffrement SSL/TLS actifs (Certbot Let's Encrypt).
        </p>

        <h2>3. Propriété Intellectuelle</h2>
        <p>
          L'architecture logicielle, les designs, les composants graphiques et les algorithmes développés sont la propriété exclusive de leur créateur.<br />
          Les couvertures de livres, titres, résumés et citations référencés demeurent la propriété intellectuelle de leurs auteurs et maisons d'édition respectifs, utilisés ici à titre de métadonnées bibliographiques de consultation privée.
        </p>
      </section>

      <!-- 2. CGU -->
      <section v-if="activeTab === 'cgu'" class="legal-section">
        <h2>1. Objet & Acceptation</h2>
        <p>
          Les présentes Conditions Générales d'Utilisation régissent l'accès et l'utilisation de l'application Carnet de Lecture. Tout utilisateur connecté accepte l'ensemble des règles édictées ci-dessous.
        </p>

        <h2>2. Compte & Responsabilité</h2>
        <p>
          L'utilisateur est seul responsable de la confidentialité de ses identifiants de connexion et des contenus (notes personnelles, avis, citations) qu'il consigne dans son carnet.<br />
          Il s'engage à ne pas publier de propos diffamatoires, injurieux ou contraires aux lois en vigueur.
        </p>

        <h2>3. Disponibilité du Service</h2>
        <p>
          Le service est mis à disposition gratuitement. Bien que nous nous efforcions de maintenir une disponibilité 24/7, des opérations de maintenance ou mises à jour peuvent être planifiées.
        </p>
      </section>

      <!-- 3. RGPD & Confidentialité -->
      <section v-if="activeTab === 'privacy'" class="legal-section">
        <h2>1. Collecte Minimale des Données</h2>
        <p>
          Conformément au Règlement Général sur la Protection des Données (RGPD), nous n'enregistrons que les données strictement indispensables à l'expérience de lecture :
        </p>
        <ul>
          <li>Adresse email et nom de compte (authentification sécurisée).</li>
          <li>Historique de lecture, listes de souhaits, avis, progression et notes privées.</li>
          <li>Préférences d'affichage et thèmes choisis.</li>
        </ul>

        <h2>2. Zéro Publicité & Zéro Revente</h2>
        <p>
          Vos données personnelles ne sont <strong>jamais cédées, vendues ou partagées</strong> à des tiers ni utilisées à des fins de ciblage publicitaire.
        </p>

        <h2>3. Vos Droits (Accès & Suppression)</h2>
        <p>
          Conformément aux articles 15 à 22 du RGPD, vous disposez d'un droit total d'accès, de rectification, d'exportation de vos fiches de lecture et de suppression intégrale de votre compte et de vos données sur simple demande.
        </p>
      </section>
    </div>
  </div>
</template>

<script setup>
import { ref, computed } from 'vue';
import Icon from './Shared/Icon.vue';

const activeTab = ref('mentions');
const isAuthenticated = computed(() => Boolean(localStorage.getItem('auth_token')));
</script>

<style scoped>
.legal-page {
  max-width: 900px;
  margin: 0 auto;
  padding: 2rem 1.5rem;
}

.legal-header {
  margin-bottom: 2rem;
  text-align: center;
}

.legal-top-nav {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 1.5rem;
}

.back-link {
  display: inline-flex;
  align-items: center;
  gap: 0.45rem;
  color: var(--color-text-muted, #6e563a);
  font-weight: 600;
  transition: color 0.15s ease;
}

.back-link:hover {
  color: var(--color-primary, #721c24);
}

.login-shortcut {
  padding: 0.4rem 1rem;
  border-radius: 9999px;
  border: 1.5px solid var(--color-primary, #721c24);
  color: var(--color-primary, #721c24);
  font-weight: 600;
  font-size: 0.92rem;
  transition: background-color 0.2s ease, color 0.2s ease;
}

.login-shortcut:hover {
  background: var(--color-primary, #721c24);
  color: #ffffff;
}

.page-title {
  display: inline-flex;
  align-items: center;
  gap: 0.75rem;
  font-size: clamp(1.5rem, 3vw, 2rem);
  font-weight: 700;
  color: var(--color-primary, #721c24);
}

.page-subtitle {
  margin-top: 0.5rem;
  font-size: 1.05rem;
  color: var(--color-text-muted, #6e563a);
}

.legal-tabs {
  display: flex;
  justify-content: center;
  gap: 0.75rem;
  margin-bottom: 1.5rem;
  flex-wrap: wrap;
}

.tab-btn {
  display: inline-flex;
  align-items: center;
  gap: 0.5rem;
  padding: 0.65rem 1.25rem;
  font-size: 0.95rem;
  font-weight: 600;
  color: var(--color-text, #2c1e16);
  background: var(--color-surface, rgba(255, 252, 245, 0.9));
  border: 1px solid var(--color-border, rgba(44, 30, 22, 0.2));
  border-radius: 9999px;
  cursor: pointer;
  transition: all 0.2s ease;
}

.tab-btn:hover {
  color: var(--color-primary, #721c24);
  border-color: var(--color-primary, #721c24);
}

.tab-btn.active {
  color: #ffffff;
  background: var(--color-primary, #721c24);
  border-color: var(--color-primary, #721c24);
  box-shadow: 0 4px 12px rgba(114, 28, 36, 0.25);
}

.legal-content {
  background: var(--color-surface, rgba(255, 252, 245, 0.92));
  border: 1px solid var(--color-border, rgba(44, 30, 22, 0.18));
  border-radius: 16px;
  padding: 2.25rem;
  box-shadow: var(--shadow-card, 0 4px 20px rgba(44, 30, 22, 0.08));
}

.legal-section h2 {
  font-size: 1.3rem;
  font-weight: 700;
  color: var(--color-primary, #721c24);
  margin-top: 1.75rem;
  margin-bottom: 0.75rem;
  border-bottom: 1px solid var(--color-border, rgba(44, 30, 22, 0.15));
  padding-bottom: 0.4rem;
}

.legal-section h2:first-child {
  margin-top: 0;
}

.legal-section p {
  color: var(--color-text, #2c1e16);
  line-height: 1.7;
  margin-bottom: 1rem;
}

.legal-section ul {
  list-style-type: disc;
  padding-left: 1.5rem;
  color: var(--color-text, #2c1e16);
  line-height: 1.7;
  margin-bottom: 1rem;
}

.legal-link {
  color: var(--color-primary, #721c24);
  text-decoration: underline;
  font-weight: 600;
}
</style>
