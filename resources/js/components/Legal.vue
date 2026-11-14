<template>
  <div class="legal-page">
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
import { ref } from 'vue'
import Icon from './Shared/Icon.vue'

const activeTab = ref('mentions')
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

.page-title {
  display: inline-flex;
  align-items: center;
  gap: 0.75rem;
  font-size: 1.85rem;
  font-weight: 700;
  color: var(--text-primary, #0f172a);
}

.page-subtitle {
  margin-top: 0.5rem;
  font-size: 1rem;
  color: var(--text-secondary, #64748b);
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
  font-size: 0.92rem;
  font-weight: 600;
  color: var(--text-secondary, #64748b);
  background: var(--bg-card, #ffffff);
  border: 1px solid var(--border-color, #e2e8f0);
  border-radius: 9999px;
  cursor: pointer;
  transition: all 0.2s ease;
}

.tab-btn:hover {
  color: var(--text-primary, #0f172a);
  border-color: var(--primary, #3b82f6);
}

.tab-btn.active {
  color: #ffffff;
  background: var(--primary, #2563eb);
  border-color: var(--primary, #2563eb);
  box-shadow: 0 4px 12px rgba(37, 99, 235, 0.25);
}

.legal-content {
  background: var(--bg-card, #ffffff);
  border: 1px solid var(--border-color, #e2e8f0);
  border-radius: 16px;
  padding: 2.25rem;
  box-shadow: 0 4px 20px -2px rgba(0, 0, 0, 0.05);
}

.legal-section h2 {
  font-size: 1.2rem;
  font-weight: 700;
  color: var(--text-primary, #0f172a);
  margin-top: 1.75rem;
  margin-bottom: 0.75rem;
  border-bottom: 2px solid var(--border-color, #f1f5f9);
  padding-bottom: 0.4rem;
}

.legal-section h2:first-child {
  margin-top: 0;
}

.legal-section p {
  color: var(--text-secondary, #334155);
  line-height: 1.7;
  margin-bottom: 1rem;
}

.legal-section ul {
  padding-left: 1.5rem;
  color: var(--text-secondary, #334155);
  line-height: 1.7;
  margin-bottom: 1rem;
}

.legal-link {
  color: var(--primary, #2563eb);
  text-decoration: underline;
  font-weight: 500;
}
</style>
