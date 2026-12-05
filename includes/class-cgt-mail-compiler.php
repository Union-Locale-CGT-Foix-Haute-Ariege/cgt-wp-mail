<?php
/**
 * Compilateur JSON -> HTML <table> 100 % inline CSS blindé pour Roundcube (<>),
 * Thunderbird, Outlook Desktop/Web, Gmail, Apple Mail, Orange et Free.
 *
 * Règles absolues de compile_fragment() :
 * - Architecture 100 % <table role="presentation" cellpadding="0" cellspacing="0" border="0">
 * - Zéro <style>, zéro <script>, zéro display:flex, zéro display:grid, zéro position:absolute, zéro float:
 * - Styles CSS inline complets sur chaque <td>, <p>, <h1>-<h3>, <ul>, <ol>, <li>, <a>, <span>
 * - Attribut HTML width="..." et alt="..." explicites sur chaque <img>
 * - Boutons CTA Bulletproof Table Cell
 *
 * @package CGT_WP_Mail
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class CGT_Mail_Compiler {

	/**
	 * Polices email-safe autorisées.
	 */
	private const ALLOWED_FONTS = array(
		'Arial, Helvetica, sans-serif',
		'Verdana, Geneva, sans-serif',
		'Tahoma, Geneva, sans-serif',
		"'Trebuchet MS', Helvetica, sans-serif",
		'Georgia, serif',
	);

	/**
	 * Compile un tableau de blocs en fragment HTML <table> 100 % inline prêt pour Roundcube (<>).
	 *
	 * @param array<int, array<string, mixed>> $blocks          Liste ordonnée des blocs.
	 * @param array<string, mixed>             $canvas_settings Réglages globaux du canevas.
	 * @param string                           $preheader       Texte d'aperçu discret optionnel.
	 */
	public static function compile_fragment( array $blocks, array $canvas_settings = array(), string $preheader = '' ): string {
		$canvas = wp_parse_args( $canvas_settings, CGT_Mail_DB::default_canvas_settings() );

		$outer_bg   = self::sanitize_color( (string) ( $canvas['outerBg'] ?? '#f0f1f5' ), '#f0f1f5' );
		$sheet_bg   = self::sanitize_color( (string) ( $canvas['sheetBg'] ?? '#ffffff' ), '#ffffff' );
		$sheet_w    = max( 480, min( 680, (int) ( $canvas['width'] ?? 600 ) ) );
		$base_font  = self::sanitize_font( (string) ( $canvas['fontFamily'] ?? 'Arial, Helvetica, sans-serif' ) );
		$preheader  = trim( wp_strip_all_tags( $preheader ) );

		$rows_html = '';
		foreach ( $blocks as $index => $block ) {
			if ( ! is_array( $block ) || empty( $block['type'] ) ) {
				continue;
			}
			$rows_html .= self::compile_block_row( $block, $sheet_w, $base_font, 0 === $index );
		}

		if ( '' === $rows_html ) {
			$rows_html = '<tr><td style="padding:24px;font-family:' . esc_attr( $base_font ) . ';font-size:16px;line-height:1.4;color:#000000;">&nbsp;</td></tr>';
		}

		$preheader_html = '';
		if ( '' !== $preheader ) {
			$preheader_html = '<div style="display:none;font-size:1px;color:' . esc_attr( $outer_bg ) . ';line-height:1px;max-height:0px;max-width:0px;opacity:0;overflow:hidden;">'
				. esc_html( $preheader ) . '</div>';
		}

		$html = $preheader_html
			. '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" bgcolor="' . esc_attr( $outer_bg ) . '" style="width:100%;margin:0;padding:0;background-color:' . esc_attr( $outer_bg ) . ';border-collapse:collapse;">'
			. '<tbody><tr><td align="center" valign="top" style="padding:16px 8px;background-color:' . esc_attr( $outer_bg ) . ';">'
			. '<table role="presentation" width="' . $sheet_w . '" cellpadding="0" cellspacing="0" border="0" align="center" bgcolor="' . esc_attr( $sheet_bg ) . '" style="width:' . $sheet_w . 'px;max-width:100%;margin:0 auto;background-color:' . esc_attr( $sheet_bg ) . ';border-collapse:collapse;font-family:' . esc_attr( $base_font ) . ';font-size:16px;line-height:1.4;color:#000000;">'
			. '<tbody>' . $rows_html . '</tbody>'
			. '</table>'
			. '</td></tr></tbody></table>';

		/**
		 * Filtre le fragment HTML compilé pour Roundcube.
		 */
		return (string) apply_filters( 'cgt_mail_compiled_html', $html, $blocks, $canvas );
	}

	/**
	 * Compile un document HTML complet autonome (<!DOCTYPE html>) pour téléchargement .html.
	 *
	 * @param array<int, array<string, mixed>> $blocks          Blocs.
	 * @param array<string, mixed>             $canvas_settings Réglages canevas.
	 * @param string                           $subject         Objet du mail.
	 * @param string                           $preheader       Pré-en-tête.
	 */
	public static function compile_full_document( array $blocks, array $canvas_settings = array(), string $subject = '', string $preheader = '' ): string {
		$canvas   = wp_parse_args( $canvas_settings, CGT_Mail_DB::default_canvas_settings() );
		$outer_bg = self::sanitize_color( (string) ( $canvas['outerBg'] ?? '#f0f1f5' ), '#f0f1f5' );
		$fragment = self::compile_fragment( $blocks, $canvas, $preheader );
		$title    = '' !== trim( $subject ) ? $subject : 'Communication UL CGT Foix Haute-Ariège';

		return '<!DOCTYPE html>' . "\n"
			. '<html lang="fr" xmlns:v="urn:schemas-microsoft-com:vml" xmlns:o="urn:schemas-microsoft-com:office:office">' . "\n"
			. '<head>' . "\n"
			. '<meta charset="UTF-8">' . "\n"
			. '<meta name="viewport" content="width=device-width, initial-scale=1.0">' . "\n"
			. '<meta http-equiv="X-UA-Compatible" content="IE=edge">' . "\n"
			. '<meta name="x-apple-disable-message-reformatting">' . "\n"
			. '<title>' . esc_html( $title ) . '</title>' . "\n"
			. '<!--[if mso]><noscript><xml><o:OfficeDocumentSettings><o:AllowPNG/><o:PixelsPerInch>96</o:PixelsPerInch></o:OfficeDocumentSettings></xml></noscript><![endif]-->' . "\n"
			. '</head>' . "\n"
			. '<body style="margin:0;padding:0;width:100%;background-color:' . esc_attr( $outer_bg ) . ';-webkit-text-size-adjust:100%;-ms-text-size-adjust:100%;">' . "\n"
			. $fragment . "\n"
			. '</body>' . "\n"
			. '</html>' . "\n";
	}

	/**
	 * Génère une version Texte brut propre et lisible du mail.
	 *
	 * @param array<int, array<string, mixed>> $blocks  Blocs.
	 * @param string                           $subject Objet du mail.
	 */
	public static function compile_plain_text( array $blocks, string $subject = '' ): string {
		$lines = array();
		if ( '' !== trim( $subject ) ) {
			$subj_trim = trim( $subject );
			$subj_len  = function_exists( 'mb_strlen' ) ? mb_strlen( $subj_trim ) : strlen( $subj_trim );
			$lines[]   = strtoupper( $subj_trim );
			$lines[]   = str_repeat( '=', min( 60, $subj_len ) );
			$lines[]   = '';
		}

		foreach ( $blocks as $block ) {
			if ( ! is_array( $block ) || empty( $block['type'] ) ) {
				continue;
			}
			$type = (string) $block['type'];
			$data = is_array( $block['data'] ?? null ) ? $block['data'] : array();

			switch ( $type ) {
				case 'image':
				case 'banner_image':
					$alt  = trim( (string) ( $data['alt'] ?? '' ) );
					$link = trim( (string) ( $data['linkUrl'] ?? '' ) );
					if ( '' !== $alt && empty( $data['isBanner'] ) ) {
						$lines[] = '[' . $alt . ']' . ( '' !== $link ? ' (' . $link . ')' : '' );
						$lines[] = '';
					}
					break;

				case 'red_banner':
					$title = self::html_to_plain( (string) ( $data['titleHtml'] ?? '' ) );
					if ( '' !== $title ) {
						$lines[] = '=== ' . strtoupper( $title ) . ' ===';
						$lines[] = '';
					}
					break;

				case 'text':
					$txt = self::html_to_plain( (string) ( $data['html'] ?? '' ) );
					if ( '' !== $txt ) {
						$lines[] = $txt;
						$lines[] = '';
					}
					break;

				case 'pill_badge':
					$intro = self::html_to_plain( (string) ( $data['introHtml'] ?? '' ) );
					$pill  = trim( (string) ( $data['pillText'] ?? '' ) );
					$sub1  = self::html_to_plain( (string) ( $data['subline1Html'] ?? '' ) );
					$conn  = trim( (string) ( $data['connectorText'] ?? '' ) );
					$sub2  = self::html_to_plain( (string) ( $data['subline2Html'] ?? '' ) );
					if ( '' !== $intro ) {
						$lines[] = $intro;
					}
					$parts = array_filter( array( $pill, $sub1, $conn, $sub2 ), static fn( string $s ): bool => '' !== $s );
					if ( ! empty( $parts ) ) {
						$lines[] = implode( ' — ', $parts );
						$lines[] = '';
					}
					break;

				case 'callout_box':
					$badge = trim( (string) ( $data['badgeText'] ?? '' ) );
					$title = self::html_to_plain( (string) ( $data['titleHtml'] ?? '' ) );
					$body  = self::html_to_plain( (string) ( $data['bodyHtml'] ?? '' ) );
					$lines[] = '----------------------------------------';
					if ( '' !== $badge ) {
						$lines[] = '[' . $badge . ']';
					}
					if ( '' !== $title ) {
						$lines[] = $title;
					}
					if ( '' !== $body ) {
						$lines[] = $body;
					}
					$lines[] = '----------------------------------------';
					$lines[] = '';
					break;

				case 'media_card':
					$content = self::html_to_plain( (string) ( $data['contentHtml'] ?? '' ) );
					$btn_lbl = trim( (string) ( $data['buttonText'] ?? '' ) );
					$btn_url = trim( (string) ( $data['buttonUrl'] ?? '' ) );
					if ( '' !== $content ) {
						$lines[] = '* ' . str_replace( "\n", "\n  ", $content );
					}
					if ( '' !== $btn_lbl && '' !== $btn_url ) {
						$lines[] = '  -> ' . $btn_lbl . ' : ' . $btn_url;
					}
					$lines[] = '';
					break;

				case 'two_columns':
					$left  = self::html_to_plain( (string) ( $data['leftHtml'] ?? '' ) );
					$right = self::html_to_plain( (string) ( $data['rightHtml'] ?? '' ) );
					if ( '' !== $left ) {
						$lines[] = $left;
					}
					if ( '' !== $right ) {
						$lines[] = $right;
					}
					$lines[] = '';
					break;

				case 'table':
					$rows = is_array( $data['rows'] ?? null ) ? $data['rows'] : array();
					foreach ( $rows as $row ) {
						if ( ! is_array( $row ) ) {
							continue;
						}
						$cells   = array_map( static fn( $c ): string => self::html_to_plain( (string) $c ), $row );
						$lines[] = '| ' . implode( ' | ', $cells ) . ' |';
					}
					$lines[] = '';
					break;

				case 'button_group':
					$buttons = is_array( $data['buttons'] ?? null ) ? $data['buttons'] : array();
					foreach ( $buttons as $btn ) {
						if ( ! is_array( $btn ) ) {
							continue;
						}
						$lbl = trim( (string) ( $btn['label'] ?? '' ) );
						$url = trim( (string) ( $btn['url'] ?? '' ) );
						if ( '' !== $lbl ) {
							$lines[] = '[ ' . $lbl . ' ]' . ( '' !== $url ? ' : ' . $url : '' );
						}
					}
					$lines[] = '';
					break;

				case 'divider':
					$lines[] = '------------------------------------------------------------';
					$lines[] = '';
					break;

				case 'footer_ul':
					$lines[] = '------------------------------------------------------------';
					$lines[] = 'Union Locale CGT Foix Haute-Ariège';
					foreach ( array( 'address', 'phone', 'email', 'websiteUrl', 'facebookUrl' ) as $k ) {
						$v = trim( (string) ( $data[ $k ] ?? '' ) );
						if ( '' !== $v ) {
							$lines[] = $v;
						}
					}
					break;
			}
		}

		$text = implode( "\n", $lines );
		$text = (string) preg_replace( "/\n{3,}/", "\n\n", $text );
		return trim( $text );
	}

	/**
	 * Compile un bloc en une ligne <tr><td>...</td></tr> de la feuille 600px.
	 *
	 * @param array<string, mixed> $block     Bloc JSON.
	 * @param int                  $sheet_w   Largeur de la feuille (600).
	 * @param string               $base_font Police par défaut.
	 * @param bool                 $is_first  Premier bloc de la feuille.
	 */
	private static function compile_block_row( array $block, int $sheet_w, string $base_font, bool $is_first ): string {
		$type  = (string) $block['type'];
		$data  = is_array( $block['data'] ?? null ) ? $block['data'] : array();
		$style = is_array( $block['style'] ?? null ) ? $block['style'] : array();

		$pt = isset( $style['paddingTop'] ) ? max( 0, min( 80, (int) $style['paddingTop'] ) ) : ( $is_first ? 24 : 0 );
		$pr = isset( $style['paddingRight'] ) ? max( 0, min( 80, (int) $style['paddingRight'] ) ) : ( 'footer_ul' === $type ? 0 : 24 );
		$pb = isset( $style['paddingBottom'] ) ? max( 0, min( 80, (int) $style['paddingBottom'] ) ) : 16;
		$pl = isset( $style['paddingLeft'] ) ? max( 0, min( 80, (int) $style['paddingLeft'] ) ) : ( 'footer_ul' === $type ? 0 : 24 );
		$mb = isset( $style['marginBottom'] ) ? max( 0, min( 60, (int) $style['marginBottom'] ) ) : 0;

		$pad_bottom = $pb + $mb;
		$inner_w    = max( 200, $sheet_w - $pl - $pr );
		$row_bg     = ! empty( $style['bgColor'] ) ? self::sanitize_color( (string) $style['bgColor'], '' ) : '';
		$bg_css     = '' !== $row_bg ? 'background-color:' . esc_attr( $row_bg ) . ';' : '';
		$bg_attr    = '' !== $row_bg ? ' bgcolor="' . esc_attr( $row_bg ) . '"' : '';

		switch ( $type ) {
			case 'image':
			case 'banner_image':
				$inner = self::render_image_block( $data, $inner_w, $base_font );
				break;

			case 'red_banner':
				$inner = self::render_red_banner_block( $data, $inner_w, $base_font );
				break;

			case 'text':
				$inner = self::render_text_block( $data, $base_font );
				break;

			case 'pill_badge':
				$inner = self::render_pill_badge_block( $data, $base_font );
				break;

			case 'callout_box':
				$inner = self::render_callout_box_block( $data, $base_font );
				break;

			case 'media_card':
				$inner = self::render_media_card_block( $data, $inner_w, $base_font );
				break;

			case 'two_columns':
				$inner = self::render_two_columns_block( $data, $inner_w, $base_font );
				break;

			case 'table':
				$inner = self::render_table_block( $data, $base_font );
				break;

			case 'button_group':
				$inner = self::render_button_group_block( $data, $base_font );
				break;

			case 'divider':
				$inner = self::render_divider_block( $data );
				break;

			case 'spacer':
				$h = max( 4, min( 120, (int) ( $data['height'] ?? 20 ) ) );
				return '<tr><td height="' . $h . '" style="height:' . $h . 'px;font-size:1px;line-height:1px;padding:0;">&nbsp;</td></tr>';

			case 'footer_ul':
				$inner = self::render_footer_ul_block( $data, $sheet_w, $base_font );
				break;

			default:
				return '';
		}

		return '<tr><td' . $bg_attr . ' style="padding:' . $pt . 'px ' . $pr . 'px ' . $pad_bottom . 'px ' . $pl . 'px;' . $bg_css . 'font-family:' . esc_attr( $base_font ) . ';vertical-align:top;">'
			. $inner
			. '</td></tr>';
	}

	/**
	 * Bloc 1 : image / banner_image.
	 *
	 * @param array<string, mixed> $data Données bloc.
	 */
	private static function render_image_block( array $data, int $max_w, string $base_font ): string {
		$src = CGT_Mail_Media_Manager::force_absolute_https( (string) ( $data['src'] ?? '' ) );
		if ( '' === $src ) {
			return '';
		}

		$alt           = (string) ( $data['alt'] ?? '' );
		$width         = max( 24, min( $max_w, (int) ( $data['width'] ?? $max_w ) ) );
		$align         = self::sanitize_align( (string) ( $data['align'] ?? 'center' ) );
		$link_url      = self::sanitize_href( (string) ( $data['linkUrl'] ?? '' ) );
		$caption       = trim( (string) ( $data['caption'] ?? '' ) );
		$border_radius = max( 0, min( 32, (int) ( $data['borderRadius'] ?? 0 ) ) );
		$border_width  = max( 0, min( 10, (int) ( $data['borderWidth'] ?? 0 ) ) );
		$border_color  = self::sanitize_color( (string) ( $data['borderColor'] ?? '#e2e8f0' ), '#e2e8f0' );

		$img_style = 'display:block;width:' . $width . 'px;max-width:100%;height:auto;border:' . ( $border_width > 0 ? $border_width . 'px solid ' . $border_color : '0' ) . ';';
		if ( $border_radius > 0 ) {
			$img_style .= 'border-radius:' . $border_radius . 'px;';
		}

		$img_tag = '<img src="' . esc_url( $src ) . '" width="' . $width . '" border="0" alt="' . esc_attr( $alt ) . '" style="' . esc_attr( $img_style ) . '">';
		if ( '' !== $link_url ) {
			$img_tag = '<a href="' . esc_url( $link_url ) . '" target="_blank" rel="noopener noreferrer" style="display:inline-block;text-decoration:none;border:0;">' . $img_tag . '</a>';
		}

		$caption_html = '';
		if ( '' !== $caption ) {
			$caption_html = '<tr><td align="' . esc_attr( $align ) . '" style="padding-top:6px;font-family:' . esc_attr( $base_font ) . ';font-size:13px;line-height:1.35;color:#555555;text-align:' . esc_attr( $align ) . ';">'
				. esc_html( $caption ) . '</td></tr>';
		}

		return '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="width:100%;border-collapse:collapse;">'
			. '<tbody><tr><td align="' . esc_attr( $align ) . '" style="text-align:' . esc_attr( $align ) . ';">'
			. $img_tag
			. '</td></tr>' . $caption_html . '</tbody></table>';
	}

	/**
	 * Bloc 2 : red_banner (1col ou 2col avec icône à gauche).
	 *
	 * @param array<string, mixed> $data Données bloc.
	 */
	private static function render_red_banner_block( array $data, int $inner_w, string $base_font ): string {
		$layout       = ( '2col' === (string) ( $data['layout'] ?? '1col' ) ) ? '2col' : '1col';
		$bg_color     = self::sanitize_color( (string) ( $data['bgColor'] ?? '#d20012' ), '#d20012' );
		$text_color   = self::sanitize_color( (string) ( $data['textColor'] ?? '#ffffff' ), '#ffffff' );
		$font_size    = max( 14, min( 42, (int) ( $data['fontSize'] ?? 22 ) ) );
		$align        = self::sanitize_align( (string) ( $data['align'] ?? 'center' ) );
		$border_width = max( 0, min( 6, (int) ( $data['borderWidth'] ?? 2 ) ) );
		$border_color = self::sanitize_color( (string) ( $data['borderColor'] ?? '#dbdbdb' ), '#dbdbdb' );
		$title_html   = self::sanitize_inline_rich_html(
			(string) ( $data['titleHtml'] ?? '' ),
			array(
				'fontFamily' => $base_font,
				'fontSize'   => $font_size,
				'lineHeight' => 1.35,
				'color'      => $text_color,
				'align'      => $align,
				'isBold'     => true,
			)
		);

		$border_css = $border_width > 0 ? 'border:' . $border_width . 'px solid ' . $border_color . ';' : 'border:0;';

		if ( '2col' === $layout && ! empty( $data['iconSrc'] ) ) {
			$icon_src = CGT_Mail_Media_Manager::force_absolute_https( (string) $data['iconSrc'] );
			$icon_alt = (string) ( $data['iconAlt'] ?? '' );
			$icon_w   = max( 32, min( 96, (int) ( $data['iconWidth'] ?? 56 ) ) );
			$left_w   = $icon_w + 28;
			$right_w  = max( 150, $inner_w - $left_w );

			return '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" bgcolor="' . esc_attr( $bg_color ) . '" style="width:100%;background-color:' . esc_attr( $bg_color ) . ';' . esc_attr( $border_css ) . 'border-collapse:collapse;">'
				. '<tbody><tr>'
				. '<td width="' . $left_w . '" align="center" valign="middle" bgcolor="' . esc_attr( $bg_color ) . '" style="width:' . $left_w . 'px;padding:12px 8px 12px 14px;vertical-align:middle;text-align:center;background-color:' . esc_attr( $bg_color ) . ';">'
				. '<img src="' . esc_url( $icon_src ) . '" width="' . $icon_w . '" border="0" alt="' . esc_attr( $icon_alt ) . '" style="display:block;width:' . $icon_w . 'px;max-width:100%;height:auto;border:0;margin:0 auto;">'
				. '</td>'
				. '<td width="' . $right_w . '" align="' . esc_attr( $align ) . '" valign="middle" bgcolor="' . esc_attr( $bg_color ) . '" style="width:' . $right_w . 'px;padding:12px 16px 12px 8px;vertical-align:middle;background-color:' . esc_attr( $bg_color ) . ';font-family:' . esc_attr( $base_font ) . ';font-size:' . $font_size . 'px;font-weight:700;line-height:1.35;color:' . esc_attr( $text_color ) . ';text-align:' . esc_attr( $align ) . ';">'
				. $title_html
				. '</td>'
				. '</tr></tbody></table>';
		}

		return '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" bgcolor="' . esc_attr( $bg_color ) . '" style="width:100%;background-color:' . esc_attr( $bg_color ) . ';' . esc_attr( $border_css ) . 'border-collapse:collapse;">'
			. '<tbody><tr>'
			. '<td align="' . esc_attr( $align ) . '" valign="middle" bgcolor="' . esc_attr( $bg_color ) . '" style="padding:14px 16px;background-color:' . esc_attr( $bg_color ) . ';font-family:' . esc_attr( $base_font ) . ';font-size:' . $font_size . 'px;font-weight:700;line-height:1.35;color:' . esc_attr( $text_color ) . ';text-align:' . esc_attr( $align ) . ';">'
			. $title_html
			. '</td>'
			. '</tr></tbody></table>';
	}

	/**
	 * Bloc 3 : text (texte riche 100 % inline).
	 *
	 * @param array<string, mixed> $data Données bloc.
	 */
	private static function render_text_block( array $data, string $base_font ): string {
		$font_family = self::sanitize_font( (string) ( $data['fontFamily'] ?? $base_font ) );
		$font_size   = max( 11, min( 36, (int) ( $data['fontSize'] ?? 16 ) ) );
		$line_height = max( 1.1, min( 2.2, (float) ( $data['lineHeight'] ?? 1.4 ) ) );
		$color       = self::sanitize_color( (string) ( $data['color'] ?? '#000000' ), '#000000' );
		$align       = self::sanitize_align( (string) ( $data['align'] ?? 'left' ) );

		$html = self::sanitize_inline_rich_html(
			(string) ( $data['html'] ?? '' ),
			array(
				'fontFamily' => $font_family,
				'fontSize'   => $font_size,
				'lineHeight' => $line_height,
				'color'      => $color,
				'align'      => $align,
			)
		);

		return '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="width:100%;border-collapse:collapse;">'
			. '<tbody><tr><td align="' . esc_attr( $align ) . '" style="font-family:' . esc_attr( $font_family ) . ';font-size:' . $font_size . 'px;line-height:' . $line_height . ';color:' . esc_attr( $color ) . ';text-align:' . esc_attr( $align ) . ';">'
			. $html
			. '</td></tr></tbody></table>';
	}

	/**
	 * Bloc 4 : pill_badge (pastille date CE #e6e6e6 + heure + lieu).
	 *
	 * @param array<string, mixed> $data Données bloc.
	 */
	private static function render_pill_badge_block( array $data, string $base_font ): string {
		$align        = self::sanitize_align( (string) ( $data['align'] ?? 'center' ) );
		$pill_bg      = self::sanitize_color( (string) ( $data['pillBg'] ?? '#e6e6e6' ), '#e6e6e6' );
		$pill_color   = self::sanitize_color( (string) ( $data['pillColor'] ?? '#000000' ), '#000000' );
		$pill_fs      = max( 16, min( 40, (int) ( $data['pillFontSize'] ?? 30 ) ) );
		$sub1_fs      = max( 14, min( 36, (int) ( $data['subline1Size'] ?? 26 ) ) );
		$sub2_fs      = max( 14, min( 36, (int) ( $data['subline2Size'] ?? 30 ) ) );
		$intro        = trim( (string) ( $data['introHtml'] ?? '' ) );
		$pill_text    = trim( (string) ( $data['pillText'] ?? '' ) );
		$sub1         = trim( (string) ( $data['subline1Html'] ?? '' ) );
		$connector    = trim( (string) ( $data['connectorText'] ?? '' ) );
		$sub2         = trim( (string) ( $data['subline2Html'] ?? '' ) );

		$rows = '';
		if ( '' !== $intro ) {
			$rows .= '<tr><td align="' . esc_attr( $align ) . '" style="padding:0 0 14px 0;font-family:' . esc_attr( $base_font ) . ';font-size:16px;line-height:1.4;color:#000000;text-align:' . esc_attr( $align ) . ';">'
				. self::sanitize_inline_rich_html( $intro, array( 'fontFamily' => $base_font, 'fontSize' => 16, 'lineHeight' => 1.4, 'color' => '#000000', 'align' => $align ) )
				. '</td></tr>';
		}

		if ( '' !== $pill_text ) {
			$rows .= '<tr><td align="' . esc_attr( $align ) . '" style="padding:0 0 14px 0;text-align:' . esc_attr( $align ) . ';">'
				. '<table role="presentation" cellpadding="0" cellspacing="0" border="0" align="' . esc_attr( $align ) . '" style="border-collapse:separate;margin:' . ( 'center' === $align ? '0 auto' : '0' ) . ';">'
				. '<tbody><tr><td bgcolor="' . esc_attr( $pill_bg ) . '" style="background-color:' . esc_attr( $pill_bg ) . ';color:' . esc_attr( $pill_color ) . ';font-family:' . esc_attr( $base_font ) . ';font-size:' . $pill_fs . 'px;font-weight:700;line-height:1.25;padding:6px 22px;border-radius:999px;text-align:center;">'
				. esc_html( $pill_text )
				. '</td></tr></tbody></table>'
				. '</td></tr>';
		}

		if ( '' !== $sub1 ) {
			$rows .= '<tr><td align="' . esc_attr( $align ) . '" style="padding:0 0 8px 0;font-family:' . esc_attr( $base_font ) . ';font-size:' . $sub1_fs . 'px;font-weight:700;line-height:1.3;color:#000000;text-align:' . esc_attr( $align ) . ';">'
				. self::sanitize_inline_rich_html( $sub1, array( 'fontFamily' => $base_font, 'fontSize' => $sub1_fs, 'lineHeight' => 1.3, 'color' => '#000000', 'align' => $align, 'isBold' => true ) )
				. '</td></tr>';
		}

		if ( '' !== $connector ) {
			$rows .= '<tr><td align="' . esc_attr( $align ) . '" style="padding:0 0 8px 0;font-family:' . esc_attr( $base_font ) . ';font-size:16px;line-height:1.3;color:#000000;text-align:' . esc_attr( $align ) . ';">'
				. esc_html( $connector )
				. '</td></tr>';
		}

		if ( '' !== $sub2 ) {
			$rows .= '<tr><td align="' . esc_attr( $align ) . '" style="padding:0;font-family:' . esc_attr( $base_font ) . ';font-size:' . $sub2_fs . 'px;line-height:1.3;color:#000000;text-align:' . esc_attr( $align ) . ';">'
				. self::sanitize_inline_rich_html( $sub2, array( 'fontFamily' => $base_font, 'fontSize' => $sub2_fs, 'lineHeight' => 1.3, 'color' => '#000000', 'align' => $align ) )
				. '</td></tr>';
		}

		return '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="width:100%;border-collapse:collapse;"><tbody>' . $rows . '</tbody></table>';
	}

	/**
	 * Bloc 5 : callout_box (encart mis en valeur).
	 *
	 * @param array<string, mixed> $data Données bloc.
	 */
	private static function render_callout_box_block( array $data, string $base_font ): string {
		$bg_color       = self::sanitize_color( (string) ( $data['bgColor'] ?? '#fff5f5' ), '#fff5f5' );
		$border_color   = self::sanitize_color( (string) ( $data['borderColor'] ?? '#e2e8f0' ), '#e2e8f0' );
		$border_width   = max( 0, min( 6, (int) ( $data['borderWidth'] ?? 1 ) ) );
		$left_color     = self::sanitize_color( (string) ( $data['borderLeftColor'] ?? '#d20012' ), '#d20012' );
		$left_width     = max( 0, min( 12, (int) ( $data['borderLeftWidth'] ?? 4 ) ) );
		$border_radius  = max( 0, min( 24, (int) ( $data['borderRadius'] ?? 8 ) ) );
		$padding        = max( 8, min( 32, (int) ( $data['padding'] ?? 16 ) ) );
		$badge_text     = trim( (string) ( $data['badgeText'] ?? '' ) );
		$badge_bg       = self::sanitize_color( (string) ( $data['badgeBg'] ?? '#d20012' ), '#d20012' );
		$badge_color    = self::sanitize_color( (string) ( $data['badgeColor'] ?? '#ffffff' ), '#ffffff' );
		$title_raw      = trim( (string) ( $data['titleHtml'] ?? '' ) );
		$body_raw       = trim( (string) ( $data['bodyHtml'] ?? '' ) );

		$border_css = '';
		if ( $border_width > 0 ) {
			$border_css .= 'border-top:' . $border_width . 'px solid ' . $border_color . ';border-right:' . $border_width . 'px solid ' . $border_color . ';border-bottom:' . $border_width . 'px solid ' . $border_color . ';';
		}
		if ( $left_width > 0 ) {
			$border_css .= 'border-left:' . $left_width . 'px solid ' . $left_color . ';';
		} elseif ( $border_width > 0 ) {
			$border_css .= 'border-left:' . $border_width . 'px solid ' . $border_color . ';';
		}

		$content = '';
		if ( '' !== $badge_text ) {
			$content .= '<div style="margin:0 0 8px 0;"><span style="display:inline-block;background-color:' . esc_attr( $badge_bg ) . ';color:' . esc_attr( $badge_color ) . ';font-family:' . esc_attr( $base_font ) . ';font-size:11px;font-weight:700;letter-spacing:0.5px;text-transform:uppercase;padding:3px 9px;border-radius:4px;">'
				. esc_html( $badge_text ) . '</span></div>';
		}
		if ( '' !== $title_raw ) {
			$content .= '<div style="margin:0 0 8px 0;font-family:' . esc_attr( $base_font ) . ';font-size:18px;font-weight:700;line-height:1.35;color:#1c1e21;">'
				. self::sanitize_inline_rich_html( $title_raw, array( 'fontFamily' => $base_font, 'fontSize' => 18, 'lineHeight' => 1.35, 'color' => '#1c1e21', 'align' => 'left', 'isBold' => true ) )
				. '</div>';
		}
		if ( '' !== $body_raw ) {
			$content .= self::sanitize_inline_rich_html(
				$body_raw,
				array(
					'fontFamily' => $base_font,
					'fontSize'   => 15,
					'lineHeight' => 1.45,
					'color'      => '#1c1e21',
					'align'      => 'left',
				)
			);
		}

		return '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" bgcolor="' . esc_attr( $bg_color ) . '" style="width:100%;background-color:' . esc_attr( $bg_color ) . ';' . esc_attr( $border_css ) . 'border-radius:' . $border_radius . 'px;border-collapse:separate;">'
			. '<tbody><tr><td style="padding:' . $padding . 'px;font-family:' . esc_attr( $base_font ) . ';font-size:15px;line-height:1.45;color:#1c1e21;">'
			. $content
			. '</td></tr></tbody></table>';
	}

	/**
	 * Bloc 6 : media_card (2 colonnes table-safe : Média gauche + Contenu riche droite).
	 *
	 * @param array<string, mixed> $data Données bloc.
	 */
	private static function render_media_card_block( array $data, int $inner_w, string $base_font ): string {
		$bg_color      = self::sanitize_color( (string) ( $data['bgColor'] ?? '#ffffff' ), '#ffffff' );
		$border_color  = self::sanitize_color( (string) ( $data['borderColor'] ?? '#ff66c4' ), '#ff66c4' );
		$border_width  = max( 0, min( 6, (int) ( $data['borderWidth'] ?? 2 ) ) );
		$border_radius = max( 0, min( 24, (int) ( $data['borderRadius'] ?? 10 ) ) );
		$padding       = max( 4, min( 28, (int) ( $data['padding'] ?? 10 ) ) );

		$img_src    = CGT_Mail_Media_Manager::force_absolute_https( (string) ( $data['imageSrc'] ?? '' ) );
		$img_alt    = (string) ( $data['imageAlt'] ?? '' );
		$img_w      = max( 32, min( 220, (int) ( $data['imageWidth'] ?? 45 ) ) );
		$img_radius = max( 0, min( 24, (int) ( $data['imageRadius'] ?? 4 ) ) );

		$content_html = self::sanitize_inline_rich_html(
			(string) ( $data['contentHtml'] ?? '' ),
			array(
				'fontFamily' => $base_font,
				'fontSize'   => 15,
				'lineHeight' => 1.4,
				'color'      => '#000000',
				'align'      => 'left',
			)
		);

		$btn_text  = trim( (string) ( $data['buttonText'] ?? '' ) );
		$btn_url   = self::sanitize_href( (string) ( $data['buttonUrl'] ?? '' ) );
		$btn_bg    = self::sanitize_color( (string) ( $data['buttonBg'] ?? '#d20012' ), '#d20012' );
		$btn_color = self::sanitize_color( (string) ( $data['buttonColor'] ?? '#ffffff' ), '#ffffff' );

		$btn_html = '';
		if ( '' !== $btn_text && '' !== $btn_url ) {
			$btn_html = '<table role="presentation" cellpadding="0" cellspacing="0" border="0" style="margin-top:10px;border-collapse:separate;">'
				. '<tbody><tr><td align="center" bgcolor="' . esc_attr( $btn_bg ) . '" style="background-color:' . esc_attr( $btn_bg ) . ';border-radius:6px;">'
				. '<a href="' . esc_url( $btn_url ) . '" target="_blank" rel="noopener noreferrer" style="display:inline-block;padding:8px 16px;font-family:' . esc_attr( $base_font ) . ';font-size:13px;font-weight:700;color:' . esc_attr( $btn_color ) . ';text-decoration:none;">'
				. esc_html( $btn_text ) . '</a></td></tr></tbody></table>';
		}

		$border_css = $border_width > 0 ? 'border:' . $border_width . 'px solid ' . $border_color . ';' : 'border:0;';

		$media_cell = '';
		if ( '' !== $img_src ) {
			$col_w      = $img_w + 16;
			$valign     = $img_w <= 64 ? 'middle' : 'top';
			$img_style  = 'display:block;width:' . $img_w . 'px;max-width:100%;height:auto;border:0;';
			if ( $img_radius > 0 ) {
				$img_style .= 'border-radius:' . $img_radius . 'px;';
			}
			$media_cell = '<td width="' . $col_w . '" align="center" valign="' . $valign . '" style="width:' . $col_w . 'px;padding:' . $padding . 'px 6px ' . $padding . 'px ' . $padding . 'px;vertical-align:' . $valign . ';">'
				. '<img src="' . esc_url( $img_src ) . '" width="' . $img_w . '" border="0" alt="' . esc_attr( $img_alt ) . '" style="' . esc_attr( $img_style ) . '">'
				. '</td>';
		}

		return '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" bgcolor="' . esc_attr( $bg_color ) . '" style="width:100%;background-color:' . esc_attr( $bg_color ) . ';' . esc_attr( $border_css ) . 'border-radius:' . $border_radius . 'px;border-collapse:separate;">'
			. '<tbody><tr>'
			. $media_cell
			. '<td valign="middle" style="padding:' . $padding . 'px ' . ( $padding + 2 ) . 'px;vertical-align:middle;font-family:' . esc_attr( $base_font ) . ';font-size:15px;line-height:1.4;color:#000000;text-align:left;">'
			. $content_html . $btn_html
			. '</td>'
			. '</tr></tbody></table>';
	}

	/**
	 * Bloc 7 : two_columns (50-50, 33-67, 67-33).
	 *
	 * @param array<string, mixed> $data Données bloc.
	 */
	private static function render_two_columns_block( array $data, int $inner_w, string $base_font ): string {
		$ratio = (string) ( $data['ratio'] ?? '50-50' );
		$gap   = max( 8, min( 32, (int) ( $data['gap'] ?? 16 ) ) );
		$valign = ( 'middle' === (string) ( $data['valign'] ?? 'top' ) ) ? 'middle' : 'top';
		$bg     = ! empty( $data['bgColor'] ) ? self::sanitize_color( (string) $data['bgColor'], '' ) : '';

		$avail = max( 200, $inner_w - $gap );
		if ( '33-67' === $ratio ) {
			$left_w  = (int) round( $avail * 0.33 );
			$right_w = $avail - $left_w;
		} elseif ( '67-33' === $ratio ) {
			$left_w  = (int) round( $avail * 0.67 );
			$right_w = $avail - $left_w;
		} else {
			$left_w  = (int) floor( $avail / 2 );
			$right_w = $avail - $left_w;
		}

		$left_html = self::sanitize_inline_rich_html(
			(string) ( $data['leftHtml'] ?? '' ),
			array( 'fontFamily' => $base_font, 'fontSize' => 15, 'lineHeight' => 1.4, 'color' => '#000000', 'align' => 'left' )
		);
		$right_html = self::sanitize_inline_rich_html(
			(string) ( $data['rightHtml'] ?? '' ),
			array( 'fontFamily' => $base_font, 'fontSize' => 15, 'lineHeight' => 1.4, 'color' => '#000000', 'align' => 'left' )
		);

		$bg_css  = '' !== $bg ? 'background-color:' . esc_attr( $bg ) . ';' : '';
		$bg_attr = '' !== $bg ? ' bgcolor="' . esc_attr( $bg ) . '"' : '';

		return '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0"' . $bg_attr . ' style="width:100%;border-collapse:collapse;' . $bg_css . '">'
			. '<tbody><tr>'
			. '<td width="' . $left_w . '" valign="' . $valign . '" style="width:' . $left_w . 'px;vertical-align:' . $valign . ';font-family:' . esc_attr( $base_font ) . ';font-size:15px;line-height:1.4;color:#000000;">' . $left_html . '</td>'
			. '<td width="' . $gap . '" style="width:' . $gap . 'px;font-size:1px;line-height:1px;">&nbsp;</td>'
			. '<td width="' . $right_w . '" valign="' . $valign . '" style="width:' . $right_w . 'px;vertical-align:' . $valign . ';font-family:' . esc_attr( $base_font ) . ';font-size:15px;line-height:1.4;color:#000000;">' . $right_html . '</td>'
			. '</tr></tbody></table>';
	}

	/**
	 * Bloc 8 : table (tableau de données email-safe).
	 *
	 * @param array<string, mixed> $data Données bloc.
	 */
	private static function render_table_block( array $data, string $base_font ): string {
		$rows         = is_array( $data['rows'] ?? null ) ? $data['rows'] : array();
		if ( empty( $rows ) ) {
			return '';
		}

		$has_header   = ! empty( $data['hasHeader'] );
		$header_bg    = self::sanitize_color( (string) ( $data['headerBg'] ?? '#d20012' ), '#d20012' );
		$header_color = self::sanitize_color( (string) ( $data['headerColor'] ?? '#ffffff' ), '#ffffff' );
		$border_color = self::sanitize_color( (string) ( $data['borderColor'] ?? '#d1d5db' ), '#d1d5db' );
		$striped_bg   = self::sanitize_color( (string) ( $data['stripedBg'] ?? '#f8fafc' ), '#f8fafc' );

		$body_html = '';
		foreach ( array_values( $rows ) as $r_idx => $row ) {
			if ( ! is_array( $row ) ) {
				continue;
			}
			$is_header = $has_header && 0 === $r_idx;
			$is_zebra  = ! $is_header && ( 0 === $r_idx % 2 );
			$cell_bg   = $is_header ? $header_bg : ( $is_zebra ? $striped_bg : '#ffffff' );
			$cell_fg   = $is_header ? $header_color : '#000000';
			$cell_fw   = $is_header ? '700' : '400';
			$tag       = $is_header ? 'th' : 'td';

			$body_html .= '<tr>';
			foreach ( array_values( $row ) as $cell ) {
				$cell_html = self::sanitize_inline_rich_html(
					(string) $cell,
					array(
						'fontFamily' => $base_font,
						'fontSize'   => 14,
						'lineHeight' => 1.35,
						'color'      => $cell_fg,
						'align'      => 'left',
						'isBold'     => $is_header,
					)
				);
				$body_html .= '<' . $tag . ' align="left" valign="top" bgcolor="' . esc_attr( $cell_bg ) . '" style="padding:9px 10px;border:1px solid ' . esc_attr( $border_color ) . ';background-color:' . esc_attr( $cell_bg ) . ';color:' . esc_attr( $cell_fg ) . ';font-family:' . esc_attr( $base_font ) . ';font-size:14px;font-weight:' . $cell_fw . ';line-height:1.35;text-align:left;">'
					. ( '' !== trim( $cell_html ) ? $cell_html : '&nbsp;' )
					. '</' . $tag . '>';
			}
			$body_html .= '</tr>';
		}

		return '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="width:100%;border-collapse:collapse;border:1px solid ' . esc_attr( $border_color ) . ';">'
			. '<tbody>' . $body_html . '</tbody></table>';
	}

	/**
	 * Bloc 9 : button_group (Bulletproof Table Cell Buttons — CTA simple ou Sondage 1-clic).
	 *
	 * @param array<string, mixed> $data Données bloc.
	 */
	private static function render_button_group_block( array $data, string $base_font ): string {
		$buttons = is_array( $data['buttons'] ?? null ) ? $data['buttons'] : array();
		if ( empty( $buttons ) ) {
			return '';
		}

		$align      = self::sanitize_align( (string) ( $data['align'] ?? 'center' ) );
		$full_width = ! empty( $data['fullWidth'] );
		$gap        = max( 6, min( 24, (int) ( $data['gap'] ?? 10 ) ) );

		$btn_cells = array();
		foreach ( $buttons as $btn ) {
			if ( ! is_array( $btn ) ) {
				continue;
			}
			$label = trim( (string) ( $btn['label'] ?? '' ) );
			if ( '' === $label ) {
				continue;
			}
			$url       = self::sanitize_href( (string) ( $btn['url'] ?? '#' ) );
			$bg        = self::sanitize_color( (string) ( $btn['bgColor'] ?? '#d20012' ), '#d20012' );
			$fg        = self::sanitize_color( (string) ( $btn['textColor'] ?? '#ffffff' ), '#ffffff' );
			$radius    = max( 0, min( 999, (int) ( $btn['borderRadius'] ?? 6 ) ) );
			$fs        = max( 12, min( 22, (int) ( $btn['fontSize'] ?? 15 ) ) );
			$b_color   = ! empty( $btn['borderColor'] ) ? self::sanitize_color( (string) $btn['borderColor'], '' ) : '';
			$b_css     = '' !== $b_color ? 'border:2px solid ' . $b_color . ';' : '';
			$tbl_width = $full_width && 1 === count( $buttons ) ? ' width="100%"' : '';
			$a_display = $full_width && 1 === count( $buttons ) ? 'block' : 'inline-block';

			$btn_cells[] = '<td align="center" valign="middle" style="padding:4px ' . (int) floor( $gap / 2 ) . 'px;">'
				. '<table role="presentation"' . $tbl_width . ' cellpadding="0" cellspacing="0" border="0" style="border-collapse:separate;' . ( $full_width && 1 === count( $buttons ) ? 'width:100%;' : '' ) . '">'
				. '<tbody><tr><td align="center" bgcolor="' . esc_attr( $bg ) . '" style="background-color:' . esc_attr( $bg ) . ';border-radius:' . $radius . 'px;' . esc_attr( $b_css ) . '">'
				. '<a href="' . esc_url( $url ) . '" target="_blank" rel="noopener noreferrer" style="display:' . $a_display . ';padding:11px 22px;font-family:' . esc_attr( $base_font ) . ';font-size:' . $fs . 'px;font-weight:700;line-height:1.25;color:' . esc_attr( $fg ) . ';text-decoration:none;text-align:center;">'
				. esc_html( $label )
				. '</a></td></tr></tbody></table></td>';
		}

		if ( empty( $btn_cells ) ) {
			return '';
		}

		$margin_auto = 'center' === $align ? '0 auto' : ( 'right' === $align ? '0 0 0 auto' : '0' );

		return '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="width:100%;border-collapse:collapse;">'
			. '<tbody><tr><td align="' . esc_attr( $align ) . '" style="text-align:' . esc_attr( $align ) . ';">'
			. '<table role="presentation"' . ( $full_width && 1 === count( $btn_cells ) ? ' width="100%"' : '' ) . ' cellpadding="0" cellspacing="0" border="0" align="' . esc_attr( $align ) . '" style="margin:' . $margin_auto . ';border-collapse:collapse;' . ( $full_width && 1 === count( $btn_cells ) ? 'width:100%;' : '' ) . '">'
			. '<tbody><tr>' . implode( '', $btn_cells ) . '</tr></tbody></table>'
			. '</td></tr></tbody></table>';
	}

	/**
	 * Bloc 10 : divider.
	 *
	 * @param array<string, mixed> $data Données bloc.
	 */
	private static function render_divider_block( array $data ): string {
		$height = max( 1, min( 8, (int) ( $data['height'] ?? 2 ) ) );
		$style  = in_array( (string) ( $data['style'] ?? 'solid' ), array( 'solid', 'dashed', 'dotted' ), true )
			? (string) $data['style']
			: 'solid';
		$color  = self::sanitize_color( (string) ( $data['color'] ?? '#d1d5db' ), '#d1d5db' );
		$pct    = max( 20, min( 100, (int) ( $data['widthPercent'] ?? 100 ) ) );
		$align  = self::sanitize_align( (string) ( $data['align'] ?? 'center' ) );

		return '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="width:100%;border-collapse:collapse;">'
			. '<tbody><tr><td align="' . esc_attr( $align ) . '" style="padding:6px 0;">'
			. '<table role="presentation" width="' . $pct . '%" cellpadding="0" cellspacing="0" border="0" align="' . esc_attr( $align ) . '" style="width:' . $pct . '%;border-collapse:collapse;">'
			. '<tbody><tr><td style="border-top:' . $height . 'px ' . esc_attr( $style ) . ' ' . esc_attr( $color ) . ';font-size:1px;line-height:1px;">&nbsp;</td></tr></tbody></table>'
			. '</td></tr></tbody></table>';
	}

	/**
	 * Bloc 12 : footer_ul (pied de page officiel UL CGT Foix Haute-Ariège).
	 *
	 * @param array<string, mixed> $data Données bloc.
	 */
	private static function render_footer_ul_block( array $data, int $sheet_w, string $base_font ): string {
		$bg           = self::sanitize_color( (string) ( $data['bgColor'] ?? '#f5f5f5' ), '#f5f5f5' );
		$logo_src     = CGT_Mail_Media_Manager::force_absolute_https( (string) ( $data['logoSrc'] ?? '' ) );
		$logo_alt     = (string) ( $data['logoAlt'] ?? 'Union Locale CGT Foix Haute-Ariège' );
		$logo_w       = max( 120, min( 340, (int) ( $data['logoWidth'] ?? 297 ) ) );
		$address      = trim( (string) ( $data['address'] ?? '' ) );
		$phone        = trim( (string) ( $data['phone'] ?? '' ) );
		$email        = trim( (string) ( $data['email'] ?? '' ) );
		$web_label    = trim( (string) ( $data['websiteLabel'] ?? '' ) );
		$web_url      = self::sanitize_href( (string) ( $data['websiteUrl'] ?? '' ) );
		$fb_label     = trim( (string) ( $data['facebookLabel'] ?? '' ) );
		$fb_url       = self::sanitize_href( (string) ( $data['facebookUrl'] ?? '' ) );
		$extra_html   = trim( (string) ( $data['extraHtml'] ?? '' ) );
		$right_src    = CGT_Mail_Media_Manager::force_absolute_https( (string) ( $data['rightImageSrc'] ?? '' ) );
		$right_alt    = (string) ( $data['rightImageAlt'] ?? '' );
		$right_w      = max( 60, min( 220, (int) ( $data['rightImageWidth'] ?? 200 ) ) );

		$left_content = '';
		if ( '' !== $logo_src ) {
			$left_content .= '<div style="margin:0 0 14px 0;"><img src="' . esc_url( $logo_src ) . '" width="' . $logo_w . '" border="0" alt="' . esc_attr( $logo_alt ) . '" style="display:block;width:' . $logo_w . 'px;max-width:100%;height:auto;border:0;"></div>';
		}

		$info_lines = array();
		if ( '' !== $address ) {
			$info_lines[] = esc_html( $address );
		}
		if ( '' !== $phone ) {
			$tel_href     = preg_replace( '/[^0-9\+]/', '', $phone );
			$info_lines[] = '<a href="tel:' . esc_attr( (string) $tel_href ) . '" style="color:#000000;text-decoration:none;">' . esc_html( $phone ) . '</a>';
		}
		if ( '' !== $email ) {
			$info_lines[] = '<a href="mailto:' . esc_attr( $email ) . '" style="color:#000000;text-decoration:none;">' . esc_html( $email ) . '</a>';
		}

		$links_line = array();
		if ( '' !== $web_url && '' !== $web_label ) {
			$links_line[] = '<a href="' . esc_url( $web_url ) . '" target="_blank" rel="noopener noreferrer" style="color:#1a62ff;text-decoration:underline;">' . esc_html( $web_label ) . '</a>';
		}
		if ( '' !== $fb_url && '' !== $fb_label ) {
			$links_line[] = '<a href="' . esc_url( $fb_url ) . '" target="_blank" rel="noopener noreferrer" style="color:#1a62ff;text-decoration:underline;">' . esc_html( $fb_label ) . '</a>';
		}
		if ( ! empty( $links_line ) ) {
			$info_lines[] = implode( ' &nbsp;·&nbsp; ', $links_line );
		}

		if ( ! empty( $info_lines ) ) {
			$left_content .= '<div style="font-family:' . esc_attr( $base_font ) . ';font-size:14px;line-height:1.75;color:#000000;text-align:left;">'
				. implode( '<br>', $info_lines )
				. '</div>';
		}

		if ( '' !== $extra_html ) {
			$left_content .= '<div style="margin-top:8px;">'
				. self::sanitize_inline_rich_html( $extra_html, array( 'fontFamily' => $base_font, 'fontSize' => 13, 'lineHeight' => 1.45, 'color' => '#555555', 'align' => 'left' ) )
				. '</div>';
		}

		$right_cell = '';
		if ( '' !== $right_src ) {
			$right_cell = '<td width="' . ( $right_w + 16 ) . '" align="right" valign="middle" style="width:' . ( $right_w + 16 ) . 'px;padding-left:16px;vertical-align:middle;text-align:right;">'
				. '<img src="' . esc_url( $right_src ) . '" width="' . $right_w . '" border="0" alt="' . esc_attr( $right_alt ) . '" style="display:block;width:' . $right_w . 'px;max-width:100%;height:auto;border:0;margin-left:auto;">'
				. '</td>';
		}

		return '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" bgcolor="' . esc_attr( $bg ) . '" style="width:100%;background-color:' . esc_attr( $bg ) . ';border-collapse:collapse;">'
			. '<tbody><tr><td style="padding:18px 24px;background-color:' . esc_attr( $bg ) . ';">'
			. '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="width:100%;max-width:' . ( $sheet_w - 48 ) . 'px;border-collapse:collapse;">'
			. '<tbody><tr>'
			. '<td valign="top" style="vertical-align:top;text-align:left;">' . $left_content . '</td>'
			. $right_cell
			. '</tr></tbody></table>'
			. '</td></tr></tbody></table>';
	}

	/**
	 * Assainit le HTML riche (anti-XSS strict) et injecte les styles inline complets
	 * sur chaque balise de texte (<p>, <h1>-<h3>, <ul>, <ol>, <li>, <a>, <span>) pour Roundcube.
	 *
	 * @param array<string, mixed> $defaults Styles par défaut du bloc.
	 */
	public static function sanitize_inline_rich_html( string $html, array $defaults = array() ): string {
		$html = trim( $html );
		if ( '' === $html ) {
			return '';
		}

		$font_family = self::sanitize_font( (string) ( $defaults['fontFamily'] ?? 'Arial, Helvetica, sans-serif' ) );
		$font_size   = max( 11, min( 42, (int) ( $defaults['fontSize'] ?? 16 ) ) );
		$line_height = max( 1.1, min( 2.2, (float) ( $defaults['lineHeight'] ?? 1.4 ) ) );
		$color       = self::sanitize_color( (string) ( $defaults['color'] ?? '#000000' ), '#000000' );
		$align       = self::sanitize_align( (string) ( $defaults['align'] ?? 'left' ) );

		// Supprime les balises dangereuses et leur contenu.
		$html = (string) preg_replace( '#<(script|style|iframe|object|embed|form|input|button|textarea|svg)[^>]*>.*?</\1>#is', '', $html );
		$html = (string) preg_replace( '#<(script|style|iframe|object|embed|form|input|meta|link)[^>]*/?>#is', '', $html );

		// Autorise uniquement un sous-ensemble strict de balises e-mail.
		$allowed_tags = array(
			'p'          => array( 'style' => true ),
			'div'        => array( 'style' => true ),
			'br'         => array(),
			'strong'     => array( 'style' => true ),
			'b'          => array( 'style' => true ),
			'em'         => array( 'style' => true ),
			'i'          => array( 'style' => true ),
			'u'          => array( 'style' => true ),
			's'          => array( 'style' => true ),
			'strike'     => array( 'style' => true ),
			'span'       => array( 'style' => true ),
			'a'          => array( 'href' => true, 'target' => true, 'rel' => true, 'style' => true ),
			'h1'         => array( 'style' => true ),
			'h2'         => array( 'style' => true ),
			'h3'         => array( 'style' => true ),
			'ul'         => array( 'style' => true ),
			'ol'         => array( 'style' => true ),
			'li'         => array( 'style' => true ),
			'blockquote' => array( 'style' => true ),
		);

		$html = wp_kses( $html, $allowed_tags );

		// Filtre les propriétés CSS inline pour ne conserver que des propriétés email-safe (pas de flex/grid/position/float/url()).
		$html = (string) preg_replace_callback(
			'/\sstyle="([^"]*)"/i',
			static function ( array $m ): string {
				$clean = self::sanitize_inline_css( html_entity_decode( $m[1], ENT_QUOTES, 'UTF-8' ) );
				return '' !== $clean ? ' style="' . esc_attr( $clean ) . '"' : '';
			},
			$html
		);

		// Injecte les styles inline par défaut sur les balises clés afin que Roundcube ne perde aucune mise en forme.
		$base_p_style = 'margin:0 0 12px 0;font-family:' . $font_family . ';font-size:' . $font_size . 'px;line-height:' . $line_height . ';color:' . $color . ';text-align:' . $align . ';';

		$tag_defaults = array(
			'p'          => $base_p_style,
			'h1'         => 'margin:0 0 12px 0;font-family:' . $font_family . ';font-size:26px;font-weight:700;line-height:1.3;color:' . $color . ';text-align:' . $align . ';',
			'h2'         => 'margin:0 0 10px 0;font-family:' . $font_family . ';font-size:21px;font-weight:700;line-height:1.3;color:' . $color . ';text-align:' . $align . ';',
			'h3'         => 'margin:0 0 8px 0;font-family:' . $font_family . ';font-size:18px;font-weight:700;line-height:1.35;color:' . $color . ';text-align:' . $align . ';',
			'ul'         => 'margin:0 0 12px 0;padding:0 0 0 22px;font-family:' . $font_family . ';font-size:' . $font_size . 'px;line-height:' . $line_height . ';color:' . $color . ';',
			'ol'         => 'margin:0 0 12px 0;padding:0 0 0 22px;font-family:' . $font_family . ';font-size:' . $font_size . 'px;line-height:' . $line_height . ';color:' . $color . ';',
			'li'         => 'margin:0 0 5px 0;font-family:' . $font_family . ';font-size:' . $font_size . 'px;line-height:' . $line_height . ';color:' . $color . ';',
			'blockquote' => 'margin:0 0 12px 0;padding:8px 14px;border-left:3px solid #d20012;color:#333333;font-style:italic;',
			'a'          => 'color:#1a62ff;text-decoration:underline;',
		);

		foreach ( $tag_defaults as $tag => $def_css ) {
			$html = (string) preg_replace_callback(
				'/<' . $tag . '(\s[^>]*)?>/i',
				static function ( array $m ) use ( $tag, $def_css ): string {
					$attrs = $m[1] ?? '';
					if ( 'a' === $tag ) {
						// Vérifie la sûreté du href.
						if ( preg_match( '/href="([^"]*)"/i', $attrs, $hm ) ) {
							$safe_href = self::sanitize_href( html_entity_decode( $hm[1], ENT_QUOTES, 'UTF-8' ) );
							$attrs     = (string) preg_replace( '/href="[^"]*"/i', 'href="' . esc_url( $safe_href ) . '"', $attrs );
						}
						if ( false === stripos( $attrs, 'target=' ) ) {
							$attrs .= ' target="_blank"';
						}
						if ( false === stripos( $attrs, 'rel=' ) ) {
							$attrs .= ' rel="noopener noreferrer"';
						}
					}

					if ( preg_match( '/style="([^"]*)"/i', $attrs, $sm ) ) {
						$merged = self::merge_inline_css( $def_css, html_entity_decode( $sm[1], ENT_QUOTES, 'UTF-8' ) );
						$attrs  = (string) preg_replace( '/style="[^"]*"/i', 'style="' . esc_attr( $merged ) . '"', $attrs );
					} else {
						$attrs .= ' style="' . esc_attr( $def_css ) . '"';
					}

					return '<' . $tag . $attrs . '>';
				},
				$html
			);
		}

		// Supprime la marge basse sur le dernier paragraphe pour éviter un double espace en bas de bloc.
		$html = (string) preg_replace( '/(<p\b[^>]*style="[^"]*?)margin:0 0 12px 0;([^"]*">[^<]*(?:<(?!\/p>)[^<]*)*<\/p>)\s*$/i', '$1margin:0;$2', $html );

		return $html;
	}

	/**
	 * Ne garde que les propriétés CSS email-safe dans un attribut style="...".
	 */
	private static function sanitize_inline_css( string $css ): string {
		$allowed_props = array(
			'color',
			'background-color',
			'font-family',
			'font-size',
			'font-weight',
			'font-style',
			'text-decoration',
			'text-align',
			'line-height',
			'padding-left',
			'margin',
			'margin-bottom',
			'margin-top',
			'letter-spacing',
		);

		$parts = explode( ';', $css );
		$safe  = array();
		foreach ( $parts as $decl ) {
			$decl = trim( $decl );
			if ( '' === $decl || false === strpos( $decl, ':' ) ) {
				continue;
			}
			list( $prop, $val ) = array_map( 'trim', explode( ':', $decl, 2 ) );
			$prop               = strtolower( $prop );
			if ( ! in_array( $prop, $allowed_props, true ) ) {
				continue;
			}
			if ( preg_match( '/expression|javascript:|url\s*\(|@import/i', $val ) ) {
				continue;
			}
			$safe[ $prop ] = $prop . ':' . $val;
		}

		return empty( $safe ) ? '' : implode( ';', $safe ) . ';';
	}

	/**
	 * Fusionne deux chaînes CSS inline (la seconde surcharge la première).
	 */
	private static function merge_inline_css( string $base, string $override ): string {
		$map = array();
		foreach ( array( $base, $override ) as $chunk ) {
			foreach ( explode( ';', $chunk ) as $decl ) {
				$decl = trim( $decl );
				if ( '' === $decl || false === strpos( $decl, ':' ) ) {
					continue;
				}
				list( $prop, $val ) = array_map( 'trim', explode( ':', $decl, 2 ) );
				$map[ strtolower( $prop ) ] = $val;
			}
		}

		$out = array();
		foreach ( $map as $k => $v ) {
			$out[] = $k . ':' . $v;
		}

		return implode( ';', $out ) . ';';
	}

	/**
	 * Convertit un extrait HTML en texte brut lisible.
	 */
	private static function html_to_plain( string $html ): string {
		$html = (string) preg_replace( '#<a\b[^>]*href="([^"]+)"[^>]*>(.*?)</a>#is', '$2 ($1)', $html );
		$html = (string) preg_replace( '#<li\b[^>]*>#i', "\n- ", $html );
		$html = (string) preg_replace( '#<(br|/p|/div|/h1|/h2|/h3|/li|/tr)\b[^>]*>#i', "\n", $html );
		$text = wp_strip_all_tags( $html );
		$text = html_entity_decode( $text, ENT_QUOTES, 'UTF-8' );
		$text = (string) preg_replace( "/[ \t]+\n/", "\n", $text );
		$text = (string) preg_replace( "/\n{3,}/", "\n\n", $text );
		return trim( $text );
	}

	/**
	 * Valide une couleur hexadécimale.
	 */
	private static function sanitize_color( string $color, string $fallback ): string {
		$color = trim( $color );
		if ( preg_match( '/^#([0-9a-fA-F]{3}|[0-9a-fA-F]{6})$/', $color ) ) {
			return strtolower( $color );
		}
		return $fallback;
	}

	/**
	 * Valide une police email-safe.
	 */
	private static function sanitize_font( string $font ): string {
		$font = trim( $font );
		foreach ( self::ALLOWED_FONTS as $allowed ) {
			if ( 0 === strcasecmp( $font, $allowed ) || 0 === stripos( $allowed, $font ) ) {
				return $allowed;
			}
		}
		return self::ALLOWED_FONTS[0];
	}

	/**
	 * Valide un alignement texte/table.
	 */
	private static function sanitize_align( string $align ): string {
		$align = strtolower( trim( $align ) );
		return in_array( $align, array( 'left', 'center', 'right', 'justify' ), true ) ? $align : 'left';
	}

	/**
	 * Assainit une URL cliquable (http, https, mailto, tel, # uniquement).
	 */
	private static function sanitize_href( string $url ): string {
		$url = trim( $url );
		if ( '' === $url || '#' === $url ) {
			return '#';
		}
		if ( preg_match( '/^(https?:\/\/|mailto:|tel:)/i', $url ) ) {
			return $url;
		}
		if ( 0 === strpos( $url, '/' ) ) {
			return CGT_Mail_Media_Manager::force_absolute_https( $url );
		}
		return '#';
	}
}
