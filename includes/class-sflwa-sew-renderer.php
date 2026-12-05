<?php
/**
 * HTML email frame renderer and dynamic site token resolver.
 *
 * @package SFLWA_System_Email_Wrapper
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class SFLWA_SEW_Renderer
 */
class SFLWA_SEW_Renderer {

	/**
	 * Returns default options for the wrapper.
	 *
	 * @return array<string, mixed>
	 */
	public static function get_defaults(): array {
		return array(
			'header_mode'       => 'both', // 'both', 'logo', 'text'.
			'logo_url'          => '',
			'logo_width'        => 140,
			'header_title'      => '', // Empty means dynamically use current site title.
			'header_bg'         => '#111827',
			'header_text_color' => '#ffffff',
			'outer_bg'          => '#f3f4f6',
			'card_bg'           => '#ffffff',
			'body_text_color'   => '#000000',
			'container_width'   => 600,
			'footer_text'       => '&copy; {year} {site_name} &mdash; {site_url}',
			'opted_out_plugins' => array(),
		);
	}

	/**
	 * Wraps an email body in the HTML frame and ensures HTML content type.
	 *
	 * @param array<string, mixed> $args Mail arguments passed to wp_mail.
	 * @param array<string, mixed> $opts Saved plugin options.
	 * @return array<string, mixed>
	 */
	public function wrap_mail_args( array $args, array $opts ): array {
		$raw_message = isset( $args['message'] ) ? (string) $args['message'] : '';
		$formatted   = $this->prepare_body_html( $raw_message );
		$html_email  = $this->render_frame( $formatted, $opts );

		/**
		 * Filters the final wrapped HTML email body.
		 *
		 * @param string               $html_email Wrapped HTML email.
		 * @param string               $formatted  Prepared inner email body HTML.
		 * @param array<string, mixed> $args       Original wp_mail arguments.
		 * @param array<string, mixed> $opts       Plugin options.
		 */
		$args['message'] = (string) apply_filters( 'sflwa_sew_wrapped_message', $html_email, $formatted, $args, $opts );
		$args['headers'] = $this->ensure_html_content_type( $args['headers'] ?? array() );

		return $args;
	}

	/**
	 * Prepares incoming message content for placement inside the frame body.
	 *
	 * @param string $message Raw email message.
	 * @return string
	 */
	private function prepare_body_html( string $message ): string {
		// Plain text (no HTML tags): convert to paragraphs.
		if ( wp_strip_all_tags( $message ) === $message ) {
			return wpautop( wptexturize( $message ) );
		}

		// If a full HTML document was supplied (e.g., Gravity Forms), extract inner <body> content.
		if ( false !== stripos( $message, '<body' ) ) {
			$extracted = $this->extract_body_inner_html( $message );
			if ( '' !== trim( $extracted ) ) {
				return $extracted;
			}
		}

		return $message;
	}

	/**
	 * Extracts the inner HTML inside <body>...</body> when a full HTML document is passed.
	 *
	 * @param string $html Full HTML document string.
	 * @return string
	 */
	private function extract_body_inner_html( string $html ): string {
		if ( ! class_exists( 'DOMDocument' ) ) {
			if ( preg_match( '/<body\b[^>]*>(.*)<\/body>/is', $html, $matches ) ) {
				return (string) $matches[1];
			}
			return $html;
		}

		$previous_use_errors = libxml_use_internal_errors( true );
		$dom                 = new DOMDocument();
		$loaded              = $dom->loadHTML(
			'<?xml encoding="utf-8" ?>' . $html,
			LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD
		);
		libxml_clear_errors();
		libxml_use_internal_errors( $previous_use_errors );

		if ( ! $loaded ) {
			return $html;
		}

		$bodies = $dom->getElementsByTagName( 'body' );
		if ( 0 === $bodies->length ) {
			return $html;
		}

		$body  = $bodies->item( 0 );
		$inner = '';

		if ( $body instanceof DOMNode ) {
			foreach ( $body->childNodes as $child ) {
				$inner .= $dom->saveHTML( $child );
			}
		}

		return '' !== $inner ? $inner : $html;
	}

	/**
	 * Renders the outer email frame with dynamic site values resolved at send time.
	 *
	 * @param string               $body_html Prepared inner message HTML.
	 * @param array<string, mixed> $opts      Plugin options.
	 * @return string
	 */
	public function render_frame( string $body_html, array $opts ): string {
		$defaults = self::get_defaults();
		$settings = wp_parse_args( $opts, $defaults );

		$site_name = (string) get_bloginfo( 'name' );
		$site_url  = (string) home_url( '/' );
		$year      = (string) wp_date( 'Y' );

		$header_mode = in_array( $settings['header_mode'], array( 'both', 'logo', 'text' ), true )
			? (string) $settings['header_mode']
			: 'both';

		$logo_url          = esc_url_raw( (string) $settings['logo_url'] );
		$logo_width        = max( 32, min( 400, (int) $settings['logo_width'] ) );
		$custom_title      = trim( (string) $settings['header_title'] );
		$header_title_text = '' !== $custom_title ? $this->replace_dynamic_tokens( $custom_title, $site_name, $site_url, $year ) : $site_name;

		$header_bg       = sanitize_hex_color( (string) $settings['header_bg'] ) ?: '#111827';
		$header_color    = sanitize_hex_color( (string) $settings['header_text_color'] ) ?: '#ffffff';
		$outer_bg        = sanitize_hex_color( (string) $settings['outer_bg'] ) ?: '#f3f4f6';
		$card_bg         = sanitize_hex_color( (string) $settings['card_bg'] ) ?: '#ffffff';
		$body_text_color = sanitize_hex_color( (string) $settings['body_text_color'] ) ?: '#000000';
		$container_width = max( 480, min( 900, (int) $settings['container_width'] ) );

		$show_logo = ( 'both' === $header_mode || 'logo' === $header_mode ) && '' !== $logo_url;
		$show_text = ( 'both' === $header_mode || 'text' === $header_mode ) && '' !== $header_title_text;

		$header_parts = array();

		if ( $show_logo ) {
			$logo_margin_bottom = $show_text ? '10px' : '0';
			$header_parts[]     = sprintf(
				'<div style="margin:0 0 %s 0;"><a href="%s" style="text-decoration:none;border:0;"><img src="%s" alt="%s" width="%d" style="display:inline-block;width:%dpx;max-width:100%%;height:auto;border:0;outline:none;text-decoration:none;"></a></div>',
				esc_attr( $logo_margin_bottom ),
				esc_url( $site_url ),
				esc_url( $logo_url ),
				esc_attr( $site_name ),
				$logo_width,
				$logo_width
			);
		}

		if ( $show_text ) {
			$header_parts[] = sprintf(
				'<div style="margin:0;font-size:20px;font-weight:700;line-height:1.3;color:%s;"><a href="%s" style="color:%s;text-decoration:none;">%s</a></div>',
				esc_attr( $header_color ),
				esc_url( $site_url ),
				esc_attr( $header_color ),
				esc_html( $header_title_text )
			);
		}

		$header_html = '';
		if ( ! empty( $header_parts ) ) {
			$header_html = sprintf(
				'<tr><td style="padding:20px 24px;background-color:%s;color:%s;text-align:center;">%s</td></tr>',
				esc_attr( $header_bg ),
				esc_attr( $header_color ),
				implode( '', $header_parts )
			);
		}

		$raw_footer    = (string) $settings['footer_text'];
		$footer_parsed = $this->replace_dynamic_tokens( $raw_footer, $site_name, $site_url, $year );
		$footer_html   = wp_kses_post( $footer_parsed );
		$marker        = SFLWA_SEW_Exclusions::WRAPPED_MARKER;

		$html = '<!DOCTYPE html><html lang="' . esc_attr( get_locale() ) . '"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1.0"></head>'
			. '<body style="margin:0;padding:24px 12px;background-color:' . esc_attr( $outer_bg ) . ';font-family:Arial,Helvetica,sans-serif;color:' . esc_attr( $body_text_color ) . ';">'
			. $marker
			. '<table role="presentation" cellpadding="0" cellspacing="0" border="0" width="100%" style="border-collapse:collapse;"><tr><td align="center">'
			. '<!--[if mso]><table role="presentation" cellpadding="0" cellspacing="0" border="0" width="' . $container_width . '" align="center"><tr><td><![endif]-->'
			. '<table role="presentation" cellpadding="0" cellspacing="0" border="0" width="100%" style="max-width:' . $container_width . 'px;background-color:' . esc_attr( $card_bg ) . ';border-radius:6px;overflow:hidden;border-collapse:collapse;">'
			. $header_html
			. '<tr><td style="padding:24px;font-size:15px;line-height:1.6;color:' . esc_attr( $body_text_color ) . ';">'
			. $body_html
			. '</td></tr>'
			. '<tr><td style="padding:16px 24px;background-color:#f9fafb;border-top:1px solid #e5e7eb;font-size:12px;line-height:1.5;color:#374151;text-align:center;">'
			. $footer_html
			. '</td></tr>'
			. '</table>'
			. '<!--[if mso]></td></tr></table><![endif]-->'
			. '</td></tr></table></body></html>';

		return $html;
	}

	/**
	 * Replaces dynamic tokens with live site values at render time.
	 *
	 * @param string $text      Input string containing tokens.
	 * @param string $site_name Current site name.
	 * @param string $site_url  Current site URL.
	 * @param string $year      Current 4-digit year.
	 * @return string
	 */
	private function replace_dynamic_tokens( string $text, string $site_name, string $site_url, string $year ): string {
		$replacements = array(
			'{year}'      => $year,
			'{site_name}' => $site_name,
			'{site_url}'  => $site_url,
		);

		/**
		 * Filters the dynamic token replacement map used when rendering email frames.
		 *
		 * @param array<string, string> $replacements Token => value pairs.
		 * @param string                $site_name    Current site name.
		 * @param string                $site_url     Current site URL.
		 * @param string                $year         Current year.
		 */
		$replacements = (array) apply_filters( 'sflwa_sew_dynamic_tokens', $replacements, $site_name, $site_url, $year );

		return strtr( $text, $replacements );
	}

	/**
	 * Ensures Content-Type is set to text/html; charset=UTF-8 without altering From or other headers.
	 *
	 * @param string|string[] $headers Existing mail headers.
	 * @return string[]
	 */
	private function ensure_html_content_type( $headers ): array {
		if ( is_array( $headers ) ) {
			$list = $headers;
		} elseif ( '' !== trim( (string) $headers ) ) {
			$list = preg_split( '/\r\n|\r|\n/', (string) $headers ) ?: array();
		} else {
			$list = array();
		}

		$list     = array_values( array_filter( array_map( 'strval', $list ) ) );
		$has_type = false;

		foreach ( $list as $index => $header ) {
			if ( 0 === stripos( trim( $header ), 'content-type:' ) ) {
				$list[ $index ] = 'Content-Type: text/html; charset=UTF-8';
				$has_type       = true;
			}
		}

		if ( ! $has_type ) {
			$list[] = 'Content-Type: text/html; charset=UTF-8';
		}

		return $list;
	}
}
