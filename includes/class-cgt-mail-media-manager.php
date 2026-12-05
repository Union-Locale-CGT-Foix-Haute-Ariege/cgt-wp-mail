<?php
/**
 * Gestionnaire de Médiathèque Mail dédiée (/wp-content/uploads/cgt-mail/).
 *
 * Garantit un stockage pérenne isolé des articles WordPress, une conversion
 * automatique email-safe (PNG transparent ou JPEG optimisé, max 1104px Retina 2x)
 * et des URLs absolues https:// compatibles Roundcube / Outlook / Gmail.
 *
 * @package CGT_WP_Mail
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class CGT_Mail_Media_Manager {

	public const SUBDIR          = 'cgt-mail';
	public const MAX_WIDTH_PX    = 1104; // 552px x 2 (Retina 2x email-safe)
	public const MAX_UPLOAD_SIZE = 10485760; // 10 Mo

	/**
	 * Retourne le chemin absolu racine /wp-content/uploads/cgt-mail.
	 */
	public static function get_base_dir(): string {
		$uploads = wp_upload_dir();
		return rtrim( (string) $uploads['basedir'], '/\\' ) . '/' . self::SUBDIR;
	}

	/**
	 * Retourne l'URL publique absolue (forcée https si site HTTPS) vers /wp-content/uploads/cgt-mail.
	 */
	public static function get_base_url(): string {
		$uploads = wp_upload_dir();
		$url     = rtrim( (string) $uploads['baseurl'], '/\\' ) . '/' . self::SUBDIR;
		return self::force_absolute_https( $url );
	}

	/**
	 * Force une URL absolue en https:// lorsque le site est servi en HTTPS.
	 */
	public static function force_absolute_https( string $url ): string {
		$url = trim( $url );
		if ( '' === $url ) {
			return '';
		}

		if ( 0 === strpos( $url, '//' ) ) {
			$url = 'https:' . $url;
		} elseif ( 0 === strpos( $url, '/' ) ) {
			$url = home_url( $url );
		}

		$home_scheme = wp_parse_url( home_url( '/' ), PHP_URL_SCHEME );
		if ( is_ssl() || 'https' === $home_scheme ) {
			$url = set_url_scheme( $url, 'https' );
		}

		return $url;
	}

	/**
	 * Crée les répertoires nécessaires avec un fichier index.php silencieux.
	 */
	public static function ensure_directories( string $subpath = '' ): string {
		$base = self::get_base_dir();
		if ( ! is_dir( $base ) ) {
			wp_mkdir_p( $base );
		}
		self::write_silent_index( $base );

		$library = $base . '/library';
		if ( ! is_dir( $library ) ) {
			wp_mkdir_p( $library );
		}
		self::write_silent_index( $library );

		if ( '' !== $subpath ) {
			$target = $base . '/' . ltrim( $subpath, '/' );
			if ( ! is_dir( $target ) ) {
				wp_mkdir_p( $target );
			}
			self::write_silent_index( $target );
			return $target;
		}

		return $base;
	}

	/**
	 * Écrit un index.php vide dans un répertoire d'uploads.
	 */
	private static function write_silent_index( string $dir ): void {
		$index = rtrim( $dir, '/\\' ) . '/index.php';
		if ( ! file_exists( $index ) && is_writable( $dir ) ) {
			// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
			@file_put_contents( $index, "<?php\n// Silence is golden.\n" );
		}
	}

	/**
	 * Retourne l'URL publique d'un fichier seed embarqué (priorité /uploads/cgt-mail/library/).
	 */
	public static function get_seed_url( string $filename ): string {
		$filename = sanitize_file_name( $filename );
		$lib_file = self::get_base_dir() . '/library/' . $filename;
		if ( file_exists( $lib_file ) ) {
			return self::get_base_url() . '/library/' . rawurlencode( $filename );
		}

		return self::force_absolute_https( CGT_MAIL_URL . 'assets/seed-media/' . rawurlencode( $filename ) );
	}

	/**
	 * Retourne le catalogue des icônes agenda locales (pour le sélecteur rapide Calendrier).
	 *
	 * @return array<int, array<string, string>>
	 */
	public static function get_agenda_icons_catalog(): array {
		return array(
			array(
				'key'   => 'manif',
				'label' => 'Grève / Manif',
				'url'   => self::get_seed_url( 'icon-manif.png' ),
			),
			array(
				'key'   => 'tractage',
				'label' => 'Tractage / Action',
				'url'   => self::get_seed_url( 'icon-tractage.png' ),
			),
			array(
				'key'   => 'reunion',
				'label' => 'Réunion / CE / AG',
				'url'   => self::get_seed_url( 'icon-reunion-ce.png' ),
			),
			array(
				'key'   => 'formation',
				'label' => 'Formation syndicale',
				'url'   => self::get_seed_url( 'icon-formation.png' ),
			),
			array(
				'key'   => 'vote',
				'label' => 'Élections / Vote',
				'url'   => self::get_seed_url( 'icon-vote.png' ),
			),
			array(
				'key'   => 'repas',
				'label' => 'Convivialité / Repas',
				'url'   => self::get_seed_url( 'icon-repas.png' ),
			),
			array(
				'key'   => 'secu',
				'label' => '100 % Sécu / Débat',
				'url'   => self::get_seed_url( 'icon-100-secu.png' ),
			),
		);
	}

	/**
	 * Importe idempotemment les dossiers par défaut et les médias embarqués dans assets/seed-media/.
	 */
	public static function seed_default_media(): void {
		$library_dir = self::ensure_directories( 'library' );

		$default_folders = array(
			array( 'slug' => 'logos-entetes-ul', 'name' => 'Logos & En-têtes UL', 'sort_order' => 10 ),
			array( 'slug' => 'icones-agenda', 'name' => 'Icônes Agenda', 'sort_order' => 20 ),
			array( 'slug' => 'visuels-cgt-luttes', 'name' => 'Visuels CGT & Luttes', 'sort_order' => 30 ),
			array( 'slug' => 'affiches', 'name' => 'Affiches', 'sort_order' => 40 ),
		);

		$folder_ids = array();
		foreach ( $default_folders as $folder ) {
			$existing = CGT_Mail_DB::get_media_folder_by_slug( $folder['slug'] );
			if ( null !== $existing ) {
				$folder_ids[ $folder['slug'] ] = (int) $existing['id'];
			} else {
				$folder_ids[ $folder['slug'] ] = CGT_Mail_DB::save_media_folder( $folder );
			}
		}

		$seed_files = array(
			array(
				'file'   => 'banner-ul-cgt.png',
				'folder' => 'logos-entetes-ul',
				'title'  => 'Bannière UL CGT Foix Haute-Ariège',
				'alt'    => 'Union Locale CGT Foix Haute-Ariège',
				'tags'   => 'logo, banniere, entete, ul, cgt',
			),
			array(
				'file'   => 'logo-ul-cgt-footer.png',
				'folder' => 'logos-entetes-ul',
				'title'  => 'Logo Pied de page UL CGT',
				'alt'    => 'Union Locale CGT Foix Haute-Ariège',
				'tags'   => 'logo, footer, pied de page, ul, cgt',
			),
			array(
				'file'   => 'icon-manif.png',
				'folder' => 'icones-agenda',
				'title'  => 'Icône Grève & Manifestation',
				'alt'    => 'Manifestation',
				'tags'   => 'icone, agenda, greve, manif, mobilisation',
			),
			array(
				'file'   => 'icon-tractage.png',
				'folder' => 'icones-agenda',
				'title'  => 'Icône Tractage & Mégaphone',
				'alt'    => 'Tractage',
				'tags'   => 'icone, agenda, tractage, action, megaphone',
			),
			array(
				'file'   => 'icon-reunion-ce.png',
				'folder' => 'icones-agenda',
				'title'  => 'Icône Commission Exécutive / Réunion',
				'alt'    => 'Réunion CE',
				'tags'   => 'icone, agenda, reunion, ce, ag, congres',
			),
			array(
				'file'   => 'icon-formation.png',
				'folder' => 'icones-agenda',
				'title'  => 'Icône Formation Syndicale',
				'alt'    => 'Formation syndicale',
				'tags'   => 'icone, agenda, formation, stage, cfeses',
			),
			array(
				'file'   => 'icon-vote.png',
				'folder' => 'icones-agenda',
				'title'  => 'Icône Élections / Scrutin',
				'alt'    => 'Élections professionnelles',
				'tags'   => 'icone, agenda, vote, election, scrutin',
			),
			array(
				'file'   => 'icon-repas.png',
				'folder' => 'icones-agenda',
				'title'  => 'Icône Repas convivial',
				'alt'    => 'Repas convivial',
				'tags'   => 'icone, agenda, repas, convivialite, fete',
			),
			array(
				'file'   => 'icon-100-secu.png',
				'folder' => 'icones-agenda',
				'title'  => 'Icône 100 % Sécu',
				'alt'    => '100 % Sécurité sociale',
				'tags'   => 'icone, agenda, secu, debat, sante',
			),
			array(
				'file'   => 'visuel-elections-fp.jpg',
				'folder' => 'visuels-cgt-luttes',
				'title'  => 'Visuel Élections Fonction Publique 2026',
				'alt'    => 'Élections professionnelles de la fonction publique 2026',
				'tags'   => 'elections, fonction publique, vote, cgt',
			),
			array(
				'file'   => 'visuel-100-secu.jpg',
				'folder' => 'visuels-cgt-luttes',
				'title'  => 'Visuel Campagne 100 % Sécu',
				'alt'    => 'Campagne CGT 100 % Sécurité sociale',
				'tags'   => 'secu, debat, sante, cgt',
			),
			array(
				'file'   => 'visuel-stop-vss.jpg',
				'folder' => 'visuels-cgt-luttes',
				'title'  => 'Visuel STOP aux VSS (25 novembre)',
				'alt'    => 'Stop aux violences sexistes et sexuelles',
				'tags'   => 'vss, femmes, mixite, egalite, stop',
			),
			array(
				'file'   => 'visuel-stop-main.jpg',
				'folder' => 'visuels-cgt-luttes',
				'title'  => 'Badge STOP VSS',
				'alt'    => 'STOP VSS',
				'tags'   => 'vss, stop, badge',
			),
		);

		$seed_src_dir = CGT_MAIL_PATH . 'assets/seed-media/';
		foreach ( $seed_files as $item ) {
			$src  = $seed_src_dir . $item['file'];
			$dest = $library_dir . '/' . $item['file'];
			if ( ! file_exists( $src ) ) {
				continue;
			}
			if ( ! file_exists( $dest ) ) {
				@copy( $src, $dest );
			}

			$rel_path = 'library/' . $item['file'];
			if ( null !== CGT_Mail_DB::get_media_item_by_path( $rel_path ) ) {
				continue;
			}

			$actual_file = file_exists( $dest ) ? $dest : $src;
			$size_info   = @getimagesize( $actual_file );
			$width       = is_array( $size_info ) ? (int) $size_info[0] : 0;
			$height      = is_array( $size_info ) ? (int) $size_info[1] : 0;
			$mime        = is_array( $size_info ) && ! empty( $size_info['mime'] ) ? (string) $size_info['mime'] : 'image/png';
			$file_size   = file_exists( $actual_file ) ? (int) filesize( $actual_file ) : 0;

			CGT_Mail_DB::save_media_item(
				array(
					'folder_id' => $folder_ids[ $item['folder'] ] ?? 0,
					'title'     => $item['title'],
					'alt_text'  => $item['alt'],
					'file_path' => $rel_path,
					'file_url'  => self::get_seed_url( $item['file'] ),
					'mime_type' => $mime,
					'width'     => $width,
					'height'    => $height,
					'file_size' => $file_size,
					'tags'      => $item['tags'],
				)
			);
		}
	}

	/**
	 * Gère l'upload d'une image depuis le Studio vers /wp-content/uploads/cgt-mail/{Y}/{m}/
	 * avec validation stricte et conversion email-safe PNG/JPG Retina.
	 *
	 * @param array<string, mixed> $file Entrée $_FILES['file'].
	 * @return array<string, mixed>|WP_Error
	 */
	public static function handle_upload( array $file, int $folder_id = 0, string $title = '', string $alt = '', string $tags = '' ) {
		if ( empty( $file['tmp_name'] ) || ! is_string( $file['tmp_name'] ) || ! is_uploaded_file( $file['tmp_name'] ) ) {
			return new WP_Error( 'cgt_mail_upload_missing', 'Aucun fichier valide reçu.', array( 'status' => 400 ) );
		}

		$file_size = (int) ( $file['size'] ?? 0 );
		if ( $file_size <= 0 || $file_size > self::MAX_UPLOAD_SIZE ) {
			return new WP_Error( 'cgt_mail_upload_size', 'Fichier trop volumineux (maximum 10 Mo).', array( 'status' => 400 ) );
		}

		$orig_name = sanitize_file_name( (string) ( $file['name'] ?? 'image.png' ) );
		$allowed   = array(
			'jpg|jpeg|jpe' => 'image/jpeg',
			'png'          => 'image/png',
			'gif'          => 'image/gif',
			'webp'         => 'image/webp',
			'avif'         => 'image/avif',
			'bmp'          => 'image/bmp',
		);

		$checked = wp_check_filetype_and_ext( $file['tmp_name'], $orig_name, $allowed );
		$mime    = ! empty( $checked['type'] ) ? (string) $checked['type'] : '';

		// Vérification MIME réelle via getimagesize().
		$img_info = @getimagesize( $file['tmp_name'] );
		if ( ! is_array( $img_info ) || empty( $img_info['mime'] ) ) {
			return new WP_Error( 'cgt_mail_invalid_image', 'Le fichier envoyé n\'est pas une image raster valide (SVG et scripts interdits).', array( 'status' => 400 ) );
		}

		$real_mime = strtolower( (string) $img_info['mime'] );
		if ( ! in_array( $real_mime, array_values( $allowed ), true ) ) {
			return new WP_Error( 'cgt_mail_unsupported_mime', 'Format d\'image non supporté : ' . $real_mime, array( 'status' => 400 ) );
		}

		if ( '' === $mime ) {
			$mime = $real_mime;
		}

		$subpath  = gmdate( 'Y' ) . '/' . gmdate( 'm' );
		$dest_dir = self::ensure_directories( $subpath );

		$base_name = pathinfo( $orig_name, PATHINFO_FILENAME );
		$base_name = sanitize_title( $base_name );
		if ( '' === $base_name ) {
			$base_name = 'visuel-' . gmdate( 'His' );
		}

		$processed = self::process_image_to_email_safe( $file['tmp_name'], $dest_dir, $base_name, $real_mime, $subpath );
		if ( is_wp_error( $processed ) ) {
			return $processed;
		}

		$clean_title = '' !== trim( $title ) ? trim( $title ) : ucfirst( str_replace( '-', ' ', $base_name ) );
		$clean_alt   = '' !== trim( $alt ) ? trim( $alt ) : $clean_title;

		$item_id = CGT_Mail_DB::save_media_item(
			array(
				'folder_id' => max( 0, $folder_id ),
				'title'     => $clean_title,
				'alt_text'  => $clean_alt,
				'file_path' => $processed['file_path'],
				'file_url'  => $processed['file_url'],
				'mime_type' => $processed['mime_type'],
				'width'     => $processed['width'],
				'height'    => $processed['height'],
				'file_size' => $processed['file_size'],
				'tags'      => $tags,
			)
		);

		$item = CGT_Mail_DB::get_media_item( $item_id );
		if ( null === $item ) {
			return new WP_Error( 'cgt_mail_media_db_error', 'Impossible d\'enregistrer le média en base.', array( 'status' => 500 ) );
		}

		return $item;
	}

	/**
	 * Importe une image de la Médiathèque WordPress globale dans /uploads/cgt-mail/ en version email-safe.
	 *
	 * @return array<string, mixed>|WP_Error
	 */
	public static function import_from_wp_attachment( int $attachment_id, int $folder_id = 0 ) {
		if ( $attachment_id <= 0 ) {
			return new WP_Error( 'cgt_mail_invalid_attachment', 'Pièce jointe WordPress invalide.', array( 'status' => 400 ) );
		}

		$file_path = get_attached_file( $attachment_id );
		if ( ! is_string( $file_path ) || '' === $file_path || ! file_exists( $file_path ) ) {
			return new WP_Error( 'cgt_mail_attachment_missing', 'Fichier source introuvable sur le serveur.', array( 'status' => 404 ) );
		}

		$img_info = @getimagesize( $file_path );
		if ( ! is_array( $img_info ) || empty( $img_info['mime'] ) ) {
			return new WP_Error( 'cgt_mail_attachment_not_image', 'Cette pièce jointe n\'est pas une image raster compatible e-mail.', array( 'status' => 400 ) );
		}

		$subpath   = gmdate( 'Y' ) . '/' . gmdate( 'm' );
		$dest_dir  = self::ensure_directories( $subpath );
		$base_name = sanitize_title( pathinfo( $file_path, PATHINFO_FILENAME ) );
		if ( '' === $base_name ) {
			$base_name = 'wp-' . $attachment_id;
		}

		$processed = self::process_image_to_email_safe( $file_path, $dest_dir, $base_name, (string) $img_info['mime'], $subpath );
		if ( is_wp_error( $processed ) ) {
			return $processed;
		}

		$wp_title = get_the_title( $attachment_id );
		$wp_alt   = (string) get_post_meta( $attachment_id, '_wp_attachment_image_alt', true );

		$item_id = CGT_Mail_DB::save_media_item(
			array(
				'folder_id' => max( 0, $folder_id ),
				'title'     => '' !== $wp_title ? $wp_title : $base_name,
				'alt_text'  => '' !== $wp_alt ? $wp_alt : $wp_title,
				'file_path' => $processed['file_path'],
				'file_url'  => $processed['file_url'],
				'mime_type' => $processed['mime_type'],
				'width'     => $processed['width'],
				'height'    => $processed['height'],
				'file_size' => $processed['file_size'],
				'tags'      => 'wordpress',
			)
		);

		$item = CGT_Mail_DB::get_media_item( $item_id );
		if ( null === $item ) {
			return new WP_Error( 'cgt_mail_media_db_error', 'Erreur lors de l\'importation en base.', array( 'status' => 500 ) );
		}

		return $item;
	}

	/**
	 * Convertit une image source en PNG ou JPEG email-safe (<= 1104px de large, transparence préservée).
	 *
	 * @return array<string, mixed>|WP_Error
	 */
	private static function process_image_to_email_safe( string $src_path, string $dest_dir, string $base_name, string $source_mime, string $subpath ) {
		$size_info = @getimagesize( $src_path );
		$orig_w    = is_array( $size_info ) ? (int) $size_info[0] : 0;
		$orig_h    = is_array( $size_info ) ? (int) $size_info[1] : 0;

		// Conserve les petits GIF (ex. animés) tels quels si <= 1104px.
		if ( 'image/gif' === $source_mime && $orig_w > 0 && $orig_w <= self::MAX_WIDTH_PX ) {
			$unique_name = wp_unique_filename( $dest_dir, $base_name . '.gif' );
			$dest_file   = $dest_dir . '/' . $unique_name;
			if ( ! @copy( $src_path, $dest_file ) ) {
				return new WP_Error( 'cgt_mail_copy_failed', 'Impossible de copier le fichier GIF.', array( 'status' => 500 ) );
			}
			$rel_path = trim( $subpath, '/' ) . '/' . $unique_name;
			return array(
				'file_path' => $rel_path,
				'file_url'  => self::get_base_url() . '/' . $rel_path,
				'mime_type' => 'image/gif',
				'width'     => $orig_w,
				'height'    => $orig_h,
				'file_size' => (int) filesize( $dest_file ),
			);
		}

		$keep_png    = in_array( $source_mime, array( 'image/png', 'image/gif' ), true );
		$target_ext  = $keep_png ? 'png' : 'jpg';
		$target_mime = $keep_png ? 'image/png' : 'image/jpeg';

		// Si WebP ou AVIF, on privilégie JPEG sauf si petit visuel/logo (<= 600px -> PNG pour préserver une éventuelle transparence).
		if ( in_array( $source_mime, array( 'image/webp', 'image/avif' ), true ) && $orig_w > 0 && $orig_w <= 600 ) {
			$target_ext  = 'png';
			$target_mime = 'image/png';
		}

		$unique_name = wp_unique_filename( $dest_dir, $base_name . '.' . $target_ext );
		$dest_file   = $dest_dir . '/' . $unique_name;

		$editor = wp_get_image_editor( $src_path );
		if ( ! is_wp_error( $editor ) ) {
			if ( $orig_w > self::MAX_WIDTH_PX ) {
				$editor->resize( self::MAX_WIDTH_PX, null, false );
			}
			if ( 'image/jpeg' === $target_mime ) {
				$editor->set_quality( 85 );
			}
			$saved = $editor->save( $dest_file, $target_mime );
			if ( ! is_wp_error( $saved ) && ! empty( $saved['path'] ) && file_exists( $saved['path'] ) ) {
				$actual_name = basename( (string) $saved['path'] );
				$rel_path    = trim( $subpath, '/' ) . '/' . $actual_name;
				return array(
					'file_path' => $rel_path,
					'file_url'  => self::get_base_url() . '/' . $rel_path,
					'mime_type' => (string) ( $saved['mime-type'] ?? $target_mime ),
					'width'     => (int) ( $saved['width'] ?? $orig_w ),
					'height'    => (int) ( $saved['height'] ?? $orig_h ),
					'file_size' => (int) filesize( (string) $saved['path'] ),
				);
			}
		}

		// Repli sécurisé si GD/Imagick indisponible et source déjà JPG/PNG.
		if ( in_array( $source_mime, array( 'image/jpeg', 'image/png' ), true ) ) {
			$fallback_ext  = 'image/png' === $source_mime ? 'png' : 'jpg';
			$fallback_name = wp_unique_filename( $dest_dir, $base_name . '.' . $fallback_ext );
			$fallback_dest = $dest_dir . '/' . $fallback_name;
			if ( @copy( $src_path, $fallback_dest ) ) {
				$rel_path = trim( $subpath, '/' ) . '/' . $fallback_name;
				return array(
					'file_path' => $rel_path,
					'file_url'  => self::get_base_url() . '/' . $rel_path,
					'mime_type' => $source_mime,
					'width'     => $orig_w,
					'height'    => $orig_h,
					'file_size' => (int) filesize( $fallback_dest ),
				);
			}
		}

		return new WP_Error( 'cgt_mail_image_process_failed', 'Impossible de convertir l\'image en format compatible e-mail (PNG/JPG).', array( 'status' => 500 ) );
	}

	/**
	 * Liste en lecture seule les images ou tracts PDF de la Médiathèque WordPress globale.
	 *
	 * @return array<string, mixed>
	 */
	public static function list_wp_media( string $search = '', string $type = 'image', int $page = 1, int $per_page = 24 ): array {
		$mime_type = 'pdf' === $type ? 'application/pdf' : array( 'image/jpeg', 'image/png', 'image/gif', 'image/webp' );

		$query = new WP_Query(
			array(
				'post_type'      => 'attachment',
				'post_status'    => 'inherit',
				'post_mime_type' => $mime_type,
				's'              => sanitize_text_field( $search ),
				'posts_per_page' => max( 1, min( 60, $per_page ) ),
				'paged'          => max( 1, $page ),
				'orderby'        => 'date',
				'order'          => 'DESC',
			)
		);

		$items = array();
		foreach ( $query->posts as $post ) {
			if ( ! $post instanceof WP_Post ) {
				continue;
			}
			$id  = (int) $post->ID;
			$url = self::force_absolute_https( (string) wp_get_attachment_url( $id ) );

			if ( 'pdf' === $type ) {
				$file_path = get_attached_file( $id );
				$size      = is_string( $file_path ) && file_exists( $file_path ) ? (int) filesize( $file_path ) : 0;
				$items[]   = array(
					'id'         => $id,
					'title'      => get_the_title( $id ),
					'url'        => $url,
					'filename'   => wp_basename( $url ),
					'size_human' => $size > 0 ? size_format( $size ) : '',
					'date'       => get_the_date( 'd/m/Y', $id ),
					'mime_type'  => 'application/pdf',
				);
			} else {
				$thumb   = wp_get_attachment_image_url( $id, 'medium' );
				$meta    = wp_get_attachment_metadata( $id );
				$items[] = array(
					'id'        => $id,
					'title'     => get_the_title( $id ),
					'alt'       => (string) get_post_meta( $id, '_wp_attachment_image_alt', true ),
					'url'       => $url,
					'thumb_url' => $thumb ? self::force_absolute_https( (string) $thumb ) : $url,
					'width'     => is_array( $meta ) ? (int) ( $meta['width'] ?? 0 ) : 0,
					'height'    => is_array( $meta ) ? (int) ( $meta['height'] ?? 0 ) : 0,
					'mime_type' => (string) $post->post_mime_type,
				);
			}
		}

		return array(
			'items'       => $items,
			'total'       => (int) $query->found_posts,
			'total_pages' => (int) $query->max_num_pages,
		);
	}
}
