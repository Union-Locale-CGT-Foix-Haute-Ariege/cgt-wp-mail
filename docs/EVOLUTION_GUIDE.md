# Guide d'évolution sans régression — `cgt-wp-mail`

Ce guide indique pas à pas comment étendre `cgt-wp-mail` proprement sans jamais compromettre la compatibilité Roundcube ni perdre de données existantes.

---

## 1. Ajouter un 13e type de bloc déverrouillé

1. **Défaut JS (`assets/js/studio-app.js`) :**
   Ajouter un `case 'mon_bloc':` dans `S.createDefaultBlock(type)` retournant `{ id, type, data, style }`.
2. **Rendu WYSIWYG (`assets/js/studio-canvas.js`) :**
   - Ajouter le `case 'mon_bloc':` dans `renderBlockContent(block)`.
   - Ajouter son entrée dans `SLASH_ACTIONS` pour qu'il apparaisse dans le menu rapide `/` et le bouton `+`.
3. **Barre contextuelle (`assets/js/studio-toolbar.js`) :**
   Brancher les contrôles spécifiques du bloc dans `renderToolbar()` (ou réutiliser `buildContainerToolbar`).
4. **Catalogue tiroir (`assets/js/studio-drawers.js`) :**
   Ajouter la brique dans `catalog` de `renderElementsTab()`.
5. **Compilateur HTML & Texte brut (`includes/class-cgt-mail-compiler.php`) :**
   - Ajouter le `case 'mon_bloc':` dans `compile_block_row()` en utilisant exclusivement `<table role="presentation">` et CSS 100 % inline (zéro `flex`/`grid`/`<style>`).
   - Ajouter son rendu texte dans `compile_plain_text()`.
6. **Documentation :** mettre à jour `docs/BLOCK_SCHEMA_AND_COMPILER.md`.

---

## 2. Ajouter un nouveau Starter Template

- **Sans modifier le cœur :** utiliser le filtre `cgt_mail_starter_templates`.
- **Dans le noyau (`includes/class-cgt-mail-templates.php`) :**
  1. Ajouter une entrée dans `CGT_Mail_Templates::get_starter_templates_definitions()` avec un `template_slug` unique et des blocs standards (`self::make_block(...)`).
  2. Si des images récurrentes sont nécessaires, les placer optimisées dans `assets/seed-media/` et les référencer dans `CGT_Mail_Media_Manager::seed_default_media()`.
  3. L'utilisateur peut ensuite cliquer sur *Réglages > Réinitialiser les modèles système* (ou réactiver le plugin) pour l'importer sans toucher à ses mails de travail.

---

## 3. Brancher une nouvelle source WordPress en lecture seule (ex. `cgt-wp-outils`)

1. Créer `includes/bridges/class-cgt-mail-bridge-<source>.php` avec :
   - `is_available(): bool` (détection défensive `class_exists` / `post_type_exists` / `SHOW TABLES LIKE`),
   - `query_items( array $params ): array` (lecture seule stricte),
   - `build_blocks( ... ): array` retournant uniquement des blocs standards déverrouillés (`CGT_Mail_Templates::make_block(...)`).
2. Charger la classe via `require_once` dans `cgt-wp-mail.php`.
3. Exposer 2 routes privées dans `includes/class-cgt-mail-rest-api.php` (`/bridges/<source>` et `/bridges/<source>/render`) protégées par `check_permission`.
4. Ajouter l'onglet ou la sous-section dans `templates/admin-studio.php` et `assets/js/studio-drawers.js`.

---

## 4. Écrire une migration SQL versionnée sans perte de données

`CGT_Mail_Plugin::init()` appelle `CGT_Mail_DB::maybe_upgrade()` à chaque chargement.

1. Incrémenter `CGT_MAIL_DB_VERSION` dans `cgt-wp-mail.php` (ex. `'1.1.0'`).
2. Mettre à jour les schémas `CREATE TABLE` dans `CGT_Mail_DB::install_or_upgrade()` (respecter **2 espaces** après `PRIMARY KEY` pour `dbDelta()`).
3. Pour une migration de données, tester l'ancienne version (`get_option( CGT_Mail_DB::OPTION_DB_VERSION )`) avant `update_option(...)`.
4. **Strictement interdit :** ne jamais exécuter `DROP TABLE`, `TRUNCATE`, ni supprimer de fichiers dans `/wp-content/uploads/cgt-mail/` lors d'une mise à jour.

---

## 5. Checklist pré-release GitHub (`main`)

- [ ] Incrémenter la même version dans `* Version:` et `define( 'CGT_MAIL_VERSION', '...' )` de `cgt-wp-mail.php`.
- [ ] Vérifier `php -l` sur **tous** les fichiers `.php` du dépôt (0 erreur).
- [ ] Vérifier qu'aucun appel CDN externe n'existe dans `includes/`, `templates/`, `assets/`.
- [ ] Vérifier qu'un export Roundcube (`compile_fragment`) ne contient aucun `<style>`, `<script>`, `display:flex`, `display:grid`, `position:absolute`, `float:`.
- [ ] Mettre à jour `README.md` et `docs/` puis pousser sur `main`.
