<?php
/**
 * Builds the HTML and plain-text versions of every email.
 * Table-based layout with inline styles so it renders well in Gmail, Outlook and Apple Mail.
 *
 * @package DiaryPin
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class DIPN_Email {

	const PNG_OPTION = 'dipn_logo_png';

	/** The attachment used as the email logo: the chosen one, else the site logo, else the site icon. */
	public static function logo_id() {
		$id = (int) DIPN_Settings::get( 'email_logo' );
		if ( ! $id ) {
			$id = (int) get_theme_mod( 'custom_logo' );
		}
		if ( ! $id ) {
			$id = (int) get_option( 'site_icon' );
		}
		return $id;
	}

	public static function is_svg( $id ) {
		return $id && 'image/svg+xml' === get_post_mime_type( $id );
	}

	/** A PNG copy of an SVG logo made in the admin (email programs cannot show SVG). Empty if there is none yet. */
	public static function png_for( $id ) {
		$all = get_option( self::PNG_OPTION, array() );
		if ( is_array( $all ) && isset( $all[ $id ] ) && wp_get_attachment_url( $id ) === $all[ $id ]['src'] ) {
			return $all[ $id ]['url'];
		}
		return '';
	}

	/** Logo image URL for emails. Empty if none, or an SVG that has no PNG copy yet (the site name is shown instead). */
	public static function logo_url() {
		$id = self::logo_id();
		if ( ! $id ) {
			return '';
		}
		if ( self::is_svg( $id ) ) {
			return self::png_for( $id );
		}
		$url = wp_get_attachment_image_url( $id, 'medium' );
		return $url ? $url : '';
	}

	/** Turn plain text into safe paragraphs with clickable links. */
	private static function paragraphs( $text, $link_color ) {
		$out = '';
		foreach ( preg_split( '/\n\s*\n/', trim( (string) $text ) ) as $p ) {
			$p = trim( $p );
			if ( '' === $p ) {
				continue;
			}
			$p    = nl2br( esc_html( $p ), false );
			$p    = make_clickable( $p );
			$p    = str_replace( '<a href', '<a style="color:' . esc_attr( $link_color ) . ';text-decoration:underline" href', $p );
			$out .= '<p style="margin:0 0 16px;font-size:16px;line-height:1.65;color:#3c4257">' . $p . '</p>';
		}
		return $out;
	}

	/**
	 * @param array $o heading, intro, rows [ [label, value, href?] ], buttons [ [label, url, primary] ],
	 *                 note [ text, label, url ], footer, preheader.
	 * @return array{html:string,text:string}
	 */
	public static function render( $o ) {
		$accent  = DIPN_Settings::get( 'accent' );
		$on      = DIPN_Settings::get( 'accent_text' );
		$name    = get_bloginfo( 'name' );
		$logo    = self::logo_url();
		$h       = max( 20, min( 90, (int) DIPN_Settings::get( 'email_logo_height' ) ) );
		$font    = '-apple-system,BlinkMacSystemFont,\'Segoe UI\',Roboto,Helvetica,Arial,sans-serif';
		$heading = isset( $o['heading'] ) ? $o['heading'] : '';
		$rows    = isset( $o['rows'] ) ? $o['rows'] : array();
		$buttons = isset( $o['buttons'] ) ? $o['buttons'] : array();

		/* ---------- HTML ---------- */
		$mode = DIPN_Settings::get( 'email_header' );
		$text = trim( strtr( (string) DIPN_Settings::get( 'email_header_text' ), array( '{site_name}' => $name ) ) );
		if ( '' === $text ) {
			$text = $name;
		}
		$img = $logo
			? '<img src="' . esc_url( $logo ) . '" alt="' . esc_attr( $name ) . '" height="' . (int) $h . '" style="display:block;height:' . (int) $h . 'px;width:auto;max-width:240px;border:0;outline:none">'
			: '';
		$word = function ( $color ) use ( $text ) {
			return '<span style="font-size:20px;font-weight:700;color:' . esc_attr( $color ) . ';letter-spacing:-.01em;line-height:1.2">' . esc_html( $text ) . '</span>';
		};
		if ( 'both' === $mode && $img ) {
			$brand = '<table role="presentation" cellpadding="0" cellspacing="0" border="0"><tr><td style="vertical-align:middle;padding-right:12px">' . $img . '</td><td style="vertical-align:middle">' . $word( '#10132b' ) . '</td></tr></table>';
		} elseif ( 'text' !== $mode && $img ) {
			$brand = $img;
		} else {
			$brand = $word( $accent );
		}

		$card = '';
		if ( $rows ) {
			$card .= '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background:#f6f7fb;border-radius:14px;margin:6px 0 24px"><tr><td style="padding:8px 22px">';
			$last  = count( $rows ) - 1;
			foreach ( $rows as $i => $r ) {
				$val = esc_html( $r[1] );
				if ( true === ( isset( $r[2] ) ? $r[2] : null ) ) {
					// Free text such as meeting ID and dial-in numbers: keep line breaks, make links clickable.
					$val = str_replace( '<a href', '<a style="color:' . esc_attr( $accent ) . ';text-decoration:underline;word-break:break-all" href', make_clickable( nl2br( $val, false ) ) );
				} elseif ( ! empty( $r[2] ) ) {
					$val = '<a href="' . esc_url( $r[2] ) . '" style="color:' . esc_attr( $accent ) . ';text-decoration:underline;word-break:break-all">' . $val . '</a>';
				}
				$val   = ( true === ( isset( $r[2] ) ? $r[2] : null ) ) ? $val : nl2br( $val, false );
				$card .= '<div style="padding:13px 0;' . ( $i < $last ? 'border-bottom:1px solid #e6e8f0' : '' ) . '"><div style="font-size:11px;font-weight:600;letter-spacing:.08em;text-transform:uppercase;color:#8a8fa8;margin:0 0 3px">' . esc_html( $r[0] ) . '</div><div style="font-size:16px;line-height:1.5;color:#10132b">' . $val . '</div></div>';
			}
			$card .= '</td></tr></table>';
		}

		$btns = '';
		foreach ( $buttons as $b ) {
			if ( empty( $b[1] ) ) {
				continue;
			}
			$style = ! empty( $b[2] )
				? 'background:' . esc_attr( $accent ) . ';color:' . esc_attr( $on ) . ';border:2px solid ' . esc_attr( $accent )
				: 'background:#ffffff;color:' . esc_attr( $accent ) . ';border:2px solid ' . esc_attr( $accent );
			$btns .= '<a href="' . esc_url( $b[1] ) . '" style="display:inline-block;margin:0 10px 10px 0;padding:13px 24px;border-radius:999px;font-size:15px;font-weight:600;text-decoration:none;font-family:' . $font . ';' . $style . '">' . esc_html( $b[0] ) . '</a>';
		}

		$note = '';
		if ( ! empty( $o['note'] ) ) {
			$n    = $o['note'];
			$note = '<p style="margin:18px 0 0;font-size:14px;line-height:1.6;color:#6b7089">' . esc_html( $n['text'] ) . ' <a href="' . esc_url( $n['url'] ) . '" style="color:#6b7089;text-decoration:underline">' . esc_html( $n['label'] ) . '</a></p>';
		}

		$footer = '';
		if ( ! empty( $o['footer'] ) ) {
			$footer = '<tr><td style="padding:22px 12px 0;text-align:center;font-size:12px;line-height:1.7;color:#8a8fa8">' . str_replace( '<a href', '<a style="color:#8a8fa8;text-decoration:underline" href', make_clickable( nl2br( esc_html( $o['footer'] ), false ) ) ) . '</td></tr>';
		}

		$html  = '<!doctype html><html lang="' . esc_attr( get_bloginfo( 'language' ) ) . '"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="color-scheme" content="light"><meta name="supported-color-schemes" content="light"><title>' . esc_html( isset( $o['subject'] ) ? $o['subject'] : $heading ) . '</title></head>';
		$html .= '<body style="margin:0;padding:0;background:#eef0f6;font-family:' . $font . ';-webkit-text-size-adjust:100%">';
		$html .= '<div style="display:none;max-height:0;overflow:hidden;opacity:0;color:transparent">' . esc_html( isset( $o['preheader'] ) ? $o['preheader'] : $heading ) . '&nbsp;&zwnj;&nbsp;&zwnj;&nbsp;&zwnj;</div>';
		$html .= '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background:#eef0f6"><tr><td align="center" style="padding:32px 14px">';
		$html .= '<table role="presentation" width="600" cellpadding="0" cellspacing="0" border="0" style="width:100%;max-width:600px">';
		$html .= '<tr><td style="background:#ffffff;border-radius:18px;overflow:hidden;box-shadow:0 1px 3px rgba(16,19,43,.06)">';
		$html .= '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">';
		$html .= '<tr><td style="padding:34px 36px 0">' . $brand . '</td></tr>';
		$html .= '<tr><td style="padding:24px 36px 36px">';
		$html .= '<h1 style="margin:0 0 16px;font-size:26px;line-height:1.25;font-weight:700;letter-spacing:-.015em;color:#10132b">' . esc_html( $heading ) . '</h1>';
		$html .= self::paragraphs( isset( $o['intro'] ) ? $o['intro'] : '', $accent );
		$html .= $card;
		$html .= $btns ? '<div style="margin:4px 0 0">' . $btns . '</div>' : '';
		$html .= $note;
		$html .= '</td></tr></table></td></tr>' . $footer . '</table></td></tr></table></body></html>';

		/* ---------- Plain text ---------- */
		$t = $heading . "\n" . str_repeat( '=', min( 60, max( 8, strlen( $heading ) ) ) ) . "\n\n";
		if ( ! empty( $o['intro'] ) ) {
			$t .= trim( $o['intro'] ) . "\n\n";
		}
		foreach ( $rows as $r ) {
			$t .= $r[0] . ': ' . ( ( isset( $r[2] ) && true === $r[2] && false !== strpos( $r[1], "\n" ) ) ? "\n" : '' ) . $r[1] . ( ! empty( $r[2] ) && is_string( $r[2] ) && 0 === strpos( $r[2], 'http' ) && $r[2] !== $r[1] ? ' (' . $r[2] . ')' : '' ) . "\n";
		}
		if ( $rows ) {
			$t .= "\n";
		}
		foreach ( $buttons as $b ) {
			if ( ! empty( $b[1] ) ) {
				$t .= $b[0] . ': ' . $b[1] . "\n";
			}
		}
		if ( ! empty( $o['note'] ) ) {
			$t .= "\n" . $o['note']['text'] . ' ' . $o['note']['url'] . "\n";
		}
		if ( ! empty( $o['footer'] ) ) {
			$t .= "\n--\n" . $o['footer'] . "\n";
		}

		return array( 'html' => $html, 'text' => $t );
	}
}
