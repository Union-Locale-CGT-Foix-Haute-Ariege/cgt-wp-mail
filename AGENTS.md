# AGENTS.md — CAHIER DES CHARGES COMPLET : EXTENSION WORDPRESS `cgt-wp-mail`

**Projet :** Studio visuel de création d'e-mails HTML (« Canva-like » déverrouillé) et médiathèque mail dédiée pour l'Union Locale CGT Foix Haute-Ariège (`https://cgt-fha.fr/`)
**Dépôt GitHub officiel :** `https://github.com/Union-Locale-CGT-Foix-Haute-Ariege/cgt-wp-mail.git`
**Page GitHub :** `https://github.com/Union-Locale-CGT-Foix-Haute-Ariege/cgt-wp-mail`
**Chemin de déploiement VPS :** `/var/www/fastuser/data/www/cgt-fha.fr/wp-content/plugins/cgt-wp-mail/`
**Périmètre :** Outil **100 % Back-Office** réservé à l'Union Locale CGT Foix Haute-Ariège. Génère un code HTML `<table>` 100 % inline CSS prêt à être collé dans le webmail **Roundcube** (`panel.cgt-fha.fr/webmail`) ou un client mail lourd (Thunderbird, Outlook).
**Règle d'or architecturale :**
- `cgt-wp-mail` **n'envoie aucun e-mail**, **aucune notification Push**, et **n'expose aucune page publique** sur le front-office du site.
- Il agit **strictement en lecture seule** vis-à-vis des autres briques WordPress (`cgt-wp-calendar`, Articles natifs / `cgt-wp-theme`, `cgt-wp-sondages`, `cgt-wp-outils`).

---

## 0. ÉTAPE PRÉALABLE OBLIGATOIRE AVANT TOUT CODAGE (AUDIT DES RESSOURCES LOCALES)

**Note importante sur les Skills :** Les skills WordPress sont directement intégrés dans Google Antigravity — ne cherche **pas** de dossier `skills/` ou `.agents/skills/` dans l'espace de travail.

Avant d'écrire la moindre ligne de code, tu **DOIS** inspecter intégralement les deux répertoires situés dans le dossier parent du dépôt (`../ressources/` — soit `C:\Users\Darkhaudel\Documents\Mail Wordpress CGT FHA\ressources\`) :

1. **`../ressources/exemple mail/` :**
   - Lis tous les fichiers HTML, captures et ressources d'exemples présents dans ce dossier.
   - Relève avec exactitude la charte graphique mail de l'UL CGT Foix Haute-Ariège : dimensions (`600px` externe, `552px` utile), couleurs exactes (`#d20012` rouge CGT, `#f0f1f5` fond gris externe, `#e6e6e6` pastilles date, `#ff66c4` ou rouge bordures cartes agenda, `#1a62ff` liens, etc.), typographies, marges, bannière d'en-tête UL, signature et pied de page (*Espace Sabart, 10 Av. de l'Ayroule, 09400 Tarascon-sur-Ariège*).
   - Convertis **chaque exemple trouvé** dans ce dossier en un **Modèle de base (Starter Template)** fidèle mais **100 % composé de blocs standards déverrouillés** dans `includes/class-cgt-mail-templates.php`.
   - Si des images récurrentes (logo bannière UL, logo pied de page, petites icônes agenda 45x45px, etc.) sont présentes localement ou référencées dans ces exemples, embarque-les dans `assets/seed-media/` pour les importer automatiquement dans la médiathèque mail lors de l'activation.

2. **`../ressources/docs/` :**
   - Lis toutes les documentations techniques présentes dans ce dossier (notamment `cgt-wp-calendar`, `cgt-wp-sondages`, `cgt-wp-theme`, et toute autre extension documentée).
   - Appuie tes classes ponts (`includes/bridges/`) sur les **vrais noms exacts** des tables SQL, Custom Post Types, métadonnées (`post_meta`), fonctions publiques PHP (`cgt_sondages_*`, etc.) et structures de données documentés dans `../ressources/docs/` — sans jamais rien deviner ni coder en dur des suppositions fragiles.

---

## 1. PHILOSOPHIE TECHNIQUE, DÉPENDANCES PRAGMATIQUES & SÉCURITÉ

### A. Stack technique & Dépendances embarquées
- **PHP :** 8.3+ (`declare(strict_types=1);`), POO modulaire et typée, préfixe strict `CGT_Mail_` / `cgt_mail_`.
- **JavaScript & CSS (Admin Studio) :** JavaScript ES6 modulaire propre et CSS moderne scopé au Studio (`cgt-mail-studio-*`) afin de ne jamais entrer en conflit avec les styles de l'admin WordPress ni de charger quoi que ce soit sur le reste du site.
- **Politique pragmatique des dépendances (Efficacité & Zéro blocage) :**
  - **Autorisé et encouragé :** Bibliothèques open-source légères, éprouvées et **embarquées localement dans `assets/vendor/`** :
    - **SortableJS** (`assets/vendor/sortable.min.js`) pour un glisser-déposer irréprochable des blocs sur le canevas via la poignée `⋮⋮` et le classement des images dans les dossiers.
    - APIs natives WordPress côté admin si utile, plus un gestionnaire de médiathèque mail sur mesure ultra-rapide intégré au tiroir gauche.
  - **Strictement interdit :**
    - Aucun appel CDN externe au runtime (pas de jsDelivr, unpkg, Cloudflare, Google Fonts distantes).
    - Aucune étape de build Node.js/Webpack/React requise sur le VPS : le code poussé sur GitHub doit être immédiatement fonctionnel après téléchargement ZIP par WordPress.
    - Aucune exposition front-office publique (hormis les fichiers images statiques stockés dans `/wp-content/uploads/cgt-mail/`).

### B. Sécurité WordPress & Intégrité des données
- Accès restreint aux utilisateurs connectés disposant de la capacité `edit_posts` (éditeurs/administrateurs de l'UL), configurable vers `manage_options` dans les réglages.
- Protection CSRF systématique par `X-WP-Nonce` (`wp_create_nonce('wp_rest')`) sur toutes les routes REST internes `/wp-json/cgt-mail/v1/*` (routes strictement privées — jamais accessibles aux visiteurs anonymes).
- Requêtes SQL 100 % préparées (`$wpdb->prepare()`), validation stricte des uploads d'images (`wp_check_filetype_and_ext`, vérification MIME réelle), assainissement rigoureux du HTML riche pour empêcher toute injection XSS tout en préservant les styles inline d'e-mail.
- **Préservation absolue des données lors des mises à jour :** Aucune désactivation ni mise à jour GitHub n'écrase les mails de travail, modèles personnalisés, favoris, réglages (`wp_parse_args()`) ou images stockées dans `/wp-content/uploads/cgt-mail/`. Migrations SQL gérées proprement via `cgt_mail_db_version` et `dbDelta()`.

---

## 2. ARCHITECTURE BASE DE DONNÉES & STOCKAGE MÉDIA DÉDIÉ

### A. 4 Tables SQL dédiées (`dbDelta()`)

1. **`{$wpdb->prefix}cgt_mail_documents`** *(Mails de travail ET Modèles)*
   - `id` (BIGINT UNSIGNED AUTO_INCREMENT PK)
   - `doc_type` (ENUM `'mail'`, `'template'` — `'mail'` = document de travail réutilisable ou ponctuel ; `'template'` = modèle réutilisable)
   - `template_slug` (VARCHAR(120) NULL UNIQUE — renseigné pour les starter templates système afin de permettre leur réinitialisation éventuelle sans doublon)
   - `title` (VARCHAR(255) — nom interne dans le Studio, ex. *« Décision CE »*, *« Agenda Mensuel »*)
   - `subject` (VARCHAR(255) DEFAULT `''` — objet du mail prêt à copier pour Roundcube)
   - `preheader` (VARCHAR(255) DEFAULT `''` — texte d'aperçu discret en boîte de réception, optionnel)
   - `canvas_settings_json` (LONGTEXT — JSON des réglages globaux du mail : couleur de fond externe `#f0f1f5`, couleur feuille `#ffffff`, largeur `600`, marge interne `24`, police par défaut `Arial, Helvetica, sans-serif`)
   - `blocks_json` (LONGTEXT — arbre JSON ordonné et déverrouillé de tous les blocs du mail)
   - `compiled_html` (LONGTEXT — cache du dernier HTML `<table>` inline compilé)
   - `attachments_memo_json` (TEXT NULL — pense-bête optionnel des pièces jointes PDF à glisser dans Roundcube, avec liens directs de téléchargement)
   - `is_system_template` (TINYINT(1) DEFAULT 0)
   - `updated_by` (BIGINT UNSIGNED)
   - `created_at` / `updated_at` (DATETIME)

2. **`{$wpdb->prefix}cgt_mail_saved_blocks`** *(Bibliothèque « Mes Blocs Favoris »)*
   - `id` (BIGINT UNSIGNED AUTO_INCREMENT PK)
   - `title` (VARCHAR(180) — ex. *« Signature Secrétaire Général »*, *« Pied de page Espace Sabart »*, *« Encart Permanences »*)
   - `category` (VARCHAR(80) DEFAULT `'general'`)
   - `block_json` (LONGTEXT — définition JSON d'un bloc ou groupe de blocs réutilisable en 1 clic)
   - `created_at` / `updated_at` (DATETIME)

3. **`{$wpdb->prefix}cgt_mail_media_folders`** *(Dossiers virtuels de la Médiathèque Mail)*
   - `id` (BIGINT UNSIGNED AUTO_INCREMENT PK)
   - `name` (VARCHAR(120) — ex. *« Logos & En-têtes UL »*, *« Icônes Agenda »*, *« Visuels CGT & Luttes »*, *« Affiches »*)
   - `slug` (VARCHAR(120) UNIQUE)
   - `sort_order` (INT DEFAULT 0)
   - `created_at` (DATETIME)

4. **`{$wpdb->prefix}cgt_mail_media_items`** *(Éléments visuels dédiés aux mails)*
   - `id` (BIGINT UNSIGNED AUTO_INCREMENT PK)
   - `folder_id` (BIGINT UNSIGNED DEFAULT 0 INDEX — `0` = Non classé / Racine)
   - `title` (VARCHAR(255))
   - `alt_text` (VARCHAR(255) DEFAULT `''`)
   - `file_path` (VARCHAR(500) — chemin relatif dans `/wp-content/uploads/cgt-mail/...`)
   - `file_url` (VARCHAR(500) — URL publique absolue `https://...` compatible clients mail)
   - `mime_type` (VARCHAR(80) — `image/png`, `image/jpeg`, `image/gif`)
   - `width` (INT UNSIGNED)
   - `height` (INT UNSIGNED)
   - `file_size` (INT UNSIGNED)
   - `tags` (VARCHAR(255) DEFAULT `''` — mots-clés pour la barre de recherche instantanée)
   - `created_at` (DATETIME)

### B. Gestionnaire d'images « Spécial Clients Mail » (`CGT_Mail_Media_Manager`)
- **Stockage isolé et pérenne :** Tous les visuels importés dans `cgt-wp-mail` sont stockés dans `/wp-content/uploads/cgt-mail/{YYYY}/{MM}/` (ou `/wp-content/uploads/cgt-mail/library/` pour les logos/icônes de base). Supprimer un brouillon de mail ou faire le ménage dans les articles WordPress **ne casse jamais les images des mails déjà envoyés**.
- **Conversion et redimensionnement email-safe automatiques :**
  - Les clients mail (Outlook Desktop, Roundcube, certains webmails) gèrent mal ou bloquent le `.webp`, le `.avif` et le `.svg`, et Outlook ignore `max-width: 100%` en CSS si une image fait `3500px` de large sans attribut HTML `width`.
  - À l'import (ou lorsqu'on pioche une image dans la Médiathèque WordPress globale pour l'insérer dans un mail), le plugin génère automatiquement via `wp_get_image_editor()` (GD/Imagick) une version **JPEG ou PNG optimisée** (max `1104px` de large pour un affichage Retina 2x net dans un conteneur `552px`, avec transparence préservée en PNG pour les logos et icônes).
  - Toutes les URLs générées dans le HTML du mail sont forcées en **URLs absolues `https://`**.

---

## 3. ERGONOMIE DU « STUDIO MAIL » PLEIN ÉCRAN (INSPIRATION CANVA LOGIQUE & DÉVERROUILLÉE)

Le menu WordPress **« Mails UL CGT »** (`dashicons-email-alt2`) ouvre d'abord un **Tableau de bord clair et léger** listant :
1. **Mes Mails de travail** (cartes ou liste rapide permettant de garder quelques mails récurrents type *Décision CE*, *Convocation CE*, *Agenda*, les rouvrir pour changer quelques lignes comme dans Canva, copier directement leur HTML, les dupliquer ou les supprimer).
2. **Modèles de départ** (les starter templates extraits de `../ressources/exemple mail/` + les modèles enregistrés par l'utilisateur).

Dès qu'on ouvre ou crée un mail, l'interface bascule dans le **Studio Mail Plein Écran** organisé en **4 zones fluides** :

### Zone 1 — Barre supérieure fixe (Topbar Studio)
- **Gauche :** Bouton `← Retour`, `↶ Annuler` (`Ctrl+Z`), `↷ Rétablir` (`Ctrl+Y` / `Ctrl+Shift+Z` — pile d'historique d'au moins 50 états), indicateur de sauvegarde auto + `Ctrl+S`.
- **Centre :** Nom interne du document (éditable au clic, ex. *« Décision CE »*) + **Champ « Objet du mail »** directement accessible avec bouton `📋 Copier l'objet`.
- **Droite :** Bascule d'aperçu `🖥️ Bureau (600px)` / `📱 Mobile (360px)`, bouton secondaire `Enregistrer comme modèle`, et bouton principal rouge CGT **`</> Code HTML (Roundcube)`**.

### Zone 2 — Barre d'outils contextuelle flottante (au-dessus de la feuille `600px`)
Exactement comme dans Canva, cette barre horizontale épurée affiche uniquement les contrôles pertinents selon l'élément sélectionné :
- **Sélection Texte / Bandeau / Cellule de tableau :**
  - Niveau typographique (`Titre H1`, `Titre H2`, `Titre H3`, `Corps`), Police *email-safe* (`Arial`, `Verdana`, `Tahoma`, `Trebuchet MS`, `Georgia`), Taille (`[ - ] 14 [ + ]` px).
  - Couleur du texte (`A`) et Couleur de surlignage avec **palette officielle UL CGT pré-enregistrée** (`#d20012` Rouge CGT, `#9e000d` Rouge sombre, `#1c1e21` Noir doux, `#000000` Noir, `#555555` Gris texte, `#ffffff` Blanc, `#e6e6e6` Gris pastille, `#fff5f5` Fond rosé clair, `#ff66c4` Bordure agenda, `#1a62ff` Bleu lien) + sélecteur couleur libre (`<input type="color">` / code hex).
  - Styles : **Gras (`B`)**, *Italique (`I`)*, <u>Souligné (`U`)</u>, <s>Barré (`S`)</s>, Alignement (`Gauche`, `Centré`, `Droite`, `Justifié`), Liste à puces (`•`), Liste numérotée (`1.`), Interligne (`1.2` à `2.0`), Retrait (`+` / `-`), Lien URL (`Ctrl+K`), et Gomme (`Effacer le formatage`).
- **Sélection Image / Logo / Affiche :**
  - Bouton **`Remplacer`**, Pré-réglages rapides de largeur (`Pleine largeur 552px`, `Moyenne 360px`, `Petite 180px`, `Icône 48px`) + curseur/saisie exacte en `px` (qui mettra à jour le vrai attribut HTML `width="..."`), Alignement (`Gauche`, `Centré`, `Droite`), Bordure (couleur + épaisseur), Coins arrondis (`0px` à `24px`), Lien cliquable (`Ctrl+K`), Texte alternatif (`alt`).
- **Sélection Conteneur / Encart / Carte / Tableau :**
  - Couleur de fond du bloc, Bordure complète ou bordure latérale gauche épaisse (couleur + épaisseur), Arrondi des angles, Marge interne (`padding` compact / normal / aéré), Espacement bas (`margin-bottom`).
  - Si bloc **Tableau** : `+ Ligne dessous`, `- Supprimer ligne`, `+ Colonne droite`, `- Supprimer colonne`, bascule `En-tête coloré`, couleur des bordures de grille, largeur des colonnes.
  - Si bloc **Bouton CTA** : Texte du bouton, URL du lien, couleur du bouton (`#d20012` par défaut), couleur du texte, alignement, rayon d'arrondi, pleine largeur ou ajusté.

### Zone 3 — Rail gauche d'icônes + Tiroir latéral rétractable (`320px`)
8 onglets logiques et rapides :
1. **Modèles** : Charger un modèle complet (avec confirmation si le canevas n'est pas vide) OU insérer les blocs d'un modèle à la suite du mail en cours.
2. **Éléments & Blocs** : Catalogue de briques déverrouillées à cliquer ou glisser sur la feuille (voir Section 4).
3. **Texte** : Insertion rapide `Bandeau Rouge CGT`, `En-tête H1/H2/H3`, `Corps de texte`, `Encart Date / Lieu`, `Signature Secrétaire Général`, `Pied de page UL`.
4. **Images & Dossiers** *(Médiathèque Mail dédiée)* :
   - Gros bouton **`Importer des fichiers`** (sélection multiple + glisser-déposer direct d'images depuis l'ordinateur).
   - Barre de recherche instantanée par nom/mot-clé.
   - Sous-onglets **`Images | Dossiers`** (création/renommage/suppression de dossiers virtuels, déplacement d'une image dans un dossier, clic pour insérer dans le mail) + sous-onglet **`Médiathèque WP`** pour accéder si besoin aux images et **tracts PDF** déjà publiés sur le site.
5. **Calendrier** *(Pont lecture seule `cgt-wp-calendar`)* : Recherche et sélection d'un ou plusieurs événements à venir -> insertion en 1 clic selon le style choisi.
6. **Actualités** *(Pont lecture seule Articles WP)* : Recherche d'articles publiés -> insertion soit en *Carte Résumé*, soit en *Contenu complet converti en blocs éditables*.
7. **Sondages** *(Pont lecture seule `cgt-wp-sondages`)* : Liste des inscriptions (repas, bus, stages), sondages syndicaux et sondages de dates ouverts -> insertion en *Carte CTA* ou *Sondage 1-clic*.
8. **Favoris** *(Mes Blocs sauvegardés)* : Blocs récurrents enregistrés par l'utilisateur + pense-bête des pièces jointes du mail courant.

### Zone 4 — Canevas central WYSIWYG (`600px` centré sur fond `#f0f1f5`)
- **Édition directe fluide sur la page :** Pas de formulaires cachés dans des popups pour taper son texte ; on clique et on écrit directement dans le mail comme dans Canva ou un traitement de texte.
- **Collage intelligent propre :** Coller du texte depuis LibreOffice, Word ou un ancien mail nettoie automatiquement les balises parasites (`MsoNormal`, `<font>`, classes externes) tout en conservant paragraphes, gras, italique, souligné, listes et liens.
- **Pilule latérale `⋮⋮ +` à gauche de chaque bloc au survol/focus :**
  - Glisser `⋮⋮` réordonne instantanément les blocs (SortableJS).
  - Cliquer `+` (ou taper `/` sur une ligne vide) ouvre le **menu flottant « Rechercher un bloc / une action »** juste sous le curseur (filtrable au clavier : *En-tête, Bandeau rouge, Corps, Tableau, Encart, Image, 2 Colonnes, Bouton, Séparateur, Événement Calendrier, Article, Sondage*).
- **Menu contextuel complet au clic droit** sur n'importe quel bloc ou image :
  - *Copier le bloc (`Ctrl+C`), Coller en dessous (`Ctrl+V`), Dupliquer (`Ctrl+D`), Monter (`Alt+↑`), Descendre (`Alt+↓`), Pleine largeur (552px), Lien (`Ctrl+K`), Texte alternatif, Enregistrer dans Mes Favoris, Supprimer (`Delete`)*.

---

## 4. SYSTÈME DE BLOCS DÉVERROUILLÉS (« ZÉRO ENFERMEMENT TEMPLATE »)

**Principe fondamental :** Un template ou un import dynamique (Calendrier, Article, Sondage) ne génère **jamais** une boîte noire figée. Tout ce qui arrive sur le canevas est composé des **12 types de blocs standards éditables** ci-dessous :

1. `banner_image` / `image` : Image unique (bannière d'en-tête UL `552px`, affiche de manif, visuel militant) avec lien optionnel, alignement, bordure et `alt`.
2. `red_banner` : Bandeau plein cadre aux couleurs CGT (`#d20012` modifiable), option **1 colonne** (titre centré blanc gras, ex. *« Relevé de décision de la CE du 4 décembre 2026 »*) ou **2 colonnes** (petite icône/logo `48px` à gauche + titre à droite, ex. *Appel de lutte*).
3. `text` : Bloc de texte riche (titres `H1/H2/H3`, paragraphes alignés ou justifiés, listes `<ul>/<ol>`, liens colorés, surlignage).
4. `pill_badge` : Pastille centrée ou alignée (ex. pastille grise arrondie `#e6e6e6` pour la date d'une CE + lignes heure/lieu dessous).
5. `callout_box` : Encart mis en valeur (fond coloré, bordure complète ou bordure gauche épaisse — idéal pour un bloc *« 📍 Rendez-vous »*, un encadré d'ordre du jour ou une consigne syndicale).
6. `media_card` *(2 colonnes table-safe : Média à gauche + Contenu riche à droite)* :
   - Sert aussi bien aux **Cartes d'événements d'Agenda** (icône `45x45px` à gauche + date/titre/lieu/horaire à droite dans un cadre bordé `#ff66c4` ou `#d20012`) qu'aux **Cartes d'Actualités** (vignette `140px` à gauche + titre, résumé et bouton *Lire la suite* à droite) ou à toute mise en page libre icône + texte.
   - L'icône/image, la bordure, le fond, le texte et le bouton optionnel restent 100 % modifiables après insertion.
7. `two_columns` : Deux colonnes équilibrées (`50/50`, `33/67` ou `67/33`) empilables proprement.
8. `table` : Vrai tableau de données pour e-mail (en-tête optionnel `#d20012` ou `#e6e6e6`, bordures propres `#d1d5db`, cellules éditables, ajout/suppression de lignes et colonnes).
9. `button_group` : Un ou plusieurs boutons d'action côte à côte (permet à la fois un gros bouton CTA unique *« Télécharger le tract PDF »* / *« Je m'inscris »*, ET les 2 ou 3 boutons côte à côte d'un **Sondage 1-clic** `[ Oui ]` `[ Non ]` `[ Peut-être ]` !).
10. `divider` : Ligne de séparation horizontale (épaisseur, style continu/pointillé, couleur, largeur `%`).
11. `spacer` : Espacement vertical réglable au pixel près (`8px` à `60px`).
12. `footer_ul` : Bloc pied de page charté UL CGT Foix Haute-Ariège (fond gris doux `#f4f4f6`, logo UL réduit, coordonnées Espace Sabart Tarascon, téléphone, e-mail, lien site `cgt-fha.fr` — modifiable comme tout autre bloc).

---

## 5. LES 3 PONTS DYNAMIQUES EN LECTURE SEULE (`includes/bridges/`)

Chaque pont détecte défensivement l'existence des tables/CPT/fonctions cibles (aucune erreur PHP si une extension est absente ou désactivée) et s'appuie sur les contrats lus dans `../ressources/docs/` :

### 1. Pont Calendrier (`class-cgt-mail-bridge-calendar.php` -> `cgt-wp-calendar`)
- Recherche les événements à venir (ou d'une période choisie / mot-clé / catégorie).
- Permet de cocher **1 ou N événements** d'un coup (avec bouton *« Tout sélectionner ce mois-ci »*).
- Propose **3 styles d'insertion** au choix :
  1. **Carte Agenda Militant** (`media_card` encadrée fidèle à l'exemple Agenda de l'UL, avec sélecteur rapide d'icône parmi la bibliothèque locale : mégaphone, poing levé, réunion/CE, formation, drapeau, justice, etc.).
  2. **Encart « 📍 Rendez-vous »** (`callout_box` pré-rempli avec Date, Heure, Lieu et lien éventuel d'inscription si `cgt-wp-sondages` a une inscription rattachée à l'événement !).
  3. **Pastille Date CE** (`pill_badge` gris `#e6e6e6` + heure et lieu centrés pour les convocations).

### 2. Pont Actualités & Tracts (`class-cgt-mail-bridge-posts.php` -> Articles WP & `cgt-wp-theme`)
- Liste et recherche les derniers articles publiés sur `cgt-fha.fr` (avec récupération de l'image à la une, de l'extrait, du contenu et du tract PDF associé si présent en meta).
- Propose **2 modes d'insertion** :
  1. **Carte Résumé d'article** : insère un bloc `media_card` (ou image + texte + bouton) avec vignette optimisée, titre, extrait, bouton *« Lire l'article sur cgt-fha.fr »* (et second bouton *« Télécharger le tract (PDF) »* si un PDF est joint à l'article).
  2. **Import complet de l'article en mail** : parse les blocs/paragraphes HTML de l'article (`parse_blocks` + fallback HTML classique) et les convertit directement en suite de blocs `red_banner` / `text` / `image` / `button_group` déverrouillés sur le canevas. Idéal pour transformer un communiqué du site en mail syndical en 5 secondes sans ressaisie !

### 3. Pont Sondages & Inscriptions (`class-cgt-mail-bridge-sondages.php` -> `cgt-wp-sondages`)
- Lit en lecture seule les campagnes ouvertes (publiques **et** en *lien privé*, puisque l'outil mail sert justement à envoyer ces liens privés aux syndicats et camarades de la CE !).
- Affiche le type (*Inscription*, *Sondage*, *Dates Framadate*), la date/lieu et la jauge éventuelle (*places restantes*).
- Propose **2 modes d'insertion** :
  1. **Carte d'appel (Inscription / Sondage / Framadate)** : insère un bloc `callout_box` + `button_group` aux couleurs UL CGT avec badge, titre, date/lieu, date limite, places restantes (case à cocher optionnelle) et gros bouton **« Je m'inscris »** / **« Répondre au sondage »** / **« Donner mes disponibilités »**.
  2. **Bloc « Sondage 1-clic »** (disponible dès que la campagne est un sondage à choix unique/échelle) : insère la question suivie des boutons-liens cliquables (`[ Oui ]` `[ Non ]` `[ Peut-être ]`...) pointant vers l'URL de pré-sélection documentée dans `cgt-wp-sondages` (`?preselect={index}`).

---

## 6. COMPILATEUR HTML BLINDÉ POUR ROUNDCUBE & CLIENTS MAIL (`class-cgt-mail-compiler.php`)

La génération du code HTML est le cœur critique de l'outil. Elle doit garantir un rendu identique dans **Roundcube (TinyMCE)**, **Thunderbird**, **Outlook (moteur Word Windows & Web)**, **Gmail**, **Apple Mail**, **Orange** et **Free** :

1. **Architecture 100 % Tableaux de présentation (`<table role="presentation">`) :**
   - Zéro `display: flex`, zéro `display: grid`, zéro `position: absolute`, zéro `float`.
   - Attributs HTML explicites doublés en CSS inline : `width="600"`, `cellpadding="0"`, `cellspacing="0"`, `border="0"`, `align="center"`, `bgcolor="#ffffff"`.
   - Images toujours munies de `width="552"` (ou largeur exacte choisie), `border="0"`, `alt="..."` et `style="display:block; width:552px; max-width:100%; height:auto; border:0;"`.
2. **100 % Inline CSS sur chaque balise :**
   - Roundcube supprime la balise `<head>` et nettoie souvent `<style>` lorsqu'on colle du code dans sa boîte de dialogue **`<>` Code source**.
   - Par conséquent, **chaque** `<td>`, `<p>`, `<h1>-<h3>`, `<ul>`, `<li>`, `<a>` et `<span>` généré par le compilateur reçoit directement ses propriétés complètes en `style="..."` (`font-family`, `font-size`, `line-height`, `color`, `margin`, `padding`, `text-align`).
   - Boutons CTA codés selon la technique *Bulletproof Table Cell Button* (`<table><tr><td align="center" bgcolor="#d20012" style="background-color:#d20012; border-radius:6px;"><a href="..." target="_blank" rel="noopener" style="display:inline-block; padding:12px 24px; font-family:Arial,Helvetica,sans-serif; font-size:15px; font-weight:bold; color:#ffffff; text-decoration:none;">...</a></td></tr></table>`).
   - Zéro `<script>`, zéro commentaire parasite, zéro classe externe inutile.
3. **Modale d'Export « Prêt à envoyer » :**
   En cliquant sur **`</> Code HTML (Roundcube)`** dans la Topbar :
   - Rappel en haut de l'**Objet du mail** avec bouton `Copier l'objet` + rappel éventuel du **Pense-bête Pièces Jointes** (liens directs pour télécharger les PDF à joindre dans Roundcube).
   - **Bouton principal géant : « Copier le code HTML pour Roundcube (`<>`) »** -> copie le fragment HTML `<table>` 100 % inline prêt à coller directement dans l'outil *Code source (`<>`)* de Roundcube.
   - **Bouton « Copier le rendu visuel (Thunderbird / Client mail) »** -> copie en `ClipboardItem` (`text/html` + `text/plain`) pour coller directement dans le corps d'un client mail de bureau sans ouvrir le code source.
   - **Bouton « Télécharger `.html` »** (document HTML complet avec `<!DOCTYPE html>` et `<meta charset="UTF-8">`) + onglet **« Version Texte brut »** + onglet **« Inspecter le code HTML »**.

---

## 7. MISE À JOUR GITHUB EN 1 CLIC & BOUTON DE VÉRIFICATION MANUELLE

### A. Classe Updater (`includes/class-cgt-mail-github-updater.php`)
- **Dépôt GitHub cible :** `https://github.com/Union-Locale-CGT-Foix-Haute-Ariege/cgt-wp-mail.git` (`Union-Locale-CGT-Foix-Haute-Ariege/cgt-wp-mail`, branche `main`).
- **Lecture de version :** `https://raw.githubusercontent.com/Union-Locale-CGT-Foix-Haute-Ariege/cgt-wp-mail/main/cgt-wp-mail.php` via `wp_remote_get()` (timeout 10 s, cache Transient `cgt_mail_github_update_check` de 6 h). Compare `Version:` distant avec `CGT_MAIL_VERSION` via `version_compare()`.
- **Archive ZIP :** `https://github.com/Union-Locale-CGT-Foix-Haute-Ariege/cgt-wp-mail/archive/refs/heads/main.zip`.
- **Renommage critique GitHub (`upgrader_source_selection`) :** renomme proprement le dossier extrait `cgt-wp-mail-main/` vers `dirname( plugin_basename( CGT_MAIL_FILE ) )` pour empêcher toute duplication de dossier dans `wp-content/plugins/`.
- Support dépôt public sans configuration + champ optionnel *GitHub Personal Access Token* dans les Réglages si le dépôt devenait privé.

### B. Vérification manuelle immédiate (2 emplacements)
1. Dans **Mails UL CGT > Réglages** : affichage de la version locale, dernière version GitHub détectée, horodatage du dernier contrôle, et bouton **« Vérifier les mises à jour maintenant »** (purge les transients + `wp_update_plugins()` + affiche immédiatement le résultat et le lien de mise à jour).
2. Sur la ligne de l'extension dans **Extensions > Extensions installées** (`plugin_action_links_*`) : lien rapide **« Vérifier les mises à jour »**.

---

## 8. DOCUMENTATION TECHNIQUE « AGENT-READY » (`docs/`)

Génère une documentation technique exacte et fidèle au code réel pour faciliter toute évolution future dans Antigravity :
1. **`README.md` :** Guide d'installation, utilisation du Studio Mail vers Roundcube, gestion des modèles et procédure de release GitHub (`Version:` + `CGT_MAIL_VERSION`).
2. **`docs/ARCHITECTURE.md` :** Carte des classes PHP et modules JS, schéma SQL des 4 tables, organisation de `/wp-content/uploads/cgt-mail/` et pipeline d'optimisation d'images.
3. **`docs/BLOCK_SCHEMA_AND_COMPILER.md` :** Spécification JSON complète des 12 types de blocs, règles d'assainissement du texte riche et règles de compilation HTML `<table>` inline CSS pour Roundcube/Outlook.
4. **`docs/INTEGRATIONS_READONLY.md` :** Détail exact des ponts lecture seule vers `cgt-wp-calendar`, Articles WP / `cgt-wp-theme` et `cgt-wp-sondages`, ainsi que les filtres WordPress exposés (`cgt_mail_*`) pour ajouter de futures sources de contenus.
5. **`docs/EVOLUTION_GUIDE.md` :** Marche à suivre pas-à-pas pour un futur agent : ajouter un 13e type de bloc, ajouter un starter template, brancher une nouvelle extension WordPress, ou effectuer une migration SQL sans perte de données.

---

## 9. ARBORESCENCE DES FICHIERS À GÉNÉRER

```text
/
├── AGENTS.md                                         # Ce cahier des charges
├── README.md                                         # Documentation d'usage, Roundcube & mises à jour GitHub
├── .gitignore
├── cgt-wp-mail.php                                   # Bootstrap, constantes, activation (tables SQL + seed modèles/médias)
├── uninstall.php                                     # Nettoyage contrôlé (préserve toujours les images uploads/cgt-mail/)
├── includes/
│   ├── class-cgt-mail-plugin.php                     # Orchestrateur singleton, menus admin, enqueue isolé Studio
│   ├── class-cgt-mail-db.php                         # 4 tables SQL dbDelta(), migrations versionnées, CRUD préparé
│   ├── class-cgt-mail-media-manager.php              # Upload dédié /uploads/cgt-mail/, dossiers, conversion PNG/JPG Retina
│   ├── class-cgt-mail-templates.php                  # Starter templates fidèles extraits de ../ressources/exemple mail/ + favoris par défaut
│   ├── class-cgt-mail-compiler.php                   # Compilateur JSON -> HTML <table> 100 % inline CSS (Roundcube/Outlook) + texte brut
│   ├── class-cgt-mail-rest-api.php                   # Routes REST admin privées (/wp-json/cgt-mail/v1/*) : save, compile, media, bridges
│   ├── class-cgt-mail-admin.php                      # Tableau de bord (Mails de travail / Modèles / Réglages) + vue Studio Plein Écran
│   ├── class-cgt-mail-github-updater.php             # Auto-mise à jour GitHub + bouton vérification manuelle (Réglages & Extensions)
│   └── bridges/
│       ├── class-cgt-mail-bridge-calendar.php        # Pont lecture seule vers cgt-wp-calendar
│       ├── class-cgt-mail-bridge-posts.php           # Pont lecture seule vers Articles WP & tracts PDF
│       └── class-cgt-mail-bridge-sondages.php        # Pont lecture seule vers cgt-wp-sondages (CTA + Sondage 1-clic)
├── templates/
│   ├── admin-dashboard.php                           # Accueil Mails de travail, Modèles & accès rapide
│   ├── admin-studio.php                              # Coquille Plein Écran du Studio Mail (Topbar, Barre contextuelle, Rail, Canevas, Modales)
│   └── admin-settings.php                            # Réglages charte par défaut (signature, pied de page, logo) & Mises à jour GitHub
├── assets/
│   ├── vendor/
│   │   └── sortable.min.js                           # SortableJS embarqué localement (zéro CDN)
│   ├── seed-media/                                   # Logos UL & icônes agenda extraits des ressources pour pré-remplir la médiathèque mail
│   ├── css/
│   │   ├── cgt-mail-dashboard.css                    # Styles propres du tableau de bord & réglages
│   │   └── cgt-mail-studio.css                       # Styles du Studio Plein Écran (rail Canva, barre flottante, pilule ⋮⋮ +, menu clic droit)
│   └── js/
│       ├── studio-app.js                             # Point d'entrée du Studio, état global, Undo/Redo (50 états), autosave, raccourcis clavier
│       ├── studio-canvas.js                          # Rendu WYSIWYG des 12 blocs, édition inline propre, nettoyage collage, pilule ⋮⋮ +, menu `/`
│       ├── studio-toolbar.js                         # Barre flottante contextuelle (Texte / Image / Bloc / Tableau) & menu clic droit
│       ├── studio-drawers.js                         # Tiroirs Modèles, Blocs, Médiathèque/Dossiers, Calendrier, Actualités, Sondages, Favoris
│       └── studio-export.js                          # Modale d'export Roundcube (<>), copie visuelle, téléchargement .html & texte brut
└── docs/
    ├── ARCHITECTURE.md
    ├── BLOCK_SCHEMA_AND_COMPILER.md
    ├── INTEGRATIONS_READONLY.md
    └── EVOLUTION_GUIDE.md