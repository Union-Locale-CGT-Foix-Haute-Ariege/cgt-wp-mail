<?php
/**
 * Contrôleur d'administration WordPress : Tableau de bord, Studio Plein Écran & Réglages.
 *
 * @package CGT_WP_Mail
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class CGT_Mail_Admin {

	private static string $hook_dashboard = '';
	private static string $hook_studio    = '';
	private static string $hook_settings  = '';

	/**
	 * Enregistre les menus, assets isolés et actions admin_post.
	 */
	public static function init(): void {
		add_action( 'admin_menu', array( __CLASS__, 'register_menus' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue_assets' ) );
		add_filter( 'admin_body_class', array( __CLASS__, 'add_studio_body_class' ) );

		add_action( 'admin_post_cgt_mail_create_from_template', array( __CLASS__, 'handle_create_from_template' ) );
		add_action( 'admin_post_cgt_mail_duplicate_doc', array( __CLASS__, 'handle_duplicate_doc' ) );
		add_action( 'admin_post_cgt_mail_delete_doc', array( __CLASS__, 'handle_delete_doc' ) );
		add_action( 'admin_post_cgt_mail_save_settings', array( __CLASS__, 'handle_save_settings' ) );
		add_action( 'admin_post_cgt_mail_reset_templates', array( __CLASS__, 'handle_reset_templates' ) );
	}

	/**
	 * Déclare le menu « Mails UL CGT » et ses sous-menus.
	 */
	public static function register_menus(): void {
		$cap = CGT_Mail_Plugin::get_required_capability();

		self::$hook_dashboard = (string) add_menu_page(
			'Mails UL CGT — Tableau de bord',
			'Mails UL CGT',
			$cap,
			'cgt-mail',
			array( __CLASS__, 'render_dashboard_page' ),
			'dashicons-email-alt2',
			26
		);

		add_submenu_page(
			'cgt-mail',
			'Tableau de bord — Mails UL CGT',
			'Tableau de bord',
			$cap,
			'cgt-mail',
			array( __CLASS__, 'render_dashboard_page' )
		);

		self::$hook_studio = (string) add_submenu_page(
			'cgt-mail',
			'Studio Mail — UL CGT',
			'Ouvrir le Studio',
			$cap,
			'cgt-mail-studio',
			array( __CLASS__, 'render_studio_page' )
		);

		self::$hook_settings = (string) add_submenu_page(
			'cgt-mail',
			'Réglages — Mails UL CGT',
			'Réglages',
			'manage_options',
			'cgt-mail-settings',
			array( __CLASS__, 'render_settings_page' )
		);
	}

	/**
	 * Ajoute une classe CSS explicite sur <body> pour isoler le Studio Plein Écran de la barre WordPress.
	 */
	public static function add_studio_body_class( string $classes ): string {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( null !== $screen && '' !== self::$hook_studio && $screen->id === self::$hook_studio ) {
			$classes .= ' cgt-mail-studio-screen';
		}
		return $classes;
	}

	/**
	 * Charge CSS & JS uniquement sur les écrans de cgt-wp-mail (zéro fuite ailleurs).
	 */
	public static function enqueue_assets( string $hook_suffix ): void {
		if ( $hook_suffix === self::$hook_dashboard || $hook_suffix === self::$hook_settings ) {
			wp_enqueue_style(
				'cgt-mail-dashboard',
				CGT_MAIL_URL . 'assets/css/cgt-mail-dashboard.css',
				array(),
				CGT_MAIL_VERSION
			);
		}

		if ( $hook_suffix === self::$hook_studio ) {
			wp_enqueue_style(
				'cgt-mail-studio',
				CGT_MAIL_URL . 'assets/css/cgt-mail-studio.css',
				array(),
				CGT_MAIL_VERSION
			);

			wp_enqueue_script(
				'cgt-mail-sortable',
				CGT_MAIL_URL . 'assets/vendor/sortable.min.js',
				array(),
				'1.15.6',
				true
			);

			$deps = array( 'cgt-mail-sortable' );
			wp_enqueue_script( 'cgt-mail-studio-app', CGT_MAIL_URL . 'assets/js/studio-app.js', $deps, CGT_MAIL_VERSION, true );
			wp_enqueue_script( 'cgt-mail-studio-canvas', CGT_MAIL_URL . 'assets/js/studio-canvas.js', array( 'cgt-mail-studio-app' ), CGT_MAIL_VERSION, true );
			wp_enqueue_script( 'cgt-mail-studio-toolbar', CGT_MAIL_URL . 'assets/js/studio-toolbar.js', array( 'cgt-mail-studio-canvas' ), CGT_MAIL_VERSION, true );
			wp_enqueue_script( 'cgt-mail-studio-drawers', CGT_MAIL_URL . 'assets/js/studio-drawers.js', array( 'cgt-mail-studio-toolbar' ), CGT_MAIL_VERSION, true );
			wp_enqueue_script( 'cgt-mail-studio-export', CGT_MAIL_URL . 'assets/js/studio-export.js', array( 'cgt-mail-studio-drawers' ), CGT_MAIL_VERSION, true );
		}
	}

	/**
	 * Affiche le Tableau de bord (Mes Mails de travail & Modèles de départ).
	 */
	public static function render_dashboard_page(): void {
		if ( ! current_user_can( CGT_Mail_Plugin::get_required_capability() ) ) {
			wp_die( 'Accès refusé.', 403 );
		}

		// Assure que les médias/modèles de base existent même si activé via copie FTP.
		$templates = CGT_Mail_DB::get_documents( 'template', '', 100 );
		if ( empty( $templates ) ) {
			CGT_Mail_Media_Manager::seed_default_media();
			CGT_Mail_Templates::seed_system_templates( false );
			CGT_Mail_Templates::seed_default_saved_blocks();
			$templates = CGT_Mail_DB::get_documents( 'template', '', 100 );
		}

		$mails = CGT_Mail_DB::get_documents( 'mail', '', 100 );

		require CGT_MAIL_PATH . 'templates/admin-dashboard.php';
	}

	/**
	 * Affiche le Studio Plein Écran (« Canva-like »).
	 */
	public static function render_studio_page(): void {
		if ( ! current_user_can( CGT_Mail_Plugin::get_required_capability() ) ) {
			wp_die( 'Accès refusé.', 403 );
		}

		$doc_id = isset( $_GET['doc_id'] ) ? absint( $_GET['doc_id'] ) : 0;
		$doc    = $doc_id > 0 ? CGT_Mail_DB::get_document( $doc_id ) : null;

		if ( null === $doc ) {
			// Crée automatiquement un document de travail basé sur le modèle vierge UL CGT.
			$starter = CGT_Mail_DB::get_document_by_slug( 'vierge-ul-cgt' );
			if ( null === $starter ) {
				CGT_Mail_Media_Manager::seed_default_media();
				CGT_Mail_Templates::seed_system_templates( false );
				CGT_Mail_Templates::seed_default_saved_blocks();
				$starter = CGT_Mail_DB::get_document_by_slug( 'vierge-ul-cgt' );
			}

			$new_id = CGT_Mail_DB::save_document(
				array(
					'doc_type'        => 'mail',
					'title'           => 'Nouveau mail — ' . wp_date( 'd/m/Y' ),
					'subject'         => '[UL CGT Foix Haute-Ariège] ',
					'preheader'       => '',
					'canvas_settings' => CGT_Mail_DB::default_canvas_settings(),
					'blocks'          => is_array( $starter['blocks'] ?? null ) ? $starter['blocks'] : array(),
				)
			);
			$doc = CGT_Mail_DB::get_document( $new_id );
		}

		$studio_config = array(
			'restUrl'         => esc_url_raw( rest_url( CGT_Mail_REST_API::REST_NAMESPACE ) ),
			'nonce'           => wp_create_nonce( 'wp_rest' ),
			'dashboardUrl'    => admin_url( 'admin.php?page=cgt-mail' ),
			'studioBaseUrl'   => admin_url( 'admin.php?page=cgt-mail-studio' ),
			'document'        => $doc,
			'palette'         => CGT_Mail_Plugin::get_official_palette(),
			'settings'        => CGT_Mail_Plugin::get_settings(),
			'defaultHeader'   => CGT_Mail_Templates::get_default_header_banner_block(),
			'defaultSig'      => CGT_Mail_Templates::get_default_signature_block(),
			'defaultFooter'   => CGT_Mail_Templates::get_default_footer_block(),
			'agendaIcons'     => CGT_Mail_Media_Manager::get_agenda_icons_catalog(),
			'bridges'         => array(
				'calendar' => CGT_Mail_Bridge_Calendar::is_available(),
				'posts'    => true,
				'sondages' => CGT_Mail_Bridge_Sondages::is_available(),
			),
		);

		require CGT_MAIL_PATH . 'templates/admin-studio.php';
	}

	/**
	 * Affiche la page Réglages & Mises à jour GitHub.
	 */
	public static function render_settings_page(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'Accès refusé.', 403 );
		}

		$settings      = CGT_Mail_Plugin::get_settings();
		$github_status = CGT_Mail_GitHub_Updater::get_status();

		require CGT_MAIL_PATH . 'templates/admin-settings.php';
	}

	/**
	 * Crée un nouveau mail de travail à partir d'un modèle et ouvre le Studio.
	 */
	public static function handle_create_from_template(): void {
		if ( ! current_user_can( CGT_Mail_Plugin::get_required_capability() ) ) {
			wp_die( 'Accès refusé.', 403 );
		}
		$tpl_id = absint( $_GET['template_id'] ?? 0 );
		check_admin_referer( 'cgt_mail_use_tpl_' . $tpl_id );

		$tpl = CGT_Mail_DB::get_document( $tpl_id );
		if ( null === $tpl ) {
			wp_safe_redirect( admin_url( 'admin.php?page=cgt-mail' ) );
			exit;
		}

		$new_id = CGT_Mail_DB::duplicate_document( $tpl_id, 'mail', $tpl['title'] . ' — ' . wp_date( 'd/m/Y' ) );
		wp_safe_redirect( admin_url( 'admin.php?page=cgt-mail-studio&doc_id=' . $new_id ) );
		exit;
	}

	/**
	 * Duplique un mail ou modèle depuis le tableau de bord.
	 */
	public static function handle_duplicate_doc(): void {
		if ( ! current_user_can( CGT_Mail_Plugin::get_required_capability() ) ) {
			wp_die( 'Accès refusé.', 403 );
		}
		$doc_id = absint( $_GET['doc_id'] ?? 0 );
		check_admin_referer( 'cgt_mail_dup_' . $doc_id );

		$doc = CGT_Mail_DB::get_document( $doc_id );
		if ( null !== $doc ) {
			CGT_Mail_DB::duplicate_document( $doc_id, (string) $doc['doc_type'] );
		}

		wp_safe_redirect( add_query_arg( 'cgt_mail_msg', 'duplicated', admin_url( 'admin.php?page=cgt-mail' ) ) );
		exit;
	}

	/**
	 * Supprime un mail ou modèle personnalisé depuis le tableau de bord.
	 */
	public static function handle_delete_doc(): void {
		if ( ! current_user_can( CGT_Mail_Plugin::get_required_capability() ) ) {
			wp_die( 'Accès refusé.', 403 );
		}
		$doc_id = absint( $_GET['doc_id'] ?? 0 );
		check_admin_referer( 'cgt_mail_del_' . $doc_id );

		CGT_Mail_DB::delete_document( $doc_id );

		wp_safe_redirect( add_query_arg( 'cgt_mail_msg', 'deleted', admin_url( 'admin.php?page=cgt-mail' ) ) );
		exit;
	}

	/**
	 * Enregistre les réglages de la page Réglages.
	 */
	public static function handle_save_settings(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'Accès refusé.', 403 );
		}
		check_admin_referer( 'cgt_mail_save_settings', 'cgt_mail_settings_nonce' );

		// phpcs:ignore WordPress.Security.NonceVerification.Missing
		CGT_Mail_Plugin::save_settings( wp_unslash( $_POST ) );

		wp_safe_redirect( add_query_arg( 'cgt_mail_saved', '1', admin_url( 'admin.php?page=cgt-mail-settings' ) ) );
		exit;
	}

	/**
	 * Réinitialise les 10 starter templates système sans toucher aux mails de travail ni aux modèles personnalisés.
	 */
	public static function handle_reset_templates(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'Accès refusé.', 403 );
		}
		check_admin_referer( 'cgt_mail_reset_templates', 'cgt_mail_reset_nonce' );

		CGT_Mail_Media_Manager::seed_default_media();
		CGT_Mail_Templates::seed_system_templates( true );

		wp_safe_redirect( add_query_arg( 'cgt_mail_reset', '1', admin_url( 'admin.php?page=cgt-mail-settings' ) ) );
		exit;
	}
}
