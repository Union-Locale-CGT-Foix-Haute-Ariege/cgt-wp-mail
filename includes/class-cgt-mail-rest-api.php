<?php
/**
 * API REST privée interne du Studio Mail (/wp-json/cgt-mail/v1/*).
 *
 * Toutes les routes exigent une session authentifiée disposant de la capacité
 * configurée (edit_posts par défaut ou manage_options) et la protection CSRF
 * native WordPress REST via X-WP-Nonce. Aucune route anonyme n'est exposée.
 *
 * @package CGT_WP_Mail
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class CGT_Mail_REST_API {

	public const REST_NAMESPACE = 'cgt-mail/v1';

	/**
	 * Enregistre toutes les routes REST internes.
	 */
	public static function register_routes(): void {
		$perm = array( __CLASS__, 'check_permission' );

		// Documents (mails & modèles).
		register_rest_route(
			self::REST_NAMESPACE,
			'/documents',
			array(
				array(
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => array( __CLASS__, 'list_documents' ),
					'permission_callback' => $perm,
				),
				array(
					'methods'             => WP_REST_Server::CREATABLE,
					'callback'            => array( __CLASS__, 'save_document' ),
					'permission_callback' => $perm,
				),
			)
		);

		register_rest_route(
			self::REST_NAMESPACE,
			'/documents/(?P<id>\d+)',
			array(
				array(
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => array( __CLASS__, 'get_document' ),
					'permission_callback' => $perm,
				),
				array(
					'methods'             => WP_REST_Server::EDITABLE,
					'callback'            => array( __CLASS__, 'save_document' ),
					'permission_callback' => $perm,
				),
				array(
					'methods'             => WP_REST_Server::DELETABLE,
					'callback'            => array( __CLASS__, 'delete_document' ),
					'permission_callback' => $perm,
				),
			)
		);

		register_rest_route(
			self::REST_NAMESPACE,
			'/documents/(?P<id>\d+)/duplicate',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( __CLASS__, 'duplicate_document' ),
				'permission_callback' => $perm,
			)
		);

		register_rest_route(
			self::REST_NAMESPACE,
			'/documents/(?P<id>\d+)/save-as-template',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( __CLASS__, 'save_as_template' ),
				'permission_callback' => $perm,
			)
		);

		// Compilateur HTML Roundcube / Document complet / Texte brut.
		register_rest_route(
			self::REST_NAMESPACE,
			'/compile',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( __CLASS__, 'compile_html' ),
				'permission_callback' => $perm,
			)
		);

		// Blocs favoris.
		register_rest_route(
			self::REST_NAMESPACE,
			'/saved-blocks',
			array(
				array(
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => array( __CLASS__, 'list_saved_blocks' ),
					'permission_callback' => $perm,
				),
				array(
					'methods'             => WP_REST_Server::CREATABLE,
					'callback'            => array( __CLASS__, 'create_saved_block' ),
					'permission_callback' => $perm,
				),
			)
		);

		register_rest_route(
			self::REST_NAMESPACE,
			'/saved-blocks/(?P<id>\d+)',
			array(
				'methods'             => WP_REST_Server::DELETABLE,
				'callback'            => array( __CLASS__, 'delete_saved_block' ),
				'permission_callback' => $perm,
			)
		);

		// Médiathèque Mail dédiée (dossiers & images).
		register_rest_route(
			self::REST_NAMESPACE,
			'/media/folders',
			array(
				array(
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => array( __CLASS__, 'list_media_folders' ),
					'permission_callback' => $perm,
				),
				array(
					'methods'             => WP_REST_Server::CREATABLE,
					'callback'            => array( __CLASS__, 'save_media_folder' ),
					'permission_callback' => $perm,
				),
			)
		);

		register_rest_route(
			self::REST_NAMESPACE,
			'/media/folders/(?P<id>\d+)',
			array(
				array(
					'methods'             => WP_REST_Server::EDITABLE,
					'callback'            => array( __CLASS__, 'save_media_folder' ),
					'permission_callback' => $perm,
				),
				array(
					'methods'             => WP_REST_Server::DELETABLE,
					'callback'            => array( __CLASS__, 'delete_media_folder' ),
					'permission_callback' => $perm,
				),
			)
		);

		register_rest_route(
			self::REST_NAMESPACE,
			'/media/items',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( __CLASS__, 'list_media_items' ),
				'permission_callback' => $perm,
			)
		);

		register_rest_route(
			self::REST_NAMESPACE,
			'/media/upload',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( __CLASS__, 'upload_media_item' ),
				'permission_callback' => $perm,
			)
		);

		register_rest_route(
			self::REST_NAMESPACE,
			'/media/items/(?P<id>\d+)',
			array(
				array(
					'methods'             => WP_REST_Server::EDITABLE,
					'callback'            => array( __CLASS__, 'update_media_item' ),
					'permission_callback' => $perm,
				),
				array(
					'methods'             => WP_REST_Server::DELETABLE,
					'callback'            => array( __CLASS__, 'delete_media_item' ),
					'permission_callback' => $perm,
				),
			)
		);

		register_rest_route(
			self::REST_NAMESPACE,
			'/media/import-wp',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( __CLASS__, 'import_wp_media' ),
				'permission_callback' => $perm,
			)
		);

		register_rest_route(
			self::REST_NAMESPACE,
			'/media/wp-library',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( __CLASS__, 'list_wp_library' ),
				'permission_callback' => $perm,
			)
		);

		// Ponts dynamiques en lecture seule.
		register_rest_route(
			self::REST_NAMESPACE,
			'/bridges/calendar/events',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( __CLASS__, 'bridge_calendar_list' ),
				'permission_callback' => $perm,
			)
		);

		register_rest_route(
			self::REST_NAMESPACE,
			'/bridges/calendar/render',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( __CLASS__, 'bridge_calendar_render' ),
				'permission_callback' => $perm,
			)
		);

		register_rest_route(
			self::REST_NAMESPACE,
			'/bridges/posts',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( __CLASS__, 'bridge_posts_list' ),
				'permission_callback' => $perm,
			)
		);

		register_rest_route(
			self::REST_NAMESPACE,
			'/bridges/posts/render',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( __CLASS__, 'bridge_posts_render' ),
				'permission_callback' => $perm,
			)
		);

		register_rest_route(
			self::REST_NAMESPACE,
			'/bridges/sondages',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( __CLASS__, 'bridge_sondages_list' ),
				'permission_callback' => $perm,
			)
		);

		register_rest_route(
			self::REST_NAMESPACE,
			'/bridges/sondages/render',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( __CLASS__, 'bridge_sondages_render' ),
				'permission_callback' => $perm,
			)
		);
	}

	/**
	 * Contrôle d'accès strictement privé (utilisateurs connectés autorisés uniquement).
	 */
	public static function check_permission(): bool {
		return is_user_logged_in() && current_user_can( CGT_Mail_Plugin::get_required_capability() );
	}

	// =========================================================================
	// DOCUMENTS & COMPILATION
	// =========================================================================

	public static function list_documents( WP_REST_Request $request ): WP_REST_Response {
		$doc_type = sanitize_key( (string) $request->get_param( 'doc_type' ) );
		$search   = sanitize_text_field( (string) $request->get_param( 'search' ) );
		$items    = CGT_Mail_DB::get_documents( $doc_type, $search, 100 );
		return new WP_REST_Response( array( 'items' => $items ), 200 );
	}

	public static function get_document( WP_REST_Request $request ): WP_REST_Response {
		$id  = absint( $request['id'] ?? 0 );
		$doc = CGT_Mail_DB::get_document( $id );
		if ( null === $doc ) {
			return new WP_REST_Response( array( 'message' => 'Document introuvable.' ), 404 );
		}
		return new WP_REST_Response( $doc, 200 );
	}

	public static function save_document( WP_REST_Request $request ): WP_REST_Response {
		$body = $request->get_json_params();
		if ( ! is_array( $body ) ) {
			$body = array();
		}

		$id = absint( $request['id'] ?? ( $body['id'] ?? 0 ) );

		$blocks          = is_array( $body['blocks'] ?? null ) ? $body['blocks'] : array();
		$canvas_settings = is_array( $body['canvas_settings'] ?? null ) ? $body['canvas_settings'] : CGT_Mail_DB::default_canvas_settings();
		$preheader       = sanitize_text_field( (string) ( $body['preheader'] ?? '' ) );

		$saved_id = CGT_Mail_DB::save_document(
			array(
				'id'               => $id,
				'doc_type'         => ( isset( $body['doc_type'] ) && 'template' === $body['doc_type'] ) ? 'template' : 'mail',
				'title'            => sanitize_text_field( (string) ( $body['title'] ?? '' ) ),
				'subject'          => sanitize_text_field( (string) ( $body['subject'] ?? '' ) ),
				'preheader'        => $preheader,
				'canvas_settings'  => $canvas_settings,
				'blocks'           => $blocks,
				'compiled_html'    => CGT_Mail_Compiler::compile_fragment( $blocks, $canvas_settings, $preheader ),
				'attachments_memo' => is_array( $body['attachments_memo'] ?? null ) ? $body['attachments_memo'] : array(),
			)
		);

		if ( $saved_id <= 0 ) {
			return new WP_REST_Response( array( 'message' => 'Erreur lors de la sauvegarde.' ), 500 );
		}

		$doc = CGT_Mail_DB::get_document( $saved_id );
		return new WP_REST_Response( $doc, $id > 0 ? 200 : 201 );
	}

	public static function delete_document( WP_REST_Request $request ): WP_REST_Response {
		$id = absint( $request['id'] ?? 0 );
		if ( ! CGT_Mail_DB::delete_document( $id ) ) {
			return new WP_REST_Response( array( 'message' => 'Document introuvable.' ), 404 );
		}
		return new WP_REST_Response( array( 'deleted' => true, 'id' => $id ), 200 );
	}

	public static function duplicate_document( WP_REST_Request $request ): WP_REST_Response {
		$id          = absint( $request['id'] ?? 0 );
		$body        = $request->get_json_params();
		$target_type = is_array( $body ) && isset( $body['doc_type'] ) ? (string) $body['doc_type'] : 'mail';
		$title       = is_array( $body ) && isset( $body['title'] ) ? (string) $body['title'] : '';
		$new_id      = CGT_Mail_DB::duplicate_document( $id, $target_type, $title );
		if ( $new_id <= 0 ) {
			return new WP_REST_Response( array( 'message' => 'Impossible de dupliquer ce document.' ), 404 );
		}
		return new WP_REST_Response( CGT_Mail_DB::get_document( $new_id ), 201 );
	}

	public static function save_as_template( WP_REST_Request $request ): WP_REST_Response {
		$id     = absint( $request['id'] ?? 0 );
		$body   = $request->get_json_params();
		$title  = is_array( $body ) && ! empty( $body['title'] ) ? sanitize_text_field( (string) $body['title'] ) : '';
		$new_id = CGT_Mail_DB::duplicate_document( $id, 'template', $title );
		if ( $new_id <= 0 ) {
			return new WP_REST_Response( array( 'message' => 'Impossible d\'enregistrer comme modèle.' ), 404 );
		}
		return new WP_REST_Response( CGT_Mail_DB::get_document( $new_id ), 201 );
	}

	public static function compile_html( WP_REST_Request $request ): WP_REST_Response {
		$body            = $request->get_json_params();
		$blocks          = is_array( $body['blocks'] ?? null ) ? $body['blocks'] : array();
		$canvas_settings = is_array( $body['canvas_settings'] ?? null ) ? $body['canvas_settings'] : CGT_Mail_DB::default_canvas_settings();
		$subject         = sanitize_text_field( (string) ( $body['subject'] ?? '' ) );
		$preheader       = sanitize_text_field( (string) ( $body['preheader'] ?? '' ) );

		return new WP_REST_Response(
			array(
				'roundcube_html' => CGT_Mail_Compiler::compile_fragment( $blocks, $canvas_settings, $preheader ),
				'full_html'      => CGT_Mail_Compiler::compile_full_document( $blocks, $canvas_settings, $subject, $preheader ),
				'plain_text'     => CGT_Mail_Compiler::compile_plain_text( $blocks, $subject ),
			),
			200
		);
	}

	// =========================================================================
	// BLOCS FAVORIS
	// =========================================================================

	public static function list_saved_blocks( WP_REST_Request $request ): WP_REST_Response {
		$cat = sanitize_key( (string) $request->get_param( 'category' ) );
		return new WP_REST_Response( array( 'items' => CGT_Mail_DB::get_saved_blocks( $cat ) ), 200 );
	}

	public static function create_saved_block( WP_REST_Request $request ): WP_REST_Response {
		$body  = $request->get_json_params();
		$title = sanitize_text_field( (string) ( $body['title'] ?? 'Bloc favori' ) );
		$cat   = sanitize_key( (string) ( $body['category'] ?? 'general' ) );
		$block = is_array( $body['block'] ?? null ) ? $body['block'] : array();

		if ( empty( $block ) ) {
			return new WP_REST_Response( array( 'message' => 'Définition de bloc vide.' ), 400 );
		}

		$id = CGT_Mail_DB::save_block(
			array(
				'title'    => $title,
				'category' => $cat,
				'block'    => $block,
			)
		);

		return new WP_REST_Response(
			array(
				'id'    => $id,
				'items' => CGT_Mail_DB::get_saved_blocks(),
			),
			201
		);
	}

	public static function delete_saved_block( WP_REST_Request $request ): WP_REST_Response {
		$id = absint( $request['id'] ?? 0 );
		if ( ! CGT_Mail_DB::delete_saved_block( $id ) ) {
			return new WP_REST_Response( array( 'message' => 'Bloc favori introuvable.' ), 404 );
		}
		return new WP_REST_Response( array( 'deleted' => true, 'id' => $id ), 200 );
	}

	// =========================================================================
	// MÉDIATHÈQUE MAIL DÉDIÉE
	// =========================================================================

	public static function list_media_folders(): WP_REST_Response {
		return new WP_REST_Response( array( 'items' => CGT_Mail_DB::get_media_folders() ), 200 );
	}

	public static function save_media_folder( WP_REST_Request $request ): WP_REST_Response {
		$body = $request->get_json_params();
		$id   = absint( $request['id'] ?? ( $body['id'] ?? 0 ) );
		$name = sanitize_text_field( (string) ( $body['name'] ?? '' ) );
		if ( '' === $name ) {
			return new WP_REST_Response( array( 'message' => 'Le nom du dossier est requis.' ), 400 );
		}
		$saved_id = CGT_Mail_DB::save_media_folder(
			array(
				'id'         => $id,
				'name'       => $name,
				'sort_order' => isset( $body['sort_order'] ) ? (int) $body['sort_order'] : 50,
			)
		);
		return new WP_REST_Response(
			array(
				'id'    => $saved_id,
				'items' => CGT_Mail_DB::get_media_folders(),
			),
			$id > 0 ? 200 : 201
		);
	}

	public static function delete_media_folder( WP_REST_Request $request ): WP_REST_Response {
		$id = absint( $request['id'] ?? 0 );
		if ( ! CGT_Mail_DB::delete_media_folder( $id ) ) {
			return new WP_REST_Response( array( 'message' => 'Dossier introuvable.' ), 404 );
		}
		return new WP_REST_Response( array( 'deleted' => true, 'items' => CGT_Mail_DB::get_media_folders() ), 200 );
	}

	public static function list_media_items( WP_REST_Request $request ): WP_REST_Response {
		$folder_param = $request->get_param( 'folder_id' );
		$folder_id    = ( null !== $folder_param && '' !== (string) $folder_param ) ? absint( $folder_param ) : null;
		$search       = sanitize_text_field( (string) $request->get_param( 'search' ) );
		$items        = CGT_Mail_DB::get_media_items( $folder_id, $search, 120, 0 );

		return new WP_REST_Response(
			array(
				'items'   => $items,
				'folders' => CGT_Mail_DB::get_media_folders(),
			),
			200
		);
	}

	public static function upload_media_item( WP_REST_Request $request ): WP_REST_Response {
		$files = $request->get_file_params();
		if ( empty( $files['file'] ) || ! is_array( $files['file'] ) ) {
			return new WP_REST_Response( array( 'message' => 'Aucun fichier transmis.' ), 400 );
		}

		$folder_id = absint( $request->get_param( 'folder_id' ) );
		$title     = sanitize_text_field( (string) $request->get_param( 'title' ) );
		$alt       = sanitize_text_field( (string) $request->get_param( 'alt_text' ) );
		$tags      = sanitize_text_field( (string) $request->get_param( 'tags' ) );

		$result = CGT_Mail_Media_Manager::handle_upload( $files['file'], $folder_id, $title, $alt, $tags );
		if ( is_wp_error( $result ) ) {
			$status = (int) ( $result->get_error_data()['status'] ?? 400 );
			return new WP_REST_Response( array( 'message' => $result->get_error_message() ), $status );
		}

		return new WP_REST_Response( $result, 201 );
	}

	public static function update_media_item( WP_REST_Request $request ): WP_REST_Response {
		$id   = absint( $request['id'] ?? 0 );
		$body = $request->get_json_params();
		if ( $id <= 0 || ! is_array( $body ) ) {
			return new WP_REST_Response( array( 'message' => 'Paramètres invalides.' ), 400 );
		}

		$payload = array( 'id' => $id );
		foreach ( array( 'folder_id', 'title', 'alt_text', 'tags' ) as $k ) {
			if ( array_key_exists( $k, $body ) ) {
				$payload[ $k ] = $body[ $k ];
			}
		}

		CGT_Mail_DB::save_media_item( $payload );
		$item = CGT_Mail_DB::get_media_item( $id );
		return new WP_REST_Response( $item, 200 );
	}

	public static function delete_media_item( WP_REST_Request $request ): WP_REST_Response {
		$id = absint( $request['id'] ?? 0 );
		if ( ! CGT_Mail_DB::delete_media_item( $id ) ) {
			return new WP_REST_Response( array( 'message' => 'Média introuvable.' ), 404 );
		}
		return new WP_REST_Response( array( 'deleted' => true, 'id' => $id ), 200 );
	}

	public static function import_wp_media( WP_REST_Request $request ): WP_REST_Response {
		$body          = $request->get_json_params();
		$attachment_id = absint( $body['attachment_id'] ?? 0 );
		$folder_id     = absint( $body['folder_id'] ?? 0 );

		$result = CGT_Mail_Media_Manager::import_from_wp_attachment( $attachment_id, $folder_id );
		if ( is_wp_error( $result ) ) {
			$status = (int) ( $result->get_error_data()['status'] ?? 400 );
			return new WP_REST_Response( array( 'message' => $result->get_error_message() ), $status );
		}
		return new WP_REST_Response( $result, 201 );
	}

	public static function list_wp_library( WP_REST_Request $request ): WP_REST_Response {
		$search = sanitize_text_field( (string) $request->get_param( 'search' ) );
		$type   = 'pdf' === (string) $request->get_param( 'type' ) ? 'pdf' : 'image';
		$page   = max( 1, absint( $request->get_param( 'page' ) ) );

		return new WP_REST_Response( CGT_Mail_Media_Manager::list_wp_media( $search, $type, $page, 24 ), 200 );
	}

	// =========================================================================
	// PONTS LECTURE SEULE (CALENDRIER, ACTUALITÉS, SONDAGES)
	// =========================================================================

	public static function bridge_calendar_list( WP_REST_Request $request ): WP_REST_Response {
		$data = CGT_Mail_Bridge_Calendar::query_events(
			array(
				'search'       => (string) $request->get_param( 'search' ),
				'type'         => (string) $request->get_param( 'type' ),
				'from'         => (string) $request->get_param( 'from' ),
				'to'           => (string) $request->get_param( 'to' ),
				'include_past' => (bool) $request->get_param( 'include_past' ),
				'per_page'     => 40,
			)
		);
		return new WP_REST_Response( $data, 200 );
	}

	public static function bridge_calendar_render( WP_REST_Request $request ): WP_REST_Response {
		$body         = $request->get_json_params();
		$event_ids    = is_array( $body['event_ids'] ?? null ) ? array_map( 'absint', $body['event_ids'] ) : array();
		$style        = sanitize_key( (string) ( $body['style'] ?? 'agenda_card' ) );
		$icon_url     = esc_url_raw( (string) ( $body['icon_url'] ?? '' ) );
		$border_color = sanitize_text_field( (string) ( $body['border_color'] ?? '#ff66c4' ) );

		$blocks = CGT_Mail_Bridge_Calendar::build_blocks( $event_ids, $style, $icon_url, $border_color );
		return new WP_REST_Response( array( 'blocks' => $blocks ), 200 );
	}

	public static function bridge_posts_list( WP_REST_Request $request ): WP_REST_Response {
		$data = CGT_Mail_Bridge_Posts::query_posts(
			array(
				'search'   => (string) $request->get_param( 'search' ),
				'category' => absint( $request->get_param( 'category' ) ),
				'page'     => max( 1, absint( $request->get_param( 'page' ) ) ),
				'per_page' => 20,
			)
		);
		return new WP_REST_Response( $data, 200 );
	}

	public static function bridge_posts_render( WP_REST_Request $request ): WP_REST_Response {
		$body    = $request->get_json_params();
		$post_id = absint( $body['post_id'] ?? 0 );
		$mode    = sanitize_key( (string) ( $body['mode'] ?? 'summary_card' ) );

		$res = CGT_Mail_Bridge_Posts::build_blocks( $post_id, $mode );
		return new WP_REST_Response( $res, 200 );
	}

	public static function bridge_sondages_list( WP_REST_Request $request ): WP_REST_Response {
		$data = CGT_Mail_Bridge_Sondages::query_campaigns(
			array(
				'search' => (string) $request->get_param( 'search' ),
				'mode'   => (string) $request->get_param( 'mode' ),
				'limit'  => 40,
			)
		);
		return new WP_REST_Response( $data, 200 );
	}

	public static function bridge_sondages_render( WP_REST_Request $request ): WP_REST_Response {
		$body        = $request->get_json_params();
		$campaign_id = absint( $body['campaign_id'] ?? 0 );
		$mode        = sanitize_key( (string) ( $body['mode'] ?? 'cta_card' ) );
		$show_seats  = isset( $body['show_remaining_seats'] ) ? (bool) $body['show_remaining_seats'] : true;

		$blocks = CGT_Mail_Bridge_Sondages::build_blocks( $campaign_id, $mode, $show_seats );
		return new WP_REST_Response( array( 'blocks' => $blocks ), 200 );
	}
}
