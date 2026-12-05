<?php
/**
 * Pont strictement en lecture seule vers cgt-wp-sondages.
 *
 * Lit les campagnes ouvertes (status = 'ouvert') qu'elles soient 'public' OU en 'lien_prive'
 * (indispensable pour envoyer des liens privés aux syndicats / CE via Roundcube).
 *
 * S'appuie exactement sur le schéma SQL documenté dans ../ressources/docs/sondages/ARCHITECTURE.md :
 * - {$wpdb->prefix}cgt_sondages_campaigns
 * - {$wpdb->prefix}cgt_sondages_submissions
 * - URL publique : /repondre/{slug}/
 * - Pré-sélection 1-clic : ?preselect={index}
 *
 * @package CGT_WP_Mail
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class CGT_Mail_Bridge_Sondages {

	/**
	 * Vérifie défensivement si les tables de cgt-wp-sondages existent.
	 */
	public static function is_available(): bool {
		global $wpdb;
		$table = $wpdb->prefix . 'cgt_sondages_campaigns';
		$found = $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $table ) );
		return $table === $found;
	}

	/**
	 * Liste les campagnes ouvertes (publiques ET en lien privé) en lecture seule.
	 *
	 * @param array<string, mixed> $params Filtres (mode, search, limit).
	 * @return array<string, mixed>
	 */
	public static function query_campaigns( array $params = array() ): array {
		global $wpdb;

		if ( ! self::is_available() ) {
			return array(
				'available' => false,
				'items'     => array(),
				'total'     => 0,
			);
		}

		$t_campaigns   = $wpdb->prefix . 'cgt_sondages_campaigns';
		$t_submissions = $wpdb->prefix . 'cgt_sondages_submissions';

		$where  = array( "status = 'ouvert'" );
		$values = array();

		$mode = sanitize_key( (string) ( $params['mode'] ?? '' ) );
		if ( in_array( $mode, array( 'inscription', 'sondage', 'dates' ), true ) ) {
			$where[]  = 'mode = %s';
			$values[] = $mode;
		}

		$search = trim( sanitize_text_field( (string) ( $params['search'] ?? '' ) ) );
		if ( '' !== $search ) {
			$like     = '%' . $wpdb->esc_like( $search ) . '%';
			$where[]  = '(title LIKE %s OR location LIKE %s OR event_date_label LIKE %s)';
			$values[] = $like;
			$values[] = $like;
			$values[] = $like;
		}

		$limit    = max( 1, min( 60, (int) ( $params['limit'] ?? 30 ) ) );
		$values[] = $limit;

		$sql = "SELECT id, slug, title, description, location, event_date_label, mode, status, visibility,
		               opens_at, closes_at, max_capacity, allow_guests, allow_waitlist, calendar_event_id, config_json
		        FROM {$t_campaigns}
		        WHERE " . implode( ' AND ', $where ) . '
		        ORDER BY updated_at DESC, id DESC
		        LIMIT %d';

		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
		$rows = $wpdb->get_results( $wpdb->prepare( $sql, $values ), ARRAY_A );
		if ( ! is_array( $rows ) || empty( $rows ) ) {
			return array(
				'available' => true,
				'items'     => array(),
				'total'     => 0,
			);
		}

		// Agrégation batch des places confirmées (zéro N+1).
		$campaign_ids = array_map( static fn( array $r ): int => (int) $r['id'], $rows );
		$counts_map   = array();

		$sub_table_exists = $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $t_submissions ) );
		if ( $t_submissions === $sub_table_exists && ! empty( $campaign_ids ) ) {
			$placeholders = implode( ',', array_fill( 0, count( $campaign_ids ), '%d' ) );
			$count_sql    = "SELECT campaign_id, COUNT(id) AS submissions_count, COALESCE(SUM(participant_count), 0) AS participants_count
			                 FROM {$t_submissions}
			                 WHERE status = 'confirme' AND campaign_id IN ({$placeholders})
			                 GROUP BY campaign_id";
			// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
			$count_rows = $wpdb->get_results( $wpdb->prepare( $count_sql, $campaign_ids ), ARRAY_A );
			if ( is_array( $count_rows ) ) {
				foreach ( $count_rows as $cr ) {
					$counts_map[ (int) $cr['campaign_id'] ] = array(
						'submissions'  => (int) $cr['submissions_count'],
						'participants' => (int) $cr['participants_count'],
					);
				}
			}
		}

		$items = array();
		foreach ( $rows as $row ) {
			$items[] = self::hydrate_campaign( $row, $counts_map[ (int) $row['id'] ] ?? array( 'submissions' => 0, 'participants' => 0 ) );
		}

		return array(
			'available' => true,
			'items'     => $items,
			'total'     => count( $items ),
		);
	}

	/**
	 * Récupère une campagne précise en lecture seule.
	 *
	 * @return array<string, mixed>|null
	 */
	public static function get_campaign( int $campaign_id ): ?array {
		global $wpdb;

		if ( $campaign_id <= 0 || ! self::is_available() ) {
			return null;
		}

		$t_campaigns   = $wpdb->prefix . 'cgt_sondages_campaigns';
		$t_submissions = $wpdb->prefix . 'cgt_sondages_submissions';

		$row = $wpdb->get_row(
			$wpdb->prepare(
				"SELECT id, slug, title, description, location, event_date_label, mode, status, visibility,
				        opens_at, closes_at, max_capacity, allow_guests, allow_waitlist, calendar_event_id, config_json
				 FROM {$t_campaigns}
				 WHERE id = %d
				 LIMIT 1",
				$campaign_id
			),
			ARRAY_A
		);

		if ( ! is_array( $row ) ) {
			return null;
		}

		$counts = array( 'submissions' => 0, 'participants' => 0 );
		$sub_ok = $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $t_submissions ) );
		if ( $t_submissions === $sub_ok ) {
			$crow = $wpdb->get_row(
				$wpdb->prepare(
					"SELECT COUNT(id) AS submissions_count, COALESCE(SUM(participant_count), 0) AS participants_count
					 FROM {$t_submissions}
					 WHERE status = 'confirme' AND campaign_id = %d",
					$campaign_id
				),
				ARRAY_A
			);
			if ( is_array( $crow ) ) {
				$counts = array(
					'submissions'  => (int) ( $crow['submissions_count'] ?? 0 ),
					'participants' => (int) ( $crow['participants_count'] ?? 0 ),
				);
			}
		}

		return self::hydrate_campaign( $row, $counts );
	}

	/**
	 * Convertit une campagne cgt-wp-sondages en blocs standards déverrouillés.
	 *
	 * @param string $mode 'cta_card' | 'oneclick_poll'.
	 * @return array<int, array<string, mixed>>
	 */
	public static function build_blocks( int $campaign_id, string $mode = 'cta_card', bool $show_remaining_seats = true ): array {
		$campaign = self::get_campaign( $campaign_id );
		if ( null === $campaign ) {
			return array();
		}

		$mode   = ( 'oneclick_poll' === $mode && ! empty( $campaign['oneclick_compatible'] ) ) ? 'oneclick_poll' : 'cta_card';
		$blocks = array();

		if ( 'oneclick_poll' === $mode ) {
			$question = (string) ( $campaign['oneclick_question'] ?: $campaign['title'] );
			$options  = is_array( $campaign['oneclick_options'] ?? null ) ? $campaign['oneclick_options'] : array();

			$blocks[] = CGT_Mail_Templates::make_block(
				'callout_box',
				array(
					'badgeText'       => 'SONDAGE 1-CLIC',
					'badgeBg'         => '#d20012',
					'badgeColor'      => '#ffffff',
					'titleHtml'       => esc_html( $question ),
					'bodyHtml'        => '<p>Cliquez directement sur votre réponse ci-dessous pour pré-remplir le sondage sur <strong>cgt-fha.fr</strong> :</p>',
					'bgColor'         => '#fff5f5',
					'borderColor'     => '#f1d0d4',
					'borderWidth'     => 1,
					'borderLeftColor' => '#d20012',
					'borderLeftWidth' => 4,
					'borderRadius'    => 8,
					'padding'         => 16,
				)
			);

			$palette = array( '#d20012', '#1c1e21', '#555555', '#9e000d', '#1a62ff', '#334155' );
			$buttons = array();
			foreach ( array_values( $options ) as $idx => $opt_label ) {
				$opt_label = trim( (string) $opt_label );
				if ( '' === $opt_label ) {
					continue;
				}
				$preselect_url = add_query_arg( 'preselect', (string) $idx, (string) $campaign['url'] );
				$buttons[]     = array(
					'label'        => $opt_label,
					'url'          => $preselect_url,
					'bgColor'      => $palette[ $idx % count( $palette ) ],
					'textColor'    => '#ffffff',
					'borderRadius' => 6,
					'fontSize'     => 14,
					'borderColor'  => '',
				);
			}

			if ( ! empty( $buttons ) ) {
				$blocks[] = CGT_Mail_Templates::make_block(
					'button_group',
					array(
						'align'     => 'center',
						'gap'       => 8,
						'fullWidth' => false,
						'buttons'   => $buttons,
					)
				);
			}
		} else {
			$badge_map = array(
				'inscription' => 'INSCRIPTION EN LIGNE',
				'sondage'     => 'CONSULTATION / SONDAGE',
				'dates'       => 'SONDAGE DE DATES',
			);
			$cta_map = array(
				'inscription' => 'Je m\'inscris',
				'sondage'     => 'Répondre au sondage',
				'dates'       => 'Donner mes disponibilités',
			);

			$c_mode = (string) $campaign['mode'];
			$badge  = $badge_map[ $c_mode ] ?? 'PARTICIPATION UL CGT';
			$cta    = $cta_map[ $c_mode ] ?? 'Participer';

			$lines = array();
			if ( '' !== (string) $campaign['description_excerpt'] ) {
				$lines[] = '<p>' . esc_html( (string) $campaign['description_excerpt'] ) . '</p>';
			}
			if ( '' !== (string) $campaign['event_date_label'] ) {
				$lines[] = '<p>📅 <strong>Date :</strong> ' . esc_html( (string) $campaign['event_date_label'] ) . '</p>';
			}
			if ( '' !== (string) $campaign['location'] ) {
				$lines[] = '<p>📍 <strong>Lieu :</strong> ' . esc_html( (string) $campaign['location'] ) . '</p>';
			}
			if ( '' !== (string) $campaign['closes_at_label'] ) {
				$lines[] = '<p>⏳ <strong>Date limite :</strong> ' . esc_html( (string) $campaign['closes_at_label'] ) . '</p>';
			}
			if ( $show_remaining_seats && null !== $campaign['remaining_seats'] ) {
				$rem = (int) $campaign['remaining_seats'];
				$lines[] = '<p>🎟️ <strong>Places restantes :</strong> ' . ( $rem > 0 ? $rem . ' place(s) disponible(s)' : 'Complet (liste d\'attente)' ) . '</p>';
			}

			$blocks[] = CGT_Mail_Templates::make_block(
				'callout_box',
				array(
					'badgeText'       => $badge,
					'badgeBg'         => '#d20012',
					'badgeColor'      => '#ffffff',
					'titleHtml'       => esc_html( (string) $campaign['title'] ),
					'bodyHtml'        => implode( '', $lines ),
					'bgColor'         => '#fff5f5',
					'borderColor'     => '#f1d0d4',
					'borderWidth'     => 1,
					'borderLeftColor' => '#d20012',
					'borderLeftWidth' => 4,
					'borderRadius'    => 8,
					'padding'         => 16,
				)
			);

			$blocks[] = CGT_Mail_Templates::make_block(
				'button_group',
				array(
					'align'     => 'center',
					'gap'       => 10,
					'fullWidth' => false,
					'buttons'   => array(
						array(
							'label'        => $cta,
							'url'          => (string) $campaign['url'],
							'bgColor'      => '#d20012',
							'textColor'    => '#ffffff',
							'borderRadius' => 6,
							'fontSize'     => 15,
							'borderColor'  => '',
						),
					),
				)
			);
		}

		/**
		 * Filtre les blocs générés par le pont Sondages.
		 */
		return (array) apply_filters( 'cgt_mail_sondage_blocks', $blocks, $campaign, $mode );
	}

	/**
	 * Hydrate une ligne campagne SQL + compteurs + détection Sondage 1-clic.
	 *
	 * @param array<string, mixed> $row    Ligne SQL cgt_sondages_campaigns.
	 * @param array<string, int>   $counts Compteurs confirmés.
	 * @return array<string, mixed>
	 */
	private static function hydrate_campaign( array $row, array $counts ): array {
		$slug         = (string) ( $row['slug'] ?? '' );
		$campaign_url = CGT_Mail_Media_Manager::force_absolute_https( home_url( '/repondre/' . rawurlencode( $slug ) . '/' ) );
		if ( class_exists( 'CGT_Sondages_Router' ) && method_exists( 'CGT_Sondages_Router', 'get_campaign_url' ) ) {
			$campaign_url = CGT_Mail_Media_Manager::force_absolute_https( (string) CGT_Sondages_Router::get_campaign_url( $slug ) );
		}

		$max_cap      = null !== $row['max_capacity'] && '' !== (string) $row['max_capacity'] ? (int) $row['max_capacity'] : null;
		$participants = (int) ( $counts['participants'] ?? 0 );
		$remaining    = null !== $max_cap && $max_cap > 0 ? max( 0, $max_cap - $participants ) : null;

		$closes_raw   = (string) ( $row['closes_at'] ?? '' );
		$closes_label = '';
		if ( '' !== $closes_raw && '0000-00-00 00:00:00' !== $closes_raw ) {
			$ts = strtotime( $closes_raw );
			if ( false !== $ts ) {
				$closes_label = wp_date( 'j F Y à H\hi', $ts );
			}
		}

		$config = json_decode( (string) ( $row['config_json'] ?? '' ), true );
		$config = is_array( $config ) ? $config : array();

		$oneclick_compatible = false;
		$oneclick_question   = '';
		$oneclick_options    = array();

		if ( 'sondage' === (string) $row['mode'] && ! empty( $config['questions'] ) && is_array( $config['questions'] ) ) {
			$q0 = $config['questions'][0] ?? null;
			if ( is_array( $q0 ) ) {
				$q_type = (string) ( $q0['type'] ?? '' );
				$q_opts = is_array( $q0['options'] ?? null ) ? array_values( array_filter( array_map( 'strval', $q0['options'] ) ) ) : array();

				if ( empty( $q_opts ) && in_array( $q_type, array( 'yes_no', 'yes_no_maybe', 'scale' ), true ) ) {
					if ( 'yes_no' === $q_type ) {
						$q_opts = array( 'Oui', 'Non' );
					} elseif ( 'yes_no_maybe' === $q_type ) {
						$q_opts = array( 'Oui', 'Non', 'Sans avis' );
					} elseif ( 'scale' === $q_type ) {
						$q_opts = array( '1', '2', '3', '4', '5' );
					}
				}

				if ( in_array( $q_type, array( 'radio', 'select', 'scale', 'yes_no', 'yes_no_maybe', 'choice' ), true ) && count( $q_opts ) >= 2 && count( $q_opts ) <= 6 ) {
					$oneclick_compatible = true;
					$oneclick_question   = (string) ( $q0['label'] ?? $row['title'] );
					$oneclick_options    = $q_opts;
				}
			}
		}

		$desc_plain = trim( wp_strip_all_tags( (string) ( $row['description'] ?? '' ) ) );

		return array(
			'id'                     => (int) $row['id'],
			'slug'                   => $slug,
			'title'                  => (string) ( $row['title'] ?? '' ),
			'description_excerpt'    => wp_trim_words( $desc_plain, 30, '…' ),
			'location'               => (string) ( $row['location'] ?? '' ),
			'event_date_label'       => (string) ( $row['event_date_label'] ?? '' ),
			'mode'                   => (string) ( $row['mode'] ?? 'inscription' ),
			'visibility'             => (string) ( $row['visibility'] ?? 'public' ),
			'url'                    => $campaign_url,
			'closes_at'              => $closes_raw,
			'closes_at_label'        => $closes_label,
			'max_capacity'           => $max_cap,
			'confirmed_participants' => $participants,
			'confirmed_submissions'  => (int) ( $counts['submissions'] ?? 0 ),
			'remaining_seats'        => $remaining,
			'allow_guests'           => ! empty( $row['allow_guests'] ),
			'allow_waitlist'         => ! empty( $row['allow_waitlist'] ),
			'oneclick_compatible'    => $oneclick_compatible,
			'oneclick_question'      => $oneclick_question,
			'oneclick_options'       => $oneclick_options,
		);
	}
}
