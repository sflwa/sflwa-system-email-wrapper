<?php
/**
 * Admin settings screen and sanitization for SFLWA System Email Wrapper.
 *
 * @package SFLWA_System_Email_Wrapper
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class SFLWA_SEW_Admin
 */
class SFLWA_SEW_Admin {

	/**
	 * Settings menu slug.
	 *
	 * @var string
	 */
	private const MENU_SLUG = 'sflwa-system-email-wrapper';

	/**
	 * Settings group name.
	 *
	 * @var string
	 */
	private const OPTION_GROUP = 'sflwa_sew_options_group';

	/**
	 * Known SMTP plugin files used solely for an informational admin note.
	 *
	 * @var array<string, string>
	 */
	private const KNOWN_SMTP_PLUGINS = array(
		'fluent-smtp/fluent-smtp.php'       => 'FluentSMTP',
		'wp-mail-smtp/wp_mail_smtp.php'     => 'WP Mail SMTP',
		'wp-mail-smtp-pro/wp_mail_smtp.php' => 'WP Mail SMTP Pro',
		'post-smtp/postman-smtp.php'        => 'Post SMTP',
		'easy-wp-smtp/easy-wp-smtp.php'     => 'Easy WP SMTP',
	);

	/**
	 * Exclusion detector instance.
	 *
	 * @var SFLWA_SEW_Exclusions
	 */
	private SFLWA_SEW_Exclusions $exclusions;

	/**
	 * Constructor.
	 *
	 * @param SFLWA_SEW_Exclusions $exclusions Exclusion detector instance.
	 */
	public function __construct( SFLWA_SEW_Exclusions $exclusions ) {
		$this->exclusions =$exclusions;
	}

	/**
	 * Registers admin hooks.
	 *
	 * @return void
	 */
	public function init(): void {
		add_action( 'admin_menu', array( $this, 'register_menu_page' ) );
		add_action( 'admin_init', array( $this, 'register_settings' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_media_assets' ) );
	}

	/**
	 * Adds the settings page under Settings.
	 *
	 * @return void
	 */
	public function register_menu_page(): void {
		add_options_page(
			__( 'Email Wrapper', 'sflwa-system-email-wrapper' ),
			__( 'Email Wrapper', 'sflwa-system-email-wrapper' ),
			'manage_options',
			self::MENU_SLUG,
			array( $this, 'render_settings_page' )
		);
	}

	/**
	 * Enqueues the WordPress media uploader on the plugin settings page.
	 *
	 * @param string $hook_suffix Current admin screen hook suffix.
	 * @return void
	 */
	public function enqueue_media_assets( string $hook_suffix ): void {
		if ( 'settings_page_' . self::MENU_SLUG !== $hook_suffix ) {
			return;
		}

		wp_enqueue_media();
	}

	/**
	 * Registers the option and settings sections/fields.
	 *
	 * @return void
	 */
	public function register_settings(): void {
		register_setting(
			self::OPTION_GROUP,
			SFLWA_SEW_OPTION_KEY,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( $this, 'sanitize_options' ),
				'default'           => SFLWA_SEW_Renderer::get_defaults(),
			)
		);

		add_settings_section(
			'sflwa_sew_header_section',
			__( 'Header (Logo & Title)', 'sflwa-system-email-wrapper' ),
			array( $this, 'render_header_section_desc' ),
			self::MENU_SLUG
		);

		add_settings_field(
			'header_mode',
			__( 'Header Display', 'sflwa-system-email-wrapper' ),
			array( $this, 'render_header_mode_field' ),
			self::MENU_SLUG,
			'sflwa_sew_header_section'
		);

		add_settings_field(
			'logo_url',
			__( 'Logo Image URL', 'sflwa-system-email-wrapper' ),
			array( $this, 'render_logo_url_field' ),
			self::MENU_SLUG,
			'sflwa_sew_header_section'
		);

		add_settings_field(
			'logo_width',
			__( 'Logo Width (px)', 'sflwa-system-email-wrapper' ),
			array( $this, 'render_logo_width_field' ),
			self::MENU_SLUG,
			'sflwa_sew_header_section'
		);

		add_settings_field(
			'header_title',
			__( 'Header Title', 'sflwa-system-email-wrapper' ),
			array( $this, 'render_header_title_field' ),
			self::MENU_SLUG,
			'sflwa_sew_header_section'
		);

		add_settings_field(
			'header_colors',
			__( 'Header Colors', 'sflwa-system-email-wrapper' ),
			array( $this, 'render_header_colors_field' ),
			self::MENU_SLUG,
			'sflwa_sew_header_section'
		);

		add_settings_section(
			'sflwa_sew_frame_section',
			__( 'Frame & Body Styling', 'sflwa-system-email-wrapper' ),
			null,
			self::MENU_SLUG
		);

		add_settings_field(
			'frame_colors',
			__( 'Frame & Text Colors', 'sflwa-system-email-wrapper' ),
			array( $this, 'render_frame_colors_field' ),
			self::MENU_SLUG,
			'sflwa_sew_frame_section'
		);

		add_settings_field(
			'container_width',
			__( 'Container Width (px)', 'sflwa-system-email-wrapper' ),
			array( $this, 'render_container_width_field' ),
			self::MENU_SLUG,
			'sflwa_sew_frame_section'
		);

		add_settings_section(
			'sflwa_sew_footer_section',
			__( 'Footer (Dynamic)', 'sflwa-system-email-wrapper' ),
			array( $this, 'render_footer_section_desc' ),
			self::MENU_SLUG
		);

		add_settings_field(
			'footer_text',
			__( 'Footer Content', 'sflwa-system-email-wrapper' ),
			array( $this, 'render_footer_text_field' ),
			self::MENU_SLUG,
			'sflwa_sew_footer_section'
		);

		add_settings_section(
			'sflwa_sew_exclusions_section',
			__( 'Plugin Opt-Outs', 'sflwa-system-email-wrapper' ),
			array( $this, 'render_exclusions_section_desc' ),
			self::MENU_SLUG
		);

		add_settings_field(
			'opted_out_plugins',
			__( 'Opt Out Installed Plugins', 'sflwa-system-email-wrapper' ),
			array( $this, 'render_opted_out_plugins_field' ),
			self::MENU_SLUG,
			'sflwa_sew_exclusions_section'
		);
	}

	/**
	 * Sanitizes all settings before saving to the database.
	 *
	 * @param mixed $input Raw submitted option values.
	 * @return array<string, mixed>
	 */
	public function sanitize_options( $input ): array {
		$defaults = SFLWA_SEW_Renderer::get_defaults();$raw      = is_array( $input ) ?$input : array();

		$header_mode = isset($raw['header_mode'] ) ? sanitize_key( (string) $raw['header_mode'] ) :$defaults['header_mode'];
		if ( ! in_array( $header_mode, array( 'both', 'logo', 'text' ), true ) ) {
			$header_mode =$defaults['header_mode'];
		}

		$logo_url = isset( $raw['logo_url'] ) ? esc_url_raw( trim( (string) $raw['logo_url'] ) ) : '';

		$logo_width = isset($raw['logo_width'] ) ? absint( $raw['logo_width'] ) : (int)$defaults['logo_width'];
		$logo_width = max( 32, min( 400,$logo_width ) );

		$header_title = isset( $raw['header_title'] ) ? sanitize_text_field( (string) $raw['header_title'] ) : '';

		$header_bg         = sanitize_hex_color( (string) ( $raw['header_bg'] ?? '' ) ) ?: (string)$defaults['header_bg'];
		$header_text_color = sanitize_hex_color( (string) ($raw['header_text_color'] ?? '' ) ) ?: (string) $defaults['header_text_color'];$outer_bg          = sanitize_hex_color( (string) ( $raw['outer_bg'] ?? '' ) ) ?: (string)$defaults['outer_bg'];
		$card_bg           = sanitize_hex_color( (string) ($raw['card_bg'] ?? '' ) ) ?: (string) $defaults['card_bg'];$body_text_color   = sanitize_hex_color( (string) ( $raw['body_text_color'] ?? '' ) ) ?: (string)$defaults['body_text_color'];

		$container_width = isset( $raw['container_width'] ) ? absint( $raw['container_width'] ) : (int) $defaults['container_width'];$container_width = max( 480, min( 90