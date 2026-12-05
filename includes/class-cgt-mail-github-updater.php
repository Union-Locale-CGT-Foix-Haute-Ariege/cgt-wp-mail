<?php
/**
 * Auto-mise à jour WordPress en 1 clic depuis GitHub (branche main)
 * + contrôle manuel dans Réglages et sur la ligne Extensions.
 *
 * Dépôt cible : https://github.com/Union-Locale-CGT-Foix-Haute-Ariege/cgt-wp-mail
 *
 * @package CGT_WP_Mail
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class CGT_Mail_GitHub_Updater {

	public const REPO_SLUG         = 'Union-Locale-CGT-Foix-Haute-Ariege/cgt-wp-mail';
	public const REPO_BRANCH       = 'main';
	public const RAW_PLUGIN_URL    = 'https://raw.githubusercontent.com/Union-Locale-CGT-Foix-Haute-Ariege/cgt-wp-mail/main/cgt-wp-mail.php';
	public const ZIP_PACKAGE_URL   = 'https://github.com/Union-Locale-CGT-Foix-Haute-Ariege/cgt-wp-mail/archive/refs/heads/main.zip';
	public const REPO_WEB_URL      = 'https://github.com/Union-Locale-CGT-Foix-Haute-Ariege/cgt-wp-mail';
	public const TRANSIENT_KEY     = 'cgt_mail_github_update_check';
	public const OPTION_LAST_CHECK = 'cgt_mail_github_last_check';
	public const CACHE_TTL         = 21600; // 6 heures

	/**
	 * Enregistre les hooks WordPress de mise à jour.
	 */
	public static function init(): void {
		add_filter( 'pre_set_site_transient_update_plugins', array( __CLASS__, 'check_for_update' ) );
		add_filter( 'site_transient_update_plugins', array( __CLASS__, 'inject_cached_update' ) );
		add_filter( 'plugins_api', array( __CLASS__, 'plugin_info' ), 20, 3 );
		add_filter( 'upgrader_source_selection', array( __CLASS__, 'fix_extracted_folder_name' ), 10, 4 );
		add_action( 'upgrader_process_complete', array( __CLASS__, 'purge_cache_after_upgrade' ), 10, 2 );
		add_filter( 'plugin_action_links_' . CGT_MAIL_BASENAME, array( __CLASS__, 'add_plugin_action_links' ) );
		add_action( 'admin_post_cgt_mail_check_update', array( __CLASS__, 'handle_manual_check' ) );
		add_action( 'admin_notices', array( __CLASS__, 'render_manual_check_notice' ) );
		add_filter( 'http_request_args', array( __CLASS__, 'maybe_add_auth_header_for_zip' ), 10, 2 );
	}

	/**
	 * Lit la version distante depuis cgt-wp-mail.php sur GitHub main (avec cache transient 6h).
	 *
	 * @return array<string, mixed>
	 */
	public static function fetch_remote_status( bool $force = false ): array {
		if ( ! $force ) {
			$cached = get_transient( self::TRANSIENT_KEY );
			if ( is_array( $cached ) ) {
				return $cached;
			}
		}

		$args = array(
			'timeout' => 10,
			'headers' => array(
				'User-Agent' => 'cgt-wp-mail/' . CGT_MAIL_VERSION . '; ' . home_url( '/' ),
				'Accept'     => 'text/plain',
			),
		);

		$token = self::get_github_token();
		if ( '' !== $token ) {
			$args['headers']['Authorization'] = 'token ' . $token;
		}

		$response = wp_remote_get( self::RAW_PLUGIN_URL, $args );
		$status   = array(
			'checked_at'     => current_time( 'mysql' ),
			'local_version'  => CGT_MAIL_VERSION,
			'remote_version' => '',
			'has_update'     => false,
			'package_url'    => self::ZIP_PACKAGE_URL,
			'error'          => '',
		);

		if ( is_wp_error( $response ) ) {
			$status['error'] = $response->get_error_message();
		} else {
			$code = (int) wp_remote_retrieve_response_code( $response );
			$body = (string) wp_remote_retrieve_body( $response );
			if ( 200 !== $code ) {
				$status['error'] = sprintf( 'GitHub a répondu HTTP %d.', $code );
			} elseif ( preg_match( '/^\s*\*\s*Version:\s*([0-9]+\.[0-9]+(?:\.[0-9]+)?(?:-[a-zA-Z0-9\.-]+)?)/m', $body, $m ) ) {
				$remote                   = trim( $m[1] );
				$status['remote_version'] = $remote;
				$status['has_update']     = version_compare( $remote, CGT_MAIL_VERSION, '>' );
			} else {
				$status['error'] = 'Impossible de lire l\'en-tête Version: dans cgt-wp-mail.php sur GitHub.';
			}
		}

		set_transient( self::TRANSIENT_KEY, $status, '' === $status['error'] ? self::CACHE_TTL : 900 );
		update_option( self::OPTION_LAST_CHECK, $status, false );

		return $status;
	}

	/**
	 * Retourne l'état courant du dernier contrôle GitHub (pour la page Réglages).
	 *
	 * @return array<string, mixed>
	 */
	public static function get_status(): array {
		$last = get_option( self::OPTION_LAST_CHECK, array() );
		if ( ! is_array( $last ) || empty( $last['checked_at'] ) ) {
			return array(
				'checked_at'     => '',
				'local_version'  => CGT_MAIL_VERSION,
				'remote_version' => '',
				'has_update'     => false,
				'package_url'    => self::ZIP_PACKAGE_URL,
				'error'          => '',
			);
		}
		$last['local_version'] = CGT_MAIL_VERSION;
		if ( ! empty( $last['remote_version'] ) ) {
			$last['has_update'] = version_compare( (string) $last['remote_version'], CGT_MAIL_VERSION, '>' );
		}
		return $last;
	}

	/**
	 * Injecte la mise à jour dans le transient WordPress update_plugins.
	 *
	 * @param mixed $transient Objet transient WordPress.
	 * @return mixed
	 */
	public static function check_for_update( $transient ) {
		if ( ! is_object( $transient ) || empty( $transient->checked ) ) {
			return $transient;
		}

		$status = self::fetch_remote_status( false );
		return self::apply_status_to_transient( $transient, $status );
	}

	/**
	 * Réinjecte le résultat en cache lors de la lecture du transient update_plugins.
	 *
	 * @param mixed $transient Objet transient WordPress.
	 * @return mixed
	 */
	public static function inject_cached_update( $transient ) {
		if ( ! is_object( $transient ) ) {
			return $transient;
		}
		$cached = get_transient( self::TRANSIENT_KEY );
		if ( ! is_array( $cached ) ) {
			return $transient;
		}
		return self::apply_status_to_transient( $transient, $cached );
	}

	/**
	 * Applique l'état GitHub sur l'objet transient WordPress.
	 *
	 * @param object               $transient Transient WP.
	 * @param array<string, mixed> $status    Statut GitHub.
	 */
	private static function apply_status_to_transient( object $transient, array $status ): object {
		if ( ! isset( $transient->response ) || ! is_array( $transient->response ) ) {
			$transient->response = array();
		}
		if ( ! isset( $transient->no_update ) || ! is_array( $transient->no_update ) ) {
			$transient->no_update = array();
		}

		$remote = (string) ( $status['remote_version'] ?? '' );
		if ( '' === $remote ) {
			return $transient;
		}

		$item = (object) array(
			'id'          => self::REPO_WEB_URL,
			'slug'        => dirname( CGT_MAIL_BASENAME ),
			'plugin'      => CGT_MAIL_BASENAME,
			'new_version' => $remote,
			'url'         => self::REPO_WEB_URL,
			'package'     => self::ZIP_PACKAGE_URL,
			'tested'      => '6.9',
			'requires'    => '6.4',
			'requires_php'=> '8.3',
		);

		if ( version_compare( $remote, CGT_MAIL_VERSION, '>' ) ) {
			$transient->response[ CGT_MAIL_BASENAME ] = $item;
			unset( $transient->no_update[ CGT_MAIL_BASENAME ] );
		} else {
			$transient->no_update[ CGT_MAIL_BASENAME ] = $item;
			unset( $transient->response[ CGT_MAIL_BASENAME ] );
		}

		return $transient;
	}

	/**
	 * Alimente la modale WordPress « Voir les détails de la version ».
	 *
	 * @param mixed                $result Valeur initiale.
	 * @param string               $action Action plugins_api.
	 * @param object|array<mixed>  $args   Arguments API.
	 * @return mixed
	 */
	public static function plugin_info( $result, string $action, $args ) {
		if ( 'plugin_information' !== $action || ! is_object( $args ) ) {
			return $result;
		}
		if ( ( $args->slug ?? '' ) !== dirname( CGT_MAIL_BASENAME ) ) {
			return $result;
		}

		$status = self::fetch_remote_status( false );
		$ver    = ! empty( $status['remote_version'] ) ? (string) $status['remote_version'] : CGT_MAIL_VERSION;

		return (object) array(
			'name'          => 'CGT Foix Haute-Ariège — Studio Mail',
			'slug'          => dirname( CGT_MAIL_BASENAME ),
			'version'       => $ver,
			'author'        => '<a href="https://cgt-fha.fr/">Union Locale CGT Foix Haute-Ariège</a>',
			'homepage'      => self::REPO_WEB_URL,
			'requires'      => '6.4',
			'tested'        => '6.9',
			'requires_php'  => '8.3',
			'download_link' => self::ZIP_PACKAGE_URL,
			'sections'      => array(
				'description' => '<p>Studio visuel de création d\'e-mails HTML (« Canva-like » déverrouillé), médiathèque mail dédiée et ponts lecture seule (Calendrier, Actualités, Sondages) prêt pour Roundcube.</p>',
				'changelog'   => '<p>Consultez l\'historique complet des commits sur <a href="' . esc_url( self::REPO_WEB_URL ) . '" target="_blank" rel="noopener">GitHub</a>.</p>',
			),
		);
	}

	/**
	 * Renomme impérativement le dossier extrait cgt-wp-mail-main/ vers le vrai dossier du plugin.
	 *
	 * @param string|WP_Error      $source        Chemin extrait.
	 * @param string               $remote_source Dossier temporaire.
	 * @param WP_Upgrader          $upgrader      Instance WP_Upgrader.
	 * @param array<string, mixed> $hook_extra    Métadonnées.
	 * @return string|WP_Error
	 */
	public static function fix_extracted_folder_name( $source, string $remote_source, $upgrader, array $hook_extra ) {
		global $wp_filesystem;

		if ( is_wp_error( $source ) || ! is_object( $wp_filesystem ) ) {
			return $source;
		}

		$plugin_slug = dirname( CGT_MAIL_BASENAME );
		$is_our_zip  = ( isset( $hook_extra['plugin'] ) && CGT_MAIL_BASENAME === $hook_extra['plugin'] )
			|| false !== strpos( basename( untrailingslashit( $source ) ), 'cgt-wp-mail' );

		if ( ! $is_our_zip ) {
			return $source;
		}

		$corrected = trailingslashit( $remote_source ) . trailingslashit( $plugin_slug );
		if ( trailingslashit( $source ) === $corrected ) {
			return $source;
		}

		if ( $wp_filesystem->exists( $corrected ) ) {
			$wp_filesystem->delete( $corrected, true );
		}

		if ( $wp_filesystem->move( $source, $corrected, true ) ) {
			return $corrected;
		}

		return new WP_Error( 'cgt_mail_rename_failed', 'Impossible de renommer le dossier extrait GitHub vers ' . $plugin_slug . '.' );
	}

	/**
	 * Purge le cache après une mise à jour.
	 *
	 * @param WP_Upgrader          $upgrader   Instance.
	 * @param array<string, mixed> $hook_extra Infos.
	 */
	public static function purge_cache_after_upgrade( $upgrader, array $hook_extra ): void {
		if ( 'plugin' === ( $hook_extra['type'] ?? '' ) ) {
			delete_transient( self::TRANSIENT_KEY );
		}
	}

	/**
	 * Ajoute le lien rapide « Vérifier les mises à jour » dans Extensions > Extensions installées.
	 *
	 * @param array<int, string> $links Liens existants.
	 * @return array<int, string>
	 */
	public static function add_plugin_action_links( array $links ): array {
		if ( current_user_can( 'update_plugins' ) ) {
			$check_url = wp_nonce_url(
				admin_url( 'admin-post.php?action=cgt_mail_check_update&from=plugins' ),
				'cgt_mail_check_update'
			);
			$links[] = '<a href="' . esc_url( $check_url ) . '">Vérifier les mises à jour</a>';
		}

		$settings_url = admin_url( 'admin.php?page=cgt-mail-settings' );
		array_unshift( $links, '<a href="' . esc_url( $settings_url ) . '">Réglages</a>' );

		return $links;
	}

	/**
	 * Traite le clic manuel sur « Vérifier les mises à jour maintenant ».
	 */
	public static function handle_manual_check(): void {
		if ( ! current_user_can( 'update_plugins' ) ) {
			wp_die( 'Accès refusé.', 403 );
		}
		check_admin_referer( 'cgt_mail_check_update' );

		delete_transient( self::TRANSIENT_KEY );
		delete_site_transient( 'update_plugins' );
		$status = self::fetch_remote_status( true );
		wp_update_plugins();

		$from     = sanitize_key( (string) ( $_GET['from'] ?? 'settings' ) );
		$redirect = 'plugins' === $from
			? admin_url( 'plugins.php' )
			: admin_url( 'admin.php?page=cgt-mail-settings' );

		$result_flag = '' !== (string) $status['error']
			? 'error'
			: ( ! empty( $status['has_update'] ) ? 'available' : 'uptodate' );

		wp_safe_redirect( add_query_arg( 'cgt_mail_update_check', $result_flag, $redirect ) );
		exit;
	}

	/**
	 * Affiche la notice de retour après contrôle manuel GitHub.
	 */
	public static function render_manual_check_notice(): void {
		$flag = isset( $_GET['cgt_mail_update_check'] ) ? sanitize_key( (string) $_GET['cgt_mail_update_check'] ) : '';
		if ( '' === $flag ) {
			return;
		}

		$status = self::get_status();
		if ( 'available' === $flag ) {
			$upgrade_url = wp_nonce_url(
				self_admin_url( 'update.php?action=upgrade-plugin&plugin=' . rawurlencode( CGT_MAIL_BASENAME ) ),
				'upgrade-plugin_' . CGT_MAIL_BASENAME
			);
			echo '<div class="notice notice-warning is-dismissible"><p>';
			printf(
				'<strong>CGT Studio Mail :</strong> Nouvelle version <strong>%s</strong> disponible sur GitHub (installée : %s). <a class="button button-primary" style="margin-left:8px;" href="%s">Mettre à jour maintenant</a>',
				esc_html( (string) $status['remote_version'] ),
				esc_html( CGT_MAIL_VERSION ),
				esc_url( $upgrade_url )
			);
			echo '</p></div>';
		} elseif ( 'uptodate' === $flag ) {
			echo '<div class="notice notice-success is-dismissible"><p>';
			printf(
				'<strong>CGT Studio Mail :</strong> Votre extension est à jour (version <strong>%s</strong>).',
				esc_html( CGT_MAIL_VERSION )
			);
			echo '</p></div>';
		} elseif ( 'error' === $flag ) {
			echo '<div class="notice notice-error is-dismissible"><p>';
			printf(
				'<strong>CGT Studio Mail :</strong> Impossible de vérifier GitHub (%s).',
				esc_html( (string) ( $status['error'] ?: 'erreur réseau' ) )
			);
			echo '</p></div>';
		}
	}

	/**
	 * Ajoute le jeton GitHub optionnel lors du téléchargement du ZIP si configuré.
	 *
	 * @param array<string, mixed> $args Arguments HTTP.
	 * @param string               $url  URL cible.
	 * @return array<string, mixed>
	 */
	public static function maybe_add_auth_header_for_zip( array $args, string $url ): array {
		if ( false !== strpos( $url, self::REPO_SLUG ) ) {
			$token = self::get_github_token();
			if ( '' !== $token ) {
				if ( ! isset( $args['headers'] ) || ! is_array( $args['headers'] ) ) {
					$args['headers'] = array();
				}
				$args['headers']['Authorization'] = 'token ' . $token;
			}
		}
		return $args;
	}

	/**
	 * Lit le Personal Access Token GitHub optionnel depuis les réglages.
	 */
	private static function get_github_token(): string {
		$settings = CGT_Mail_Plugin::get_settings();
		return trim( (string) ( $settings['github_token'] ?? '' ) );
	}
}
