<?php
/**
 * Pont strictement en lecture seule vers cgt-wp-calendar.
 *
 * S'appuie exclusivement sur l'API publique documentée dans ../ressources/docs/calendrier/ :
 * - CGT_Cal_Event_Service::query_events()
 * - CGT_Cal_Event_Service::get_event_dto()
 * - CGT_Cal_Event_Service::get_event_types_with_counts()
 * Et détecte défensivement cgt_sondages_get_event_registration() si cgt-wp-sondages est actif.
 *
 * @package CGT_WP_Mail
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class CGT_Mail_Bridge_Calendar {

	/**
	 * Vérifie si cgt-wp-calendar est actif et disponible.
	 */
	public static function is_available(): bool {
		return class_exists( 'CGT_Cal_Event_Service' );
	}

	/**
	 * Liste les types d'évènements cgt_event_type avec compteurs.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	public static function get_types(): array {
		if ( ! self::is_available() || ! method_exists( 'CGT_Cal_Event_Service', 'get_event_types_with_counts' ) ) {
			return array();
		}

		$types = CGT_Cal_Event_Service::get_event_types_with_counts();
		return is_array( $types ) ? $types : array();
	}

	/**
	 * Recherche des évènements en lecture seule via CGT_Cal_Event_Service::query_events().
	 *
	 * @param array<string, mixed> $params Filtres (search, type, from, to, include_past, per_page).
	 * @return array<string, mixed>
	 */
	public static function query_events( array $params = array() ): array {
		if ( ! self::is_available() ) {
			return array(
				'available' => false,
				'items'     => array(),
				'total'     => 0,
				'types'     => array(),
				'icons'     => CGT_Mail_Media_Manager::get_agenda_icons_catalog(),
			);
		}

		$args = array(
			'search'       => sanitize_text_field( (string) ( $params['search'] ?? '' ) ),
			'type'         => sanitize_title( (string) ( $params['type'] ?? '' ) ),
			'from'         => sanitize_text_field( (string) ( $params['from'] ?? '' ) ),
			'to'           => sanitize_text_field( (string) ( $params['to'] ?? '' ) ),
			'include_past' => ! empty( $params['include_past'] ),
			'per_page'     => max( 1, min( 60, (int) ( $params['per_page'] ?? 30 ) ) ),
			'page'         => max( 1, (int) ( $params['page'] ?? 1 ) ),
			'order'        => 'ASC',
		);

		$res   = CGT_Cal_Event_Service::query_events( $args );
		$items = is_array( $res['items'] ?? null ) ? $res['items'] : array();

		// Enrichit en lecture seule avec une éventuelle inscription cgt-wp-sondages rattachée.
		foreach ( $items as &$event ) {
			if ( ! is_array( $event ) || empty( $event['id'] ) ) {
				continue;
			}
			$event['suggested_icon'] = self::resolve_icon_for_event( $event );
			$event['linked_sondage'] = self::resolve_linked_sondage( (int) $event['id'] );
		}
		unset( $event );

		return array(
			'available' => true,
			'items'     => $items,
			'total'     => (int) ( $res['total'] ?? count( $items ) ),
			'types'     => self::get_types(),
			'icons'     => CGT_Mail_Media_Manager::get_agenda_icons_catalog(),
		);
	}

	/**
	 * Convertit 1 ou N évènements en blocs standards déverrouillés selon le style choisi.
	 *
	 * @param array<int, int> $event_ids       IDs cgt_event.
	 * @param string          $style           'agenda_card' | 'callout_rdv' | 'pill_date_ce'.
	 * @param string          $custom_icon_url URL d'icône personnalisée (optionnel).
	 * @param string          $border_color    Couleur de bordure pour agenda_card (#ff66c4 ou #d20012).
	 * @return array<int, array<string, mixed>>
	 */
	public static function build_blocks( array $event_ids, string $style = 'agenda_card', string $custom_icon_url = '', string $border_color = '#ff66c4' ): array {
		if ( ! self::is_available() || empty( $event_ids ) ) {
			return array();
		}

		$style = in_array( $style, array( 'agenda_card', 'callout_rdv', 'pill_date_ce' ), true ) ? $style : 'agenda_card';
		$blocks = array();
		$events = array();

		foreach ( $event_ids as $raw_id ) {
			$event_id = absint( $raw_id );
			if ( $event_id <= 0 ) {
				continue;
			}
			$event = CGT_Cal_Event_Service::get_event_dto( $event_id );
			if ( ! is_array( $event ) ) {
				continue;
			}
			$events[] = $event;

			$title     = (string) ( $event['title'] ?? '' );
			$url       = (string) ( $event['url'] ?? '' );
			$ics_url   = (string) ( $event['ics_url'] ?? '' );
			$excerpt   = trim( (string) ( $event['excerpt'] ?? '' ) );
			$date_box  = is_array( $event['formatted_date_box'] ?? null ) ? $event['formatted_date_box'] : array();
			$date_lbl  = (string) ( $date_box['date_label'] ?? '' );
			$card_date = (string) ( $date_box['card_date'] ?? $date_lbl );
			$time_lbl  = (string) ( $date_box['time_label'] ?? '' );
			$loc       = is_array( $event['location'] ?? null ) ? $event['location'] : array();
			$loc_name  = trim( (string) ( $loc['name'] ?? '' ) );
			$loc_addr  = trim( (string) ( $loc['address'] ?? '' ) );
			$loc_map   = trim( (string) ( $loc['map_url'] ?? '' ) );
			$loc_line  = implode( ' — ', array_filter( array( $loc_name, $loc_addr ) ) );
			$reg       = self::resolve_effective_registration( $event );
			$attach    = is_array( $event['attachment'] ?? null ) ? $event['attachment'] : null;

			if ( 'agenda_card' === $style ) {
				$icon_url = '' !== trim( $custom_icon_url ) ? trim( $custom_icon_url ) : self::resolve_icon_for_event( $event );
				$title_html = '' !== $url
					? '<a href="' . esc_url( $url ) . '" style="color:#1a62ff;text-decoration:underline;"><strong>' . esc_html( $title ) . '</strong></a>'
					: '<strong>' . esc_html( $title ) . '</strong>';

				$meta_parts = array_filter( array( $date_lbl, $time_lbl, $loc_name ) );
				$meta_line  = implode( ' — ', $meta_parts );

				$content = '<p style="font-size:18px;margin-bottom:4px;">' . $title_html . '</p>'
					. '<p>' . esc_html( $meta_line ) . ( '' !== $loc_addr && $loc_addr !== $loc_name ? ' (' . esc_html( $loc_addr ) . ')' : '' ) . '</p>';

				if ( null !== $attach && ! empty( $attach['url'] ) ) {
					$content .= '<p><a href="' . esc_url( (string) $attach['url'] ) . '" style="color:#1a62ff;text-decoration:underline;">' . esc_html( (string) ( $attach['label'] ?? 'Voir le document joint' ) ) . '</a></p>';
				}

				$btn_text = '';
				$btn_url  = '';
				if ( null !== $reg && ! empty( $reg['is_open'] ) && ! empty( $reg['target_url'] ) ) {
					$btn_text = (string) ( $reg['label'] ?: "S'inscrire" );
					$btn_url  = (string) $reg['target_url'];
				}

				$blocks[] = CGT_Mail_Templates::make_block(
					'media_card',
					array(
						'imageSrc'     => $icon_url,
						'imageAlt'     => $title,
						'imageWidth'   => 45,
						'imageRadius'  => 4,
						'contentHtml'  => $content,
						'buttonText'   => $btn_text,
						'buttonUrl'    => $btn_url,
						'buttonBg'     => '#d20012',
						'buttonColor'  => '#ffffff',
						'bgColor'      => '#ffffff',
						'borderColor'  => preg_match( '/^#[0-9a-fA-F]{6}$/', $border_color ) ? $border_color : '#ff66c4',
						'borderWidth'  => 2,
						'borderRadius' => 10,
						'padding'      => 10,
					)
				);
			} elseif ( 'callout_rdv' === $style ) {
				$body_lines = array();
				if ( '' !== $date_lbl ) {
					$body_lines[] = '<p>📅 <strong>Date :</strong> ' . esc_html( $date_lbl ) . '</p>';
				}
				if ( '' !== $time_lbl ) {
					$body_lines[] = '<p>🕒 <strong>Horaire :</strong> ' . esc_html( $time_lbl ) . '</p>';
				}
				if ( '' !== $loc_line ) {
					$loc_html = esc_html( $loc_line );
					if ( '' !== $loc_map ) {
						$loc_html .= ' (<a href="' . esc_url( $loc_map ) . '" style="color:#1a62ff;text-decoration:underline;">voir le plan</a>)';
					}
					$body_lines[] = '<p>📍 <strong>Lieu :</strong> ' . $loc_html . '</p>';
				}
				if ( '' !== $excerpt ) {
					$body_lines[] = '<p>' . esc_html( $excerpt ) . '</p>';
				}
				if ( '' !== $ics_url ) {
					$body_lines[] = '<p><a href="' . esc_url( $ics_url ) . '" style="color:#555555;text-decoration:underline;">Ajouter à mon agenda (.ics)</a></p>';
				}

				$blocks[] = CGT_Mail_Templates::make_block(
					'callout_box',
					array(
						'badgeText'       => '📍 RENDEZ-VOUS',
						'badgeBg'         => '#d20012',
						'badgeColor'      => '#ffffff',
						'titleHtml'       => esc_html( $title ),
						'bodyHtml'        => implode( '', $body_lines ),
						'bgColor'         => '#fff5f5',
						'borderColor'     => '#f1d0d4',
						'borderWidth'     => 1,
						'borderLeftColor' => '#d20012',
						'borderLeftWidth' => 4,
						'borderRadius'    => 8,
						'padding'         => 16,
					)
				);

				$cta_buttons = array();
				if ( null !== $reg && ! empty( $reg['is_open'] ) && ! empty( $reg['target_url'] ) ) {
					$cta_buttons[] = array(
						'label'        => (string) ( $reg['label'] ?: "S'inscrire" ),
						'url'          => (string) $reg['target_url'],
						'bgColor'      => '#d20012',
						'textColor'    => '#ffffff',
						'borderRadius' => 6,
						'fontSize'     => 15,
						'borderColor'  => '',
					);
				}
				if ( null !== $attach && ! empty( $attach['url'] ) ) {
					$cta_buttons[] = array(
						'label'        => (string) ( $attach['label'] ?: 'Télécharger le tract (PDF)' ),
						'url'          => (string) $attach['url'],
						'bgColor'      => '#1c1e21',
						'textColor'    => '#ffffff',
						'borderRadius' => 6,
						'fontSize'     => 14,
						'borderColor'  => '',
					);
				} elseif ( '' !== $url && empty( $cta_buttons ) ) {
					$cta_buttons[] = array(
						'label'        => 'Voir la fiche sur cgt-fha.fr',
						'url'          => $url,
						'bgColor'      => '#d20012',
						'textColor'    => '#ffffff',
						'borderRadius' => 6,
						'fontSize'     => 14,
						'borderColor'  => '',
					);
				}

				if ( ! empty( $cta_buttons ) ) {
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
			} elseif ( 'pill_date_ce' === $style ) {
				$blocks[] = CGT_Mail_Templates::make_block(
					'pill_badge',
					array(
						'introHtml'     => 'Camarade, tu es convié·e au prochain rendez-vous <strong>' . esc_html( $title ) . '</strong> qui se tiendra le',
						'pillText'      => '' !== $card_date ? $card_date : $date_lbl,
						'pillBg'        => '#e6e6e6',
						'pillColor'     => '#000000',
						'pillFontSize'  => 30,
						'subline1Html'  => '<strong>' . esc_html( '' !== $time_lbl ? $time_lbl : 'À préciser' ) . '</strong>',
						'subline1Size'  => 26,
						'connectorText' => '' !== $loc_name ? 'à' : '',
						'subline2Html'  => esc_html( $loc_name ),
						'subline2Size'  => 28,
						'align'         => 'center',
					)
				);
			}
		}

		/**
		 * Filtre les blocs générés par le pont Calendrier.
		 */
		return (array) apply_filters( 'cgt_mail_calendar_blocks', $blocks, $events, $style );
	}

	/**
	 * Associe automatiquement une icône locale au slug cgt_event_type de l'évènement.
	 *
	 * @param array<string, mixed> $event EventDto.
	 */
	private static function resolve_icon_for_event( array $event ): string {
		$types = is_array( $event['types'] ?? null ) ? $event['types'] : array();
		$slug  = ! empty( $types[0]['slug'] ) ? (string) $types[0]['slug'] : '';

		$map = array(
			'greve-manifestation'  => 'icon-manif.png',
			'action-rassemblement' => 'icon-tractage.png',
			'reunion-syndicale'    => 'icon-reunion-ce.png',
			'assemblee-generale'   => 'icon-reunion-ce.png',
			'congres-instance'     => 'icon-reunion-ce.png',
			'formation-syndicale'  => 'icon-formation.png',
			'convivialite-repas'   => 'icon-repas.png',
		);

		$file = $map[ $slug ] ?? 'icon-manif.png';
		return CGT_Mail_Media_Manager::get_seed_url( $file );
	}

	/**
	 * Interroge cgt_sondages_get_event_registration() en lecture seule si disponible.
	 *
	 * @return array<string, mixed>|null
	 */
	private static function resolve_linked_sondage( int $event_id ): ?array {
		if ( ! function_exists( 'cgt_sondages_get_event_registration' ) ) {
			return null;
		}
		$linked = cgt_sondages_get_event_registration( $event_id );
		return is_array( $linked ) && ! empty( $linked['enabled'] ) ? $linked : null;
	}

	/**
	 * Résout l'inscription effective d'un évènement (native calendrier OU campagne cgt-wp-sondages liée).
	 *
	 * @param array<string, mixed> $event EventDto.
	 * @return array<string, mixed>|null
	 */
	private static function resolve_effective_registration( array $event ): ?array {
		$linked = self::resolve_linked_sondage( (int) ( $event['id'] ?? 0 ) );
		if ( null !== $linked ) {
			$target = (string) ( $linked['registration_url'] ?? $linked['external_url'] ?? '' );
			return array(
				'label'      => (string) ( $linked['label'] ?? "S'inscrire" ),
				'target_url' => $target,
				'is_open'    => ! empty( $linked['is_open'] ),
			);
		}

		$reg = is_array( $event['registration'] ?? null ) ? $event['registration'] : null;
		if ( null !== $reg && ! empty( $reg['enabled'] ) ) {
			$target = 'external' === (string) ( $reg['mode'] ?? '' )
				? (string) ( $reg['external_url'] ?? '' )
				: (string) ( $event['url'] ?? '' );
			return array(
				'label'      => (string) ( $reg['label'] ?? "S'inscrire" ),
				'target_url' => $target,
				'is_open'    => ! empty( $reg['is_open'] ),
			);
		}

		return null;
	}
}
