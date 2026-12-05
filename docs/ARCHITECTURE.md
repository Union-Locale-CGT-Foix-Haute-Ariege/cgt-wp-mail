# Architecture technique — `cgt-wp-mail`

> **Version documentée :** `1.0.0` (`CGT_MAIL_VERSION`) • **Schéma SQL :** `1.0.0` (`CGT_MAIL_DB_VERSION`)  
> **Dépôt GitHub :** `https://github.com/Union-Locale-CGT-Foix-Haute-Ariege/cgt-wp-mail`  
> **Périmètre :** 100 % Back-Office WordPress, zéro front-office, zéro CDN au runtime, zéro build step.

---

## 1. Carte des classes PHP et modules JavaScript

### A. Fichiers & classes PHP

| Fichier | Classe | Responsabilité |
| :--- | :--- | :--- |
| `cgt-wp-mail.php` | *(Bootstrap)* | En-tête plugin, constantes `CGT_MAIL_*`, chargement des classes, hooks `activate`/`deactivate`/`plugins_loaded`. |
| `uninstall.php` | *(Désinstallation)* | Purge transients GitHub ; supprime tables SQL/options uniquement si `delete_data_on_uninstall === 1`. **Ne touche jamais `/wp-content/uploads/cgt-mail/`.** |
| `includes/class-cgt-mail-plugin.php` | `CGT_Mail_Plugin` | Singleton orchestrateur, réglages `cgt_mail_settings` (`wp_parse_args`), palette officielle UL CGT, capacité requise (`edit_posts` / `manage_options`). |
| `includes/class-cgt-mail-db.php` | `CGT_Mail_DB` | Création/migration `dbDelta()` des 4 tables SQL, CRUD 100 % préparé (`$wpdb->prepare`) pour documents, favoris, dossiers et médias. |
| `includes/class-cgt-mail-media-manager.php` | `CGT_Mail_Media_Manager` | Stockage isolé `/wp-content/uploads/cgt-mail/`, validation MIME stricte, conversion auto PNG/JPG Retina (`<= 1104px`), import depuis Médiathèque WP, seed initial. |
| `includes/class-cgt-mail-templates.php` | `CGT_Mail_Templates` | Définition des 10 Starter Templates déverrouillés (issus des 9 exemples réels UL + 1 vierge UL) et des 5 blocs favoris par défaut. |
| `includes/class-cgt-mail-compiler.php` | `CGT_Mail_Compiler` | Compilateur JSON → HTML `<table role="presentation">` 100 % inline CSS (Roundcube `<>`), document complet `<!DOCTYPE html>` et texte brut. |
| `includes/class-cgt-mail-rest-api.php` | `CGT_Mail_REST_API` | Routes REST privées `/wp-json/cgt-mail/v1/*` (authentifiées + `X-WP-Nonce`). |
| `includes/class-cgt-mail-admin.php` | `CGT_Mail_Admin` | Menu WordPress *Mails UL CGT*, chargement isolé des CSS/JS Studio, handlers `admin_post_*`, injection `window.cgtMailStudioConfig`. |
| `includes/class-cgt-mail-github-updater.php` | `CGT_Mail_GitHub_Updater` | Vérification version `main/cgt-wp-mail.php` (transient 6 h), téléchargement ZIP `main.zip`, renommage `upgrader_source_selection`, contrôle manuel. |
| `includes/bridges/class-cgt-mail-bridge-calendar.php` | `CGT_Mail_Bridge_Calendar` | Pont lecture seule vers `cgt-wp-calendar` (`CGT_Cal_Event_Service`). |
| `includes/bridges/class-cgt-mail-bridge-posts.php` | `CGT_Mail_Bridge_Posts` | Pont lecture seule vers Articles WP natifs & détection des tracts PDF. |
| `includes/bridges/class-cgt-mail-bridge-sondages.php` | `CGT_Mail_Bridge_Sondages` | Pont lecture seule vers `cgt-wp-sondages` (campagnes ouvertes publiques & lien privé + Sondage 1-clic). |

### B. Modules JavaScript ES6 & Dépendance locale (`assets/`)

| Fichier | Rôle |
| :--- | :--- |
| `assets/vendor/sortable.min.js` | **SortableJS v1.15.6** (MIT, embarqué localement, zéro CDN) pour le glisser-déposer via `⋮⋮`. |
| `assets/js/studio-app.js` | État global `window.CgtMailStudio`, Undo/Redo (60 états), autosave débouncé (1,8 s), raccourcis clavier, client REST `X-WP-Nonce`. |
| `assets/js/studio-canvas.js` | Rendu WYSIWYG des 12 blocs, édition inline `contenteditable`, nettoyage collage intelligent, pilule `⋮⋮ +`, menu rapide `/`. |
| `assets/js/studio-toolbar.js` | Barre flottante contextuelle (*Texte*, *Image*, *Conteneur*, *Tableau*, *Bouton*), palette UL CGT, modale Lien (`Ctrl+K`), menu clic droit complet. |
| `assets/js/studio-drawers.js` | Tiroir gauche 8 onglets (*Modèles*, *Éléments*, *Texte*, *Images & Dossiers*, *Calendrier*, *Actualités*, *Sondages*, *Favoris & PJ*). |
| `assets/js/studio-export.js` | Modale Export Roundcube (`<>`), copie visuelle `ClipboardItem` (Thunderbird/Outlook), téléchargement `.html`, aperçu iframe, texte brut. |

---

## 2. Schéma SQL complet des 4 tables (`dbDelta()`)

Version enregistrée dans l'option `cgt_mail_db_version` (`'1.0.0'`).

### 1. `{$wpdb->prefix}cgt_mail_documents`
Stocke les mails de travail (`doc_type = 'mail'`) et les modèles réutilisables (`doc_type = 'template'`).
- `id` (`bigint unsigned PK AI`)
- `doc_type` (`enum('mail','template')`, défaut `'mail'`)
- `template_slug` (`varchar(120) NULL UNIQUE`) — renseigné pour les 10 starter templates système
- `title`, `subject`, `preheader` (`varchar(255)`)
- `canvas_settings_json` (`longtext`) — `{ outerBg, sheetBg, width, contentPadding, fontFamily }`
- `blocks_json` (`longtext`) — arbre JSON ordonné des blocs déverrouillés
- `compiled_html` (`longtext`) — cache du dernier fragment HTML inline compilé
- `attachments_memo_json` (`text NULL`) — liste `[{ title, url }]` des PDF pense-bête
- `is_system_template` (`tinyint(1) DEFAULT 0`), `updated_by` (`bigint unsigned`), `created_at`, `updated_at` (`datetime`)

### 2. `{$wpdb->prefix}cgt_mail_saved_blocks`
Bibliothèque *Mes Blocs Favoris*.
- `id` (`bigint unsigned PK AI`), `title` (`varchar(180)`), `category` (`varchar(80)`), `block_json` (`longtext`), `created_at`, `updated_at`

### 3. `{$wpdb->prefix}cgt_mail_media_folders`
Dossiers virtuels de la médiathèque mail.
- `id` (`bigint unsigned PK AI`), `name` (`varchar(120)`), `slug` (`varchar(120) UNIQUE`), `sort_order` (`int`), `created_at`

### 4. `{$wpdb->prefix}cgt_mail_media_items`
Images optimisées pour les clients mail.
- `id` (`bigint unsigned PK AI`), `folder_id` (`bigint unsigned INDEX`, `0` = racine), `title`, `alt_text`, `file_path`, `file_url`, `mime_type`, `width`, `height`, `file_size`, `tags`, `created_at`

---

## 3. Organisation de `/wp-content/uploads/cgt-mail/` & Pipeline d'images

```text
/wp-content/uploads/cgt-mail/
├── index.php                     # Protection silencieuse
├── library/                      # Médias seed copiés depuis assets/seed-media/ à l'activation
│   ├── banner-ul-cgt.png
│   ├── logo-ul-cgt-footer.png
│   ├── icon-manif.png ...
│   └── visuel-*.jpg
└── {YYYY}/{MM}/                  # Images importées par l'utilisateur ou converties depuis WP
```

**Pipeline `CGT_Mail_Media_Manager::process_image_to_email_safe()` :**
1. Validation stricte : taille ≤ 10 Mo, `wp_check_filetype_and_ext()`, vérification MIME réelle via `getimagesize()` (SVG et scripts rejetés).
2. Redimensionnement automatique via `wp_get_image_editor()` si largeur > `1104px` (Retina 2x pour conteneur utile `552px`).
3. Conversion vers format email-safe universel : PNG conservé (transparence préservée pour logos/icônes), JPEG qualité 85 pour photos/affiches, WebP/AVIF convertis automatiquement en JPEG (ou PNG si `<= 600px`), GIF animé `<= 1104px` préservé.
4. Toutes les URLs retournées sont forcées en URLs absolues `https://` (`force_absolute_https()`).
