<?php
/**
 * Orchestrateur principal (singleton) de l'extension cgt-wp-mail.
 *
 * 100 % Back-Office : aucun asset ni hook public n'est chargé sur le front-office.
 *
 * @package CGT_WP_Mail
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class CGT_Mail_Plugin {

	public const OPTION_SETTINGS = 'cgt_mail_settings';

	private static ?self $instance = null;

	public static function get_instance(): self {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Valeurs par défaut des réglages globaux.
	 *
	 * @return array<string, mixed>
	 */
	public static function get_default_settings(): array {
		return array(
			'required_capability'      => 'edit_posts',
			'default_banner_url'       => '',
			'default_footer_logo_url'  => '',
			'signature_greeting'       => 'Salutations syndicales,',
			'signature_name'           => 'Florian MORGET',
			'signature_role'           => 'Secrétaire Général de l\'Union Locale CGT Foix Haute-Ariège.',
			'footer_address'           => 'Espace Sabart, 10 Av. de l\'Ayroule, 09400 Tarascon-sur-Ariège',
			'footer_phone'             => '07 60 49 64 69',
			'footer_email'             => 'union-locale@cgt-fha.fr',
			'footer_website_label'     => 'cgt-fha.fr',
			'footer_website_url'       => 'https://cgt-fha.fr/',
			'footer_facebook_url'      => 'https://www.facebook.com/profile.php?id=61552410568856',
			'github_token'             => '',
			'delete_data_on_uninstall' => 0,
		);
	}

	/**
	 * Retourne les réglages fusionnés via wp_parse_args().
	 *
	 * @return array<string, mixed>
	 */
	public static function get_settings(): array {
		$stored = get_option( self::OPTION_SETTINGS, array() );
		return wp_parse_args( is_array( $stored ) ? $stored : array(), self::get_default_settings() );
	}

	/**
	 * Enregistre les réglages assainis.
	 *
	 * @param array<string, mixed> $input Données brutes POST.
	 * @return array<string, mixed>
	 */
	public static function save_settings( array $input ): array {
		$current = self::get_settings();
		$cap     = ( isset( $input['required_capability'] ) && 'manage_options' === $input['required_capability'] )
			? 'manage_options'
			: 'edit_posts';

		$clean = array(
			'required_capability'      => $cap,
			'default_banner_url'       => esc_url_raw( trim( (string) ( $input['default_banner_url'] ?? '' ) ) ),
			'default_footer_logo_url'  => esc_url_raw( trim( (string) ( $input['default_footer_logo_url'] ?? '' ) ) ),
			'signature_greeting'       => sanitize_text_field( (string) ( $input['signature_greeting'] ?? $current['signature_greeting'] ) ),
			'signature_name'           => sanitize_text_field( (string) ( $input['signature_name'] ?? $current['signature_name'] ) ),
			'signature_role'           => sanitize_text_field( (string) ( $input['signature_role'] ?? $current['signature_role'] ) ),
			'footer_address'           => sanitize_text_field( (string) ( $input['footer_address'] ?? $current['footer_address'] ) ),
			'footer_phone'             => sanitize_text_field( (string) ( $input['footer_phone'] ?? $current['footer_phone'] ) ),
			'footer_email'             => sanitize_email( (string) ( $input['footer_email'] ?? $current['footer_email'] ) ),
			'footer_website_label'     => sanitize_text_field( (string) ( $input['footer_website_label'] ?? $current['footer_website_label'] ) ),
			'footer_website_url'       => esc_url_raw( (string) ( $input['footer_website_url'] ?? $current['footer_website_url'] ) ),
			'footer_facebook_url'      => esc_url_raw( (string) ( $input['footer_facebook_url'] ?? $current['footer_facebook_url'] ) ),
			'github_token'             => sanitize_text_field( trim( (string) ( $input['github_token'] ?? '' ) ) ),
			'delete_data_on_uninstall' => ! empty( $input['delete_data_on_uninstall'] ) ? 1 : 0,
		);

		update_option( self::OPTION_SETTINGS, $clean, false );
		return $clean;
	}

	/**
	 * Capacité WordPress requise pour accéder au Studio Mail (filtrable).
	 */
	public static function get_required_capability(): string {
		$settings = self::get_settings();
		$cap      = ( 'manage_options' === (string) ( $settings['required_capability'] ?? '' ) ) ? 'manage_options' : 'edit_posts';
		return (string) apply_filters( 'cgt_mail_allowed_capabilities', $cap );
	}

	/**
	 * Palette officielle UL CGT Foix Haute-Ariège.
	 *
	 * @return array<int, array{hex: string, label: string}>
	 */
	public static function get_official_palette(): array {
		return array(
			array( 'hex' => '#d20012', 'label' => 'Rouge CGT' ),
			array( 'hex' => '#9e000d', 'label' => 'Rouge sombre' ),
			array( 'hex' => '#1c1e21', 'label' => 'Noir doux' ),
			array( 'hex' => '#000000', 'label' => 'Noir' ),
			array( 'hex' => '#555555', 'label' => 'Gris texte' ),
			array( 'hex' => '#ffffff', 'label' => 'Blanc' ),
			array( 'hex' => '#e6e6e6', 'label' => 'Gris pastille' ),
			array( 'hex' => '#fff5f5', 'label' => 'Fond rosé clair' ),
			array( 'hex' => '#ff66c4', 'label' => 'Bordure agenda' ),
			array( 'hex' => '#1a62ff', 'label' => 'Bleu lien' ),
		);
	}

	/**
	 * Activation du plugin : crée les 4 tables SQL, dossiers médias, seed médias & modèles.
	 */
	public static function activate(): void {
		CGT_Mail_DB::install_or_upgrade();
		CGT_Mail_Media_Manager::seed_default_media();
		CGT_Mail_Templates::seed_system_templates( false );
		CGT_Mail_Templates::seed_default_saved_blocks();
	}

	/**
	 * Désactivation : purge uniquement les transients d'update, conserve 100 % des données.
	 */
	public static function deactivate(): void {
		delete_transient( CGT_Mail_GitHub_Updater::TRANSIENT_KEY );
	}

	/**
	 * Initialise les modules back-office et REST privés.
	 */
	public function init(): void {
		CGT_Mail_DB::maybe_upgrade();

		add_action( 'rest_api_init', array( 'CGT_Mail_REST_API', 'register_routes' ) );

		if ( is_admin() ) {
			CGT_Mail_Admin::init();
			CGT_Mail_GitHub_Updater::init();
		}
	}
}
