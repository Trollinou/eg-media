# Changelog

Toutes les modifications notables de ce projet seront consignées dans ce fichier.

Le format est basé sur [Keep a Changelog](https://keepachangelog.com/fr/1.0.0/)
et ce projet respecte le [Versionnage Sémantique](https://semver.org/lang/fr/).

## [Unreleased]

## [1.4.1] - 2026-11-07

### Security
- **Endpoints REST API (`includes/API/Piwigo.php`)** :
  - Correction d'un contrôle d'accès brisé et IDOR (CWE-285, CWE-639) : restriction de `/piwigo/import-featured-image` et `/piwigo/import-image` via la capabilité `upload_files` et vérification granulaire `current_user_can( 'edit_post', $post_id )`.
  - Durcissement de la validation déclarative (`validate_callback`) sur tous les arguments de routes REST (`force`, `post_id`, `piwigo_image_id`, `album_name`).
  - Protection contre le SSRF et l'injection de nom de fichier lors du téléversement distant : validation de l'URL par `wp_http_validate_url()` et assainissement du nom de fichier avec `sanitize_file_name()`.
- **Prévention DOM XSS (`src/ts/admin-upload.ts`)** :
  - Remplacement de toutes les assignations vulnérables `.innerHTML` sur les sélecteurs de galeries par des nœuds DOM créés avec `document.createElement('option')` et injection sécurisée via `textContent`.
- **Protection SSRF (`includes/Services/Piwigo.php`)** :
  - Remplacement de `wp_remote_post()` par `wp_safe_remote_post()` et validation stricte du protocole de l'URL d'API avec `wp_http_validate_url()`.
- **Cycle de vie des Metaboxes (`includes/Admin/AlbumMetabox.php`)** :
  - Ajout des gardes de sécurité contre les sauvegardes automatiques (`DOING_AUTOSAVE`) et les révisions (`wp_is_post_revision()`, `wp_is_post_autosave()`).
- **Échappement en sortie & Late Escaping** :
  - Ajout de `esc_html__()` manquant sur la description du mode de tri dans `AlbumMetabox.php`.
  - Remplacement de `esc_html()` par `esc_attr()` sur l'attribut `max` de la balise `<progress>` dans `Stats.php`.
- **Schéma de Bloc Gutenberg & Rendu Serveur (`block.json` & `render.php`)** :
  - Déclaration de listes blanches (`enum`) strictes sur les attributs `gallerySource`, `resolution`, `sortBy`, `sortOrder`, `layout`.
  - Validation et filtrage stricts des attributs dans `render.php` contre les valeurs inattendues ou hors limites.
- **Service de sauvegarde d'images (`includes/Services/Image/Processor.php`)** :
  - Neutralisation des séquences de traversée de répertoire (`../`, `..\`) lors du calcul du chemin de sauvegarde d'origine.

## [1.4.0] - 2026-10-29

### Added
- **Désinstallation propre (`uninstall.php`)** : Nettoyage automatique des options, transients (`eg_media_unoptimized_count`, `eg_media_piwigo_albums`) et du groupe Object Cache `eg_media_cache` lors de la suppression du plugin.

### Changed
- **Navigation d'administration & Menu Dédié** :
  - Création d'un menu d'administration de premier niveau propre au plugin (`EG Media`) positionné à l'index `30.6` avec l'icône Dashicon `dashicons-format-gallery`.
  - Restructuration des pages en sous-menus dédiés : `Tableau de bord` (statistiques et optimisation par lots) et `Réglages` (options d'images, configuration Piwigo et outils de maintenance) sans barre d'onglets.
  - Déplacement du Custom Post Type `eg_media_album` et de la taxonomie `eg_media_gallery` ("Galeries") sous le nouveau menu dédié (`eg-media-dashboard`) avec ordonnancement maîtrisé (Tableau de bord, Tous les albums, Ajouter, Galeries, Réglages).
  - Redirection automatique post-action (réinitialisation d'optimisation et purge du cache Piwigo) vers la page de réglages (`admin.php?page=eg-media-settings`).
  - Optimisation contextuelle des assets dans [`Main::enqueue_admin_assets`](file:///Users/etienne/Developments/eg-media/includes/Admin/Dashboard/Main.php) (script JS d'optimisation par lot réservé au tableau de bord, styles CSS partagés).
- **Alignement strict QA & Standards `AGENTS.md` (Lot 3)** :
  - Élévation de [`phpstan.neon`](file:///Users/etienne/Developments/eg-media/phpstan.neon) au **Level 8** avec `checkMissingCallableSignature: true`, `checkTooWideReturnTypesInProtectedAndPublicMethods: true` et `reportUnmatchedIgnoredErrors: true`.
  - Verrouillage de [`phpcs.xml`](file:///Users/etienne/Developments/eg-media/phpcs.xml) (`ignore_warnings_on_exit: 0`, `Generic.PHP.RequireStrictTypes`, `Generic.Arrays.DisallowLongArraySyntax`) et conversion intégrale du dépôt vers la syntaxe courte des tableaux `[]` (208 occurrences dans 20 fichiers).
  - Ajout de la validation et de l'assainissement déclaratifs (`args` : `type`, `required`, `sanitize_callback`, `validate_callback`) sur les 4 routes REST de [`includes/API/Piwigo.php`](file:///Users/etienne/Developments/eg-media/includes/API/Piwigo.php).
  - Désactivation de l'autoload (`$autoload = false`) lors de la mise à jour des compteurs de statistiques (`eg_media_processed_count`, `eg_media_bytes_saved`).
  - Normalisation en `snake_case` préfixé par `eg_media_` des objets globaux exposés via `wp_localize_script()` (`window.eg_media_bulk_data`, `window.eg_media_upload_data`).
  - Sécurisation de [`scripts/package.cjs`](file:///Users/etienne/Developments/eg-media/scripts/package.cjs) avec exécution bloquante de la suite QA complète avant le build et suppression de l'étape Composer de production inutile (`[VENDOR_PROD] == NON`).
- **Refactoring TypeScript & Gutenberg (Lot 2)** :
  - Extraction et mutualisation de la modale de sélection d'images Piwigo dans un composant dédié [`src/blocks/viewer/components/PiwigoPickerModal.tsx`](file:///Users/etienne/Developments/eg-media/src/blocks/viewer/components/PiwigoPickerModal.tsx), réduisant [`src/blocks/viewer/index.tsx`](file:///Users/etienne/Developments/eg-media/src/blocks/viewer/index.tsx) de 516 à 185 lignes (conforme à la règle de granularité < 350 lignes).
  - Éradication complète des styles inline React (`style={{ ... }}`) dans `index.tsx` et des styles inline HTML/DOM dans `admin-upload.ts` au profit de classes BEM dans `src/blocks/viewer/editor.scss` et `src/scss/admin-upload.scss`.
  - Remplacement de `jQuery.post()` par l'API native `fetch()` dans `admin-upload.ts` et retrait de la dépendance `'jquery'` dans `MediaUpload::enqueue_upload_scripts()`.
  - Remplacement des écouteurs globaux `mouseenter`, `dragover` et `click` sur `document` dans `admin-upload.ts` par un `MutationObserver` ciblé sur `#wpbody-content`.
- **Performance Backend & Object Cache (`MediaRepository`)** :
  - Ajout de la mise en cache Object Cache (`wp_cache_get` / `wp_cache_set`, groupe `eg_media_cache`) sur le décompte des images non optimisées (`get_unoptimized_count`) avec invalidation déterministe (`flush_unoptimized_count_cache`).
  - Centralisation et mise en cache Object Cache de la récupération et du tri des pièces jointes d'une galerie locale (`MediaRepository::get_sorted_gallery_attachments`) avec invalidation automatique sur le hook `set_object_terms` (`Galleries::on_set_object_terms`), évitant le doublement des requêtes et des tris EXIF entre la couverture du shortcode `[eg_media_album]` et le rendu des blocs `eg-media/viewer`.
  - Chargement contextuel de `BulkProcessor` strictement limité au contexte d'administration (`is_admin()`) dans `Plugin::init_admin_modules()`.
- **Performance Frontend, Web Vitals (INP) & Compatibilité Safari / WebKit** :
  - Activation du rendu virtuel CSS (`content-visibility: auto; contain-intrinsic-size: ...`) sur les cartes d'albums (`.eg-album__card`) et les vignettes de la grille justifiée (`.eg-viewer__justified-item`).
  - Suppression de `backdrop-filter: blur(10px)` et de `document.body.style.overflow = 'hidden'` sur le calque modal d'album (`.eg-album__overlay`) au profit de `overscroll-behavior: contain` et d'une isolation matérielle GPU (`isolation: isolate; contain: layout style; transform: translateZ(0)`).
  - Mutualisation de l'écouteur clavier `Escape` sur `document` dans `public-album.ts` en un écouteur global unique.

### Fixed
- **Block Bindings API (`BlockBindings`)** : Correction de la clé de Term Meta interrogée pour l'image de référence d'une galerie (`_eg_media_featured_image_id` au lieu de `eg_media_featured_attachment_id`).
- **Bloc Visionneuse (`src/blocks/viewer/view.ts` & `render.php`)** :
  - Isolation par instance (`WeakMap<HTMLElement, ...>`) des timers de diaporama (`slideshowTimers`) et de défilement molette (`wheelTimers`) pour permettre la coexistence de plusieurs blocs visionneuse sur une même page.
  - Délégation de l'événement `data-wp-on--click="actions.selectJustifiedImage"` sur le conteneur `.eg-viewer__justified-grid` afin que les images chargées dynamiquement via "Charger plus" ouvrent bien le mode plein écran au clic.

## [1.3.1] - 2026-10-13

## [1.3.0] - 2026-10-13

### Added
- Intégration conditionnelle de l'API de hooks de **EG Backup & Restore** via le filtre `eg_backup_registered_locations` avec la classe [`Locations.php`](file:///c:/Users/egagnon/Personnel/Dev/eg-media/includes/Services/Backup/Locations.php) : création automatique du dossier des originaux à l'installation (`register_activation_hook`) et publication du hook ciblée uniquement si l'option est activée par l'utilisateur.
- Sauvegarde miroir préventive des fichiers images originaux dans `wp-content/uploads/eg-media/originals/` avant toute optimisation destructive (Imagick ou GD) et mécanisme de restauration automatique en cas d'erreur ou d'interruption serveur.
- Nouveau réglage administrable `eg_media_backup_originals` dans le tableau de bord d'administration (onglet Configuration) et synchronisation dans le DTO `Image_Settings`.
- Suite de tests unitaires pour le service d'emplacements de sauvegarde ([`tests/Unit/BackupLocationsTest.php`](file:///c:/Users/egagnon/Personnel/Dev/eg-media/tests/Unit/BackupLocationsTest.php)).
- Directives strictes d'optimisation des assets et couverture de code (DevTools Coverage / PageSpeed) intégrées dans [`AGENTS.md`](file:///c:/Users/egagnon/Personnel/Dev/eg-media/AGENTS.md) et [`.agents/rules/wordpress_standards.md`](file:///c:/Users/egagnon/Personnel/Dev/eg-media/.agents/rules/wordpress_standards.md).
- Stratégie native de chargement asynchrone non-bloquant (`defer`) appliquée systématiquement à tous les scripts front-end et back-end via `wp_register_script()` / `wp_enqueue_script()`.

### Changed
- Séparation stricte de l'enregistrement (`wp_register_style()`, `wp_register_script()`) et de la mise en file d'attente (`wp_enqueue_style()`, `wp_enqueue_script()`) à travers l'ensemble des modules d'administration et du cœur.
- Optimisation du chargement contextuel des styles et scripts d'administration (`DashboardMain`, `AlbumMetabox`, `MediaUpload`, `MediaFields`) avec vérification stricte de `$hook_suffix` et du `$post_type`.
- Suppression de la constante de classe dupliquée `Plugin::VERSION` au profit de la constante globale racine `EG_MEDIA_VERSION`.

### Fixed
- Élimination de l'enqueue en doublon de `admin-media-fields.css` dans `MediaUpload.php`.
- Alignement de la version constante dans `tests/phpstan/bootstrap.php` sur la version courante du plugin (`1.2.0`).

## [1.2.0] - 2026-10-04

### Added
- Ajout d'une option de tri individuel des photos pour chaque galerie composant un album (date de prise de vue croissante/décroissante, ordre alphabétique A-Z/Z-A) avec valeur par défaut sur date de prise de vue croissante.
- Couche Repository dédiée [`includes/Repositories/MediaRepository.php`](file:///Users/etienne/Developments/eg-media/includes/Repositories/MediaRepository.php) pour encapsuler et sécuriser les requêtes SQL `$wpdb` directes.
- Utilitaire d'accès aux requêtes HTTP [`includes/Utils/Request.php`](file:///Users/etienne/Developments/eg-media/includes/Utils/Request.php) pour typage et assainissement automatique des superglobales (`$_POST`, `$_GET`, `$_REQUEST`).
- Utilitaire de journalisation [`includes/Utils/Logger.php`](file:///Users/etienne/Developments/eg-media/includes/Utils/Logger.php) pour isoler les messages de débogage et éliminer les appels directs à `error_log()`.
- Orchestration du cycle de vie du plugin via `EG_MEDIA\Core\Plugin` avec **lazy-loading conditionnel** des services (`Admin`, `REST`, `Frontend`) réduisant l'empreinte mémoire à chaque requête.
- Modernisation du code sous **PHP 8.4** : utilisation de constantes typées, DTOs immuables et nouveaux Backed Enums (`Png_Compression`, `Viewer_Layout`).
- Refonte intégrale du bloc Visionneuse vers le store réactif **Interactivity API** (`@wordpress/interactivity`) avec directives déclaratives (`data-wp-interactive`, `data-wp-context`, `data-wp-bind`, `data-wp-on`, etc.).
- Prise en charge complète du format d'image ultra-compressé **AVIF** (`image/avif`) en plus de **WebP**, **JPEG** et **PNG**.
- Extension des sources de données pour la **Block Bindings API** (`eg-media/gallery-data`, `eg-media/album-data`, `eg-media/media-metadata`) avec support natif du Full Site Editing (FSE).
- Invalidation granulaire du cache Piwigo par album (`clear_album_cache`) et déclenchement de hooks d'action dédiés (`eg_media_piwigo_cache_cleared`).
- Élévation de l'analyse statique au niveau **PHPStan Level 8** strict (0 erreur).
- Mise en place d'une suite de tests unitaires **PHPUnit** (`tests/Unit/`) et configuration de l'environnement de test éphémère WordPress 7.1 via `.wp-env.json`.
- Automatisation de la vérification de qualité via **GitHub Actions** (`.github/workflows/qa.yml`).
- Migration complète de l'ensemble des styles CSS vers **SCSS modulaire** (`src/scss/`) avec compilation automatisée (`webpack.config.js` / `@wordpress/scripts`).
- Génération automatique des fichiers CSS minifiés et de leurs équivalents RTL (`*-rtl.css`) dans `assets/css/` :
  - `admin-dashboard.css` : Tableau de bord, statistiques et configuration.
  - `admin-album-metabox.css` : Composition et réorganisation des albums.
  - `admin-upload.css` : Sélecteur d'upload et intégration dans les modales médias Backbone.
  - `admin-media-fields.css` : Champs personnalisés des pièces jointes et badges étoiles.
  - `public-album.css` : Grille d'albums et calque modal responsive.
- Adaptation dynamique aux styles et thèmes WordPress :
  - **Back-Office (Admin)** : Utilisation des variables CSS natives du noyau WordPress (`var(--wp-admin-theme-color)`) pour une adaptation immédiate aux schémas de couleurs de profil de l'administrateur.
  - **Front-End (Shortcode Album & Bloc Visionneuse)** : Intégration transparente aux thèmes modernes (Full Site Editing / Block Themes via les presets `--wp--preset--color--*`, `--wp--preset--font-family--*`, `.wp-element-button`) avec fallbacks en cascade pour les thèmes classiques.
- Mise en place et configuration de **PHP CodeSniffer (PHPCS)** et **PHPCBF** avec les standards officiels WordPress Coding Standards (WPCS `wp-coding-standards/wpcs`), aligné sur l'écosystème DAME.
- Uniformisation de la chaîne de compilation avec les autres plugins (DAME) :
  - Compilation ultra-rapide des scripts TypeScript autonomes via `esbuild` (`build-js.js` $\rightarrow$ `assets/js/`) sans émission de métadonnées `.asset.php` superflues.
  - Compilation des feuilles de style SCSS via `sass` et `rtlcss` (`build-css.js` $\rightarrow$ `assets/css/`).
  - Restriction de `@wordpress/scripts` et Webpack exclusivement aux blocs Gutenberg (`build/blocks/`).
- Mappings PSR-4 `autoload` (`EG_MEDIA\`) et `autoload-dev` (`EG_MEDIA\Tests\`) dans `composer.json`.

### Changed
- Élimination intégrale (100%) des annotations `phpcs:ignore` et `phpcs:disable` dans l'ensemble du codebase au profit d'une architecture modulaire (Repositories, Request Helper, Logger, Late-Escaping via `wp_kses_post`).
- Conformité intégrale de l'ensemble des classes PHP aux standards de code WordPress (WPCS) et validation stricte (0 erreur PHPCS, 0 erreur PHPStan Level 8).
- Suppression intégrale de tous les styles inline, des balises `<style>` embarquées et des appels `wp_add_inline_style()` dans les classes PHP au profit de classes CSS BEM modulaires enfilées via `wp_enqueue_style()`.
- Remplacement des déclarations de polices statiques en dur (`-apple-system, ...`) par une typographie héritée du thème actif (`font-family: inherit`).
- Élévation du prérequis système minimal à **WordPress 7.1**.
- Alignement des dépendances React sur la version **18.3.1**.
- Extraction et modularisation du JavaScript inline des fichiers PHP (notamment `AlbumMetabox.php`) vers des modules TypeScript dédiés (`src/ts/`).
- Exclusion stricte des fichiers et dossiers compilés (`build/`, `assets/js/*.js`, `assets/js/*.asset.php`) du dépôt Git (`.gitignore`).

### Fixed
- Définition des constantes globales `EG_MEDIA_URL`, `EG_MEDIA_DIR` et `EG_MEDIA_FILE` pour corriger les chemins de chargement des feuilles de style (`public-album.css`, `admin-*.css`) et scripts (`public-album.js`, `admin-*.js`) publics et d'administration.
- Rétablissement du rendu en grille 2 colonnes et du fonctionnement des fenêtres modales superposées pour le shortcode `[eg_media_album]`.

## [1.1.5] - 2026-10-02

### Added
- Ajout d'un bouton **"Vider le cache Piwigo"** dans l'onglet Configuration du tableau de bord d'administration pour forcer le nettoyage immédiat du cache des albums et des images récupérés de Piwigo.

## [1.1.4] - 2026-07-03

### Added
- Ajout d'un bouton **"Sélectionner depuis Piwigo"** directement dans le bloc espace réservé (Placeholder) du bloc Image natif de Gutenberg pour une ergonomie optimale.

### Changed
- Alignement visuel du bouton **"Sélectionner depuis Piwigo"** dans l'espace réservé (Placeholder) du bloc Image en appliquant les classes de dimensions natives de WordPress (`is-next-40px-default-size` et `block-editor-media-placeholder__button`).

### Fixed
- Correction du titre générique temporaire (`téléversement...`) des images importées de Piwigo en forçant le titre de l'attachement à correspondre au nom réel de l'image de Piwigo lors de l'insertion dans la base de données.

## [1.1.3] - 2026-07-03

### Added
- Extension du bloc **Image** natif de Gutenberg (`core/image`) avec un panneau "Intégration Piwigo" dans la barre latérale pour parcourir, télécharger et insérer des images depuis Piwigo directement.
- Rangement automatique des images importées de Piwigo dans des galeries locales dédiées nommées **`Piwigo - [Nom de l'album]`** (pour le bloc Image et l'image mise en avant).
- Nouvel endpoint REST API POST `/piwigo/import-image` pour importer une image sans la lier comme image mise en avant du post.

## [1.1.2] - 2026-07-01

### Changed
- Rangement du menu **Albums** sous l'onglet principal **Médias** (au même titre que le sous-menu "Galeries") pour une interface WordPress plus épurée et cohérente.

## [1.1.1] - 2026-07-01

### Added
- Fonctionnalité d'Albums (CPT `eg_media_album`) permettant de regrouper des galeries locales ou des albums Piwigo.
- Interface d'administration (Metabox) avec choix du type de tri (alphabétique ou manuel) et réorganisation par glisser-déposer (Drag & Drop en JavaScript natif).
- Affichage du Shortcode prêt à copier directement dans la metabox de modification d'un album.
- Rendu public via le shortcode `[eg_media_album id="XX"]` sous forme de grille de cartes sur 2 colonnes (sur tablette/desktop) avec effet de survol esthétique.
- Ouverture dynamique en Justified Grid (grille justifiée) dans un calque modal (overlay) moderne lors du clic sur une carte de galerie, en réutilisant le bloc visionneuse.

### Removed
- Suppression des bibliothèques tierces factices non utilisées `fpdf` et `fpdi` du dossier `includes/lib/` et nettoyage de la configuration PHPStan associée.

## [1.1.0] - 2026-07-01

### Added
- Liaison avec Piwigo (v16.4.0) : intégration de l'URL et de la clé API Piwigo dans les réglages du tableau de bord.
- Ajout d'un endpoint REST API pour récupérer la liste des albums distants depuis Piwigo.
- Sélection de la source ("Galerie locale" ou "Album distant Piwigo") directement dans le bloc Visionneuse de Galerie.
- Affichage des images distantes de Piwigo dans le carrousel ou la grille justifiée avec gestion du cache via les Transients WordPress (durée d'une heure).

## [1.0.9] - 2026-07-01

### Changed
- Centralisation de la récupération des options d'optimisation d'image sous forme de DTO (`Image_Settings`) en PHP 8.4 pour éliminer la duplication du code de configuration dans `Processor.php` et harmoniser les valeurs par défaut globales dans `Config.php`.

### Fixed
- Restauration de l'affichage de la progression d'importation dans la médiathèque en synchronisant automatiquement le filtre de la médiathèque Backbone avec la galerie cible (existante ou nouvelle) lors du téléversement.

## [1.0.8] - 2026-06-30

### Added
- Navigation par clavier : possibilité d'utiliser les flèches de direction gauche et droite du clavier pour faire défiler les images de la visionneuse (en mode visionneuse ou en plein écran).
- Défilement à la roulette de la souris : possibilité de faire défiler horizontalement la piste des miniatures avec la roulette de la souris sans changer l'image actuellement sélectionnée.

## [1.0.7] - 2026-06-30

### Added
- Ajout d'une case à cocher pour définir une image de référence de la galerie depuis le panneau de détails du média.
- Gestion automatique de la mise à jour, de l'unicité et du nettoyage de l'image de référence (Term Meta `_eg_media_featured_image_id`) lors des changements d'association.
- Intégration d'un badge étoile sur la vignette du média de référence en mode grille et d'une icône d'étoile dorée à côté de la galerie associée en mode liste.

## [1.0.6] - 2026-06-30

### Added
- Ajout d'une mise en page "Grille justifiée" (Justified Grid) au bloc Visionneuse de Galerie. Les images conservent leur aspect ratio et sont alignées sur une hauteur fixe par ligne.
- Système de chargement progressif ("Charger plus") localisé en JavaScript à l'aide de données d'images pré-encodées sous format JSON.
- Lightbox plein écran intégrée, déclenchée lors du clic sur n'importe quelle image de la grille justifiée.

### Changed
- Désactivation du diaporama automatique lorsque la mise en page Grille justifiée est active.

## [1.0.5] - 2026-06-23

### Added
- Implémentation d'un fallback d'optimisation d'image complet et robuste en GD PHP native lorsque Imagick n'est pas activé. Le traitement inclut désormais le redressement automatique par données EXIF, le redimensionnement bilinéaire, l'accentuation de la netteté (Unsharp Mask) par matrice de convolution 3x3, l'activation du mode progressif/entrelacé, ainsi que le contrôle et la conversion fine de la compression par type de fichier (JPEG, WebP, et PNG échelonné sur 0-9).

### Changed
- Configuration par défaut du filtre de galerie sur "Sans affectation" (`orphan`) lors du chargement initial de la bibliothèque de médias (`upload.php`) sans paramètres de filtrage pour limiter l'affichage initial.
- Refonte responsive de la visionneuse de galerie (`.eg-viewer`) : suppression de la hauteur fixe de 600px au profit d'un `aspect-ratio` fluide (4/3 par défaut sur mobile, 16/9 à partir de 768px de largeur), hauteur dynamique `height: auto` et limite de hauteur `max-height: 85vh`.
- Optimisation Safari de la zone image principale (`.eg-viewer__main`) : intégration d'un positionnement absolu sur l'image (`.eg-viewer__main-image`) avec `object-fit: contain` (Safari Hack), et ajustement de la transition d'opacité à `0.15s` pour concorder avec le setTimeout de 150ms du JS.
- Amélioration du bandeau de miniatures : application d'une hauteur fluide et bornée (`flex: 0 0 clamp(60px, 12%, 80px)`), retrait du ratio d'aspect fixe des miniatures (`aspect-ratio: 3/2`) au profit des calculs dynamiques de taille injectés par JavaScript, et activation de `will-change: transform` sur la piste de défilement (`.eg-viewer__track`).

### Fixed
- Correction d'un conflit d'ombre portée sur la visionneuse : suppression des ombres portées CSS/SCSS codées en dur sur `.eg-viewer` et `.eg-viewer-placeholder` afin de laisser le contrôle complet aux réglages d'ombres standards de l'éditeur WordPress (Gutenberg).
- Sélection automatique de la galerie dans le menu déroulant de la bibliothèque de médias lors de la redirection depuis l'écran Médias/Galeries (gestion du paramètre de requête natif `eg_media_gallery`).



## [1.0.4] - 2026-06-22

### Added
- Implémentation d'une action AJAX sécurisée `eg_media_get_galleries` pour l'actualisation dynamique du sélecteur de galeries.
- Mise à jour automatique des listes déroulantes de galeries à la fin des téléversements groupés (`UploadComplete`) avec pré-sélection automatique de la galerie créée à la volée.
- Implémentation du mode plein écran sur la visionneuse (toggled au clic sur la photo principale, avec bouton de fermeture "X" dans le coin supérieur droit).
- Ajout d'un contrôle de sélection de la résolution d'image (`Taille originale`, `Grande`, `Moyenne`, `Miniature`) dans l'inspecteur Gutenberg du bloc Visionneuse.
- Intégration des supports natifs WordPress pour les espacements (marges internes/externes), les bordures (arrondi de coins) et les ombres sur le bloc Visionneuse.

### Changed
- Augmentation de la limite de mémoire PHP pour le traitement d'images à `512M` via le filtre WordPress `image_memory_limit` afin d'éviter les crashs lors d'imports groupés.
- Ajout d'un fallback d'optimisation robuste utilisant `WP_Image_Editor` natif de WordPress si l'extension `Imagick` n'est pas présente sur le serveur.
- Correction d'un bug Backbone JS (`TypeError`) lors du rafraîchissement de la bibliothèque de médias en utilisant `library.doEscapedQuery()`.
- Harmonisation visuelle de la visionneuse avec le thème (vignettes rectangulaires avec `aspect-ratio: 3/2` et `border-radius: 4px`, couleurs d'accentuation calquées sur la palette du thème).
- Correction du bug visuel de superposition/empilement d'images (notamment sous Safari/WebKit) en détruisant et recréant l'élément image du DOM à chaque changement, éliminant ainsi les caches GPU.
- Ajustement du diaporama pour désactiver la mise en pause automatique au survol de la souris lorsque la visionneuse est en plein écran.
- Amélioration de l'ergonomie d'édition dans Gutenberg : correction de la sélection du bloc et affichage de la barre d'outils flottante standard grâce à `useBlockProps`.
- Refonte visuelle de l'aperçu du bloc en mode édition : affichage d'un espace réservé (placeholder) premium en mode sombre (hauteur réelle de 600px), indiquant le nom de la galerie active et sa résolution choisie.

## [1.0.3] - 2026-06-22

### Added
- Implémentation du bloc Gutenberg dynamique "Visionneuse de Galerie" (`eg-media/viewer`) permettant d'afficher les galeries avec une disposition 90% / 10% (image principale / miniatures circulaires).
- Contrôles dans l'Inspector Gutenberg pour le tri avancé (par Nom ou Date EXIF, avec fallback sur la date de dépôt), l'ordre (ASC/DESC), et la vitesse du diaporama.
- Script front-end interactif en Vanilla JS (ES2021) gérant le calcul automatique des ratios d'aspect des miniatures, la navigation en boucle infinie (circulaire), le diaporama automatique et l'effet hover pour suspendre temporairement le défilement.
- Intégration de `@wordpress/scripts` pour la compilation et le packaging des blocs Gutenberg.

### Changed
- Mise à jour des dépendances npm pour le développement vers les dernières versions (`@wordpress/scripts` ^32.4.0, `adm-zip` ^0.5.17, `minimatch` ^10.2.5).

## [1.0.2] - 2026-06-22

### Added
- Implémentation du filtrage par galerie dans la liste de médias (avec l'option "Sans affectation" pour isoler les images orphelines) en mode liste et en mode grille (Backbone / requêtes AJAX `query-attachments`).
- Implémentation de la sélection d'une galerie par défaut ou de la création rapide d'une nouvelle galerie directement lors des téléversements groupés (Bulk) au-dessus de la zone de drag-and-drop.
- Script JavaScript en Vanilla JS pour intercepter les requêtes d'envoi et associer les fichiers importés à la galerie ciblée en surchargeant globalement le comportement de `wp.Uploader`.
- Rafraîchissement automatique de la bibliothèque de médias Backbone à la fin des téléversements pour assurer l'affichage immédiat des images importées avec le filtre de galerie actif.
- Implémentation d'une action groupée native `"Associer à une galerie"` en mode liste (avec sélection de galerie existante ou création rapide d'une nouvelle galerie depuis le formulaire global).
- Support du filtrage de galerie dans le modal "Image mise en avant" (ou autres boutons d'upload d'images) sur les écrans d'édition d'articles et pages.

### Changed
- Amélioration de l'ergonomie en déplaçant dynamiquement le sélecteur de galerie au-dessus de la zone de drag-and-drop.
- Remplacement du droit `edit_post` par `upload_files` pour permettre l'assignation de taxonomie lors de la création initiale de l'attachement via le hook `add_attachment` (même si Imagick n'est pas installé sur l'environnement de développement).
- Chargement étendu du script d'administration aux pages de création/édition d'articles (`post.php` et `post-new.php`).
- Amélioration du positionnement et de l'alignement des filtres (type, date, galerie) dans la modale de médias en utilisant CSS Grid pour afficher les labels au-dessus des sélecteurs de manière harmonieuse sur une seule ligne.


## [1.0.1] - 2026-06-21

### Added
- Ajout de la taxonomie personnalisée `eg_media_gallery` ("Galeries") pour regrouper les images.
- Ajout d'une interface de sélection et de création de galerie rapide directement dans le volet d'édition des pièces jointes (médias).
- Gestion de la sauvegarde automatique des relations de taxonomie lors de l'enregistrement des détails d'un média.

### Fixed
- Correction d'un conflit avec l'interface de taxonomie par défaut de WordPress qui remplaçait le sélecteur HTML personnalisé par un champ texte contenant l'identifiant (ID) numérique de la galerie. Renommage de la clé de formulaire en `eg_media_gallery_select`.
- Résolution du problème d'affichage du compteur de médias (qui restait bloqué à 0 dans l'administration des Galeries) en utilisant le callback de mise à jour du compteur de taxonomie générique (`_update_generic_term_count`), adapté aux pièces jointes (statut `inherit`).

## [1.0.0] - 2026-06-21

### Added
- Initialisation de la structure du plugin `eg-media` conforme aux directives PHP 8.4.
- Implémentation de l'optimisation des images JPEG lors de l'envoi via `Imagick`.
- Intégration d'un tableau de bord d'administration avec statistiques et statut du serveur.
- Support de l'optimisation en masse (Bulk Optimization) pour les médias existants via AJAX en arrière-plan.
