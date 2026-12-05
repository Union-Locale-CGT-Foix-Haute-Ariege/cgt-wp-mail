<?php
/**
 * Plugin Name:       CGT Foix Haute-Ariège — Studio Mail
 * Plugin URI:        https://github.com/Union-Locale-CGT-Foix-Haute-Ariege/cgt-wp-mail
 * Description:       Studio visuel de création d'e-mails HTML (« Canva-like » déverrouillé), médiathèque mail dédiée et ponts lecture seule (Calendrier, Actualités, Sondages) pour l'Union Locale CGT Foix Haute-Ariège. Génère un code HTML <table> 100 % inline CSS prêt pour Roundcube.
 * Version:           1.0.0
 * Requires at least: 6.4
 * Requires PHP:      8.3
 * Author:            Union Locale CGT Foix Haute-Ariège
 * Author URI:        https://cgt-fha.fr/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       cgt-wp-mail
 * Update URI:        https://github.com/Union-Locale-CGT-Foix-Haute-Ariege/cgt-wp-mail
 *
 * @package CGT_WP_Mail
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'CGT_MAIL_VERSION', '1.0.0' );
define( 'CGT_MAIL_DB_VERSION', '1.0.0' );
define( 'CGT_MAIL_FILE', __FILE__ );
define( 'CGT_MAIL_PATH', plugin_dir_path( __FILE__ ) );
define( 'CGT_MAIL_URL', plugin_dir_url( __FILE__ ) );
define( 'CGT_MAIL_BASENAME', plugin_basename( __FILE__ ) );

require_once CGT_MAIL_PATH . 'includes/class-cgt-mail-db.php';
require_once CGT_MAIL_PATH . 'includes/class-cgt-mail-media-manager.php';
require_once CGT_MAIL_PATH . 'includes/class-cgt-mail-compiler.php';
require_once CGT_MAIL_PATH . 'includes/class-cgt-mail-templates.php';
require_once CGT_MAIL_PATH . 'includes/bridges/class-cgt-mail-bridge-calendar.php';
require_once CGT_MAIL_PATH . 'includes/bridges/class-cgt-mail-bridge-posts.php';
require_once CGT_MAIL_PATH . 'includes/bridges/class-cgt-mail-bridge-sondages.php';
require_once CGT_MAIL_PATH . 'includes/class-cgt-mail-rest-api.php';
require_once CGT_MAIL_PATH . 'includes/class-cgt-mail-github-updater.php';
require_once CGT_MAIL_PATH . 'includes/class-cgt-mail-admin.php';
require_once CGT_MAIL_PATH . 'includes/class-cgt-mail-plugin.php';

register_activation_hook( CGT_MAIL_FILE, array( 'CGT_Mail_Plugin', 'activate' ) );
register_deactivation_hook( CGT_MAIL_FILE, array( 'CGT_Mail_Plugin', 'deactivate' ) );

add_action(
	'plugins_loaded',
	static function (): void {
		CGT_Mail_Plugin::get_instance()->init();
	}
);
