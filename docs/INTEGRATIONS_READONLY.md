# Ponts en lecture seule & Filtres WordPress (`cgt-wp-mail`)

`cgt-wp-mail` respecte strictement une règle d'isolation : **aucune écriture** dans les tables ou métadonnées des autres extensions WordPress, et **détection défensive** systématique (aucune erreur PHP si une extension sœur est désactivée).

---

## 1. Pont Calendrier (`includes/bridges/class-cgt-mail-bridge-calendar.php`)

- **Extension cible :** `cgt-wp-calendar` (v1.0.2+)
- **Détection défensive :** `class_exists( 'CGT_Cal_Event_Service' )`
- **API PHP consommée en lecture seule :**
  - `CGT_Cal_Event_Service::query_events( array $args )` (`search`, `type`, `from`, `to`, `include_past`, `per_page`, `order`)
  - `CGT_Cal_Event_Service::get_event_dto( int $post_id )`
  - `CGT_Cal_Event_Service::get_event_types_with_counts()`
  - Enrichissement croisé optionnel : `cgt_sondages_get_event_registration( int $event_id )` si `cgt-wp-sondages` est actif.
- **Endpoints REST internes :**
  - `GET /wp-json/cgt-mail/v1/bridges/calendar/events`
  - `POST /wp-json/cgt-mail/v1/bridges/calendar/render` (`event_ids[]`, `style`, `icon_url`, `border_color`)
- **3 styles de blocs déverrouillés produits :**
  1. `agenda_card` → `media_card` (bordure `#ff66c4` ou personnalisée, icône `45px` auto-mappée selon le slug `cgt_event_type` ou choisie dans le sélecteur).
  2. `callout_rdv` → `callout_box` (« 📍 RENDEZ-VOUS » + Date, Horaire, Lieu/carte, extrait, lien `.ics`) + `button_group` si inscription ou tract PDF présent.
  3. `pill_date_ce` → `pill_badge` gris `#e6e6e6` + horaire + lieu centré.

---

## 2. Pont Actualités & Tracts (`includes/bridges/class-cgt-mail-bridge-posts.php`)

- **Source cible :** Articles WordPress natifs (`post_type = 'post'`, `post_status = 'publish'`) & conventions `cgt-wp-theme`.
- **Détection des tracts PDF en lecture seule :**
  1. Post meta filtrables via `cgt_mail_post_pdf_meta_keys` (`_cgt_tract_pdf`, `_cgt_pdf_id`, `_cgt_pdf_url`, `tract_pdf`, `pdf_url`).
  2. Pièces jointes enfants `application/pdf` (`get_attached_media`).
  3. Liens `.pdf` présents dans `post_content` (ex. blocs `core/file` ou `.cgt-pdf-card`).
- **Conversion d'images :** la vignette à la une et les images `core/image` passent par `CGT_Mail_Media_Manager::import_from_wp_attachment()` afin d'être stockées en version PNG/JPG Retina email-safe dans `/wp-content/uploads/cgt-mail/`.
- **Endpoints REST internes :**
  - `GET /wp-json/cgt-mail/v1/bridges/posts`
  - `POST /wp-json/cgt-mail/v1/bridges/posts/render` (`post_id`, `mode`: `'summary_card'` | `'full_import'`)
- **2 modes de blocs déverrouillés :**
  1. `summary_card` → `media_card` (ou `callout_box` sans vignette) + `button_group` (*Lire l'article sur cgt-fha.fr* + *Télécharger le tract (PDF)*).
  2. `full_import` → `parse_blocks()` + fallback HTML converti en `red_banner`, `image`, `text`, `callout_box`, `divider`, `button_group`, avec remplissage automatique du pense-bête pièces jointes si un PDF est détecté.

---

## 3. Pont Sondages & Inscriptions (`includes/bridges/class-cgt-mail-bridge-sondages.php`)

- **Extension cible :** `cgt-wp-sondages` (v1.0.1+)
- **Détection défensive :** `SHOW TABLES LIKE '{$wpdb->prefix}cgt_sondages_campaigns'`
- **Lecture SQL préparée :** lit les campagnes `status = 'ouvert'` **incluant à la fois `visibility = 'public'` ET `visibility = 'lien_prive'`** (indispensable pour diffuser des liens privés aux syndicats/CE par mail), avec agrégation batch des participants confirmés sur `{$wpdb->prefix}cgt_sondages_submissions` (zéro N+1).
- **URLs générées :**
  - Page de réponse : `CGT_Sondages_Router::get_campaign_url( $slug )` (repli `home_url( '/repondre/{slug}/' )`).
  - Sondage 1-clic : `add_query_arg( 'preselect', $index, $campaign_url )` lorsque `mode === 'sondage'` et que la 1re question de `config_json['questions'][0]` est fermée (2 à 6 options).
- **Endpoints REST internes :**
  - `GET /wp-json/cgt-mail/v1/bridges/sondages`
  - `POST /wp-json/cgt-mail/v1/bridges/sondages/render` (`campaign_id`, `mode`: `'cta_card'` | `'oneclick_poll'`, `show_remaining_seats`)

---

## 4. Filtres WordPress exposés (`cgt_mail_*`)

| Filtre | Signature | Usage |
| :--- | :--- | :--- |
| `cgt_mail_allowed_capabilities` | `( string $capability ): string` | Ajuster la capacité WordPress requise pour accéder au Studio et aux routes REST privées. |
| `cgt_mail_starter_templates` | `( array $templates ): array` | Ajouter ou modifier des starter templates système avant seed. |
| `cgt_mail_compiled_html` | `( string $html, array $blocks, array $canvas ): string` | Post-traiter le fragment HTML compilé pour Roundcube. |
| `cgt_mail_calendar_blocks` | `( array $blocks, array $events, string $style ): array` | Personnaliser les blocs générés depuis `cgt-wp-calendar`. |
| `cgt_mail_post_pdf_meta_keys` | `( array $meta_keys ): array` | Ajouter une clé `post_meta` personnalisée pour la détection des tracts PDF. |
| `cgt_mail_post_blocks` | `( array $blocks, WP_Post $post, string $mode ): array` | Personnaliser les blocs générés depuis un article WordPress. |
| `cgt_mail_sondage_blocks` | `( array $blocks, array $campaign, string $mode ): array` | Personnaliser les blocs générés depuis `cgt-wp-sondages`. |
