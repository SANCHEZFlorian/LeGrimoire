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

- [ ] **Revue des Thèmes & Audit Visuel Manuel (Florian)** :
  - Définir et tester les palettes thématiques (sombre, clair, sépia / papier livre, etc.)
  - Contrôle et validation visuelle manuelle de l'ergonomie par Florian
- [ ] Export / Sauvegarde des fiches de lecture
- [ ] Passerelle éventuelle avec BookBot

## ✅ Terminé

- [x] **Refonte de l'Affichage de la Bibliothèque & Fiches de Livres (`Tracker.vue`)** :
  - [x] Switcher de vue complet : Grille visuelle de couvertures, Vue liste épurée responsive et Étagère en bois historique.
  - [x] Badges d'état colorés (En cours, Lu, À lire / PAL, DNF, Wishlist) avec indicateurs visuels.
  - [x] Contrôles d'avancement rapide en 1 clic (+10 p., +50 p., marquer comme lu directement depuis la carte).
  - [x] Tri dynamique multicritère (récent, ancien, meilleure note, A-Z titre, A-Z auteur, % progression) et filtres combinés.
  - [x] Fiche détaillée modale enrichie (`BookDetailModal.vue`) avec citations marquantes, moments favoris, avis et spice rating.
- [x] **Refonte Complète du Formulaire d'Ajout / Saisie d'un Livre (`AddManual.vue`)** :
  - [x] Recherche et auto-complétion intelligente via l'API Google Books & codes ISBN (10 et 13 chiffres) avec pré-remplissage complet en 1 clic.
  - [x] Prévisualisation immédiate de l'image de couverture (téléversement ou URL).
  - [x] Formulaire ergonomique 3 blocs (Œuvre universelle, Édition spécifique, Exemplaire personnel & avancement).
  - [x] Élimination totale des `alert()` natifs au profit de bannières de notifications élégantes.
- [x] **Tableau de Bord & Statistiques Générales Approfondies (`Dashboard.vue` & `AnnualChart.vue`)** :
  - [x] Double mode pour le graphique annuel : bascule instantanée entre nombre de livres lus et volume de pages lues par mois.
  - [x] Défi de lecture annuel (*Reading Challenge*) avec jauge visuelle animée et statut de réussite.
  - [x] Répartition graphique par genres littéraires les plus lus avec jauges de pourcentage.
  - [x] Répartition par formats de lecture (Broché, Relié, Poche, Numérique, Audio).
  - [x] Indicateurs de performance : rythme de lecture quotidien (pages/jour) et durée moyenne de lecture par livre.
- [x] **Standard UI/UX Craftsmanship & Finitions** :
  - [x] Remplacement de tous les `title` natifs par de vrais tooltips interactifs stylisés (composant universel `Shared/Tooltip.vue`).
  - [x] Zéro alertes natives (toasts discrets et modales élégantes).
  - [x] Contrôles de formulaires sur-mesure (checkbox, sélecteurs déroulants custom, datepicker moderne).
  - [x] Intégration systématique des icônes vectorielles Phosphor Icons (`@phosphor-icons/vue`).
  - [x] Création des pages obligatoires (Mentions Légales, CGU et Politique de confidentialité dans `Legal.vue` avec onglets, route `/legal` et lien footer).
- [x] Initialisation de l'application
