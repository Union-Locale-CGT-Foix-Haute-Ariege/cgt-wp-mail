# Schéma JSON des 12 blocs & Compilateur Roundcube (`cgt-wp-mail`)

Ce document spécifie le contrat JSON partagé entre PHP (`CGT_Mail_Templates`, `CGT_Mail_Bridge_*`, `CGT_Mail_Compiler`) et JavaScript (`studio-*.js`).

---

## 1. Enveloppe commune d'un bloc

Chaque bloc du tableau `blocks` suit exactement cette structure :

```json
{
  "id": "blk_a1b2c3d4e5",
  "type": "text",
  "data": { },
  "style": {
    "paddingTop": 0,
    "paddingRight": 24,
    "paddingBottom": 16,
    "paddingLeft": 24,
    "marginBottom": 0,
    "bgColor": ""
  }
}
```

---

## 2. Spécification des 12 types de blocs déverrouillés

| # | `type` | Clés `data` principales | Rendu compilé (`CGT_Mail_Compiler`) |
| :-: | :--- | :--- | :--- |
| 1 | `image` *(alias `banner_image`)* | `src`, `alt`, `width` (`552`), `align`, `linkUrl`, `caption`, `borderRadius`, `borderWidth`, `borderColor`, `isBanner` | `<table>` centrée + `<img width="..." border="0" alt="..." style="display:block;width:...px;max-width:100%;height:auto;border:0;">` enveloppée dans `<a>` si `linkUrl`. |
| 2 | `red_banner` | `layout` (`1col`\|`2col`), `titleHtml`, `iconSrc`, `iconAlt`, `iconWidth`, `bgColor` (`#d20012`), `textColor` (`#ffffff`), `fontSize`, `align`, `borderColor`, `borderWidth` | `<table>` plein cadre fond `#d20012`, 1 cellule ou 2 cellules (`width` icône à gauche + titre gras centré à droite). |
| 3 | `text` | `html`, `fontFamily`, `fontSize` (`16`), `lineHeight` (`1.4`), `color`, `align` | `<table>` + `sanitize_inline_rich_html()` injectant les styles inline complets sur chaque `<p>`, `<h1>`-`<h3>`, `<ul>`, `<ol>`, `<li>`, `<a>`. |
| 4 | `pill_badge` | `introHtml`, `pillText`, `pillBg` (`#e6e6e6`), `pillColor`, `pillFontSize` (`30`), `subline1Html`, `subline1Size`, `connectorText`, `subline2Html`, `subline2Size`, `align` | `<table>` multi-lignes centrée avec pastille `border-radius:999px` en cellule dédiée (fidèle à *Convocation CE*). |
| 5 | `callout_box` | `badgeText`, `badgeBg`, `badgeColor`, `titleHtml`, `bodyHtml`, `bgColor` (`#fff5f5`), `borderColor`, `borderWidth`, `borderLeftColor` (`#d20012`), `borderLeftWidth` (`4`), `borderRadius`, `padding` | `<table>` encadrée avec bordure gauche épaisse et badge optionnel. |
| 6 | `media_card` | `imageSrc`, `imageAlt`, `imageWidth` (`45` ou `150`), `imageRadius`, `contentHtml`, `buttonText`, `buttonUrl`, `buttonBg`, `buttonColor`, `bgColor`, `borderColor` (`#ff66c4`), `borderWidth` (`2`), `borderRadius` (`10`), `padding` | `<table>` 2 colonnes table-safe : média à gauche (`width` fixe) + contenu riche et bouton optionnel à droite. |
| 7 | `two_columns` | `ratio` (`50-50`\|`33-67`\|`67-33`), `leftHtml`, `rightHtml`, `gap` (`16`), `valign` (`top`\|`middle`), `bgColor` | `<table>` 3 cellules (`left_w`, cellule gouttière `gap`, `right_w`). |
| 8 | `table` | `hasHeader` (`bool`), `headerBg` (`#d20012`), `headerColor`, `borderColor` (`#d1d5db`), `stripedBg`, `rows` (`string[][]`) | `<table>` de données avec `<th>`/`<td>` bordés et alternance zébrée. |
| 9 | `button_group` | `align`, `gap`, `fullWidth`, `buttons`: `[{ label, url, bgColor, textColor, borderRadius, fontSize, borderColor }]` | *Bulletproof Table Cell Buttons* côte à côte (CTA simple ou Sondage 1-clic). |
| 10 | `divider` | `height` (`2`), `style` (`solid`\|`dashed`\|`dotted`), `color`, `widthPercent`, `align` | `<table>` interne avec `border-top` inline. |
| 11 | `spacer` | `height` (`4..120`) | `<tr><td height="X" style="height:Xpx;font-size:1px;line-height:1px;padding:0;">&nbsp;</td></tr>`. |
| 12 | `footer_ul` | `bgColor` (`#f5f5f5`), `logoSrc`, `logoAlt`, `logoWidth` (`297`), `address`, `phone`, `email`, `websiteLabel`, `websiteUrl`, `facebookLabel`, `facebookUrl`, `extraHtml`, `rightImageSrc`, `rightImageAlt`, `rightImageWidth` | Bandeau pleine largeur `600px` fond `#f5f5f5` à 2 colonnes avec logo UL, coordonnées Espace Sabart, liens `tel:`/`mailto:`/web/Facebook et visuel droit optionnel. |

---

## 3. Règles d'assainissement & Compilation Roundcube (`<>`)

### Sécurité anti-XSS (`CGT_Mail_Compiler::sanitize_inline_rich_html()`)
1. Suppression radicale des balises `<script>`, `<style>`, `<iframe>`, `<object>`, `<embed>`, `<form>`, `<input>`, `<svg>` et de leur contenu.
2. Filtrage `wp_kses()` limitant strictement les balises à `p, div, br, strong, b, em, i, u, s, strike, span, a, h1, h2, h3, ul, ol, li, blockquote`.
3. Filtrage de chaque attribut `style="..."` : seules les propriétés CSS email-safe (`color`, `background-color`, `font-family`, `font-size`, `font-weight`, `font-style`, `text-decoration`, `text-align`, `line-height`, `padding-left`, `margin`, `margin-top`, `margin-bottom`, `letter-spacing`) sont conservées ; toute valeur contenant `javascript:`, `expression`, `url(` ou `@import` est rejetée.
4. Validation des `href` : schémas `http://`, `https://`, `mailto:`, `tel:` ou `#` uniquement.

### Garanties de compatibilité Roundcube / Outlook / Gmail / Apple Mail
- **`compile_fragment()`** (copié dans `<> Code source` de Roundcube) :
  - **Zéro `<style>`** (Roundcube supprime `<head>` et nettoie `<style>`).
  - **Zéro `display:flex`, `display:grid`, `position:absolute`, `float:`**.
  - Chaque balise `<p>`, `<h1>-<h3>`, `<ul>`, `<ol>`, `<li>`, `<a>` reçoit directement ses styles inline complets.
  - Chaque `<img>` porte `width="..."`, `border="0"`, `alt="..."` et `style="display:block;width:...px;max-width:100%;height:auto;border:0;"`.
- **`compile_full_document()`** (téléchargement `.html`) : enveloppe le même fragment dans `<!DOCTYPE html><html lang="fr">` avec `<meta charset="UTF-8">` et le bloc XML MSO DPI `96` pour Outlook Windows.
- **`compile_plain_text()`** : convertit les 12 blocs en texte brut structuré (titres en majuscules, puces `-`, URLs entre parenthèses, coordonnées pied de page).
