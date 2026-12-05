<?php
/**
 * Plugin exclusion and opt-out detection.
 *
 * @package SFLWA_System_Email_Wrapper
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class SFLWA_SEW_Exclusions
 */
class SFLWA_SEW_Exclusions {

	/**
	 * Known SMTP / mail-router plugin slugs that should not be listed as opt-outs.
	 *
	 * @var string[]
	 */
	private const SMTP_SLUGS = array(
		'fluent-smtp',
		'wp-mail-smtp',
		'post-smtp',
		'easy-wp-smtp',
		'smtp-mailer',
		'wp-smtp',
	);

	/**
	 * Returns installed plugins eligible for opt-out selection.
	 *
	 * @return array<string, array{name: string, slug: string, active: bool}>
	 */
	public function get_selectable_plugins(): array {
		if ( ! function_exists( 'get_plugins' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}

		$all_plugins = get_plugins();
		$selectable  = array();

		foreach ( $all_plugins as $plugin_file => $plugin_data ) {
			$slug = $this->get_plugin_slug( $plugin_file );

			if ( '' === $slug || 'sflwa-system-email-wrapper' === $slug || in_array( $slug, self::SMTP_SLUGS, true ) ) {
				continue;
			}

			$selectable[ $plugin_file ] = array(
				'name'   => isset( $plugin_data['Name'] ) ? wp_strip_all_tags( (string) $plugin_data['Name'] ) : $slug,
				'slug'   => $slug,
				'active' => $this->is_plugin_active_file( $plugin_file ),
			);
		}

		uasort(
			$selectable,
			static function ( array $a, array $b ): int {
				return strnatcasecmp( $a['name'], $b['name'] );
			}
		);

		/**
		 * Filters the list of installed plugins shown on the opt-out settings screen.
		 *
		 * @param array<string, array{name: string, slug: string, active: bool}> $selectable Selectable plugins.
		 */
		return apply_filters( 'sflwa_sew_selectable_plugins', $selectable );
	}

	/**
	 * Determines whether a given wp_mail payload should skip wrapping.
	 *
	 * @param array<string, mixed> $args Mail arguments passed to wp_mail.
	 * @param array<string, mixed> $opts Saved plugin options.
	 * @return bool
	 */
	public function should_skip( array $args, array $opts ): bool {
		$message = isset( $args['message'] ) ? (string) $args['message'] : '';

		if ( '' === trim( $message ) ) {
			return true;
		}

		// Never double-wrap emails that already include a complete HTML document.
		if ( false !== stripos( $message, '<!doctype html' ) || false !== stripos( $message, '<html' ) ) {
			return true;
		}

		$opted_out_files = isset( $opts['opted_out_plugins'] ) && is_array( $opts['opted_out_plugins'] )
			? array_values( array_filter( array_map( 'sanitize_text_field', $opts['opted_out_plugins'] ) ) )
			: array();

		if ( ! empty( $opted_out_files ) && $this->is_from_opted_out_plugin( $opted_out_files, $message ) ) {
			return true;
		}

		/**
		 * Filters whether wrapping should be skipped for the current email.
		 *
		 * @param bool                 $skip Whether to skip wrapping.
		 * @param array<string, mixed> $args Mail arguments.
		 * @param array<string, mixed> $opts Plugin options.
		 */
		return (bool) apply_filters( 'sflwa_sew_should_skip_email', false, $args, $opts );
	}

	/**
	 * Checks whether the current call stack or known plugin markers match an opted-out plugin.
	 *
	 * @param string[] $opted_out_files Plugin main file paths (e.g., 'fluent-crm/fluent-crm.php').
	 * @param string   $message         Email message body.
	 * @return bool
	 */
	private function is_from_opted_out_plugin( array $opted_out_files, string $message ): bool {
		$target_slugs = array();

		foreach ( $opted_out_files as $plugin_file ) {
			$slug = $this->get_plugin_slug( $plugin_file );
			if ( '' !== $slug ) {
				$target_slugs[ $slug ] = true;
			}
		}

		if ( empty( $target_slugs ) ) {
			return false;
		}

		// Check backtrace for files inside opted-out plugin directories.
		// phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_debug_backtrace
		$backtrace = debug_backtrace( DEBUG_BACKTRACE_IGNORE_ARGS, 35 );
		foreach ( $backtrace as $frame ) {
			if ( empty( $frame['file'] ) ) {
				continue;
			}

			$normalized = wp_normalize_path( strtolower( (string) $frame['file'] ) );
			foreach ( array_keys( $target_slugs ) as $slug ) {
				if ( false !== strpos( $normalized, '/plugins/' . strtolower( $slug ) . '/' ) ) {
					return true;
				}
			}
		}

		// Secondary marker check for FluentCRM if opted out.
		if ( isset( $target_slugs['fluent-crm'] ) && false !== stripos( $message, 'fluentcrm' ) ) {
			return true;
		}

		return false;
	}

	/**
	 * Extracts the directory slug from a plugin file path.
	 *
	 * @param string $plugin_file Plugin basename path.
	 * @return string
	 */
	private function get_plugin_slug( string $plugin_file ): string {
		$normalized = wp_normalize_path( $plugin_file );
		$dir        = dirname( $normalized );

		if ( '.' === $dir || '/' === $dir || '' === $dir ) {
			return sanitize_title( pathinfo( $normalized, PATHINFO_FILENAME ) );
		}

		$parts = explode( '/', trim( $dir, '/' ) );
		$first = (string) reset( $parts );

		return sanitize_title( $first );
	}

	/**
	 * Checks if a plugin file is active on the current site or network.
	 *
	 * @param string $plugin_file Plugin basename path.
	 * @return bool
	 */
	private function is_plugin_active_file( string $plugin_file ): bool {
		if ( ! function_exists( 'is_plugin_active' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}

		return is_plugin_active( $plugin_file );
	}
}