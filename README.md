# CGT Foix Haute-Ariège — Studio Mail (`cgt-wp-mail`)

Studio visuel de création d'e-mails HTML (**« Canva-like » 100 % déverrouillé**), médiathèque mail dédiée et ponts en lecture seule (*Calendrier*, *Actualités*, *Sondages*) conçu pour l'**Union Locale CGT Foix Haute-Ariège** (`https://cgt-fha.fr/`).

- **Dépôt GitHub officiel :** `https://github.com/Union-Locale-CGT-Foix-Haute-Ariege/cgt-wp-mail`
- **Version courante :** `1.0.1` (`CGT_MAIL_VERSION`)
- **Prérequis :** WordPress ≥ `6.4`, PHP ≥ `8.3` (`declare(strict_types=1)`), MySQL / MariaDB InnoDB.
- **Périmètre :** **100 % Back-Office**. L'extension n'envoie aucun e-mail, aucune notification Push, et n'expose aucune page publique.

---

## 1. Fonctionnalités clés

1. **Studio Plein Écran « Canva-like » déverrouillé :**
   - Édition directe WYSIWYG dans la feuille `600px` (avec aperçu Bureau `600px` / Mobile `360px`).
   - Barre flottante contextuelle (*Texte*, *Image*, *Conteneur*, *Tableau*, *Bouton CTA*) avec la palette officielle UL CGT (`#d20012`, `#9e000d`, `#1c1e21`, `#e6e6e6`, `#fff5f5`, `#ff66c4`, `#1a62ff`…).
   - Pilule latérale `⋮⋮ +` (glisser-déposer SortableJS embarqué localement) + menu rapide `/` filtrable au clavier + menu clic droit complet + pile **Annuler / Rétablir** (60 états) + sauvegarde automatique (`Ctrl+S`).
2. **10 Modèles de départ UL CGT 100 % modifiables :**
   - Fidèles aux e-mails réels de l'UL (*Agenda des actions UL*, *Convocation CE*, *Relevé de décision CE*, *Appel Grève & Manifestation*, *Soirée-débat VSS*, *Rectificatif & Départ en bus*, *Invitation Soirée-Débat 100 % Sécu*, *Information importante / Code de vote*, *Repas convivial*, *Mail vierge charté UL*).
3. **Médiathèque Mail dédiée (`/wp-content/uploads/cgt-mail/`) :**
   - Stockage isolé et pérenne (supprimer un article ou un brouillon ne casse jamais les images des e-mails déjà envoyés).
   - Classement par dossiers virtuels, recherche instantanée, glisser-déposer multiple, conversion automatique **PNG / JPEG Retina email-safe** (max `1104px` de large), et accès lecture seule à la Médiathèque WordPress globale (images & tracts PDF).
4. **3 Ponts dynamiques strictement en lecture seule :**
   - **Calendrier (`cgt-wp-calendar`) :** multi-sélection d'événements (*Tout sélectionner ce mois-ci*), 3 styles (*Carte Agenda Militant*, *Encart 📍 Rendez-vous*, *Pastille Date CE*) et sélecteur d'icônes locales.
   - **Actualités & Tracts (Articles WP) :** insertion en *Carte Résumé* (avec tract PDF détecté) ou *Import complet en blocs éditables*.
   - **Sondages & Inscriptions (`cgt-wp-sondages`) :** campagnes ouvertes publiques **et en lien privé**, insertion *Carte CTA* ou *Sondage 1-clic* (`?preselect={index}`).
5. **Compilateur HTML `<table>` 100 % inline CSS pour Roundcube (`<>`) :**
   - Zéro `<style>`, zéro `<script>`, zéro `display:flex`/`grid`, boutons CTA *Bulletproof Table Cell*, attributs `width="..."` explicites sur chaque image.

---

## 2. Installation

1. Cloner ou télécharger l'archive dans `/wp-content/plugins/cgt-wp-mail/`.
2. Activer **CGT Foix Haute-Ariège — Studio Mail** dans *Extensions > Extensions installées*.
3. À l'activation, l'extension crée automatiquement :
   - Les 4 tables SQL (`cgt_mail_documents`, `cgt_mail_saved_blocks`, `cgt_mail_media_folders`, `cgt_mail_media_items`) ;
   - Le répertoire `/wp-content/uploads/cgt-mail/library/` pré-rempli avec les logos UL, icônes agenda et visuels de base ;
   - Les 10 modèles de départ et 5 blocs favoris.

---

## 3. Utilisation vers Roundcube (`panel.cgt-fha.fr/webmail`)

1. Ouvrir **Mails UL CGT** puis cliquer sur un mail de travail ou sur **Utiliser ce modèle**.
2. Modifier le texte directement sur la feuille, ajuster les blocs, ou importer des événements/articles/sondages depuis le rail gauche.
3. Cliquer sur **`</> Code HTML (Roundcube)`** en haut à droite.
4. Copier l'**Objet** puis cliquer sur **« Copier le code HTML pour Roundcube (`<>`) »**.
5. Dans Roundcube (rédaction HTML), cliquer sur l'icône **`<>` (Code source)**, coller (`Ctrl+V`) et valider.
6. Pour **Thunderbird** ou un client mail lourd, utiliser le bouton **« Copier le rendu visuel »** et coller directement dans le corps du message.

---

## 4. Procédure de mise à jour GitHub (1 clic)

L'extension embarque `CGT_Mail_GitHub_Updater` connecté à la branche `main` de `Union-Locale-CGT-Foix-Haute-Ariege/cgt-wp-mail`.

### Publier une nouvelle version
1. Mettre à jour le numéro de version à **2 endroits identiques** dans `cgt-wp-mail.php` :
   - En-tête plugin : `* Version: X.Y.Z`
   - Constante PHP : `define( 'CGT_MAIL_VERSION', 'X.Y.Z' );`
2. Vérifier la syntaxe PHP (`php -l` sur tous les fichiers `.php`) et mettre à jour `docs/` si nécessaire.
3. Pousser sur la branche `main` :
   ```bash
   git add .
   git commit -m "Release vX.Y.Z : description"
   git push origin main
   ```
4. Dans WordPress (*Mails UL CGT > Réglages* ou *Extensions > Extensions installées*), cliquer sur **Vérifier les mises à jour**, puis lancer la mise à jour en 1 clic. Aucune donnée ni image dans `/wp-content/uploads/cgt-mail/` n'est jamais écrasée.

---

## 5. Historique des versions & Documentation technique (`docs/`)

### Nouveautés v1.0.1
- **Plein Écran Studio sans barre WordPress :** masquage propre de `#wpadminbar` et du menu latéral WordPress sur l'écran Studio (`cgt-mail-studio-screen`, `z-index: 100000`) pour un accès fluide à toute la barre supérieure.
- **Changement d'icône dans « Bandeau + Icône » :** ajout d'un sélecteur rapide **`🖼️ Icône ▾`** (icônes locales + accès médiathèque + taille `44–80px`) dans la barre flottante, dans le menu clic droit, et au clic direct sur l'icône sur le canevas.
- **Accueil & tiroir Modèles épurés :** suppression des badges `UL CGT` répétitifs et ajout de `<hr class="wp-header-end">` pour un placement propre des notices WordPress.

### Documentation technique (`docs/`)

- [Architecture, Classes PHP, Modules JS, SQL & Pipeline Médias](docs/ARCHITECTURE.md)
- [Schéma JSON des 12 blocs & Spécification du Compilateur Roundcube](docs/BLOCK_SCHEMA_AND_COMPILER.md)
- [Ponts lecture seule (`cgt-wp-calendar`, Articles WP, `cgt-wp-sondages`) & Filtres](docs/INTEGRATIONS_READONLY.md)
- [Guide d'évolution sans régression pour agents IA & mainteneurs](docs/EVOLUTION_GUIDE.md)
