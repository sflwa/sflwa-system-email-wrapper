<?php
/**
 * Plugin exclusion and mail-capable plugin detection.
 *
 * @package SFLWA_System_Email_Wrapper
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class SFLWA_SEW_Exclusions
 */
class SFLWA_SEW_Exclusions {

	/**
	 * Marker added to emails already wrapped by this plugin.
	 *
	 * @var string
	 */
	public const WRAPPED_MARKER = '<!-- sflwa-sew-wrapped -->';

	/**
	 * Known SMTP / mail-router plugin slugs that should never appear as opt-outs.
	 *
	 * @var string[]
	 */
	private const SMTP_SLUGS = array(
		'fluent-smtp',
		'wp-mail-smtp',
		'wp-mail-smtp-pro',
		'post-smtp',
		'easy-wp-smtp',
		'smtp-mailer',
		'wp-smtp',
	);

	/**
	 * Known slugs for plugins that send emails/notifications/alerts.
	 *
	 * @var string[]
	 */
	private const KNOWN_MAIL_SLUGS = array(
		'fluent-crm',
		'fluentcrm',
		'wordfence',
		'woocommerce',
		'gravityforms',
		'contact-form-7',
		'wpforms-lite',
		'wpforms',
		'ninja-forms',
		'formidable',
		'fluent-support',
		'mailpoet',
		'newsletter',
		'ithemes-security-pro',
		'better-wp-security',
		'jetpack',
	);

	/**
	 * Code/hook patterns that indicate a plugin sends or filters emails.
	 *
	 * @var string[]
	 */
	private const MAIL_CODE_PATTERNS = array(
		'wp_mail(',
		'wp_mail_from',
		'wp_mail_from_name',
		'phpmailer_init',
		'PHPMailer',
		'wp_new_user_notification',
		'wp_password_change_notification',
		'wp_notify_postauthor',
		'wp_notify_moderator',
	);

	/**
	 * Returns installed plugins that appear to send or filter email (excluding mailers and self).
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
			if ( $this->is_self_plugin( $plugin_file ) ) {
				continue;
			}

			$slug = $this->get_plugin_slug( $plugin_file );

			if ( '' === $slug || in_array( $slug, self::SMTP_SLUGS, true ) ) {
				continue;
			}

			if ( ! $this->plugin_likely_sends_mail( $plugin_file, $plugin_data, $slug ) ) {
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
		 * Filters the list of mail-capable installed plugins shown on the opt-out settings screen.
		 *
		 * @param array<string, array{name: string, slug: string, active: bool}> $selectable Selectable plugins.
		 */
		return (array) apply_filters( 'sflwa_sew_selectable_plugins', $selectable );
	}

	/**
	 * Checks whether a plugin file belongs to this plugin regardless of directory name.
	 *
	 * @param string $plugin_file Plugin basename path.
	 * @return bool
	 */
	private function is_self_plugin( string $plugin_file ): bool {
		$self_basename = defined( 'SFLWA_SEW_PLUGIN_FILE' )
			? wp_normalize_path( plugin_basename( SFLWA_SEW_PLUGIN_FILE ) )
			: 'sflwa-system-email-wrapper/sflwa-system-email-wrapper.php';

		$normalized_file = wp_normalize_path( $plugin_file );

		if ( $normalized_file === $self_basename ) {
			return true;
		}

		$self_slug = $this->get_plugin_slug( $self_basename );
		$file_slug = $this->get_plugin_slug( $normalized_file );

		return '' !== $self_slug && $self_slug === $file_slug;
	}

	/**
	 * Checks whether an installed plugin likely sends or filters emails.
	 *
	 * @param string               $plugin_file Plugin basename path.
	 * @param array<string, mixed> $plugin_data Plugin header array from get_plugins().
	 * @param string               $slug        Normalized plugin slug.
	 * @return bool
	 */
	private function plugin_likely_sends_mail( string $plugin_file, array $plugin_data, string $slug ): bool {
		if ( in_array( $slug, self::KNOWN_MAIL_SLUGS, true ) ) {
			return true;
		}

		$version   = isset( $plugin_data['Version'] ) ? (string) $plugin_data['Version'] : '0';
		$cache_key = 'sflwa_sew_mail_' . md5( $plugin_file . '|' . $version );
		$cached    = get_transient( $cache_key );

		if ( 'yes' === $cached ) {
			return true;
		}

		if ( 'no' === $cached ) {
			return false;
		}

		$detected = $this->scan_plugin_files_for_mail( $plugin_file );
		set_transient( $cache_key, $detected ? 'yes' : 'no', DAY_IN_SECONDS );

		return $detected;
	}

	/**
	 * Scans PHP files inside a plugin directory (or single plugin file) for mail usage.
	 *
	 * @param string $plugin_file Plugin basename path.
	 * @return bool
	 */
	private function scan_plugin_files_for_mail( string $plugin_file ): bool {
		$plugins_root = wp_normalize_path( WP_PLUGIN_DIR );
		$target_path  = wp_normalize_path( WP_PLUGIN_DIR . '/' . ltrim( $plugin_file, '/' ) );
		$slug         = $this->get_plugin_slug( $plugin_file );
		$has_subdir   = ( '' !== $slug && dirname( wp_normalize_path( $plugin_file ) ) !== '.' );

		$scan_root = $has_subdir ? wp_normalize_path( $plugins_root . '/' . $slug ) : $target_path;

		if ( ! file_exists( $scan_root ) ) {
			return false;
		}

		if ( is_file( $scan_root ) ) {
			return $this->file_contains_mail_pattern( $scan_root );
		}

		$scanned_count = 0;
		$max_files     = 120;

		try {
			$iterator = new RecursiveIteratorIterator(
				new RecursiveDirectoryIterator( $scan_root, RecursiveDirectoryIterator::SKIP_DOTS )
			);

			foreach ( $iterator as $file_info ) {
				if ( ! $file_info instanceof SplFileInfo || ! $file_info->isFile() ) {
					continue;
				}

				if ( 'php' !== strtolower( $file_info->getExtension() ) ) {
					continue;
				}

				$file_path  = wp_normalize_path( $file_info->getPathname() );
				$lower_path = strtolower( $file_path );

				if (
					false !== strpos( $lower_path, '/vendor/' ) ||
					false !== strpos( $lower_path, '/node_modules/' ) ||
					false !== strpos( $lower_path, '/tests/' )
				) {
					continue;
				}

				++$scanned_count;
				if ( $scanned_count > $max_files ) {
					break;
				}

				if ( $this->file_contains_mail_pattern( $file_path ) ) {
					return true;
				}
			}
		} catch ( Throwable $e ) {
			return false;
		}

		return false;
	}

	/**
	 * Reads a single PHP file and checks for known email/mailer calls or hooks.
	 *
	 * @param string $file_path Full file path.
	 * @return bool
	 */
	private function file_contains_mail_pattern( string $file_path ): bool {
		if ( ! is_readable( $file_path ) ) {
			return false;
		}

		$size = filesize( $file_path );
		if ( false === $size || $size <= 0 || $size > 1048576 ) {
			return false;
		}

		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
		$contents = file_get_contents( $file_path );
		if ( ! is_string( $contents ) || '' === $contents ) {
			return false;
		}

		foreach ( self::MAIL_CODE_PATTERNS as $pattern ) {
			if ( false !== strpos( $contents, $pattern ) ) {
				return true;
			}
		}

		return false;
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

		if ( false !== strpos( $message, self::WRAPPED_MARKER ) ) {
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
