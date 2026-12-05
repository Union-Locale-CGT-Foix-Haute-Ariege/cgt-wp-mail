<?php
/**
 * Coquille Plein Écran du Studio Mail (« Canva-like » 4 zones fluides).
 *
 * Variable disponible : $studio_config (array).
 *
 * @package CGT_WP_Mail
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$doc = is_array( $studio_config['document'] ?? null ) ? $studio_config['document'] : array();
?>
<div id="cgt-mail-studio-root" class="cgt-mail-studio-root" data-doc-id="<?php echo (int) ( $doc['id'] ?? 0 ); ?>">

	<!-- ZONE 1 : TOPBAR STUDIO FIXE -->
	<header class="cgt-ms-topbar">
		<div class="cgt-ms-topbar__left">
			<a href="<?php echo esc_url( (string) $studio_config['dashboardUrl'] ); ?>" class="cgt-ms-btn-top" title="Retour au tableau de bord">
				← Retour
			</a>
			<span class="cgt-ms-sep"></span>
			<button type="button" id="cgt-ms-undo" class="cgt-ms-btn-icon" title="Annuler (Ctrl+Z)" disabled>↶</button>
			<button type="button" id="cgt-ms-redo" class="cgt-ms-btn-icon" title="Rétablir (Ctrl+Y)" disabled>↷</button>
			<button type="button" id="cgt-ms-save-now" class="cgt-ms-save-status" title="Enregistrer maintenant (Ctrl+S)">
				<span class="cgt-ms-save-dot"></span>
				<span id="cgt-ms-save-label">Enregistré</span>
			</button>
		</div>

		<div class="cgt-ms-topbar__center">
			<input type="text" id="cgt-ms-doc-title" class="cgt-ms-title-input" value="<?php echo esc_attr( (string) ( $doc['title'] ?? '' ) ); ?>" placeholder="Nom du document…" aria-label="Nom interne du document">
			<div class="cgt-ms-subject-wrap">
				<span class="cgt-ms-subject-lbl">Objet :</span>
				<input type="text" id="cgt-ms-doc-subject" class="cgt-ms-subject-input" value="<?php echo esc_attr( (string) ( $doc['subject'] ?? '' ) ); ?>" placeholder="Objet du mail pour Roundcube…" aria-label="Objet du mail">
				<button type="button" id="cgt-ms-copy-subject" class="cgt-ms-btn-copy-subj" title="Copier l'objet du mail">📋</button>
			</div>
		</div>

		<div class="cgt-ms-topbar__right">
			<div class="cgt-ms-viewport-toggle" role="group" aria-label="Mode d'aperçu">
				<button type="button" class="cgt-ms-vp-btn is-active" data-viewport="desktop" title="Aperçu Bureau (600px)">🖥️ 600px</button>
				<button type="button" class="cgt-ms-vp-btn" data-viewport="mobile" title="Aperçu Mobile (360px)">📱 360px</button>
			</div>
			<button type="button" id="cgt-ms-save-template" class="cgt-ms-btn-top">Enregistrer comme modèle</button>
			<button type="button" id="cgt-ms-open-export" class="cgt-ms-btn-export">&lt;/&gt; Code HTML (Roundcube)</button>
		</div>
	</header>

	<!-- CORPS DU STUDIO : RAIL + TIROIR + WORKSPACE -->
	<div class="cgt-ms-body">

		<!-- ZONE 3A : RAIL GAUCHE D'ICÔNES (8 ONGLETS) -->
		<nav class="cgt-ms-rail" aria-label="Outils du Studio">
			<button type="button" class="cgt-ms-rail-btn is-active" data-tab="templates">
				<span class="cgt-ms-rail-ico">🗂️</span>
				<span class="cgt-ms-rail-lbl">Modèles</span>
			</button>
			<button type="button" class="cgt-ms-rail-btn" data-tab="elements">
				<span class="cgt-ms-rail-ico">🧩</span>
				<span class="cgt-ms-rail-lbl">Éléments</span>
			</button>
			<button type="button" class="cgt-ms-rail-btn" data-tab="text">
				<span class="cgt-ms-rail-ico">T</span>
				<span class="cgt-ms-rail-lbl">Texte</span>
			</button>
			<button type="button" class="cgt-ms-rail-btn" data-tab="media">
				<span class="cgt-ms-rail-ico">🖼️</span>
				<span class="cgt-ms-rail-lbl">Images</span>
			</button>
			<button type="button" class="cgt-ms-rail-btn" data-tab="calendar">
				<span class="cgt-ms-rail-ico">📅</span>
				<span class="cgt-ms-rail-lbl">Calendrier</span>
			</button>
			<button type="button" class="cgt-ms-rail-btn" data-tab="posts">
				<span class="cgt-ms-rail-ico">📰</span>
				<span class="cgt-ms-rail-lbl">Actualités</span>
			</button>
			<button type="button" class="cgt-ms-rail-btn" data-tab="sondages">
				<span class="cgt-ms-rail-ico">📊</span>
				<span class="cgt-ms-rail-lbl">Sondages</span>
			</button>
			<button type="button" class="cgt-ms-rail-btn" data-tab="favorites">
				<span class="cgt-ms-rail-ico">⭐</span>
				<span class="cgt-ms-rail-lbl">Favoris</span>
			</button>
		</nav>

		<!-- ZONE 3B : TIROIR LATÉRAL RÉTRACTABLE (320px) -->
		<aside id="cgt-ms-drawer" class="cgt-ms-drawer">
			<div class="cgt-ms-drawer__head">
				<h2 id="cgt-ms-drawer-title" class="cgt-ms-drawer__title">Modèles</h2>
				<button type="button" id="cgt-ms-drawer-close" class="cgt-ms-drawer__close" title="Réduire le tiroir">✕</button>
			</div>
			<div id="cgt-ms-drawer-content" class="cgt-ms-drawer__content"></div>
		</aside>

		<!-- ZONE 2 + ZONE 4 : BARRE FLOTTANTE CONTEXTUELLE & CANEVAS WYSIWYG -->
		<main class="cgt-ms-workspace">
			<!-- ZONE 2 : BARRE D'OUTILS CONTEXTUELLE FLOTTANTE -->
			<div id="cgt-ms-toolbar-wrap" class="cgt-ms-toolbar-wrap">
				<div id="cgt-ms-toolbar" class="cgt-ms-toolbar" role="toolbar" aria-label="Mise en forme contextuelle">
					<span class="cgt-ms-toolbar-hint">Cliquez sur un bloc de la feuille pour afficher ses réglages contextuels</span>
				</div>
			</div>

			<!-- ZONE 4 : CANEVAS CENTRAL WYSIWYG (600px / 360px) -->
			<div id="cgt-ms-canvas-scroll" class="cgt-ms-canvas-scroll">
				<div id="cgt-ms-sheet" class="cgt-ms-sheet">
					<div id="cgt-ms-blocks-list" class="cgt-ms-blocks-list"></div>
					<div class="cgt-ms-sheet-add-bar">
						<button type="button" id="cgt-ms-add-bottom-btn" class="cgt-ms-add-bottom-btn">+ Ajouter un bloc (ou tapez /)</button>
					</div>
				</div>
			</div>
		</main>
	</div>

	<!-- POPOVER MENU RAPIDE `/` / BOUTON `+` -->
	<div id="cgt-ms-slash-menu" class="cgt-ms-slash-menu" hidden>
		<div class="cgt-ms-slash-search-wrap">
			<span class="cgt-ms-slash-ico">✨</span>
			<input type="text" id="cgt-ms-slash-input" class="cgt-ms-slash-input" placeholder="Rechercher un bloc ou une action…" autocomplete="off">
		</div>
		<div id="cgt-ms-slash-list" class="cgt-ms-slash-list"></div>
	</div>

	<!-- MENU CONTEXTUEL CLIC DROIT -->
	<div id="cgt-ms-context-menu" class="cgt-ms-context-menu" hidden role="menu"></div>

	<!-- MODALE LIEN (Ctrl+K) -->
	<div id="cgt-ms-link-modal" class="cgt-ms-modal-backdrop" hidden>
		<div class="cgt-ms-modal cgt-ms-modal--sm" role="dialog" aria-modal="true" aria-labelledby="cgt-ms-link-modal-title">
			<div class="cgt-ms-modal__head">
				<h3 id="cgt-ms-link-modal-title">Insérer / Modifier un lien</h3>
				<button type="button" class="cgt-ms-modal__close" data-close-modal="cgt-ms-link-modal">✕</button>
			</div>
			<div class="cgt-ms-modal__body">
				<label class="cgt-ms-field">
					<span>Adresse URL (https://, mailto:, tel:)</span>
					<input type="url" id="cgt-ms-link-url" class="cgt-ms-input" placeholder="https://cgt-fha.fr/...">
				</label>
			</div>
			<div class="cgt-ms-modal__foot">
				<button type="button" id="cgt-ms-link-remove" class="cgt-ms-btn cgt-ms-btn--ghost">Supprimer le lien</button>
				<button type="button" id="cgt-ms-link-apply" class="cgt-ms-btn cgt-ms-btn--primary">Appliquer</button>
			</div>
		</div>
	</div>

	<!-- MODALE EXPORT ROUNDCUBE (<>) -->
	<div id="cgt-ms-export-modal" class="cgt-ms-modal-backdrop" hidden>
		<div class="cgt-ms-modal cgt-ms-modal--lg" role="dialog" aria-modal="true" aria-labelledby="cgt-ms-export-title">
			<div class="cgt-ms-modal__head">
				<h3 id="cgt-ms-export-title">Prêt à envoyer — Export Roundcube &amp; Clients Mail</h3>
				<button type="button" class="cgt-ms-modal__close" data-close-modal="cgt-ms-export-modal">✕</button>
			</div>
			<div class="cgt-ms-modal__body" id="cgt-ms-export-body">
				<div class="cgt-ms-export-top">
					<div class="cgt-ms-export-subject-box">
						<span class="cgt-ms-export-lbl">Objet du mail :</span>
						<strong id="cgt-ms-export-subject-val"></strong>
						<button type="button" id="cgt-ms-export-copy-subject" class="cgt-ms-btn cgt-ms-btn--ghost cgt-ms-btn--sm">📋 Copier l'objet</button>
					</div>
					<div id="cgt-ms-export-attachments-box" class="cgt-ms-export-attachments" hidden></div>
				</div>

				<div class="cgt-ms-export-cta-row">
					<button type="button" id="cgt-ms-copy-roundcube" class="cgt-ms-btn cgt-ms-btn--primary cgt-ms-btn--lg">
						&lt;/&gt; Copier le code HTML pour Roundcube (&lt;&gt;)
					</button>
					<button type="button" id="cgt-ms-copy-visual" class="cgt-ms-btn cgt-ms-btn--outline">
						📋 Copier le rendu visuel (Thunderbird / Client mail)
					</button>
					<button type="button" id="cgt-ms-download-html" class="cgt-ms-btn cgt-ms-btn--ghost">
						⬇ Télécharger .html
					</button>
				</div>

				<div class="cgt-ms-export-tip">
					<strong>Mode d'emploi Roundcube :</strong> Rédiger en mode HTML → Cliquer sur l'icône <code>&lt;&gt;</code> (Code source) → Coller (<code>Ctrl+V</code>) → Valider.
				</div>

				<div class="cgt-ms-export-tabs">
					<button type="button" class="cgt-ms-export-tab is-active" data-export-tab="preview">Aperçu fidèle</button>
					<button type="button" class="cgt-ms-export-tab" data-export-tab="code">Inspecter le code HTML</button>
					<button type="button" class="cgt-ms-export-tab" data-export-tab="text">Version Texte brut</button>
				</div>

				<div class="cgt-ms-export-panels">
					<div class="cgt-ms-export-panel is-active" data-export-panel="preview">
						<iframe id="cgt-ms-export-iframe" class="cgt-ms-export-iframe" title="Aperçu HTML compilé"></iframe>
					</div>
					<div class="cgt-ms-export-panel" data-export-panel="code">
						<textarea id="cgt-ms-export-code-ta" class="cgt-ms-export-ta" readonly></textarea>
					</div>
					<div class="cgt-ms-export-panel" data-export-panel="text">
						<div class="cgt-ms-export-text-bar">
							<button type="button" id="cgt-ms-copy-plain" class="cgt-ms-btn cgt-ms-btn--outline cgt-ms-btn--sm">📋 Copier le texte brut</button>
						</div>
						<textarea id="cgt-ms-export-text-ta" class="cgt-ms-export-ta" readonly></textarea>
					</div>
				</div>
			</div>
		</div>
	</div>

	<!-- TOAST NOTIFICATIONS -->
	<div id="cgt-ms-toast" class="cgt-ms-toast" hidden></div>
</div>

<script>
window.cgtMailStudioConfig = <?php echo wp_json_encode( $studio_config ); ?>;
</script>
