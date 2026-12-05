<?php
/**
 * Couche base de données de cgt-wp-mail (4 tables SQL via dbDelta + CRUD préparé).
 *
 * @package CGT_WP_Mail
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class CGT_Mail_DB {

	public const OPTION_DB_VERSION = 'cgt_mail_db_version';

	/**
	 * Nom de la table des documents (mails de travail & modèles).
	 */
	public static function table_documents(): string {
		global $wpdb;
		return $wpdb->prefix . 'cgt_mail_documents';
	}

	/**
	 * Nom de la table des blocs favoris enregistrés.
	 */
	public static function table_saved_blocks(): string {
		global $wpdb;
		return $wpdb->prefix . 'cgt_mail_saved_blocks';
	}

	/**
	 * Nom de la table des dossiers virtuels de la médiathèque mail.
	 */
	public static function table_media_folders(): string {
		global $wpdb;
		return $wpdb->prefix . 'cgt_mail_media_folders';
	}

	/**
	 * Nom de la table des éléments visuels de la médiathèque mail.
	 */
	public static function table_media_items(): string {
		global $wpdb;
		return $wpdb->prefix . 'cgt_mail_media_items';
	}

	/**
	 * Vérifie et applique la migration de schéma si nécessaire.
	 */
	public static function maybe_upgrade(): void {
		$installed = (string) get_option( self::OPTION_DB_VERSION, '' );
		if ( CGT_MAIL_DB_VERSION !== $installed ) {
			self::install_or_upgrade();
		}
	}

	/**
	 * Crée ou met à jour les 4 tables SQL via dbDelta() sans jamais perdre de données.
	 */
	public static function install_or_upgrade(): void {
		global $wpdb;

		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		$charset_collate = $wpdb->get_charset_collate();

		$t_docs    = self::table_documents();
		$t_blocks  = self::table_saved_blocks();
		$t_folders = self::table_media_folders();
		$t_items   = self::table_media_items();

		$sql_docs = "CREATE TABLE {$t_docs} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			doc_type enum('mail','template') NOT NULL DEFAULT 'mail',
			template_slug varchar(120) DEFAULT NULL,
			title varchar(255) NOT NULL DEFAULT '',
			subject varchar(255) NOT NULL DEFAULT '',
			preheader varchar(255) NOT NULL DEFAULT '',
			canvas_settings_json longtext NOT NULL,
			blocks_json longtext NOT NULL,
			compiled_html longtext NOT NULL,
			attachments_memo_json text DEFAULT NULL,
			is_system_template tinyint(1) NOT NULL DEFAULT 0,
			updated_by bigint(20) unsigned NOT NULL DEFAULT 0,
			created_at datetime NOT NULL,
			updated_at datetime NOT NULL,
			PRIMARY KEY  (id),
			UNIQUE KEY uniq_template_slug (template_slug),
			KEY idx_doc_type_updated (doc_type, updated_at)
		) {$charset_collate};";

		$sql_blocks = "CREATE TABLE {$t_blocks} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			title varchar(180) NOT NULL DEFAULT '',
			category varchar(80) NOT NULL DEFAULT 'general',
			block_json longtext NOT NULL,
			created_at datetime NOT NULL,
			updated_at datetime NOT NULL,
			PRIMARY KEY  (id),
			KEY idx_category (category)
		) {$charset_collate};";

		$sql_folders = "CREATE TABLE {$t_folders} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			name varchar(120) NOT NULL DEFAULT '',
			slug varchar(120) NOT NULL DEFAULT '',
			sort_order int(11) NOT NULL DEFAULT 0,
			created_at datetime NOT NULL,
			PRIMARY KEY  (id),
			UNIQUE KEY uniq_folder_slug (slug),
			KEY idx_sort_order (sort_order)
		) {$charset_collate};";

		$sql_items = "CREATE TABLE {$t_items} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			folder_id bigint(20) unsigned NOT NULL DEFAULT 0,
			title varchar(255) NOT NULL DEFAULT '',
			alt_text varchar(255) NOT NULL DEFAULT '',
			file_path varchar(500) NOT NULL DEFAULT '',
			file_url varchar(500) NOT NULL DEFAULT '',
			mime_type varchar(80) NOT NULL DEFAULT 'image/png',
			width int(10) unsigned NOT NULL DEFAULT 0,
			height int(10) unsigned NOT NULL DEFAULT 0,
			file_size int(10) unsigned NOT NULL DEFAULT 0,
			tags varchar(255) NOT NULL DEFAULT '',
			created_at datetime NOT NULL,
			PRIMARY KEY  (id),
			KEY idx_folder_id (folder_id),
			KEY idx_created_at (created_at)
		) {$charset_collate};";

		dbDelta( $sql_docs );
		dbDelta( $sql_blocks );
		dbDelta( $sql_folders );
		dbDelta( $sql_items );

		update_option( self::OPTION_DB_VERSION, CGT_MAIL_DB_VERSION, true );
	}

	/**
	 * Réglages par défaut du canevas e-mail.
	 *
	 * @return array<string, mixed>
	 */
	public static function default_canvas_settings(): array {
		return array(
			'outerBg'        => '#f0f1f5',
			'sheetBg'        => '#ffffff',
			'width'          => 600,
			'contentPadding' => 24,
			'fontFamily'     => 'Arial, Helvetica, sans-serif',
		);
	}

	/**
	 * Hydrate une ligne brute de cgt_mail_documents.
	 *
	 * @param array<string, mixed>|null $row Ligne SQL.
	 * @return array<string, mixed>|null
	 */
	public static function hydrate_document( ?array $row ): ?array {
		if ( ! is_array( $row ) || empty( $row['id'] ) ) {
			return null;
		}

		$canvas_decoded = json_decode( (string) ( $row['canvas_settings_json'] ?? '' ), true );
		$blocks_decoded = json_decode( (string) ( $row['blocks_json'] ?? '' ), true );
		$memo_decoded   = json_decode( (string) ( $row['attachments_memo_json'] ?? '' ), true );

		return array(
			'id'                 => (int) $row['id'],
			'doc_type'           => 'template' === (string) $row['doc_type'] ? 'template' : 'mail',
			'template_slug'      => null !== $row['template_slug'] ? (string) $row['template_slug'] : null,
			'title'              => (string) ( $row['title'] ?? '' ),
			'subject'            => (string) ( $row['subject'] ?? '' ),
			'preheader'          => (string) ( $row['preheader'] ?? '' ),
			'canvas_settings'    => wp_parse_args(
				is_array( $canvas_decoded ) ? $canvas_decoded : array(),
				self::default_canvas_settings()
			),
			'blocks'             => is_array( $blocks_decoded ) ? array_values( $blocks_decoded ) : array(),
			'compiled_html'      => (string) ( $row['compiled_html'] ?? '' ),
			'attachments_memo'   => is_array( $memo_decoded ) ? array_values( $memo_decoded ) : array(),
			'is_system_template' => ! empty( $row['is_system_template'] ),
			'updated_by'         => (int) ( $row['updated_by'] ?? 0 ),
			'created_at'         => (string) ( $row['created_at'] ?? '' ),
			'updated_at'         => (string) ( $row['updated_at'] ?? '' ),
		);
	}

	/**
	 * Liste les documents par type ('mail' ou 'template' ou '').
	 *
	 * @return array<int, array<string, mixed>>
	 */
	public static function get_documents( string $doc_type = '', string $search = '', int $limit = 100 ): array {
		global $wpdb;

		$table  = self::table_documents();
		$limit  = max( 1, min( 200, $limit ) );
		$where  = array( '1=1' );
		$params = array();

		if ( in_array( $doc_type, array( 'mail', 'template' ), true ) ) {
			$where[]  = 'doc_type = %s';
			$params[] = $doc_type;
		}

		$search = trim( $search );
		if ( '' !== $search ) {
			$like     = '%' . $wpdb->esc_like( $search ) . '%';
			$where[]  = '(title LIKE %s OR subject LIKE %s)';
			$params[] = $like;
			$params[] = $like;
		}

		$order_sql = 'template' === $doc_type
			? 'ORDER BY is_system_template DESC, id ASC'
			: 'ORDER BY updated_at DESC, id DESC';

		$params[] = $limit;
		$sql      = "SELECT * FROM {$table} WHERE " . implode( ' AND ', $where ) . " {$order_sql} LIMIT %d";

		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
		$prepared = $wpdb->prepare( $sql, $params );
		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
		$rows = $wpdb->get_results( $prepared, ARRAY_A );

		if ( ! is_array( $rows ) ) {
			return array();
		}

		$items = array();
		foreach ( $rows as $row ) {
			$hydrated = self::hydrate_document( $row );
			if ( null !== $hydrated ) {
				$items[] = $hydrated;
			}
		}

		return $items;
	}

	/**
	 * Récupère un document par ID.
	 *
	 * @return array<string, mixed>|null
	 */
	public static function get_document( int $id ): ?array {
		global $wpdb;

		if ( $id <= 0 ) {
			return null;
		}

		$table = self::table_documents();
		$row   = $wpdb->get_row(
			$wpdb->prepare( "SELECT * FROM {$table} WHERE id = %d LIMIT 1", $id ),
			ARRAY_A
		);

		return self::hydrate_document( is_array( $row ) ? $row : null );
	}

	/**
	 * Récupère un modèle par template_slug.
	 *
	 * @return array<string, mixed>|null
	 */
	public static function get_document_by_slug( string $slug ): ?array {
		global $wpdb;

		$slug = sanitize_title( $slug );
		if ( '' === $slug ) {
			return null;
		}

		$table = self::table_documents();
		$row   = $wpdb->get_row(
			$wpdb->prepare( "SELECT * FROM {$table} WHERE template_slug = %s LIMIT 1", $slug ),
			ARRAY_A
		);

		return self::hydrate_document( is_array( $row ) ? $row : null );
	}

	/**
	 * Crée ou met à jour un document.
	 *
	 * @param array<string, mixed> $data Données du document.
	 * @return int ID du document sauvegardé (0 si échec).
	 */
	public static function save_document( array $data ): int {
		global $wpdb;

		$table = self::table_documents();
		$id    = isset( $data['id'] ) ? absint( $data['id'] ) : 0;
		$now   = current_time( 'mysql' );

		$doc_type = ( isset( $data['doc_type'] ) && 'template' === $data['doc_type'] ) ? 'template' : 'mail';
		$title    = sanitize_text_field( (string) ( $data['title'] ?? '' ) );
		if ( '' === $title ) {
			$title = 'template' === $doc_type ? 'Nouveau modèle' : 'Mail sans titre';
		}

		$subject   = sanitize_text_field( (string) ( $data['subject'] ?? '' ) );
		$preheader = sanitize_text_field( (string) ( $data['preheader'] ?? '' ) );

		$canvas_settings = isset( $data['canvas_settings'] ) && is_array( $data['canvas_settings'] )
			? wp_parse_args( $data['canvas_settings'], self::default_canvas_settings() )
			: self::default_canvas_settings();

		$blocks = isset( $data['blocks'] ) && is_array( $data['blocks'] )
			? array_values( $data['blocks'] )
			: array();

		$attachments_memo = isset( $data['attachments_memo'] ) && is_array( $data['attachments_memo'] )
			? array_values( $data['attachments_memo'] )
			: array();

		$compiled_html = isset( $data['compiled_html'] )
			? (string) $data['compiled_html']
			: CGT_Mail_Compiler::compile_fragment( $blocks, $canvas_settings, $preheader );

		$template_slug = null;
		if ( isset( $data['template_slug'] ) && is_string( $data['template_slug'] ) && '' !== trim( $data['template_slug'] ) ) {
			$template_slug = sanitize_title( $data['template_slug'] );
		}

		$is_system = ! empty( $data['is_system_template'] ) ? 1 : 0;
		$user_id   = isset( $data['updated_by'] ) ? absint( $data['updated_by'] ) : get_current_user_id();

		$fields = array(
			'doc_type'              => $doc_type,
			'title'                 => $title,
			'subject'               => $subject,
			'preheader'             => $preheader,
			'canvas_settings_json'  => (string) wp_json_encode( $canvas_settings ),
			'blocks_json'           => (string) wp_json_encode( $blocks ),
			'compiled_html'         => $compiled_html,
			'attachments_memo_json' => (string) wp_json_encode( $attachments_memo ),
			'is_system_template'    => $is_system,
			'updated_by'            => $user_id,
			'updated_at'            => $now,
		);

		$formats = array( '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%d', '%d', '%s' );

		if ( null !== $template_slug ) {
			$fields['template_slug'] = $template_slug;
			$formats[]               = '%s';
		}

		if ( $id > 0 ) {
			$updated = $wpdb->update(
				$table,
				$fields,
				array( 'id' => $id ),
				$formats,
				array( '%d' )
			);
			return false === $updated ? 0 : $id;
		}

		$fields['created_at'] = $now;
		$formats[]            = '%s';

		$inserted = $wpdb->insert( $table, $fields, $formats );
		return false === $inserted ? 0 : (int) $wpdb->insert_id;
	}

	/**
	 * Duplique un document existant (vers un mail de travail ou un modèle).
	 */
	public static function duplicate_document( int $source_id, string $target_type = 'mail', string $new_title = '' ): int {
		$source = self::get_document( $source_id );
		if ( null === $source ) {
			return 0;
		}

		$target_type = 'template' === $target_type ? 'template' : 'mail';
		$title       = '' !== trim( $new_title )
			? trim( $new_title )
			: ( 'template' === $target_type ? $source['title'] . ' (Modèle)' : 'Copie de ' . $source['title'] );

		return self::save_document(
			array(
				'doc_type'           => $target_type,
				'template_slug'      => null,
				'title'              => $title,
				'subject'            => $source['subject'],
				'preheader'          => $source['preheader'],
				'canvas_settings'    => $source['canvas_settings'],
				'blocks'             => $source['blocks'],
				'compiled_html'      => $source['compiled_html'],
				'attachments_memo'   => $source['attachments_memo'],
				'is_system_template' => 0,
			)
		);
	}

	/**
	 * Supprime un document.
	 */
	public static function delete_document( int $id ): bool {
		global $wpdb;

		if ( $id <= 0 ) {
			return false;
		}

		$table   = self::table_documents();
		$deleted = $wpdb->delete( $table, array( 'id' => $id ), array( '%d' ) );
		return false !== $deleted && $deleted > 0;
	}

	// =========================================================================
	// BLOCS FAVORIS (cgt_mail_saved_blocks)
	// =========================================================================

	/**
	 * Liste les blocs favoris.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	public static function get_saved_blocks( string $category = '' ): array {
		global $wpdb;

		$table = self::table_saved_blocks();
		if ( '' !== trim( $category ) ) {
			$rows = $wpdb->get_results(
				$wpdb->prepare( "SELECT * FROM {$table} WHERE category = %s ORDER BY id DESC", sanitize_key( $category ) ),
				ARRAY_A
			);
		} else {
			// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			$rows = $wpdb->get_results( "SELECT * FROM {$table} ORDER BY id DESC", ARRAY_A );
		}

		if ( ! is_array( $rows ) ) {
			return array();
		}

		$out = array();
		foreach ( $rows as $row ) {
			$decoded = json_decode( (string) ( $row['block_json'] ?? '' ), true );
			$out[]   = array(
				'id'         => (int) $row['id'],
				'title'      => (string) ( $row['title'] ?? '' ),
				'category'   => (string) ( $row['category'] ?? 'general' ),
				'block'      => is_array( $decoded ) ? $decoded : array(),
				'created_at' => (string) ( $row['created_at'] ?? '' ),
				'updated_at' => (string) ( $row['updated_at'] ?? '' ),
			);
		}

		return $out;
	}

	/**
	 * Enregistre un bloc favori.
	 *
	 * @param array<string, mixed> $data Données du bloc favori.
	 */
	public static function save_block( array $data ): int {
		global $wpdb;

		$table    = self::table_saved_blocks();
		$id       = isset( $data['id'] ) ? absint( $data['id'] ) : 0;
		$now      = current_time( 'mysql' );
		$title    = sanitize_text_field( (string) ( $data['title'] ?? 'Bloc favori' ) );
		$category = sanitize_key( (string) ( $data['category'] ?? 'general' ) );
		if ( '' === $category ) {
			$category = 'general';
		}

		$block_payload = isset( $data['block'] ) && is_array( $data['block'] ) ? $data['block'] : array();
		$block_json    = (string) wp_json_encode( $block_payload );

		if ( $id > 0 ) {
			$updated = $wpdb->update(
				$table,
				array(
					'title'      => $title,
					'category'   => $category,
					'block_json' => $block_json,
					'updated_at' => $now,
				),
				array( 'id' => $id ),
				array( '%s', '%s', '%s', '%s' ),
				array( '%d' )
			);
			return false === $updated ? 0 : $id;
		}

		$inserted = $wpdb->insert(
			$table,
			array(
				'title'      => $title,
				'category'   => $category,
				'block_json' => $block_json,
				'created_at' => $now,
				'updated_at' => $now,
			),
			array( '%s', '%s', '%s', '%s', '%s' )
		);

		return false === $inserted ? 0 : (int) $wpdb->insert_id;
	}

	/**
	 * Supprime un bloc favori.
	 */
	public static function delete_saved_block( int $id ): bool {
		global $wpdb;

		if ( $id <= 0 ) {
			return false;
		}

		$deleted = $wpdb->delete( self::table_saved_blocks(), array( 'id' => $id ), array( '%d' ) );
		return false !== $deleted && $deleted > 0;
	}

	// =========================================================================
	// DOSSIERS MÉDIATHÈQUE MAIL (cgt_mail_media_folders)
	// =========================================================================

	/**
	 * Liste tous les dossiers médias avec le compteur d'images.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	public static function get_media_folders(): array {
		global $wpdb;

		$t_folders = self::table_media_folders();
		$t_items   = self::table_media_items();

		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$rows = $wpdb->get_results(
			"SELECT f.*, COUNT(i.id) AS items_count
			 FROM {$t_folders} f
			 LEFT JOIN {$t_items} i ON i.folder_id = f.id
			 GROUP BY f.id
			 ORDER BY f.sort_order ASC, f.name ASC",
			ARRAY_A
		);

		if ( ! is_array( $rows ) ) {
			return array();
		}

		$folders = array();
		foreach ( $rows as $row ) {
			$folders[] = array(
				'id'          => (int) $row['id'],
				'name'        => (string) $row['name'],
				'slug'        => (string) $row['slug'],
				'sort_order'  => (int) $row['sort_order'],
				'items_count' => (int) $row['items_count'],
				'created_at'  => (string) $row['created_at'],
			);
		}

		return $folders;
	}

	/**
	 * Récupère un dossier par slug.
	 *
	 * @return array<string, mixed>|null
	 */
	public static function get_media_folder_by_slug( string $slug ): ?array {
		global $wpdb;

		$slug = sanitize_title( $slug );
		if ( '' === $slug ) {
			return null;
		}

		$table = self::table_media_folders();
		$row   = $wpdb->get_row(
			$wpdb->prepare( "SELECT * FROM {$table} WHERE slug = %s LIMIT 1", $slug ),
			ARRAY_A
		);

		if ( ! is_array( $row ) ) {
			return null;
		}

		return array(
			'id'         => (int) $row['id'],
			'name'       => (string) $row['name'],
			'slug'       => (string) $row['slug'],
			'sort_order' => (int) $row['sort_order'],
			'created_at' => (string) $row['created_at'],
		);
	}

	/**
	 * Crée ou met à jour un dossier média.
	 *
	 * @param array<string, mixed> $data Données du dossier.
	 */
	public static function save_media_folder( array $data ): int {
		global $wpdb;

		$table = self::table_media_folders();
		$id    = isset( $data['id'] ) ? absint( $data['id'] ) : 0;
		$name  = sanitize_text_field( (string) ( $data['name'] ?? '' ) );
		if ( '' === $name ) {
			return 0;
		}

		$slug = isset( $data['slug'] ) && '' !== trim( (string) $data['slug'] )
			? sanitize_title( (string) $data['slug'] )
			: sanitize_title( $name );

		if ( '' === $slug ) {
			$slug = 'dossier-' . wp_rand( 100, 9999 );
		}

		$sort_order = isset( $data['sort_order'] ) ? (int) $data['sort_order'] : 0;

		if ( $id > 0 ) {
			$updated = $wpdb->update(
				$table,
				array(
					'name'       => $name,
					'sort_order' => $sort_order,
				),
				array( 'id' => $id ),
				array( '%s', '%d' ),
				array( '%d' )
			);
			return false === $updated ? 0 : $id;
		}

		// Assure l'unicité du slug.
		$base_slug = $slug;
		$suffix    = 2;
		while ( null !== self::get_media_folder_by_slug( $slug ) ) {
			$slug = $base_slug . '-' . $suffix;
			++$suffix;
		}

		$inserted = $wpdb->insert(
			$table,
			array(
				'name'       => $name,
				'slug'       => $slug,
				'sort_order' => $sort_order,
				'created_at' => current_time( 'mysql' ),
			),
			array( '%s', '%s', '%d', '%s' )
		);

		return false === $inserted ? 0 : (int) $wpdb->insert_id;
	}

	/**
	 * Supprime un dossier virtuel (les images qu'il contient reviennent à la racine folder_id = 0).
	 */
	public static function delete_media_folder( int $id ): bool {
		global $wpdb;

		if ( $id <= 0 ) {
			return false;
		}

		$wpdb->update(
			self::table_media_items(),
			array( 'folder_id' => 0 ),
			array( 'folder_id' => $id ),
			array( '%d' ),
			array( '%d' )
		);

		$deleted = $wpdb->delete( self::table_media_folders(), array( 'id' => $id ), array( '%d' ) );
		return false !== $deleted && $deleted > 0;
	}

	// =========================================================================
	// ÉLÉMENTS MÉDIATHÈQUE MAIL (cgt_mail_media_items)
	// =========================================================================

	/**
	 * Liste les éléments visuels de la médiathèque mail.
	 *
	 * @param int|null $folder_id Null = tous les dossiers, 0 = racine uniquement, >0 = dossier précis.
	 * @return array<int, array<string, mixed>>
	 */
	public static function get_media_items( ?int $folder_id = null, string $search = '', int $limit = 100, int $offset = 0 ): array {
		global $wpdb;

		$table  = self::table_media_items();
		$where  = array( '1=1' );
		$params = array();

		if ( null !== $folder_id ) {
			$where[]  = 'folder_id = %d';
			$params[] = max( 0, $folder_id );
		}

		$search = trim( $search );
		if ( '' !== $search ) {
			$like     = '%' . $wpdb->esc_like( $search ) . '%';
			$where[]  = '(title LIKE %s OR alt_text LIKE %s OR tags LIKE %s)';
			$params[] = $like;
			$params[] = $like;
			$params[] = $like;
		}

		$params[] = max( 1, min( 200, $limit ) );
		$params[] = max( 0, $offset );

		$sql = "SELECT * FROM {$table} WHERE " . implode( ' AND ', $where ) . ' ORDER BY created_at DESC, id DESC LIMIT %d OFFSET %d';
		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
		$rows = $wpdb->get_results( $wpdb->prepare( $sql, $params ), ARRAY_A );

		if ( ! is_array( $rows ) ) {
			return array();
		}

		$items = array();
		foreach ( $rows as $row ) {
			$items[] = self::hydrate_media_item( $row );
		}

		return $items;
	}

	/**
	 * Récupère un média par ID.
	 *
	 * @return array<string, mixed>|null
	 */
	public static function get_media_item( int $id ): ?array {
		global $wpdb;

		if ( $id <= 0 ) {
			return null;
		}

		$table = self::table_media_items();
		$row   = $wpdb->get_row(
			$wpdb->prepare( "SELECT * FROM {$table} WHERE id = %d LIMIT 1", $id ),
			ARRAY_A
		);

		return is_array( $row ) ? self::hydrate_media_item( $row ) : null;
	}

	/**
	 * Récupère un média par file_path relatif.
	 *
	 * @return array<string, mixed>|null
	 */
	public static function get_media_item_by_path( string $file_path ): ?array {
		global $wpdb;

		$table = self::table_media_items();
		$row   = $wpdb->get_row(
			$wpdb->prepare( "SELECT * FROM {$table} WHERE file_path = %s LIMIT 1", $file_path ),
			ARRAY_A
		);

		return is_array( $row ) ? self::hydrate_media_item( $row ) : null;
	}

	/**
	 * Hydrate une ligne média.
	 *
	 * @param array<string, mixed> $row Ligne SQL.
	 * @return array<string, mixed>
	 */
	private static function hydrate_media_item( array $row ): array {
		return array(
			'id'         => (int) $row['id'],
			'folder_id'  => (int) $row['folder_id'],
			'title'      => (string) $row['title'],
			'alt_text'   => (string) $row['alt_text'],
			'file_path'  => (string) $row['file_path'],
			'file_url'   => (string) $row['file_url'],
			'mime_type'  => (string) $row['mime_type'],
			'width'      => (int) $row['width'],
			'height'     => (int) $row['height'],
			'file_size'  => (int) $row['file_size'],
			'tags'       => (string) $row['tags'],
			'created_at' => (string) $row['created_at'],
		);
	}

	/**
	 * Crée ou met à jour un média.
	 *
	 * @param array<string, mixed> $data Données média.
	 */
	public static function save_media_item( array $data ): int {
		global $wpdb;

		$table = self::table_media_items();
		$id    = isset( $data['id'] ) ? absint( $data['id'] ) : 0;

		if ( $id > 0 ) {
			$fields  = array();
			$formats = array();

			if ( array_key_exists( 'folder_id', $data ) ) {
				$fields['folder_id'] = absint( $data['folder_id'] );
				$formats[]           = '%d';
			}
			if ( array_key_exists( 'title', $data ) ) {
				$fields['title'] = sanitize_text_field( (string) $data['title'] );
				$formats[]       = '%s';
			}
			if ( array_key_exists( 'alt_text', $data ) ) {
				$fields['alt_text'] = sanitize_text_field( (string) $data['alt_text'] );
				$formats[]          = '%s';
			}
			if ( array_key_exists( 'tags', $data ) ) {
				$fields['tags'] = sanitize_text_field( (string) $data['tags'] );
				$formats[]      = '%s';
			}

			if ( empty( $fields ) ) {
				return $id;
			}

			$updated = $wpdb->update( $table, $fields, array( 'id' => $id ), $formats, array( '%d' ) );
			return false === $updated ? 0 : $id;
		}

		$inserted = $wpdb->insert(
			$table,
			array(
				'folder_id'  => absint( $data['folder_id'] ?? 0 ),
				'title'      => sanitize_text_field( (string) ( $data['title'] ?? '' ) ),
				'alt_text'   => sanitize_text_field( (string) ( $data['alt_text'] ?? '' ) ),
				'file_path'  => sanitize_text_field( (string) ( $data['file_path'] ?? '' ) ),
				'file_url'   => esc_url_raw( (string) ( $data['file_url'] ?? '' ) ),
				'mime_type'  => sanitize_text_field( (string) ( $data['mime_type'] ?? 'image/png' ) ),
				'width'      => absint( $data['width'] ?? 0 ),
				'height'     => absint( $data['height'] ?? 0 ),
				'file_size'  => absint( $data['file_size'] ?? 0 ),
				'tags'       => sanitize_text_field( (string) ( $data['tags'] ?? '' ) ),
				'created_at' => current_time( 'mysql' ),
			),
			array( '%d', '%s', '%s', '%s', '%s', '%s', '%d', '%d', '%d', '%s', '%s' )
		);

		return false === $inserted ? 0 : (int) $wpdb->insert_id;
	}

	/**
	 * Déplace un média vers un dossier.
	 */
	public static function move_media_item( int $id, int $folder_id ): bool {
		return self::save_media_item(
			array(
				'id'        => $id,
				'folder_id' => max( 0, $folder_id ),
			)
		) > 0;
	}

	/**
	 * Supprime l'entrée média de la base (le fichier disque peut être conservé pour ne pas casser les anciens mails).
	 */
	public static function delete_media_item( int $id ): bool {
		global $wpdb;

		if ( $id <= 0 ) {
			return false;
		}

		$deleted = $wpdb->delete( self::table_media_items(), array( 'id' => $id ), array( '%d' ) );
		return false !== $deleted && $deleted > 0;
	}
}
