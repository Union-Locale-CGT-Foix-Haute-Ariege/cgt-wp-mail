<?php
/**
 * Vue Tableau de bord — Mes Mails de travail & Modèles de départ.
 *
 * Variables disponibles : $mails (array), $templates (array).
 *
 * @package CGT_WP_Mail
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$msg = isset( $_GET['cgt_mail_msg'] ) ? sanitize_key( (string) $_GET['cgt_mail_msg'] ) : '';
?>
<div class="wrap cgt-mail-dash">
	<div class="cgt-mail-dash__header">
		<div>
			<h1 class="cgt-mail-dash__title">
				<span class="cgt-mail-dash__badge">UL CGT</span>
				Studio Mail — Union Locale Foix Haute-Ariège
			</h1>
			<p class="cgt-mail-dash__subtitle">
				Créez, modifiez et copiez vos e-mails HTML prêts pour le mode <code>&lt;&gt; Code source</code> de Roundcube.
			</p>
		</div>
		<div class="cgt-mail-dash__actions">
			<a href="<?php echo esc_url( admin_url( 'admin.php?page=cgt-mail-studio' ) ); ?>" class="cgt-mail-btn cgt-mail-btn--primary">
				+ Nouveau mail vierge
			</a>
			<?php if ( current_user_can( 'manage_options' ) ) : ?>
				<a href="<?php echo esc_url( admin_url( 'admin.php?page=cgt-mail-settings' ) ); ?>" class="cgt-mail-btn cgt-mail-btn--ghost">
					Réglages &amp; Mises à jour
				</a>
			<?php endif; ?>
		</div>
	</div>

	<?php if ( 'duplicated' === $msg ) : ?>
		<div class="notice notice-success is-dismissible"><p>Document dupliqué avec succès.</p></div>
	<?php elseif ( 'deleted' === $msg ) : ?>
		<div class="notice notice-info is-dismissible"><p>Document supprimé.</p></div>
	<?php endif; ?>

	<!-- SECTION 1 : MES MAILS DE TRAVAIL -->
	<section class="cgt-mail-dash__section">
		<div class="cgt-mail-dash__section-head">
			<h2>Mes Mails de travail <span class="cgt-mail-dash__count"><?php echo count( $mails ); ?></span></h2>
			<p>Vos mails récurrents ou ponctuels (Décision CE, Convocation, Agenda…). Ouvrez-les pour modifier quelques lignes et copier le HTML en 1 clic.</p>
		</div>

		<?php if ( empty( $mails ) ) : ?>
			<div class="cgt-mail-empty">
				<p>Aucun mail de travail enregistré pour le moment. Cliquez sur un <strong>Modèle de départ</strong> ci-dessous ou sur <strong>+ Nouveau mail vierge</strong> pour démarrer.</p>
			</div>
		<?php else : ?>
			<div class="cgt-mail-grid">
				<?php foreach ( $mails as $mail ) : ?>
					<?php
					$doc_id     = (int) $mail['id'];
					$studio_url = admin_url( 'admin.php?page=cgt-mail-studio&doc_id=' . $doc_id );
					$dup_url    = wp_nonce_url( admin_url( 'admin-post.php?action=cgt_mail_duplicate_doc&doc_id=' . $doc_id ), 'cgt_mail_dup_' . $doc_id );
					$del_url    = wp_nonce_url( admin_url( 'admin-post.php?action=cgt_mail_delete_doc&doc_id=' . $doc_id ), 'cgt_mail_del_' . $doc_id );
					$updated    = ! empty( $mail['updated_at'] ) ? wp_date( 'd/m/Y à H:i', strtotime( (string) $mail['updated_at'] ) ?: time() ) : '';
					?>
					<article class="cgt-mail-card">
						<div class="cgt-mail-card__body">
							<div class="cgt-mail-card__meta">
								<span class="cgt-mail-pill cgt-mail-pill--mail">Mail de travail</span>
								<span class="cgt-mail-card__date">Modifié le <?php echo esc_html( $updated ); ?></span>
							</div>
							<h3 class="cgt-mail-card__title">
								<a href="<?php echo esc_url( $studio_url ); ?>"><?php echo esc_html( (string) $mail['title'] ); ?></a>
							</h3>
							<?php if ( ! empty( $mail['subject'] ) ) : ?>
								<p class="cgt-mail-card__subject"><strong>Objet :</strong> <?php echo esc_html( (string) $mail['subject'] ); ?></p>
							<?php endif; ?>
							<p class="cgt-mail-card__blocks"><?php echo count( $mail['blocks'] ); ?> bloc(s) déverrouillé(s)</p>
						</div>
						<div class="cgt-mail-card__footer">
							<a href="<?php echo esc_url( $studio_url ); ?>" class="cgt-mail-btn cgt-mail-btn--primary cgt-mail-btn--sm">Ouvrir dans le Studio</a>
							<button type="button" class="cgt-mail-btn cgt-mail-btn--outline cgt-mail-btn--sm js-cgt-copy-html" data-html-id="cgt-html-<?php echo $doc_id; ?>">
								&lt;/&gt; Copier HTML
							</button>
							<a href="<?php echo esc_url( $dup_url ); ?>" class="cgt-mail-btn cgt-mail-btn--ghost cgt-mail-btn--sm" title="Dupliquer">Dupliquer</a>
							<a href="<?php echo esc_url( $del_url ); ?>" class="cgt-mail-btn cgt-mail-btn--danger-ghost cgt-mail-btn--sm" onclick="return confirm('Supprimer ce mail de travail ? (Vos images dans la médiathèque restent intactes.)');">Supprimer</a>
							<textarea id="cgt-html-<?php echo $doc_id; ?>" class="screen-reader-text" readonly><?php echo esc_textarea( (string) $mail['compiled_html'] ); ?></textarea>
						</div>
					</article>
				<?php endforeach; ?>
			</div>
		<?php endif; ?>
	</section>

	<!-- SECTION 2 : MODÈLES DE DÉPART -->
	<section class="cgt-mail-dash__section">
		<div class="cgt-mail-dash__section-head">
			<h2>Modèles de départ &amp; Modèles personnalisés <span class="cgt-mail-dash__count"><?php echo count( $templates ); ?></span></h2>
			<p>Tous les modèles sont 100 % composés de blocs standards déverrouillés : chaque bloc peut être édité, déplacé, dupliqué ou supprimé librement.</p>
		</div>

		<div class="cgt-mail-grid cgt-mail-grid--templates">
			<?php foreach ( $templates as $tpl ) : ?>
				<?php
				$tpl_id     = (int) $tpl['id'];
				$use_url    = wp_nonce_url( admin_url( 'admin-post.php?action=cgt_mail_create_from_template&template_id=' . $tpl_id ), 'cgt_mail_use_tpl_' . $tpl_id );
				$edit_url   = admin_url( 'admin.php?page=cgt-mail-studio&doc_id=' . $tpl_id );
				$del_url    = wp_nonce_url( admin_url( 'admin-post.php?action=cgt_mail_delete_doc&doc_id=' . $tpl_id ), 'cgt_mail_del_' . $tpl_id );
				$is_system  = ! empty( $tpl['is_system_template'] );
				?>
				<article class="cgt-mail-card cgt-mail-card--template">
					<div class="cgt-mail-card__body">
						<div class="cgt-mail-card__meta">
							<?php if ( $is_system ) : ?>
								<span class="cgt-mail-pill cgt-mail-pill--system">Modèle UL CGT</span>
							<?php else : ?>
								<span class="cgt-mail-pill cgt-mail-pill--custom">Modèle perso</span>
							<?php endif; ?>
							<span class="cgt-mail-card__date"><?php echo count( $tpl['blocks'] ); ?> blocs</span>
						</div>
						<h3 class="cgt-mail-card__title"><?php echo esc_html( (string) $tpl['title'] ); ?></h3>
						<?php if ( ! empty( $tpl['subject'] ) ) : ?>
							<p class="cgt-mail-card__subject"><?php echo esc_html( (string) $tpl['subject'] ); ?></p>
						<?php endif; ?>
					</div>
					<div class="cgt-mail-card__footer">
						<a href="<?php echo esc_url( $use_url ); ?>" class="cgt-mail-btn cgt-mail-btn--primary cgt-mail-btn--sm">Utiliser ce modèle</a>
						<a href="<?php echo esc_url( $edit_url ); ?>" class="cgt-mail-btn cgt-mail-btn--ghost cgt-mail-btn--sm">Modifier</a>
						<?php if ( ! $is_system ) : ?>
							<a href="<?php echo esc_url( $del_url ); ?>" class="cgt-mail-btn cgt-mail-btn--danger-ghost cgt-mail-btn--sm" onclick="return confirm('Supprimer ce modèle personnalisé ?');">Supprimer</a>
						<?php endif; ?>
					</div>
				</article>
			<?php endforeach; ?>
		</div>
	</section>
</div>

<script>
(function() {
	document.querySelectorAll('.js-cgt-copy-html').forEach(function(btn) {
		btn.addEventListener('click', function() {
			var ta = document.getElementById(btn.getAttribute('data-html-id'));
			if (!ta) return;
			var html = ta.value || '';
			if (navigator.clipboard && navigator.clipboard.writeText) {
				navigator.clipboard.writeText(html).then(function() {
					var old = btn.textContent;
					btn.textContent = '✓ HTML copié !';
					setTimeout(function() { btn.textContent = old; }, 2000);
				});
			} else {
				ta.classList.remove('screen-reader-text');
				ta.select();
				document.execCommand('copy');
				ta.classList.add('screen-reader-text');
				var old2 = btn.textContent;
				btn.textContent = '✓ HTML copié !';
				setTimeout(function() { btn.textContent = old2; }, 2000);
			}
		});
	});
})();
</script>
