# 📋 TODO — Carnet de Lecture

> [!IMPORTANT]
> **Standard UI/UX Craftsmanship (`ui-ux-craftsmanship`)** :
> - **Formulaires & Contrôles sur-mesure** : Zéro composant HTML brut. Checkboxes, radios, menus déroulants (`<select>` custom / dropdown stylisé) et datepickers doivent être personnalisés et élégants.
> - **Boutons & Ergonomie** : Boutons stylisés avec états clairs (hover, active, focus, disabled). Fini les boutons bruts ou hétérogènes.
> - **Tooltips réels** : Remplacement des `title` natifs par de vrais tooltips interactifs animés.
> - **Feedback UI** : Zéro `alert()` natif (toasts et modales sur-mesure uniquement).
> - **Icônes vectorielles** : Utilisation exclusive de `@phosphor-icons/vue` ou `@iconify/vue` (zéro emoji OS brut).
> - **Conformité Légale** : Mentions légales et CGU obligatoires.

Journal de bord personnel et suivi des lectures (notes, avis, citations).

---

## 🎯 En cours

- [ ] **Refonte de l'Affichage de la Bibliothèque & Fiches de Livres** :
  - Grille visuelle de couvertures et vue liste épurée avec badges d'état (En cours, Terminé, Pile à lire, Abandonné)
  - Fiche détaillée enrichie : citations marquantes, avis personnel, notation par étoiles, temps de lecture et métadonnées
  - Filtres rapides (par genre, note, auteur, statut) et tri dynamique (chronologique, note, progression)
- [ ] **Refonte Complète du Formulaire d'Ajout / Saisie d'un Livre** :
  - Formulaire de saisie ergonomique et fluide (titre, auteur, éditeur, nombre de pages, date de début/fin)
  - Recherche / auto-complétion de métadonnées (via API Google Books / OpenLibrary ou saisie ISBN)
  - Téléversement ou sélection d'image de couverture avec prévisualisation immédiate
  - Contrôle d'avancement rapide (mise à jour directe du nombre de pages lues ou pourcentage en 1 clic)

## 📌 À venir

- [ ] **Tableau de Bord & Statistiques Générales Approfondies** :
  - Graphiques d'évolution des lectures mensuelles et annuelles (nombre de livres et volume de pages lues via Chart.js)
  - Répartition par genres littéraires, auteurs favoris et formats (papier, numérique, audio)
  - Objectif annuel de lecture (*Reading Challenge*) avec jauge de progression
  - Indicateurs clés : temps moyen de lecture par livre, rythme de lecture quotidien
- [ ] **Revue des Thèmes & Audit Visuel Manuel (Florian)** :
  - Définir et tester les palettes thématiques (sombre, clair, sépia / papier livre, etc.)
  - Contrôle et validation visuelle manuelle de l'ergonomie par Florian
- [x] **Standard UI/UX Craftsmanship & Finitions** :
  - [x] Remplacement de tous les `title` natifs par de vrais tooltips interactifs stylisés (création du composant universel `Shared/Tooltip.vue` et enregistrement global)
  - [x] Zéro alertes natives (toasts discrets et modales élégantes)
  - [x] Contrôles de formulaires sur-mesure (checkbox, sélecteurs déroulants custom, datepicker de lecture moderne)
  - [x] Intégration systématique des icônes vectorielles Phosphor Icons (`@phosphor-icons/vue`)
  - [x] Création des pages obligatoires (Mentions Légales, CGU et Politique de confidentialité dans `Legal.vue` avec onglets, route `/legal` et lien footer)
- [ ] Statistiques annuelles (nombre de pages lues, genres préférés)
- [ ] Export / Sauvegarde des fiches de lecture
- [ ] Passerelle éventuelle avec BookBot

## ✅ Terminé

- [x] Initialisation de l'application
