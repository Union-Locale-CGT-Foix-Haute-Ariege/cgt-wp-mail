<?php
/**
 * Pont strictement en lecture seule vers les Articles WordPress natifs & cgt-wp-theme.
 *
 * Propose 2 modes d'insertion en blocs déverrouillés :
 * 1. summary_card : Carte Résumé d'article (vignette email-safe + titre + extrait + bouton Lire + bouton Tract PDF).
 * 2. full_import  : Parse les blocs Gutenberg (parse_blocks) ou HTML classique et les convertit en blocs éditables.
 *
 * @package CGT_WP_Mail
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class CGT_Mail_Bridge_Posts {

	/**
	 * Liste les catégories WordPress publiées.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	public static function get_categories(): array {
		$cats = get_categories(
			array(
				'hide_empty' => true,
				'orderby'    => 'name',
				'order'      => 'ASC',
			)
		);

		if ( ! is_array( $cats ) ) {
			return array();
		}

		$out = array();
		foreach ( $cats as $cat ) {
			if ( ! $cat instanceof WP_Term ) {
				continue;
			}
			$out[] = array(
				'id'    => (int) $cat->term_id,
				'slug'  => (string) $cat->slug,
				'name'  => (string) $cat->name,
				'count' => (int) $cat->count,
			);
		}

		return $out;
	}

	/**
	 * Liste et recherche les derniers articles publiés en lecture seule.
	 *
	 * @param array<string, mixed> $params Filtres (search, category, page, per_page).
	 * @return array<string, mixed>
	 */
	public static function query_posts( array $params = array() ): array {
		$query_args = array(
			'post_type'      => 'post',
			'post_status'    => 'publish',
			's'              => sanitize_text_field( (string) ( $params['search'] ?? '' ) ),
			'posts_per_page' => max( 1, min( 40, (int) ( $params['per_page'] ?? 20 ) ) ),
			'paged'          => max( 1, (int) ( $params['page'] ?? 1 ) ),
			'orderby'        => 'date',
			'order'          => 'DESC',
		);

		$cat = absint( $params['category'] ?? 0 );
		if ( $cat > 0 ) {
			$query_args['cat'] = $cat;
		}

		$query = new WP_Query( $query_args );
		$items = array();

		foreach ( $query->posts as $post ) {
			if ( ! $post instanceof WP_Post ) {
				continue;
			}
			$post_id    = (int) $post->ID;
			$thumb_id   = (int) get_post_thumbnail_id( $post_id );
			$thumb_url  = $thumb_id > 0 ? (string) wp_get_attachment_image_url( $thumb_id, 'medium_large' ) : '';
			$pdf_attach = self::detect_post_pdf( $post );

			$raw_excerpt = '' !== trim( $post->post_excerpt )
				? $post->post_excerpt
				: wp_trim_words( wp_strip_all_tags( strip_shortcodes( $post->post_content ) ), 32, '…' );

			$post_cats = get_the_category( $post_id );
			$cat_names = array();
			if ( is_array( $post_cats ) ) {
				foreach ( $post_cats as $c ) {
					if ( $c instanceof WP_Term ) {
						$cat_names[] = $c->name;
					}
				}
			}

			$items[] = array(
				'id'             => $post_id,
				'title'          => html_entity_decode( get_the_title( $post_id ), ENT_QUOTES, 'UTF-8' ),
				'url'            => CGT_Mail_Media_Manager::force_absolute_https( (string) get_permalink( $post_id ) ),
				'date'           => get_the_date( 'j F Y', $post_id ),
				'excerpt'        => trim( wp_strip_all_tags( $raw_excerpt ) ),
				'categories'     => $cat_names,
				'thumbnail_id'   => $thumb_id,
				'thumbnail_url'  => '' !== $thumb_url ? CGT_Mail_Media_Manager::force_absolute_https( $thumb_url ) : '',
				'pdf_attachment' => $pdf_attach,
			);
		}

		return array(
			'available'   => true,
			'items'       => $items,
			'total'       => (int) $query->found_posts,
			'total_pages' => (int) $query->max_num_pages,
			'categories'  => self::get_categories(),
		);
	}

	/**
	 * Convertit un article WordPress en blocs standards déverrouillés.
	 *
	 * @return array{blocks: array<int, array<string, mixed>>, attachments_memo: array<int, array<string, string>>}
	 */
	public static function build_blocks( int $post_id, string $mode = 'summary_card' ): array {
		$post = get_post( $post_id );
		if ( ! $post instanceof WP_Post || 'post' !== $post->post_type || 'publish' !== $post->post_status ) {
			return array(
				'blocks'           => array(),
				'attachments_memo' => array(),
			);
		}

		$mode       = ( 'full_import' === $mode ) ? 'full_import' : 'summary_card';
		$title      = html_entity_decode( get_the_title( $post_id ), ENT_QUOTES, 'UTF-8' );
		$url        = CGT_Mail_Media_Manager::force_absolute_https( (string) get_permalink( $post_id ) );
		$date       = get_the_date( 'j F Y', $post_id );
		$thumb_id   = (int) get_post_thumbnail_id( $post_id );
		$thumb_url  = self::resolve_email_safe_thumbnail( $thumb_id );
		$pdf        = self::detect_post_pdf( $post );
		$memo       = array();
		$blocks     = array();

		if ( null !== $pdf ) {
			$memo[] = array(
				'title' => (string) $pdf['label'],
				'url'   => (string) $pdf['url'],
			);
		}

		if ( 'summary_card' === $mode ) {
			$excerpt = '' !== trim( $post->post_excerpt )
				? trim( wp_strip_all_tags( $post->post_excerpt ) )
				: wp_trim_words( wp_strip_all_tags( strip_shortcodes( $post->post_content ) ), 34, '…' );

			$content_html = '<p style="font-size:12px;color:#555555;margin-bottom:4px;">Actualité du ' . esc_html( $date ) . '</p>'
				. '<p style="font-size:18px;margin-bottom:6px;"><a href="' . esc_url( $url ) . '" style="color:#1c1e21;text-decoration:none;"><strong>' . esc_html( $title ) . '</strong></a></p>'
				. '<p>' . esc_html( $excerpt ) . '</p>';

			if ( '' !== $thumb_url ) {
				$blocks[] = CGT_Mail_Templates::make_block(
					'media_card',
					array(
						'imageSrc'     => $thumb_url,
						'imageAlt'     => $title,
						'imageWidth'   => 150,
						'imageRadius'  => 6,
						'contentHtml'  => $content_html,
						'buttonText'   => '',
						'buttonUrl'    => '',
						'buttonBg'     => '#d20012',
						'buttonColor'  => '#ffffff',
						'bgColor'      => '#ffffff',
						'borderColor'  => '#cbd5e1',
						'borderWidth'  => 1,
						'borderRadius' => 8,
						'padding'      => 12,
					)
				);
			} else {
				$blocks[] = CGT_Mail_Templates::make_block(
					'callout_box',
					array(
						'badgeText'       => 'ACTUALITÉ UL CGT',
						'badgeBg'         => '#d20012',
						'badgeColor'      => '#ffffff',
						'titleHtml'       => esc_html( $title ),
						'bodyHtml'        => '<p>' . esc_html( $excerpt ) . '</p>',
						'bgColor'         => '#ffffff',
						'borderColor'     => '#cbd5e1',
						'borderWidth'     => 1,
						'borderLeftColor' => '#d20012',
						'borderLeftWidth' => 4,
						'borderRadius'    => 8,
						'padding'         => 16,
					)
				);
			}

			$buttons = array(
				array(
					'label'        => 'Lire l\'article sur cgt-fha.fr',
					'url'          => $url,
					'bgColor'      => '#d20012',
					'textColor'    => '#ffffff',
					'borderRadius' => 6,
					'fontSize'     => 14,
					'borderColor'  => '',
				),
			);

			if ( null !== $pdf ) {
				$buttons[] = array(
					'label'        => 'Télécharger le tract (PDF)',
					'url'          => (string) $pdf['url'],
					'bgColor'      => '#1c1e21',
					'textColor'    => '#ffffff',
					'borderRadius' => 6,
					'fontSize'     => 14,
					'borderColor'  => '',
				);
			}

			$blocks[] = CGT_Mail_Templates::make_block(
				'button_group',
				array(
					'align'     => 'center',
					'gap'       => 10,
					'fullWidth' => false,
					'buttons'   => $buttons,
				)
			);
		} else {
			// Mode full_import : convertit l'article complet en blocs éditables.
			$blocks[] = CGT_Mail_Templates::make_block(
				'red_banner',
				array(
					'layout'      => '1col',
					'titleHtml'   => esc_html( $title ),
					'iconSrc'     => '',
					'iconAlt'     => '',
					'iconWidth'   => 56,
					'bgColor'     => '#d20012',
					'textColor'   => '#ffffff',
					'fontSize'    => 22,
					'align'       => 'center',
					'borderColor' => '#dbdbdb',
					'borderWidth' => 2,
				)
			);

			if ( '' !== $thumb_url ) {
				$blocks[] = CGT_Mail_Templates::make_block(
					'image',
					array(
						'src'          => $thumb_url,
						'alt'          => $title,
						'width'        => 552,
						'align'        => 'center',
						'linkUrl'      => $url,
						'caption'      => '',
						'borderRadius' => 0,
						'borderWidth'  => 0,
						'borderColor'  => '#e2e8f0',
						'isBanner'     => false,
					)
				);
			}

			$parsed_blocks = self::convert_post_content_to_blocks( $post->post_content );
			foreach ( $parsed_blocks as $b ) {
				$blocks[] = $b;
			}

			$cta_buttons = array(
				array(
					'label'        => 'Lire sur cgt-fha.fr',
					'url'          => $url,
					'bgColor'      => '#d20012',
					'textColor'    => '#ffffff',
					'borderRadius' => 6,
					'fontSize'     => 14,
					'borderColor'  => '',
				),
			);
			if ( null !== $pdf ) {
				$cta_buttons[] = array(
					'label'        => 'Télécharger le tract (PDF)',
					'url'          => (string) $pdf['url'],
					'bgColor'      => '#1c1e21',
					'textColor'    => '#ffffff',
					'borderRadius' => 6,
					'fontSize'     => 14,
					'borderColor'  => '',
				);
			}

			$blocks[] = CGT_Mail_Templates::make_block(
				'button_group',
				array(
					'align'     => 'center',
					'gap'       => 10,
					'fullWidth' => false,
					'buttons'   => $cta_buttons,
				)
			);
		}

		/**
		 * Filtre les blocs générés par le pont Actualités.
		 */
		$blocks = (array) apply_filters( 'cgt_mail_post_blocks', $blocks, $post, $mode );

		return array(
			'blocks'           => $blocks,
			'attachments_memo' => $memo,
		);
	}

	/**
	 * Convertit le contenu Gutenberg ou HTML classique d'un article en blocs standards déverrouillés.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	private static function convert_post_content_to_blocks( string $content ): array {
		$out = array();
		if ( function_exists( 'has_blocks' ) && has_blocks( $content ) ) {
			$wp_blocks = parse_blocks( $content );
			$text_buf  = '';

			$flush_text = static function () use ( &$text_buf, &$out ): void {
				$trimmed = trim( $text_buf );
				if ( '' !== $trimmed ) {
					$out[]    = CGT_Mail_Templates::make_block(
						'text',
						array(
							'html'       => $trimmed,
							'fontFamily' => 'Arial, Helvetica, sans-serif',
							'fontSize'   => 16,
							'lineHeight' => 1.45,
							'color'      => '#000000',
							'align'      => 'left',
						)
					);
					$text_buf = '';
				}
			};

			foreach ( $wp_blocks as $wb ) {
				$name = (string) ( $wb['blockName'] ?? '' );
				if ( '' === $name ) {
					continue;
				}
				$rendered = trim( (string) render_block( $wb ) );

				if ( in_array( $name, array( 'core/paragraph', 'core/heading', 'core/list' ), true ) ) {
					$text_buf .= $rendered . "\n";
				} elseif ( 'core/image' === $name ) {
					$flush_text();
					$att_id = absint( $wb['attrs']['id'] ?? 0 );
					$src    = $att_id > 0 ? self::resolve_email_safe_thumbnail( $att_id ) : '';
					if ( '' === $src && preg_match( '/src="([^"]+)"/i', $rendered, $m ) ) {
						$src = CGT_Mail_Media_Manager::force_absolute_https( $m[1] );
					}
					if ( '' !== $src ) {
						$alt = preg_match( '/alt="([^"]*)"/i', $rendered, $am ) ? html_entity_decode( $am[1], ENT_QUOTES, 'UTF-8' ) : '';
						$out[] = CGT_Mail_Templates::make_block(
							'image',
							array(
								'src'          => $src,
								'alt'          => $alt,
								'width'        => 552,
								'align'        => 'center',
								'linkUrl'      => '',
								'caption'      => '',
								'borderRadius' => 0,
								'borderWidth'  => 0,
								'borderColor'  => '#e2e8f0',
								'isBanner'     => false,
							)
						);
					}
				} elseif ( 'core/quote' === $name ) {
					$flush_text();
					$out[] = CGT_Mail_Templates::make_block(
						'callout_box',
						array(
							'badgeText'       => '',
							'badgeBg'         => '#d20012',
							'badgeColor'      => '#ffffff',
							'titleHtml'       => '',
							'bodyHtml'        => $rendered,
							'bgColor'         => '#f8fafc',
							'borderColor'     => '#e2e8f0',
							'borderWidth'     => 1,
							'borderLeftColor' => '#d20012',
							'borderLeftWidth' => 4,
							'borderRadius'    => 6,
							'padding'         => 14,
						)
					);
				} elseif ( 'core/separator' === $name ) {
					$flush_text();
					$out[] = CGT_Mail_Templates::make_block(
						'divider',
						array(
							'height'       => 2,
							'style'        => 'solid',
							'color'        => '#d1d5db',
							'widthPercent' => 100,
							'align'        => 'center',
						)
					);
				} elseif ( 'core/buttons' === $name || 'core/file' === $name ) {
					$flush_text();
					if ( preg_match_all( '#<a\b[^>]*href="([^"]+)"[^>]*>(.*?)</a>#is', $rendered, $matches, PREG_SET_ORDER ) ) {
						$btns = array();
						foreach ( $matches as $m ) {
							$lbl = trim( wp_strip_all_tags( $m[2] ) );
							if ( '' !== $lbl ) {
								$btns[] = array(
									'label'        => $lbl,
									'url'          => CGT_Mail_Media_Manager::force_absolute_https( $m[1] ),
									'bgColor'      => '#d20012',
									'textColor'    => '#ffffff',
									'borderRadius' => 6,
									'fontSize'     => 14,
									'borderColor'  => '',
								);
							}
						}
						if ( ! empty( $btns ) ) {
							$out[] = CGT_Mail_Templates::make_block(
								'button_group',
								array(
									'align'     => 'center',
									'gap'       => 10,
									'fullWidth' => false,
									'buttons'   => $btns,
								)
							);
						}
					}
				} elseif ( '' !== trim( wp_strip_all_tags( $rendered ) ) ) {
					$text_buf .= '<p>' . wp_kses_post( $rendered ) . '</p>';
				}
			}

			$flush_text();
			if ( ! empty( $out ) ) {
				return $out;
			}
		}

		// Repli contenu classique HTML.
		$clean = wpautop( strip_shortcodes( $content ) );
		if ( '' !== trim( wp_strip_all_tags( $clean ) ) ) {
			$out[] = CGT_Mail_Templates::make_block(
				'text',
				array(
					'html'       => $clean,
					'fontFamily' => 'Arial, Helvetica, sans-serif',
					'fontSize'   => 16,
					'lineHeight' => 1.45,
					'color'      => '#000000',
					'align'      => 'left',
				)
			);
		}

		return $out;
	}

	/**
	 * Convertit une vignette WordPress en image email-safe dans /uploads/cgt-mail/ (ou repli URL directe).
	 */
	private static function resolve_email_safe_thumbnail( int $attachment_id ): string {
		if ( $attachment_id <= 0 ) {
			return '';
		}
		$imported = CGT_Mail_Media_Manager::import_from_wp_attachment( $attachment_id, 0 );
		if ( is_array( $imported ) && ! empty( $imported['file_url'] ) ) {
			return (string) $imported['file_url'];
		}
		$fallback = wp_get_attachment_image_url( $attachment_id, 'large' );
		return $fallback ? CGT_Mail_Media_Manager::force_absolute_https( (string) $fallback ) : '';
	}

	/**
	 * Détecte en lecture seule un éventuel tract PDF associé à l'article.
	 *
	 * @return array{url: string, label: string}|null
	 */
	private static function detect_post_pdf( WP_Post $post ): ?array {
		$post_id   = (int) $post->ID;
		$meta_keys = (array) apply_filters(
			'cgt_mail_post_pdf_meta_keys',
			array( '_cgt_tract_pdf', '_cgt_pdf_id', '_cgt_pdf_url', 'tract_pdf', 'pdf_url' )
		);

		foreach ( $meta_keys as $key ) {
			$val = get_post_meta( $post_id, (string) $key, true );
			if ( is_numeric( $val ) && (int) $val > 0 ) {
				$u = wp_get_attachment_url( (int) $val );
				if ( is_string( $u ) && preg_match( '/\.pdf(\?.*)?$/i', $u ) ) {
					return array(
						'url'   => CGT_Mail_Media_Manager::force_absolute_https( $u ),
						'label' => get_the_title( (int) $val ) ?: wp_basename( $u ),
					);
				}
			} elseif ( is_string( $val ) && preg_match( '/\.pdf(\?.*)?$/i', $val ) ) {
				return array(
					'url'   => CGT_Mail_Media_Manager::force_absolute_https( $val ),
					'label' => wp_basename( $val ),
				);
			}
		}

		// Pièces jointes PDF enfants.
		$attached = get_attached_media( 'application/pdf', $post_id );
		if ( ! empty( $attached ) ) {
			$first = reset( $attached );
			if ( $first instanceof WP_Post ) {
				$u = wp_get_attachment_url( (int) $first->ID );
				if ( is_string( $u ) && '' !== $u ) {
					return array(
						'url'   => CGT_Mail_Media_Manager::force_absolute_https( $u ),
						'label' => get_the_title( (int) $first->ID ) ?: wp_basename( $u ),
					);
				}
			}
		}

		// Liens .pdf dans le contenu (ex. bloc core/file ou .cgt-pdf-card de cgt-wp-theme).
		if ( preg_match( '/href="([^"]+\.pdf(?:\?[^"]*)?)"/i', $post->post_content, $m ) ) {
			$u = CGT_Mail_Media_Manager::force_absolute_https( html_entity_decode( $m[1], ENT_QUOTES, 'UTF-8' ) );
			return array(
				'url'   => $u,
				'label' => wp_basename( (string) wp_parse_url( $u, PHP_URL_PATH ) ),
			);
		}

		return null;
	}
}
