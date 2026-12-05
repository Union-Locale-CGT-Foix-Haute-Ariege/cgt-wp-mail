<?php
/**
 * Modèles de départ (Starter Templates) fidèles à ../ressources/exemple mail/
 * et 100 % composés de blocs standards déverrouillés + blocs favoris par défaut.
 *
 * @package CGT_WP_Mail
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class CGT_Mail_Templates {

	/**
	 * Construit un bloc standard normalisé.
	 *
	 * @param array<string, mixed> $data  Données du bloc.
	 * @param array<string, mixed> $style Styles conteneur du bloc.
	 * @return array<string, mixed>
	 */
	public static function make_block( string $type, array $data, array $style = array(), string $id = '' ): array {
		return array(
			'id'    => '' !== $id ? $id : 'blk_' . substr( md5( $type . wp_json_encode( $data ) . wp_rand() ), 0, 10 ),
			'type'  => $type,
			'data'  => $data,
			'style' => wp_parse_args(
				$style,
				array(
					'paddingTop'    => 0,
					'paddingRight'  => 24,
					'paddingBottom' => 16,
					'paddingLeft'   => 24,
					'marginBottom'  => 0,
					'bgColor'       => '',
				)
			),
		);
	}

	/**
	 * Bloc bannière en-tête UL CGT Foix Haute-Ariège (552px).
	 *
	 * @return array<string, mixed>
	 */
	public static function get_default_header_banner_block(): array {
		$settings   = class_exists( 'CGT_Mail_Plugin' ) ? CGT_Mail_Plugin::get_settings() : array();
		$banner_url = ! empty( $settings['default_banner_url'] )
			? (string) $settings['default_banner_url']
			: CGT_Mail_Media_Manager::get_seed_url( 'banner-ul-cgt.png' );

		return self::make_block(
			'image',
			array(
				'src'          => $banner_url,
				'alt'          => 'Union Locale CGT Foix Haute-Ariège',
				'width'        => 552,
				'align'        => 'center',
				'linkUrl'      => ! empty( $settings['footer_website_url'] ) ? (string) $settings['footer_website_url'] : 'https://cgt-fha.fr/',
				'caption'      => '',
				'borderRadius' => 0,
				'borderWidth'  => 0,
				'borderColor'  => '#e2e8f0',
				'isBanner'     => true,
			),
			array(
				'paddingTop'    => 24,
				'paddingRight'  => 24,
				'paddingBottom' => 16,
				'paddingLeft'   => 24,
			)
		);
	}

	/**
	 * Bloc signature Secrétaire Général configuré dans les réglages.
	 *
	 * @return array<string, mixed>
	 */
	public static function get_default_signature_block(): array {
		$settings = class_exists( 'CGT_Mail_Plugin' ) ? CGT_Mail_Plugin::get_settings() : array();
		$greeting = ! empty( $settings['signature_greeting'] ) ? (string) $settings['signature_greeting'] : 'Salutations syndicales,';
		$name     = ! empty( $settings['signature_name'] ) ? (string) $settings['signature_name'] : 'Florian MORGET';
		$role     = ! empty( $settings['signature_role'] ) ? (string) $settings['signature_role'] : 'Secrétaire Général de l\'Union Locale CGT Foix Haute-Ariège.';

		return self::make_block(
			'text',
			array(
				'html'       => '<p>' . esc_html( $greeting ) . '</p><p><strong>' . esc_html( $name ) . '</strong><br><em>' . esc_html( $role ) . '</em></p>',
				'fontFamily' => 'Arial, Helvetica, sans-serif',
				'fontSize'   => 16,
				'lineHeight' => 1.4,
				'color'      => '#000000',
				'align'      => 'left',
			)
		);
	}

	/**
	 * Bloc pied de page charté UL CGT Foix Haute-Ariège (Espace Sabart).
	 *
	 * @return array<string, mixed>
	 */
	public static function get_default_footer_block( string $right_image_src = '', string $right_image_alt = '' ): array {
		$settings = class_exists( 'CGT_Mail_Plugin' ) ? CGT_Mail_Plugin::get_settings() : array();
		$logo_url = ! empty( $settings['default_footer_logo_url'] )
			? (string) $settings['default_footer_logo_url']
			: CGT_Mail_Media_Manager::get_seed_url( 'logo-ul-cgt-footer.png' );

		return self::make_block(
			'footer_ul',
			array(
				'bgColor'         => '#f5f5f5',
				'logoSrc'         => $logo_url,
				'logoAlt'         => 'Union Locale CGT Foix Haute-Ariège',
				'logoWidth'       => 297,
				'address'         => ! empty( $settings['footer_address'] ) ? (string) $settings['footer_address'] : 'Espace Sabart, 10 Av. de l\'Ayroule, 09400 Tarascon-sur-Ariège',
				'phone'           => ! empty( $settings['footer_phone'] ) ? (string) $settings['footer_phone'] : '07 60 49 64 69',
				'email'           => ! empty( $settings['footer_email'] ) ? (string) $settings['footer_email'] : 'union-locale@cgt-fha.fr',
				'websiteLabel'    => ! empty( $settings['footer_website_label'] ) ? (string) $settings['footer_website_label'] : 'cgt-fha.fr',
				'websiteUrl'      => ! empty( $settings['footer_website_url'] ) ? (string) $settings['footer_website_url'] : 'https://cgt-fha.fr/',
				'facebookLabel'   => 'Facebook',
				'facebookUrl'     => ! empty( $settings['footer_facebook_url'] ) ? (string) $settings['footer_facebook_url'] : 'https://www.facebook.com/profile.php?id=61552410568856',
				'extraHtml'       => '',
				'rightImageSrc'   => $right_image_src,
				'rightImageAlt'   => $right_image_alt,
				'rightImageWidth' => 200,
			),
			array(
				'paddingTop'    => 0,
				'paddingRight'  => 0,
				'paddingBottom' => 24,
				'paddingLeft'   => 0,
			)
		);
	}

	/**
	 * Retourne les 10 Starter Templates (les 9 exemples réels de ressources/exemple mail/ + 1 vierge UL).
	 *
	 * @return array<int, array<string, mixed>>
	 */
	public static function get_starter_templates_definitions(): array {
		$icon_manif     = CGT_Mail_Media_Manager::get_seed_url( 'icon-manif.png' );
		$icon_tractage  = CGT_Mail_Media_Manager::get_seed_url( 'icon-tractage.png' );
		$icon_reunion   = CGT_Mail_Media_Manager::get_seed_url( 'icon-reunion-ce.png' );
		$icon_formation = CGT_Mail_Media_Manager::get_seed_url( 'icon-formation.png' );
		$icon_vote      = CGT_Mail_Media_Manager::get_seed_url( 'icon-vote.png' );
		$icon_repas     = CGT_Mail_Media_Manager::get_seed_url( 'icon-repas.png' );
		$icon_100_secu  = CGT_Mail_Media_Manager::get_seed_url( 'icon-100-secu.png' );
		$img_elections  = CGT_Mail_Media_Manager::get_seed_url( 'visuel-elections-fp.jpg' );
		$img_100_secu   = CGT_Mail_Media_Manager::get_seed_url( 'visuel-100-secu.jpg' );
		$img_stop_vss   = CGT_Mail_Media_Manager::get_seed_url( 'visuel-stop-vss.jpg' );
		$img_stop_main  = CGT_Mail_Media_Manager::get_seed_url( 'visuel-stop-main.jpg' );

		$templates = array(
			// 1. Mail vierge charté UL CGT
			array(
				'template_slug' => 'vierge-ul-cgt',
				'title'         => 'Mail vierge charté UL CGT',
				'subject'       => '[UL CGT Foix Haute-Ariège] ',
				'preheader'     => 'Information de l\'Union Locale CGT Foix Haute-Ariège.',
				'blocks'        => array(
					self::get_default_header_banner_block(),
					self::make_block(
						'red_banner',
						array(
							'layout'      => '1col',
							'titleHtml'   => 'Titre de votre communication',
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
					),
					self::make_block(
						'text',
						array(
							'html'       => '<p>Chères camarades, chers camarades,</p><p>Rédigez ici votre message ou tapez <strong>/</strong> sur une ligne vide pour insérer un bloc (tableau, encart, bouton, événement calendrier, article ou sondage).</p>',
							'fontFamily' => 'Arial, Helvetica, sans-serif',
							'fontSize'   => 16,
							'lineHeight' => 1.4,
							'color'      => '#000000',
							'align'      => 'left',
						)
					),
					self::get_default_signature_block(),
					self::get_default_footer_block(),
				),
			),

			// 2. Agenda des actions UL (Actions UL)
			array(
				'template_slug' => 'agenda-actions-ul',
				'title'         => 'Agenda des actions UL',
				'subject'       => '[UL CGT] Agenda prévisionnel de nos prochains rendez-vous militants',
				'preheader'     => 'Calendrier prévisionnel des actions, réunions et formations CGT.',
				'blocks'        => array(
					self::get_default_header_banner_block(),
					self::make_block(
						'red_banner',
						array(
							'layout'      => '1col',
							'titleHtml'   => 'Agenda',
							'iconSrc'     => '',
							'iconAlt'     => '',
							'iconWidth'   => 56,
							'bgColor'     => '#d20012',
							'textColor'   => '#ffffff',
							'fontSize'    => 34,
							'align'       => 'center',
							'borderColor' => '#dbdbdb',
							'borderWidth' => 2,
						)
					),
					self::make_block(
						'text',
						array(
							'html'       => '<p>Chères camarades, chers camarades,</p><p>Vous trouverez ci-dessous le calendrier prévisionnel de nos prochains rendez-vous militants pour les semaines et mois à venir.</p><p>Cet agenda regroupe à la fois les initiatives organisées directement sur le territoire par notre Union Locale, mais également plusieurs dates transmises à titre informatif (mobilisations sectorielles et formations syndicales portées par l\'Union Départementale).</p>',
							'fontFamily' => 'Arial, Helvetica, sans-serif',
							'fontSize'   => 16,
							'lineHeight' => 1.35,
							'color'      => '#000000',
							'align'      => 'left',
						)
					),
					self::make_block(
						'media_card',
						array(
							'imageSrc'    => $icon_tractage,
							'imageAlt'    => 'Tractage',
							'imageWidth'  => 45,
							'imageRadius' => 4,
							'contentHtml' => '<p style="font-size:18px;"><strong>Tractage militant</strong></p><p>Vendredi 30 octobre — 17h00 — Tarascon-sur-Ariège (Rond-point Super U)</p>',
							'buttonText'  => '',
							'buttonUrl'   => '',
							'buttonBg'    => '#d20012',
							'buttonColor' => '#ffffff',
							'bgColor'     => '#ffffff',
							'borderColor' => '#ff66c4',
							'borderWidth' => 2,
							'borderRadius'=> 10,
							'padding'     => 10,
						)
					),
					self::make_block(
						'media_card',
						array(
							'imageSrc'    => $icon_manif,
							'imageAlt'    => 'Grève et manifestation',
							'imageWidth'  => 45,
							'imageRadius' => 4,
							'contentHtml' => '<p style="font-size:18px;"><strong>Grève et manifestation !</strong></p><p>Jeudi 5 novembre — Foix 14h00, Haut de Villote. Voir PDF joint.</p>',
							'buttonText'  => '',
							'buttonUrl'   => '',
							'buttonBg'    => '#d20012',
							'buttonColor' => '#ffffff',
							'bgColor'     => '#ffffff',
							'borderColor' => '#ff66c4',
							'borderWidth' => 2,
							'borderRadius'=> 10,
							'padding'     => 10,
						)
					),
					self::make_block(
						'media_card',
						array(
							'imageSrc'    => $icon_reunion,
							'imageAlt'    => 'Commission Exécutive',
							'imageWidth'  => 45,
							'imageRadius' => 4,
							'contentHtml' => '<p style="font-size:18px;"><strong>Commission Exécutive</strong></p><p>Le 6 novembre — 14h00 à Tarascon-sur-Ariège (Espace Sabart).</p>',
							'buttonText'  => '',
							'buttonUrl'   => '',
							'buttonBg'    => '#d20012',
							'buttonColor' => '#ffffff',
							'bgColor'     => '#ffffff',
							'borderColor' => '#ff66c4',
							'borderWidth' => 2,
							'borderRadius'=> 10,
							'padding'     => 10,
						)
					),
					self::make_block(
						'media_card',
						array(
							'imageSrc'    => $icon_100_secu,
							'imageAlt'    => '100% Sécu',
							'imageWidth'  => 45,
							'imageRadius' => 4,
							'contentHtml' => '<p style="font-size:18px;"><strong>Présentation débat sur le 100 % Sécu</strong></p><p>Le 6 novembre — 17h30 — Tarascon-sur-Ariège à l\'UL.</p>',
							'buttonText'  => '',
							'buttonUrl'   => '',
							'buttonBg'    => '#d20012',
							'buttonColor' => '#ffffff',
							'bgColor'     => '#ffffff',
							'borderColor' => '#ff66c4',
							'borderWidth' => 2,
							'borderRadius'=> 10,
							'padding'     => 10,
						)
					),
					self::make_block(
						'media_card',
						array(
							'imageSrc'    => $icon_formation,
							'imageAlt'    => 'Formation syndicale',
							'imageWidth'  => 45,
							'imageRadius' => 4,
							'contentHtml' => '<p style="font-size:18px;"><strong>Formation « S\'impliquer dans la CGT »</strong></p><p>Le 27 novembre — Foix (UD CGT 09).</p>',
							'buttonText'  => '',
							'buttonUrl'   => '',
							'buttonBg'    => '#d20012',
							'buttonColor' => '#ffffff',
							'bgColor'     => '#ffffff',
							'borderColor' => '#ff66c4',
							'borderWidth' => 2,
							'borderRadius'=> 10,
							'padding'     => 10,
						)
					),
					self::make_block(
						'media_card',
						array(
							'imageSrc'    => $icon_vote,
							'imageAlt'    => 'Élections Fonction Publique',
							'imageWidth'  => 45,
							'imageRadius' => 4,
							'contentHtml' => '<p style="font-size:18px;"><a href="https://www.cgt.fr/FP2026" style="color:#1a62ff;text-decoration:underline;"><strong>Élections dans la fonction publique</strong></a></p><p>Du 3 au 10 décembre.</p>',
							'buttonText'  => '',
							'buttonUrl'   => '',
							'buttonBg'    => '#d20012',
							'buttonColor' => '#ffffff',
							'bgColor'     => '#ffffff',
							'borderColor' => '#ff66c4',
							'borderWidth' => 2,
							'borderRadius'=> 10,
							'padding'     => 10,
						)
					),
					self::make_block(
						'text',
						array(
							'html'       => '<p>Merci de préciser votre participation par retour de mail.</p>',
							'fontFamily' => 'Arial, Helvetica, sans-serif',
							'fontSize'   => 16,
							'lineHeight' => 1.4,
							'color'      => '#000000',
							'align'      => 'left',
						)
					),
					self::get_default_signature_block(),
					self::get_default_footer_block(),
				),
			),

			// 3. Convocation CE (CONVOCATION CE)
			array(
				'template_slug' => 'convocation-ce',
				'title'         => 'Convocation Commission Exécutive',
				'subject'       => '[UL CGT] Convocation à la Commission Exécutive',
				'preheader'     => 'Convocation et ordre du jour prévisionnel de la prochaine CE de l\'UL.',
				'blocks'        => array(
					self::get_default_header_banner_block(),
					self::make_block(
						'red_banner',
						array(
							'layout'      => '1col',
							'titleHtml'   => 'CONVOCATION DE LA COMMISSION EXÉCUTIVE',
							'iconSrc'     => '',
							'iconAlt'     => '',
							'iconWidth'   => 56,
							'bgColor'     => '#d20012',
							'textColor'   => '#ffffff',
							'fontSize'    => 30,
							'align'       => 'center',
							'borderColor' => '#dbdbdb',
							'borderWidth' => 2,
						)
					),
					self::make_block(
						'pill_badge',
						array(
							'introHtml'     => 'Camarade, tu es convié à la prochaine commission exécutive qui se tiendra le',
							'pillText'      => '4 déc. 2026',
							'pillBg'        => '#e6e6e6',
							'pillColor'     => '#000000',
							'pillFontSize'  => 30,
							'subline1Html'  => '<strong>14h00</strong>',
							'subline1Size'  => 26,
							'connectorText' => 'à',
							'subline2Html'  => 'Tarascon-sur-Ariège',
							'subline2Size'  => 30,
							'align'         => 'center',
						)
					),
					self::make_block(
						'red_banner',
						array(
							'layout'      => '1col',
							'titleHtml'   => 'ORDRE DU JOUR (Prévisionnel)',
							'iconSrc'     => '',
							'iconAlt'     => '',
							'iconWidth'   => 56,
							'bgColor'     => '#d20012',
							'textColor'   => '#ffffff',
							'fontSize'    => 25,
							'align'       => 'center',
							'borderColor' => '#dbdbdb',
							'borderWidth' => 2,
						)
					),
					self::make_block(
						'text',
						array(
							'html'       => '<ul><li>Rapport d\'actualité.</li><li>Rapport financier.</li><li>Analyse de la dernière journée de mobilisation.</li><li>Présentation du site de l\'UL.</li><li>Déploiements pour le mois à venir.</li><li>Points divers.</li></ul>',
							'fontFamily' => 'Arial, Helvetica, sans-serif',
							'fontSize'   => 16,
							'lineHeight' => 1.5,
							'color'      => '#000000',
							'align'      => 'left',
						)
					),
					self::get_default_signature_block(),
					self::make_block(
						'image',
						array(
							'src'          => $img_elections,
							'alt'          => 'Élections professionnelles de la fonction publique 2026',
							'width'        => 552,
							'align'        => 'center',
							'linkUrl'      => 'https://www.cgt.fr/FP2026',
							'caption'      => '',
							'borderRadius' => 0,
							'borderWidth'  => 0,
							'borderColor'  => '#e2e8f0',
							'isBanner'     => false,
						)
					),
					self::get_default_footer_block(),
				),
			),

			// 4. Relevé de décision CE (Décision CE)
			array(
				'template_slug' => 'decision-ce',
				'title'         => 'Relevé de décision CE',
				'subject'       => '[UL CGT] Relevé de décision de la Commission Exécutive',
				'preheader'     => 'Compte rendu et décisions collectives adoptées lors de notre dernière CE.',
				'blocks'        => array(
					self::get_default_header_banner_block(),
					self::make_block(
						'red_banner',
						array(
							'layout'      => '1col',
							'titleHtml'   => 'Relevé de décision de la CE du 4 décembre 2026',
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
					),
					self::make_block(
						'text',
						array(
							'html'       => '<p>Chères camarades, chers camarades,</p><p>Vous trouverez en pièce jointe le compte rendu de notre dernière Commission Exécutive. Ce document retrace les décisions que nous avons adoptées collectivement, ainsi que les orientations retenues pour mener à bien nos prochaines actions.</p><p>Nous invitons chaque membre de la Commission Exécutive à en prendre connaissance afin de veiller à la bonne application et au suivi des décisions validées par notre instance. De même, ce document est transmis aux secrétaires de syndicats afin d\'assurer une diffusion ascendante et descendante de l\'information au sein de vos structures respectives.</p><p>Si vous constatez des oublis, ou si vous souhaitez apporter des corrections ou des précisions à ce document, merci de bien vouloir me les faire remonter par retour de mail.</p><p>En vous souhaitant une bonne lecture.</p>',
							'fontFamily' => 'Arial, Helvetica, sans-serif',
							'fontSize'   => 16,
							'lineHeight' => 1.4,
							'color'      => '#000000',
							'align'      => 'left',
						)
					),
					self::get_default_signature_block(),
					self::get_default_footer_block(),
				),
			),

			// 5. Appel Grève & Manifestation (Ariège Assistance Action 6 Novembre)
			array(
				'template_slug' => 'appel-mobilisation',
				'title'         => 'Appel Grève & Manifestation',
				'subject'       => '[UL CGT] Appel à la grève et manifestation — Rendez-vous 14h00 Haut de Villote à Foix',
				'preheader'     => 'Mobilisons-nous pour nos salaires et nos services publics !',
				'blocks'        => array(
					self::get_default_header_banner_block(),
					self::make_block(
						'red_banner',
						array(
							'layout'      => '2col',
							'titleHtml'   => 'Grève et manifestation du 1er décembre',
							'iconSrc'     => $icon_manif,
							'iconAlt'     => 'Mobilisation CGT',
							'iconWidth'   => 54,
							'bgColor'     => '#d20012',
							'textColor'   => '#ffffff',
							'fontSize'    => 22,
							'align'       => 'center',
							'borderColor' => '#d20012',
							'borderWidth' => 0,
						)
					),
					self::make_block(
						'text',
						array(
							'html'       => '<p>Chères et chers camarades,</p><p>Demain, nous avons un rendez-vous décisif pour imposer l\'augmentation de nos salaires et défendre nos services publics. Le rassemblement départemental, à l\'appel de l\'intersyndicale de l\'Ariège, aura lieu à <strong>14h00 sur le Haut de Villote à Foix</strong>.</p><p>Face à l\'explosion du coût de la vie, nous ne pouvons pas nous contenter de miettes alors que les richesses produites par notre travail sont accaparées par milliards. Dans le public comme dans le privé, nous exigeons l\'augmentation générale des salaires et du point d\'indice, l\'égalité salariale femmes-hommes et de vrais moyens pour nos services publics.</p><p>Vous trouverez en pièces jointes le tract confédéral ainsi que l\'affiche départementale à diffuser largement autour de vous, sur vos panneaux syndicaux et vos réseaux.</p><p>Soyons nombreux et déterminés <strong>demain à 14h00 au Haut de Villote à Foix</strong> !</p>',
							'fontFamily' => 'Arial, Helvetica, sans-serif',
							'fontSize'   => 16,
							'lineHeight' => 1.4,
							'color'      => '#000000',
							'align'      => 'justify',
						)
					),
					self::get_default_signature_block(),
					self::get_default_footer_block(),
				),
			),

			// 6. Soirée-débat & Mobilisation thématique VSS (Contre les VSS)
			array(
				'template_slug' => 'soiree-debat-vss',
				'title'         => 'Soirée-débat thématique (VSS)',
				'subject'       => '[UL CGT] Soirée-débat VSS de la Commission Femmes-Mixité',
				'preheader'     => 'Expliquer et combattre les violences sexistes et sexuelles (VSS).',
				'blocks'        => array(
					self::get_default_header_banner_block(),
					self::make_block(
						'red_banner',
						array(
							'layout'      => '1col',
							'titleHtml'   => 'Soirée-débat VSS de la Commission Femmes-Mixité',
							'iconSrc'     => '',
							'iconAlt'     => '',
							'iconWidth'   => 56,
							'bgColor'     => '#d20012',
							'textColor'   => '#ffffff',
							'fontSize'    => 22,
							'align'       => 'center',
							'borderColor' => '#d20012',
							'borderWidth' => 0,
						)
					),
					self::make_block(
						'image',
						array(
							'src'          => $img_stop_vss,
							'alt'          => 'Stop aux violences sexistes et sexuelles',
							'width'        => 552,
							'align'        => 'center',
							'linkUrl'      => '',
							'caption'      => '',
							'borderRadius' => 0,
							'borderWidth'  => 0,
							'borderColor'  => '#e2e8f0',
							'isBanner'     => false,
						)
					),
					self::make_block(
						'text',
						array(
							'html'       => '<p>Chères et chers camarades,</p><p>À l\'occasion de la journée internationale pour l\'élimination des violences à l\'égard des femmes, la Commission Femmes-Mixité de l\'UD CGT 09 organise une soirée-débat intitulée « Expliquer et combattre les violences sexistes et sexuelles (VSS) » le <strong>mercredi 25 novembre 2026</strong>, dans les locaux de l\'UD à Pamiers (17, place Albert Tournier).</p><p>L\'accueil se fera dès <strong>17 h 45</strong>, avant l\'ouverture de la soirée à <strong>18 h</strong> autour de projections de courtes vidéos et d\'un temps d\'échange sur les chiffres clés et les leviers d\'action. Clôture autour d\'un verre à <strong>20 h</strong>.</p><p>Cette initiative étant <strong>strictement réservée aux syndiqué·es CGT</strong>, merci de relayer largement cette information auprès des camarades de vos bases respectives.</p>',
							'fontFamily' => 'Arial, Helvetica, sans-serif',
							'fontSize'   => 16,
							'lineHeight' => 1.35,
							'color'      => '#000000',
							'align'      => 'justify',
						)
					),
					self::get_default_signature_block(),
					self::get_default_footer_block( $img_stop_main, 'STOP aux VSS' ),
				),
			),

			// 7. Rectificatif Agenda & Départ en bus (Copie de Actions UL)
			array(
				'template_slug' => 'rectificatif-bus-actions',
				'title'         => 'Rectificatif Agenda & Départ en bus',
				'subject'       => '[UL CGT] Précisions dates de mobilisation & horaires des bus',
				'preheader'     => 'Dates exactes à retenir et horaires des départs en bus depuis l\'Ariège.',
				'blocks'        => array(
					self::get_default_header_banner_block(),
					self::make_block(
						'red_banner',
						array(
							'layout'      => '1col',
							'titleHtml'   => 'Agenda — Précisions & Départs en bus',
							'iconSrc'     => '',
							'iconAlt'     => '',
							'iconWidth'   => 56,
							'bgColor'     => '#d20012',
							'textColor'   => '#ffffff',
							'fontSize'    => 26,
							'align'       => 'center',
							'borderColor' => '#dbdbdb',
							'borderWidth' => 2,
						)
					),
					self::make_block(
						'text',
						array(
							'html'       => '<p>Chères camarades, chers camarades,</p><p>Voici les dates exactes et les modalités pratiques à retenir et diffuser dans vos collectifs :</p><h3><u>1. Mobilisation nationale &amp; revendications</u></h3><ul><li>Augmentation générale des salaires face à l\'inflation ;</li><li>Fin de la précarité et amélioration des conditions de travail ;</li><li>Répartition juste des richesses créées.</li></ul><h3><u>2. Manifestation régionale &amp; Bus au départ de l\'Ariège</u></h3><p><strong>Arrêts du bus :</strong></p><ul><li>09h50 : Ax-les-Thermes (église)</li><li>10h10 : Les Cabannes (place)</li><li>10h30 : Tarascon-sur-Ariège (parc St Roch)</li><li>10h40 : Foix (rond-point But / Peysales)</li><li>11h00 : Pamiers (rond-point Picard)</li></ul><p><em>Retour prévu à 16h00 au départ de Toulouse.</em></p>',
							'fontFamily' => 'Arial, Helvetica, sans-serif',
							'fontSize'   => 16,
							'lineHeight' => 1.35,
							'color'      => '#000000',
							'align'      => 'left',
						)
					),
					self::get_default_signature_block(),
					self::get_default_footer_block(),
				),
			),

			// 8. Invitation Soirée-Débat 100% Sécu (Copie de Décision CE)
			array(
				'template_slug' => 'invitation-soiree-debat',
				'title'         => 'Invitation Soirée-Débat (100 % Sécu)',
				'subject'       => '[UL CGT] Invitation Soirée-débat « 100 % Sécu » à Tarascon-sur-Ariège',
				'preheader'     => 'Présentation, débat et apéritif convivial autour du projet 100 % Sécu.',
				'blocks'        => array(
					self::get_default_header_banner_block(),
					self::make_block(
						'red_banner',
						array(
							'layout'      => '1col',
							'titleHtml'   => 'Soirée débat 100 % Sécu — 06/11/2026',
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
					),
					self::make_block(
						'image',
						array(
							'src'          => $img_100_secu,
							'alt'          => 'Campagne CGT 100 % Sécurité sociale',
							'width'        => 552,
							'align'        => 'center',
							'linkUrl'      => '',
							'caption'      => '',
							'borderRadius' => 0,
							'borderWidth'  => 0,
							'borderColor'  => '#e2e8f0',
							'isBanner'     => false,
						)
					),
					self::make_block(
						'text',
						array(
							'html'       => '<p>Depuis 1945 et l\'impulsion d\'Ambroise Croizat et des militants de la CGT, la Sécurité sociale est le pilier de notre modèle social : <em>« Chacun cotise selon ses moyens et reçoit selon ses besoins »</em>.</p><p>L\'Union Locale vous invite à une soirée de présentation, d\'échanges et de convivialité autour de notre grand projet offensif : <strong>le 100 % Sécu</strong>.</p>',
							'fontFamily' => 'Arial, Helvetica, sans-serif',
							'fontSize'   => 16,
							'lineHeight' => 1.4,
							'color'      => '#000000',
							'align'      => 'justify',
						)
					),
					self::make_block(
						'callout_box',
						array(
							'badgeText'       => 'RENDEZ-VOUS',
							'badgeBg'         => '#d20012',
							'badgeColor'      => '#ffffff',
							'titleHtml'       => 'Informations pratiques',
							'bodyHtml'        => '<p>📅 <strong>Quand ?</strong> Le vendredi 6 novembre à partir de 17h30</p><p>📍 <strong>Où ?</strong> Union Locale CGT Foix Haute-Ariège, 10 Avenue de l\'Ayroule, 09400 Tarascon-sur-Ariège.</p>',
							'bgColor'         => '#fff5f5',
							'borderColor'     => '#f1d0d4',
							'borderWidth'     => 1,
							'borderLeftColor' => '#d20012',
							'borderLeftWidth' => 4,
							'borderRadius'    => 8,
							'padding'         => 16,
						)
					),
					self::make_block(
						'text',
						array(
							'html'       => '<p><strong>Au programme de la soirée :</strong></p><ol><li><strong>La présentation :</strong> fruit du travail collectif de la commission « 100 % Sécu » de notre Union Locale.</li><li><strong>Le débat :</strong> temps d\'échange ouvert avec toutes et tous.</li><li><strong>La convivialité :</strong> clôture autour d\'un apéritif convivial !</li></ol>',
							'fontFamily' => 'Arial, Helvetica, sans-serif',
							'fontSize'   => 16,
							'lineHeight' => 1.4,
							'color'      => '#000000',
							'align'      => 'left',
						)
					),
					self::get_default_signature_block(),
					self::get_default_footer_block(),
				),
			),

			// 9. Information importante / Code de vote (Infos importantes)
			array(
				'template_slug' => 'info-importante-vote',
				'title'         => 'Information importante / Code de vote',
				'subject'       => '[UL CGT] Votre code de vote personnel et confidentiel',
				'preheader'     => 'Identifiant personnel indispensable pour valider votre vote.',
				'blocks'        => array(
					self::get_default_header_banner_block(),
					self::make_block(
						'red_banner',
						array(
							'layout'      => '1col',
							'titleHtml'   => 'CODE DE VOTE',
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
					),
					self::make_block(
						'text',
						array(
							'html'       => '<p>Chères camarades, chers camarades,</p><p>Comme annoncé dans le message d\'ouverture du scrutin, voici le courriel contenant votre identifiant personnel et confidentiel. Ce code est strictement individuel et indispensable pour authentifier et valider votre choix sur le formulaire en ligne.</p><p>Voici votre code de vote unique :</p>',
							'fontFamily' => 'Arial, Helvetica, sans-serif',
							'fontSize'   => 16,
							'lineHeight' => 1.35,
							'color'      => '#000000',
							'align'      => 'left',
						)
					),
					self::make_block(
						'callout_box',
						array(
							'badgeText'       => '',
							'badgeBg'         => '#d20012',
							'badgeColor'      => '#ffffff',
							'titleHtml'       => '[INSÉRER_LE_CODE_UNIQUE_ICI]',
							'bodyHtml'        => '<p>En cas de problème, n\'hésitez pas à contacter directement le Bureau.</p>',
							'bgColor'         => '#f4f4f6',
							'borderColor'     => '#d1d5db',
							'borderWidth'     => 1,
							'borderLeftColor' => '#d20012',
							'borderLeftWidth' => 4,
							'borderRadius'    => 6,
							'padding'         => 14,
						)
					),
					self::get_default_signature_block(),
					self::get_default_footer_block(),
				),
			),

			// 10. Repas convivial / Fin d'année (Repas fin d'année)
			array(
				'template_slug' => 'repas-convivial-ce',
				'title'         => 'Repas convivial / Fin d\'année',
				'subject'       => '[UL CGT] Invitation au repas convivial de fin d\'année',
				'preheader'     => 'Partageons un moment fraternel de convivialité — confirmez votre présence !',
				'blocks'        => array(
					self::get_default_header_banner_block(),
					self::make_block(
						'red_banner',
						array(
							'layout'      => '2col',
							'titleHtml'   => 'Repas de fin d\'année de la CE',
							'iconSrc'     => $icon_repas,
							'iconAlt'     => 'Repas convivial',
							'iconWidth'   => 64,
							'bgColor'     => '#d20012',
							'textColor'   => '#ffffff',
							'fontSize'    => 22,
							'align'       => 'center',
							'borderColor' => '#d20012',
							'borderWidth' => 0,
						)
					),
					self::make_block(
						'text',
						array(
							'html'       => '<p>Chères et chers camarades,</p><p>Pour clôturer cette année de luttes et d\'engagement syndical dans la convivialité, l\'Union Locale a le plaisir de vous convier, ainsi que vos proches, au repas de fin d\'année de la Commission Exécutive. Nous nous retrouverons le <strong>vendredi 18 décembre à 19h00</strong>.</p><p>Afin que nous puissions confirmer le nombre exact de couverts, merci de nous indiquer votre présence ainsi que votre choix de menu :</p><p><strong>Entrées :</strong></p><ul><li>Entrée au choix 1</li><li>Entrée au choix 2</li><li>Option végétarienne</li></ul><p><strong>Plats :</strong></p><ul><li>Plat au choix 1</li><li>Plat au choix 2</li><li>Option végétarienne</li></ul><p><strong>Desserts :</strong></p><ul><li>Dessert au choix 1</li><li>Dessert au choix 2</li></ul><p>Nous comptons sur vous pour partager ce beau moment de camaraderie avant les fêtes.</p>',
							'fontFamily' => 'Arial, Helvetica, sans-serif',
							'fontSize'   => 16,
							'lineHeight' => 1.4,
							'color'      => '#000000',
							'align'      => 'left',
						)
					),
					self::get_default_signature_block(),
					self::get_default_footer_block(),
				),
			),
		);

		/**
		 * Filtre permettant d'ajouter ou d'ajuster les starter templates système.
		 */
		return (array) apply_filters( 'cgt_mail_starter_templates', $templates );
	}

	/**
	 * Insère idempotemment les starter templates système dans cgt_mail_documents.
	 */
	public static function seed_system_templates( bool $force_reset = false ): int {
		$definitions = self::get_starter_templates_definitions();
		$count       = 0;

		foreach ( $definitions as $tpl ) {
			$slug     = (string) ( $tpl['template_slug'] ?? '' );
			$existing = '' !== $slug ? CGT_Mail_DB::get_document_by_slug( $slug ) : null;

			if ( null !== $existing && ! $force_reset ) {
				continue;
			}

			$payload = array(
				'id'                 => null !== $existing ? (int) $existing['id'] : 0,
				'doc_type'           => 'template',
				'template_slug'      => $slug,
				'title'              => (string) ( $tpl['title'] ?? 'Modèle UL CGT' ),
				'subject'            => (string) ( $tpl['subject'] ?? '' ),
				'preheader'          => (string) ( $tpl['preheader'] ?? '' ),
				'canvas_settings'    => CGT_Mail_DB::default_canvas_settings(),
				'blocks'             => is_array( $tpl['blocks'] ?? null ) ? $tpl['blocks'] : array(),
				'attachments_memo'   => array(),
				'is_system_template' => 1,
			);

			if ( CGT_Mail_DB::save_document( $payload ) > 0 ) {
				++$count;
			}
		}

		return $count;
	}

	/**
	 * Insère idempotemment les blocs favoris par défaut si la table est vide.
	 */
	public static function seed_default_saved_blocks(): void {
		$existing = CGT_Mail_DB::get_saved_blocks();
		if ( ! empty( $existing ) ) {
			return;
		}

		$defaults = array(
			array(
				'title'    => 'Bannière En-tête UL CGT (552px)',
				'category' => 'entete',
				'block'    => self::get_default_header_banner_block(),
			),
			array(
				'title'    => 'Bandeau Rouge CGT',
				'category' => 'entete',
				'block'    => self::make_block(
					'red_banner',
					array(
						'layout'      => '1col',
						'titleHtml'   => 'Titre de votre bandeau CGT',
						'iconSrc'     => '',
						'iconAlt'     => '',
						'iconWidth'   => 56,
						'bgColor'     => '#d20012',
						'textColor'   => '#ffffff',
						'fontSize'    => 24,
						'align'       => 'center',
						'borderColor' => '#dbdbdb',
						'borderWidth' => 2,
					)
				),
			),
			array(
				'title'    => 'Encart 📍 Rendez-vous',
				'category' => 'encart',
				'block'    => self::make_block(
					'callout_box',
					array(
						'badgeText'       => 'RENDEZ-VOUS',
						'badgeBg'         => '#d20012',
						'badgeColor'      => '#ffffff',
						'titleHtml'       => 'Prochain rassemblement',
						'bodyHtml'        => '<p>📅 <strong>Date :</strong> À préciser</p><p>🕒 <strong>Horaire :</strong> 14h00</p><p>📍 <strong>Lieu :</strong> Haut de Villote, 09000 Foix</p>',
						'bgColor'         => '#fff5f5',
						'borderColor'     => '#f1d0d4',
						'borderWidth'     => 1,
						'borderLeftColor' => '#d20012',
						'borderLeftWidth' => 4,
						'borderRadius'    => 8,
						'padding'         => 16,
					)
				),
			),
			array(
				'title'    => 'Signature Secrétaire Général',
				'category' => 'signature',
				'block'    => self::get_default_signature_block(),
			),
			array(
				'title'    => 'Pied de page Espace Sabart',
				'category' => 'footer',
				'block'    => self::get_default_footer_block(),
			),
		);

		foreach ( $defaults as $fav ) {
			CGT_Mail_DB::save_block( $fav );
		}
	}
}
