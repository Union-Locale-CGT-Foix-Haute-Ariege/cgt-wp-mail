<?php
/**
 * Nettoyage contrôlé lors de la désinstallation de cgt-wp-mail.
 *
 * Règle d'or : les images stockées dans /wp-content/uploads/cgt-mail/ ne sont
 * JAMAIS supprimées automatiquement afin de ne jamais casser les images des
 * e-mails déjà envoyés via Roundcube ou un client mail.
 *
 * @package CGT_WP_Mail
 */

declare(strict_types=1);

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

// Purge toujours les transients de mise à jour GitHub.
delete_transient( 'cgt_mail_github_update_check' );
delete_transient( 'cgt_mail_github_update_error' );
delete_option( 'cgt_mail_github_last_check' );

$settings = get_option( 'cgt_mail_settings', array() );
$delete_data = is_array( $settings ) && ! empty( $settings['delete_data_on_uninstall'] );

if ( $delete_data ) {
	global $wpdb;

	$tables = array(
		$wpdb->prefix . 'cgt_mail_documents',
		$wpdb->prefix . 'cgt_mail_saved_blocks',
		$wpdb->prefix . 'cgt_mail_media_folders',
		$wpdb->prefix . 'cgt_mail_media_items',
	);

	foreach ( $tables as $table ) {
		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery.SchemaChange
		$wpdb->query( "DROP TABLE IF EXISTS `{$table}`" );
	}

	delete_option( 'cgt_mail_settings' );
	delete_option( 'cgt_mail_db_version' );
}
