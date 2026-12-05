<?php
/**
 * Page Réglages — Charte par défaut, Signature, Pied de page UL & Mises à jour GitHub.
 *
 * Variables disponibles : $settings (array), $github_status (array).
 *
 * @package CGT_WP_Mail
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$check_update_url = wp_nonce_url(
	admin_url( 'admin-post.php?action=cgt_mail_check_update&from=settings' ),
	'cgt_mail_check_update'
);
$upgrade_url = wp_nonce_url(
	self_admin_url( 'update.php?action=upgrade-plugin&plugin=' . rawurlencode( CGT_MAIL_BASENAME ) ),
	'upgrade-plugin_' . CGT_MAIL_BASENAME
);
?>
<div class="wrap cgt-mail-dash">
	<div class="cgt-mail-dash__header">
		<div>
			<h1 class="cgt-mail-dash__title">
				<span class="cgt-mail-dash__badge">UL CGT</span>
				Réglages &amp; Mises à jour — Studio Mail
			</h1>
			<p class="cgt-mail-dash__subtitle">Configurez votre signature par défaut, le pied de page officiel de l'UL et les mises à jour GitHub en 1 clic.</p>
		</div>
		<div class="cgt-mail-dash__actions">
			<a href="<?php echo esc_url( admin_url( 'admin.php?page=cgt-mail' ) ); ?>" class="cgt-mail-btn cgt-mail-btn--ghost">← Tableau de bord</a>
		</div>
	</div>

	<?php if ( ! empty( $_GET['cgt_mail_saved'] ) ) : ?>
		<div class="notice notice-success is-dismissible"><p>Réglages enregistrés avec succès.</p></div>
	<?php endif; ?>
	<?php if ( ! empty( $_GET['cgt_mail_reset'] ) ) : ?>
		<div class="notice notice-success is-dismissible"><p>Les modèles système UL CGT ont été réinitialisés (vos mails de travail et modèles personnalisés sont intacts).</p></div>
	<?php endif; ?>

	<div class="cgt-mail-settings-grid">
		<!-- COLONNE GAUCHE : FORMULAIRE RÉGLAGES -->
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="cgt-mail-panel">
			<input type="hidden" name="action" value="cgt_mail_save_settings">
			<?php wp_nonce_field( 'cgt_mail_save_settings', 'cgt_mail_settings_nonce' ); ?>

			<h2>Charte par défaut, Signature &amp; Pied de page UL</h2>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><label for="signature_greeting">Formule de politesse</label></th>
					<td><input type="text" id="signature_greeting" name="signature_greeting" class="regular-text" value="<?php echo esc_attr( (string) $settings['signature_greeting'] ); ?>"></td>
				</tr>
				<tr>
					<th scope="row"><label for="signature_name">Nom du signataire</label></th>
					<td><input type="text" id="signature_name" name="signature_name" class="regular-text" value="<?php echo esc_attr( (string) $settings['signature_name'] ); ?>"></td>
				</tr>
				<tr>
					<th scope="row"><label for="signature_role">Fonction du signataire</label></th>
					<td><input type="text" id="signature_role" name="signature_role" class="large-text" value="<?php echo esc_attr( (string) $settings['signature_role'] ); ?>"></td>
				</tr>
				<tr>
					<th scope="row"><label for="footer_address">Adresse pied de page</label></th>
					<td><input type="text" id="footer_address" name="footer_address" class="large-text" value="<?php echo esc_attr( (string) $settings['footer_address'] ); ?>"></td>
				</tr>
				<tr>
					<th scope="row"><label for="footer_phone">Téléphone</label></th>
					<td><input type="text" id="footer_phone" name="footer_phone" class="regular-text" value="<?php echo esc_attr( (string) $settings['footer_phone'] ); ?>"></td>
				</tr>
				<tr>
					<th scope="row"><label for="footer_email">E-mail de contact</label></th>
					<td><input type="email" id="footer_email" name="footer_email" class="regular-text" value="<?php echo esc_attr( (string) $settings['footer_email'] ); ?>"></td>
				</tr>
				<tr>
					<th scope="row"><label for="footer_website_url">Site web (URL &amp; libellé)</label></th>
					<td>
						<input type="url" id="footer_website_url" name="footer_website_url" class="regular-text" value="<?php echo esc_attr( (string) $settings['footer_website_url'] ); ?>" placeholder="https://cgt-fha.fr/">
						<input type="text" name="footer_website_label" class="small-text" style="width:140px;" value="<?php echo esc_attr( (string) $settings['footer_website_label'] ); ?>" placeholder="cgt-fha.fr">
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="footer_facebook_url">URL Facebook</label></th>
					<td><input type="url" id="footer_facebook_url" name="footer_facebook_url" class="large-text" value="<?php echo esc_attr( (string) $settings['footer_facebook_url'] ); ?>"></td>
				</tr>
				<tr>
					<th scope="row"><label for="default_banner_url">URL bannière d'en-tête personnalisée</label></th>
					<td>
						<input type="url" id="default_banner_url" name="default_banner_url" class="large-text" value="<?php echo esc_attr( (string) $settings['default_banner_url'] ); ?>" placeholder="Laisser vide pour utiliser la bannière UL CGT embarquée">
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="default_footer_logo_url">URL logo pied de page personnalisé</label></th>
					<td>
						<input type="url" id="default_footer_logo_url" name="default_footer_logo_url" class="large-text" value="<?php echo esc_attr( (string) $settings['default_footer_logo_url'] ); ?>" placeholder="Laisser vide pour utiliser le logo UL CGT embarqué">
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="required_capability">Qui peut accéder au Studio Mail ?</label></th>
					<td>
						<select id="required_capability" name="required_capability">
							<option value="edit_posts" <?php selected( (string) $settings['required_capability'], 'edit_posts' ); ?>>Éditeurs &amp; Administrateurs (edit_posts)</option>
							<option value="manage_options" <?php selected( (string) $settings['required_capability'], 'manage_options' ); ?>>Administrateurs uniquement (manage_options)</option>
						</select>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="github_token">GitHub Personal Access Token (optionnel)</label></th>
					<td>
						<input type="password" id="github_token" name="github_token" class="regular-text" value="<?php echo esc_attr( (string) $settings['github_token'] ); ?>" autocomplete="new-password">
						<p class="description">Inutile tant que le dépôt GitHub est public. À renseigner uniquement si le dépôt devient privé.</p>
					</td>
				</tr>
				<tr>
					<th scope="row">Désinstallation</th>
					<td>
						<label>
							<input type="checkbox" name="delete_data_on_uninstall" value="1" <?php checked( ! empty( $settings['delete_data_on_uninstall'] ) ); ?>>
							Supprimer les tables SQL lors de la désinstallation complète de l'extension
						</label>
						<p class="description">Par sécurité, les images dans <code>/wp-content/uploads/cgt-mail/</code> ne sont <strong>jamais</strong> supprimées automatiquement.</p>
					</td>
				</tr>
			</table>

			<p class="submit">
				<button type="submit" class="cgt-mail-btn cgt-mail-btn--primary">Enregistrer les réglages</button>
			</p>
		</form>

		<!-- COLONNE DROITE : MISES À JOUR GITHUB & MAINTENANCE -->
		<div class="cgt-mail-settings-side">
			<section class="cgt-mail-panel">
				<h2>Mises à jour GitHub (1 clic)</h2>
				<p class="description">Dépôt officiel : <code><?php echo esc_html( CGT_Mail_GitHub_Updater::REPO_SLUG ); ?></code> (branche <code>main</code>)</p>

				<dl class="cgt-mail-kv">
					<dt>Version locale installée</dt>
					<dd><strong><?php echo esc_html( CGT_MAIL_VERSION ); ?></strong></dd>

					<dt>Dernière version GitHub détectée</dt>
					<dd>
						<?php if ( ! empty( $github_status['remote_version'] ) ) : ?>
							<strong><?php echo esc_html( (string) $github_status['remote_version'] ); ?></strong>
							<?php if ( ! empty( $github_status['has_update'] ) ) : ?>
								<span class="cgt-mail-pill cgt-mail-pill--system">Mise à jour disponible</span>
							<?php else : ?>
								<span class="cgt-mail-pill cgt-mail-pill--ok">À jour</span>
							<?php endif; ?>
						<?php else : ?>
							<em>Non vérifiée</em>
						<?php endif; ?>
					</dd>

					<dt>Dernier contrôle</dt>
					<dd><?php echo ! empty( $github_status['checked_at'] ) ? esc_html( (string) $github_status['checked_at'] ) : '—'; ?></dd>
				</dl>

				<?php if ( ! empty( $github_status['error'] ) ) : ?>
					<p class="cgt-mail-error-inline">Erreur : <?php echo esc_html( (string) $github_status['error'] ); ?></p>
				<?php endif; ?>

				<div class="cgt-mail-btn-stack">
					<a href="<?php echo esc_url( $check_update_url ); ?>" class="cgt-mail-btn cgt-mail-btn--outline">
						🔄 Vérifier les mises à jour maintenant
					</a>
					<?php if ( ! empty( $github_status['has_update'] ) ) : ?>
						<a href="<?php echo esc_url( $upgrade_url ); ?>" class="cgt-mail-btn cgt-mail-btn--primary">
							⬆ Mettre à jour vers v<?php echo esc_html( (string) $github_status['remote_version'] ); ?>
						</a>
					<?php endif; ?>
				</div>
			</section>

			<section class="cgt-mail-panel">
				<h2>Modèles système UL CGT</h2>
				<p>Si vous souhaitez restaurer les 10 modèles de départ d'origine (ex. après avoir changé vos coordonnées par défaut), cliquez ci-dessous. Vos mails de travail et modèles personnalisés ne sont jamais touchés.</p>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" onsubmit="return confirm('Réinitialiser les modèles système UL CGT avec vos réglages actuels ?');">
					<input type="hidden" name="action" value="cgt_mail_reset_templates">
					<?php wp_nonce_field( 'cgt_mail_reset_templates', 'cgt_mail_reset_nonce' ); ?>
					<button type="submit" class="cgt-mail-btn cgt-mail-btn--ghost">Réinitialiser les modèles système</button>
				</form>
			</section>

			<section class="cgt-mail-panel">
				<h2>État des ponts lecture seule</h2>
				<ul class="cgt-mail-bridge-list">
					<li>
						<strong>Calendrier (<code>cgt-wp-calendar</code>) :</strong>
						<?php echo CGT_Mail_Bridge_Calendar::is_available() ? '<span class="cgt-mail-pill cgt-mail-pill--ok">Actif</span>' : '<span class="cgt-mail-pill">Non détecté</span>'; ?>
					</li>
					<li>
						<strong>Actualités &amp; Tracts (Articles WP) :</strong>
						<span class="cgt-mail-pill cgt-mail-pill--ok">Actif</span>
					</li>
					<li>
						<strong>Sondages &amp; Inscriptions (<code>cgt-wp-sondages</code>) :</strong>
						<?php echo CGT_Mail_Bridge_Sondages::is_available() ? '<span class="cgt-mail-pill cgt-mail-pill--ok">Actif</span>' : '<span class="cgt-mail-pill">Non détecté</span>'; ?>
					</li>
				</ul>
			</section>
		</div>
	</div>
</div>
