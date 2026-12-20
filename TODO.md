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

- [ ] **Régénérer 4 fonds thématiques dédiés (dès retour du quota d'images IA)** :
  - `romantique_bg_printemps.jpg` (actuellement remplacé temporairement par `florale_bg_printemps.jpg`)
  - `cottagecore_bg_printemps.jpg` (actuellement remplacé temporairement par `nature_bg_printemps.jpg`)
  - `moderne_bg_printemps.jpg` (actuellement remplacé temporairement par `moderne_bg_printemps_clean.svg`)
  - `moderne_bg_hiver.jpg` (actuellement remplacé temporairement par `moderne_bg_hiver_clean.svg`)
- [ ] **Revue des Thèmes & Audit Visuel Manuel (Florian)** :
  - Validation visuelle finale des 8 palettes thématiques (Grimoire par défaut, Moderne, Dark Academia, Cottagecore, etc.)
- [ ] **Tests Frontend (Vitest)** : installer `vitest`, `@vue/test-utils` et `jsdom` (après validation) et écrire des tests unitaires composants
- [ ] Passerelle éventuelle avec BookBot

## ✅ Terminé

- [x] **Relectures multi-sessions, Tri 3-clics, Graphiques Chart.js & Chronique Horizontale** :
  - [x] **Relectures (`ReadingController.php`, `BookDetailModal.vue`)** : autorisation des entrées multiples avec `is_reread: true` (double comptage des livres et des pages par mois/année) + bouton « Relire ce livre » sur les livres terminés + test PHPUnit dédié.
  - [x] **Tri 3-clics sur les tableaux (`Tracker.vue`)** : clic sur les en-têtes de colonnes cyclant `A→Z → Z→A → Normal`.
  - [x] **Polish UX (`BookDetailModal.vue`, `Reviews.vue`, `Settings.vue`, `tokens.css`)** : espacement entre « Modifier l'œuvre » et `×`, retrait de tous les textes/badges d'auto-save visibles, scrollbars custom assorties aux thèmes.
  - [x] **Select éditable par livre (`TagPicker.vue`)** : sélecteur déroulant compact avec recherche et ajout à la volée des sous-genres, époques, types d'ouvrage, moods et tropes directement sur la lecture (section retirée de `Settings.vue`).
  - [x] **Dashboard Analyses & Stats (`Dashboard.vue`, `StatsDoughnutChart.vue`, `DashboardController.php`)** : retrait du bloc spécifique Romance, affichage des `%` sur chaque pastille de l'**ADN de Lecture**, et graphiques anneau/camembert Chart.js pour Genres, Sous-genres, Moods, Époques, Types d'ouvrage, Formats, Statuts et Audience.
  - [x] **Chronique de Lecture (`Chronicle.vue`)** : frise chronologique horizontale alternée (en dessous / au-dessus) pour la vue annuelle + refonte harmonieuse de la vue Mois alignée sur la vue annuelle.

- [x] **Simplification UX, Palette `Ctrl+K`, Taxonomies Éditables & Dashboard 3 Onglets** :
  - [x] **Navbar 3 piliers + `Ctrl+K`** (`Navbar.vue`, `CommandPalette.vue`, `LibraryHub.vue`) : fusion de *Lectures en cours* en 1er onglet de *Ma Bibliothèque* + recherche rapide universelle `Ctrl+K` avec actions `+10p/+50p`.
  - [x] **Taxonomies 100 % éditables (`useTaxonomies.js`, `TagPicker.vue`)** : ajout à la volée et mémorisation personnelle des *Sous-genres*, *Époques*, *Types d'ouvrage*, *Moods* et *Tropes* dans `BookDetailModal`, `Reviews` et `Settings`.
  - [x] **Dashboard 3 onglets (`Dashboard.vue`)** : *Vue d'ensemble* (avec `+10p/+50p/Lu` sur les lectures en cours), *Analyses & Stats* (**ADN de Lecture**, **Focus % Romance**, **Explorateur interactif « Combien de % de... ? »**, Sous-genres, Moods, Époques, Types d'ouvrage, Spicy), et *Planification & Mois*.
- [x] **Refonte Ma Bibliothèque (onglets unifiés), Studio Reviews, Stats complètes & Export PNG HD** :
  - [x] **Hub `Ma Bibliothèque` (`LibraryHub.vue`)** : remplacement du dropdown à 6 sous-menus par un lien direct + 6 onglets avec compteurs en direct (*Tous mes livres*, *Pile à lire*, *Wishlist*, *Sagas*, *Favoris*, *Reviews*).
  - [x] **Studio `Reviews & Galerie` (`Reviews.vue`)** : vue split façon *Book Review & Gallery* avec fiche chronique éditable en auto-save à gauche (notes, spicy, personnage préféré, avis, citations, moments favoris) et galerie filtrable à droite.
  - [x] **Stats Dashboard complètes (`DashboardController.php`, `AnnualChart.vue`, `Dashboard.vue`)** : séries *Commencés vs Terminés* par mois, bloc *Statuts de ma bibliothèque, DNF, Taux de complétion & Audience*, et aperçus *Pile à lire & Wishlist* personnalisables.
  - [x] **Export PNG HD Canvas 2D (`recapExporter.js` + `Chronicle.vue`)** : affiche 1080×1350 cristalline (mois & année) sans `html2canvas` + reviews et citations directement visibles dans la chronique.
- [x] **Lots A, B & C — PixiJS, Auto-save, Chronique par mois, Reviews & Saga Tracker** :
  - [x] **Moteur PixiJS v8 (`SeasonParticles.vue`)** : textures procédurales distinctes par saison × thème (flocons à 6 branches, pétales échancrés, feuilles d'automne lobées, étoiles magiques 4 branches, lucioles, cœurs, fleurs, losanges, empreintes) + restauration des images de fond pour tous les thèmes (`ThemeDecorations.vue`).
  - [x] **Tooltips & Étagère** : `Tooltip.vue` en `<Teleport to="body">` anti-débordement + étagère pleine largeur dynamique (`ResizeObserver` dans `Tracker.vue`).
  - [x] **Auto-save fluide** : sauvegarde automatique en direct dans `Settings.vue` et `BookDetailModal.vue` (zéro bouton Sauvegarder manuel, modale conservée pour les suppressions).
  - [x] **Chronique par mois (`Chronicle.vue`)** : barre de sélection des mois avec vue Focus Mois et export PNG dédié.
  - [x] **Refonte `Reviews & Galerie` (`Reviews.vue`)** : recherche, filtres, tri, affichage complet des citations, moments favoris, tropes, personnage préféré et spice rating.
  - [x] **Saga Tracker (`Sagas/SagaTracker.vue`)** + champs optionnels (`price`, `purchase_url`, `favorite_character`) + nouveaux widgets Dashboard (`Citation du Grimoire`, `Tropes`, `Budget`, `Auteurs uniques`).
- [x] **Dashboard Personnalisable, Étagère 3D, Récaps Exportables, DatePicker & Effets Canvas** :
  - [x] **Jeu de données enrichi (`DemoAccountSeeder.php`)** : 51 lectures variées sur 2024–2026 (écrits + audios, API + manuels sans couverture, sagas + one-shots, garnis + sobres) + compte admin de test.
  - [x] **Tableau de Bord personnalisable (`Dashboard.vue` + `DashboardController.php`)** : panneau de configuration (activer/masquer/réordonner les 9 blocs avec persistance BDD via `dashboard_widgets`), nouvelles stats (Records & Temps forts, comparaison N-1, distribution des notes, Top Auteurs, répartition Papier/Numérique/Audio).
  - [x] **CustomDatePicker (`Shared/CustomDatePicker.vue`)** : remplacement intégral des 9 `<input type="date">` natifs dans tous les formulaires et modales + polish responsive.
  - [x] **Étagère bois multi-planches (`Tracker.vue`)** : tranches proportionnelles aux pages et formats, nerfs dorés, badges saga/favori/audio, tooltips riches.
  - [x] **Récaps Mois/Année (`Chronicle.vue`)** : Podium Top 3 de l'année + export PNG en 1 clic pour l'année et pour chaque mois.
  - [x] **Effets visuels synchronisés aux thèmes & saisons (`SeasonParticles.vue`)** : moteur Canvas 2D 60fps respectant `prefers-reduced-motion` avec toggle dédié dans `Settings.vue` (`enable_theme_effects`).
  - [x] **Endpoints Admin connectés (`AdminController.php`)** : vraies métriques, liste utilisateurs, modération et catalogue + tests Feature (`DashboardAndThemeTest.php`).
- [x] **Audit UX/UI, Assainissement Thèmes & Performance (Lots 1–3)** :
  - [x] Assainissement CSS global (`AppLayout.vue`, `tokens.css`, `typography.css`, `grimoire.css`) : suppression des couleurs/polices en dur, unification des tokens `--color-*`, suppression de la texture externe 404, chargement des polices Google Fonts, correction du slug `dark-academia` et conservation du thème **Grimoire** par défaut.
  - [x] Refonte UX/UI des pages publiques (`Landing.vue`, `Login.vue`, `Register.vue`, `Legal.vue`) : navigation croisée, accessibilité `for`/`id`, toggle mot de passe, badge mobile non chevauchant, masquage de la navbar connectée sur `/legal` hors session, zéro erreur `401` console.
  - [x] Système global de notifications (`ToastContainer.vue` + `useFeedback.js`) et modale native `<dialog>` (`ConfirmDialog.vue`) éliminant les 16 `alert()` / `confirm()` natifs.
  - [x] Remplacement des 4 `title=` natifs (`Tracker.vue`) par `<Tooltip>` et retrait des emojis OS (`Settings.vue`, `Tracker.vue`, `Dashboard.vue`).
  - [x] Passage des routes Vue en lazy-loading (`app.js`), création du seeder de démonstration (`DemoAccountSeeder.php`) et ajout de tests Feature (`DashboardAndThemeTest.php`).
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
