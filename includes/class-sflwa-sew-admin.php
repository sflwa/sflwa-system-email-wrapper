<?php
/**
 * Admin settings screen, tabbed layout, color pickers, and sanitization for SFLWA System Email Wrapper.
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
		$this->exclusions = $exclusions;
	}

	/**
	 * Registers admin hooks.
	 *
	 * @return void
	 */
	public function init(): void {
		add_action( 'admin_menu', array( $this, 'register_menu_page' ) );
		add_action( 'admin_init', array( $this, 'register_settings' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_assets' ) );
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
	 * Checks whether the current admin request is for this plugin's settings page.
	 *
	 * @param string $hook_suffix Current admin screen hook suffix.
	 * @return bool
	 */
	private function is_plugin_settings_page( string $hook_suffix = '' ): bool {
		if ( '' !== $hook_suffix && 'settings_page_' . self::MENU_SLUG === $hook_suffix ) {
			return true;
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( (string) $_GET['page'] ) ) : '';

		return self::MENU_SLUG === $page;
	}

	/**
	 * Enqueues media uploader and WordPress color picker on the plugin settings page.
	 *
	 * @param string $hook_suffix Current admin screen hook suffix.
	 * @return void
	 */
	public function enqueue_admin_assets( string $hook_suffix ): void {
		if ( ! $this->is_plugin_settings_page( $hook_suffix ) ) {
			return;
		}

		wp_enqueue_media();
		wp_enqueue_style( 'wp-color-picker' );
		wp_enqueue_script( 'wp-color-picker' );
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
			__( 'Header Settings (Image & Text)', 'sflwa-system-email-wrapper' ),
			array( $this, 'render_header_section_desc' ),
			self::MENU_SLUG
		);

		add_settings_field(
			'header_mode',
			__( 'Header Display Mode', 'sflwa-system-email-wrapper' ),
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
			__( 'Footer Template Text', 'sflwa-system-email-wrapper' ),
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
			__( 'Plugin Opt-Outs (Auto-Detected Mail-Capable Plugins)', 'sflwa-system-email-wrapper' ),
			array( $this, 'render_exclusions_section_desc' ),
			self::MENU_SLUG
		);

		add_settings_field(
			'opted_out_plugins',
			__( 'Opt Out Plugins', 'sflwa-system-email-wrapper' ),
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
		$defaults = SFLWA_SEW_Renderer::get_defaults();
		$raw      = is_array( $input ) ? $input : array();

		$header_mode = isset( $raw['header_mode'] ) ? sanitize_key( (string) $raw['header_mode'] ) : (string) $defaults['header_mode'];
		if ( ! in_array( $header_mode, array( 'both', 'logo', 'text' ), true ) ) {
			$header_mode = (string) $defaults['header_mode'];
		}

		$logo_url = isset( $raw['logo_url'] ) ? esc_url_raw( trim( (string) $raw['logo_url'] ) ) : '';

		$logo_width = isset( $raw['logo_width'] ) ? absint( $raw['logo_width'] ) : (int) $defaults['logo_width'];
		$logo_width = max( 32, min( 400, $logo_width ) );

		$header_title = isset( $raw['header_title'] ) ? sanitize_text_field( (string) $raw['header_title'] ) : '';

		$header_bg = sanitize_hex_color( (string) ( $raw['header_bg'] ?? '' ) );
		$header_bg = $header_bg ? $header_bg : (string) $defaults['header_bg'];

		$header_text_color = sanitize_hex_color( (string) ( $raw['header_text_color'] ?? '' ) );
		$header_text_color = $header_text_color ? $header_text_color : (string) $defaults['header_text_color'];

		$outer_bg = sanitize_hex_color( (string) ( $raw['outer_bg'] ?? '' ) );
		$outer_bg = $outer_bg ? $outer_bg : (string) $defaults['outer_bg'];

		$card_bg = sanitize_hex_color( (string) ( $raw['card_bg'] ?? '' ) );
		$card_bg = $card_bg ? $card_bg : (string) $defaults['card_bg'];

		$body_text_color = sanitize_hex_color( (string) ( $raw['body_text_color'] ?? '' ) );
		$body_text_color = $body_text_color ? $body_text_color : (string) $defaults['body_text_color'];

		$container_width = isset( $raw['container_width'] ) ? absint( $raw['container_width'] ) : (int) $defaults['container_width'];
		$container_width = max( 480, min( 1000, $container_width ) );

		$footer_text = isset( $raw['footer_text'] ) ? wp_kses_post( (string) $raw['footer_text'] ) : (string) $defaults['footer_text'];

		$selectable = $this->exclusions->get_selectable_plugins();
		$submitted  = isset( $raw['opted_out_plugins'] ) && is_array( $raw['opted_out_plugins'] )
			? array_map( 'sanitize_text_field', $raw['opted_out_plugins'] )
			: array();

		$opted_out = array();
		foreach ( $submitted as $plugin_file ) {
			$normalized = wp_normalize_path( $plugin_file );
			if ( array_key_exists( $normalized, $selectable ) ) {
				$opted_out[] = $normalized;
			}
		}

		return array(
			'header_mode'       => $header_mode,
			'logo_url'          => $logo_url,
			'logo_width'        => $logo_width,
			'header_title'      => $header_title,
			'header_bg'         => $header_bg,
			'header_text_color' => $header_text_color,
			'outer_bg'          => $outer_bg,
			'card_bg'           => $card_bg,
			'body_text_color'   => $body_text_color,
			'container_width'   => $container_width,
			'footer_text'       => $footer_text,
			'opted_out_plugins' => array_values( array_unique( $opted_out ) ),
		);
	}

	/**
	 * Renders the settings page with 3 tabs: Wrapper Settings, Plugin Opt-Outs, and Live Email Frame Preview.
	 *
	 * @return void
	 */
	public function render_settings_page(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		// Ensure color picker and media assets are printed even if admin_enqueue_scripts ran early.
		wp_enqueue_media();
		wp_enqueue_style( 'wp-color-picker' );
		wp_enqueue_script( 'wp-color-picker' );

		$opts            = sflwa_sew_plugin()->get_options();
		$renderer        = new SFLWA_SEW_Renderer();
		$sample_body     = '<p>' . esc_html__( 'This is a sample WordPress system email body inside your frame. Default body text is black (#000000) for high readability.', 'sflwa-system-email-wrapper' ) . '</p><p>' . esc_html__( 'Site details and footer tokens resolve dynamically when emails are sent.', 'sflwa-system-email-wrapper' ) . '</p>';
		$initial_preview = $renderer->render_frame( $sample_body, $opts );
		?>
		<style>
			.sflwa-sew-wrap {
				max-width: 980px;
			}
			.sflwa-sew-view-switch {
				display: inline-flex;
				gap: 8px;
				margin: 12px 0 16px;
				background: #ffffff;
				padding: 6px;
				border: 1px solid #dcdcde;
				border-radius: 8px;
			}
			.sflwa-sew-tab {
				appearance: none;
				border: 0;
				background: transparent;
				color: #3c434a;
				padding: 7px 14px;
				border-radius: 6px;
				font-size: 13px;
				font-weight: 600;
				cursor: pointer;
			}
			.sflwa-sew-tab.is-active {
				background: #2271b1;
				color: #ffffff;
			}
			.sflwa-sew-card {
				background: #ffffff;
				border: 1px solid #dcdcde;
				border-radius: 8px;
				padding: 18px 22px;
				margin-bottom: 16px;
				box-shadow: 0 1px 2px rgba(0, 0, 0, 0.04);
			}
			.sflwa-sew-card h2 {
				margin: 0 0 6px;
				padding-bottom: 8px;
				border-bottom: 1px solid #f0f0f1;
				font-size: 15px;
			}
			.sflwa-sew-card .form-table th {
				width: 190px;
				padding: 10px 10px 10px 0;
			}
			.sflwa-sew-card .form-table td {
				padding: 9px 0;
			}
			.sflwa-sew-radio-row {
				display: flex;
				flex-wrap: wrap;
				gap: 18px;
				align-items: center;
			}
			.sflwa-sew-radio-row label {
				display: inline-flex;
				align-items: center;
				gap: 6px;
				margin: 0;
			}
			.sflwa-sew-plugin-list {
				display: flex;
				flex-direction: column;
				gap: 8px;
			}
			.sflwa-sew-plugin-card {
				display: flex;
				align-items: center;
				justify-content: space-between;
				gap: 12px;
				padding: 10px 14px;
				background: #f9fafb;
				border: 1px solid #e5e7eb;
				border-radius: 7px;
			}
			.sflwa-sew-plugin-card.is-opted-out {
				background: #eff6ff;
				border-color: #bfdbfe;
			}
			.sflwa-sew-plugin-main {
				display: flex;
				align-items: center;
				gap: 10px;
				min-width: 0;
			}
			.sflwa-sew-plugin-name {
				font-weight: 600;
				color: #1d2327;
			}
			.sflwa-sew-plugin-meta {
				display: flex;
				align-items: center;
				gap: 8px;
				flex-shrink: 0;
			}
			.sflwa-sew-badge {
				display: inline-block;
				padding: 2px 9px;
				border-radius: 999px;
				font-size: 11px;
				font-weight: 600;
				line-height: 1.4;
			}
			.sflwa-sew-badge--active {
				background: #dcfce7;
				color: #166534;
				border: 1px solid #86efac;
			}
			.sflwa-sew-badge--inactive {
				background: #fee2e2;
				color: #991b1b;
				border: 1px solid #fca5a5;
			}
			.sflwa-sew-mode-pill {
				font-size: 11px;
				font-weight: 600;
				padding: 2px 8px;
				border-radius: 6px;
				background: #f0f0f1;
				color: #50575e;
			}
			.sflwa-sew-mode-pill.is-opted-out {
				background: #dbeafe;
				color: #1e40af;
			}
			.sflwa-sew-color-grid {
				display: flex;
				flex-wrap: wrap;
				gap: 16px;
				align-items: flex-start;
			}
			.sflwa-sew-color-item {
				display: flex;
				flex-direction: column;
				gap: 6px;
				background: #f9fafb;
				border: 1px solid #e5e7eb;
				border-radius: 6px;
				padding: 8px 12px;
			}
			.sflwa-sew-color-item .wp-picker-wrap {
				display: inline-block;
			}
		</style>

		<div class="wrap sflwa-sew-wrap">
			<h1><?php echo esc_html( get_admin_page_title() ); ?></h1>
			<?php $this->render_smtp_status_notice(); ?>

			<div class="sflwa-sew-view-switch" role="tablist" aria-label="<?php esc_attr_e( 'Email Wrapper Views', 'sflwa-system-email-wrapper' ); ?>">
				<button type="button" class="sflwa-sew-tab is-active" id="sflwa-sew-tab-settings" role="tab" aria-selected="true" aria-controls="sflwa-sew-settings-view">
					<?php esc_html_e( 'Wrapper Settings', 'sflwa-system-email-wrapper' ); ?>
				</button>
				<button type="button" class="sflwa-sew-tab" id="sflwa-sew-tab-optouts" role="tab" aria-selected="false" aria-controls="sflwa-sew-optouts-view">
					<?php esc_html_e( 'Plugin Opt-Outs', 'sflwa-system-email-wrapper' ); ?>
				</button>
				<button type="button" class="sflwa-sew-tab" id="sflwa-sew-tab-preview" role="tab" aria-selected="false" aria-controls="sflwa-sew-preview-view">
					<?php esc_html_e( 'Live Email Frame Preview', 'sflwa-system-email-wrapper' ); ?>
				</button>
			</div>

			<form method="post" action="options.php" id="sflwa-sew-settings-form">
				<?php settings_fields( self::OPTION_GROUP ); ?>

				<div id="sflwa-sew-settings-view" role="tabpanel" aria-labelledby="sflwa-sew-tab-settings">
					<?php $this->render_section_card( 'sflwa_sew_header_section' ); ?>
					<?php $this->render_section_card( 'sflwa_sew_frame_section' ); ?>
					<?php $this->render_section_card( 'sflwa_sew_footer_section' ); ?>
				</div>

				<div id="sflwa-sew-optouts-view" role="tabpanel" aria-labelledby="sflwa-sew-tab-optouts" style="display:none;">
					<?php $this->render_section_card( 'sflwa_sew_exclusions_section' ); ?>
				</div>

				<?php submit_button(); ?>
			</form>

			<div id="sflwa-sew-preview-view" class="sflwa-sew-card" role="tabpanel" aria-labelledby="sflwa-sew-tab-preview" style="display:none;">
				<div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:14px;gap:12px;flex-wrap:wrap;">
					<h2 style="margin:0;padding:0;border:0;"><?php esc_html_e( 'Live Email Frame Preview (No Email Sent)', 'sflwa-system-email-wrapper' ); ?></h2>
					<button type="button" class="button button-secondary button-small" id="sflwa-sew-refresh-preview">
						<?php esc_html_e( 'Refresh Preview', 'sflwa-system-email-wrapper' ); ?>
					</button>
				</div>
				<iframe id="sflwa-sew-preview-frame" title="<?php esc_attr_e( 'Email Frame Preview', 'sflwa-system-email-wrapper' ); ?>" style="width:100%;min-height:460px;border:1px solid #dcdcde;border-radius:6px;background:#f3f4f6;"></iframe>
			</div>
		</div>

		<script>
		jQuery(function($) {
			var optionName = <?php echo wp_json_encode( SFLWA_SEW_OPTION_KEY ); ?>;
			var initialHtml = <?php echo wp_json_encode( $initial_preview ); ?>;
			var siteName = <?php echo wp_json_encode( (string) get_bloginfo( 'name' ) ); ?>;
			var siteUrl = <?php echo wp_json_encode( (string) home_url( '/' ) ); ?>;
			var yearStr = <?php echo wp_json_encode( (string) wp_date( 'Y' ) ); ?>;
			var langAttr = <?php echo wp_json_encode( (string) get_locale() ); ?>;
			var sampleBody = <?php echo wp_json_encode( $sample_body ); ?>;

			if ($.fn && $.fn.wpColorPicker) {
				$('.sflwa-sew-color-input').wpColorPicker();
			}

			function escapeHtml(str) {
				return String(str)
					.replace(/&/g, '&amp;')
					.replace(/</g, '&lt;')
					.replace(/>/g, '&gt;')
					.replace(/"/g, '&quot;');
			}

			function applyTokens(str) {
				return String(str)
					.replace(/\{year\}/g, yearStr)
					.replace(/\{site_name\}/g, siteName)
					.replace(/\{site_url\}/g, siteUrl);
			}

			function buildLivePreviewHtml() {
				var $form = $('#sflwa-sew-settings-form');
				var mode = $form.find('input[name="' + optionName + '[header_mode]"]:checked').val() || 'both';
				var logoUrl = ($form.find('input[name="' + optionName + '[logo_url]"]').val() || '').trim();
				var logoWidth = parseInt($form.find('input[name="' + optionName + '[logo_width]"]').val(), 10) || 140;
				var customTitle = ($form.find('input[name="' + optionName + '[header_title]"]').val() || '').trim();
				var headerBg = ($form.find('input[name="' + optionName + '[header_bg]"]').val() || '#111827').trim();
				var headerColor = ($form.find('input[name="' + optionName + '[header_text_color]"]').val() || '#ffffff').trim();
				var outerBg = ($form.find('input[name="' + optionName + '[outer_bg]"]').val() || '#f3f4f6').trim();
				var cardBg = ($form.find('input[name="' + optionName + '[card_bg]"]').val() || '#ffffff').trim();
				var bodyColor = ($form.find('input[name="' + optionName + '[body_text_color]"]').val() || '#000000').trim();
				var width = parseInt($form.find('input[name="' + optionName + '[container_width]"]').val(), 10) || 800;
				var footerRaw = $form.find('textarea[name="' + optionName + '[footer_text]"]').val() || '';

				logoWidth = Math.max(32, Math.min(400, logoWidth));
				width = Math.max(480, Math.min(1000, width));

				var titleText = customTitle ? applyTokens(customTitle) : siteName;
				var showLogo = (mode === 'both' || mode === 'logo') && logoUrl !== '';
				var showText = (mode === 'both' || mode === 'text') && titleText !== '';

				var headerParts = [];
				if (showLogo) {
					var mb = showText ? '10px' : '0';
					headerParts.push(
						'<div style="margin:0 0 ' + mb + ' 0;"><a href="' + escapeHtml(siteUrl) + '" style="text-decoration:none;border:0;"><img src="' + escapeHtml(logoUrl) + '" alt="' + escapeHtml(siteName) + '" width="' + logoWidth + '" style="display:inline-block;width:' + logoWidth + 'px;max-width:100%;height:auto;border:0;"></a></div>'
					);
				}
				if (showText) {
					headerParts.push(
						'<div style="margin:0;font-size:20px;font-weight:700;line-height:1.3;color:' + escapeHtml(headerColor) + ';"><a href="' + escapeHtml(siteUrl) + '" style="color:' + escapeHtml(headerColor) + ';text-decoration:none;">' + escapeHtml(titleText) + '</a></div>'
					);
				}

				var headerBlock = headerParts.length
					? '<tr><td style="padding:20px 24px;background-color:' + escapeHtml(headerBg) + ';color:' + escapeHtml(headerColor) + ';text-align:center;">' + headerParts.join('') + '</td></tr>'
					: '';

				var footerHtml = applyTokens(footerRaw);

				return '<!DOCTYPE html><html lang="' + escapeHtml(langAttr) + '"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1.0"></head>'
					+ '<body style="margin:0;padding:24px 12px;background-color:' + escapeHtml(outerBg) + ';font-family:Arial,Helvetica,sans-serif;color:' + escapeHtml(bodyColor) + ';">'
					+ '<table role="presentation" cellpadding="0" cellspacing="0" border="0" width="100%" style="border-collapse:collapse;"><tr><td align="center">'
					+ '<table role="presentation" cellpadding="0" cellspacing="0" border="0" width="100%" style="max-width:' + width + 'px;background-color:' + escapeHtml(cardBg) + ';border-radius:6px;overflow:hidden;border-collapse:collapse;">'
					+ headerBlock
					+ '<tr><td style="padding:24px;font-size:15px;line-height:1.6;color:' + escapeHtml(bodyColor) + ';">' + sampleBody + '</td></tr>'
					+ '<tr><td style="padding:16px 24px;background-color:#f9fafb;border-top:1px solid #e5e7eb;font-size:12px;line-height:1.5;color:#374151;text-align:center;">' + footerHtml + '</td></tr>'
					+ '</table></td></tr></table></body></html>';
			}

			function setIframeHtml(html) {
				var iframe = document.getElementById('sflwa-sew-preview-frame');
				if (!iframe) {
					return;
				}
				var doc = iframe.contentDocument || iframe.contentWindow.document;
				doc.open();
				doc.write(html);
				doc.close();
			}

			function activateTab(tabKey) {
				$('.sflwa-sew-tab').removeClass('is-active').attr('aria-selected', 'false');
				$('#sflwa-sew-settings-view, #sflwa-sew-optouts-view, #sflwa-sew-preview-view').hide();

				if (tabKey === 'optouts') {
					$('#sflwa-sew-tab-optouts').addClass('is-active').attr('aria-selected', 'true');
					$('#sflwa-sew-optouts-view').show();
				} else if (tabKey === 'preview') {
					$('#sflwa-sew-tab-preview').addClass('is-active').attr('aria-selected', 'true');
					$('#sflwa-sew-preview-view').show();
					setIframeHtml(initialHtml || buildLivePreviewHtml());
					setIframeHtml(buildLivePreviewHtml());
				} else {
					$('#sflwa-sew-tab-settings').addClass('is-active').attr('aria-selected', 'true');
					$('#sflwa-sew-settings-view').show();
				}
			}

			$('#sflwa-sew-tab-settings').on('click', function() {
				activateTab('settings');
			});

			$('#sflwa-sew-tab-optouts').on('click', function() {
				activateTab('optouts');
			});

			$('#sflwa-sew-tab-preview').on('click', function() {
				activateTab('preview');
			});

			$('#sflwa-sew-refresh-preview').on('click', function() {
				setIframeHtml(buildLivePreviewHtml());
			});

			$('.sflwa-sew-plugin-card input[type="checkbox"]').on('change', function() {
				var $cb = $(this);
				var $card = $cb.closest('.sflwa-sew-plugin-card');
				var $pill = $card.find('.sflwa-sew-mode-pill');
				var checked = $cb.is(':checked');
				$card.toggleClass('is-opted-out', checked);
				$pill.toggleClass('is-opted-out', checked).text(
					checked
						? '<?php echo esc_js( __( 'Opted Out', 'sflwa-system-email-wrapper' ) ); ?>'
						: '<?php echo esc_js( __( 'Wrapped', 'sflwa-system-email-wrapper' ) ); ?>'
				);
			});
		});
		</script>
		<?php
	}

	/**
	 * Renders a single registered settings section inside its own styled card.
	 *
	 * @param string $section_id Settings section ID.
	 * @return void
	 */
	private function render_section_card( string $section_id ): void {
		global $wp_settings_sections, $wp_settings_fields;

		if ( empty( $wp_settings_sections[ self::MENU_SLUG ][ $section_id ] ) ) {
			return;
		}

		$section = $wp_settings_sections[ self::MENU_SLUG ][ $section_id ];

		echo '<div class="sflwa-sew-card">';

		if ( ! empty( $section['title'] ) ) {
			echo '<h2>' . esc_html( (string) $section['title'] ) . '</h2>';
		}

		if ( ! empty( $section['callback'] ) && is_callable( $section['callback'] ) ) {
			call_user_func( $section['callback'], $section );
		}

		if ( ! empty( $wp_settings_fields[ self::MENU_SLUG ][ $section_id ] ) ) {
			echo '<table class="form-table" role="presentation">';
			do_settings_fields( self::MENU_SLUG, $section_id );
			echo '</table>';
		}

		echo '</div>';
	}

	/**
	 * Renders an informational notice if an SMTP plugin is active.
	 *
	 * @return void
	 */
	private function render_smtp_status_notice(): void {
		$active_smtp = $this->get_active_smtp_plugin_name();

		if ( '' === $active_smtp ) {
			return;
		}

		$message = sprintf(
			/* translators: %s: Active SMTP plugin name. */
			__( 'Mail delivery and email logs are handled by %s. This plugin only wraps the message body and never modifies mail headers, sender addresses, or delivery routing.', 'sflwa-system-email-wrapper' ),
			$active_smtp
		);

		printf(
			'<div class="notice notice-info"><p>%s</p></div>',
			esc_html( $message )
		);
	}

	/**
	 * Detects a known active SMTP plugin name for informational display only.
	 *
	 * @return string
	 */
	private function get_active_smtp_plugin_name(): string {
		if ( ! function_exists( 'is_plugin_active' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}

		foreach ( self::KNOWN_SMTP_PLUGINS as $plugin_file => $label ) {
			if ( is_plugin_active( $plugin_file ) ) {
				return $label;
			}
		}

		return '';
	}

	/**
	 * Section description for header settings.
	 *
	 * @return void
	 */
	public function render_header_section_desc(): void {
		echo '<p class="description">' . esc_html__( 'Display a logo image, header text, or both together at the top of wrapped emails.', 'sflwa-system-email-wrapper' ) . '</p>';
	}

	/**
	 * Section description for footer settings.
	 *
	 * @return void
	 */
	public function render_footer_section_desc(): void {
		echo '<p class="description">' . esc_html__( 'Site name, site URL, and year are resolved dynamically each time an email is sent. Supported tokens: {year}, {site_name}, {site_url}.', 'sflwa-system-email-wrapper' ) . '</p>';
	}

	/**
	 * Section description for plugin opt-outs.
	 *
	 * @return void
	 */
	public function render_exclusions_section_desc(): void {
		echo '<p class="description">' . esc_html__( 'Checked plugins opt out of wrapping so their emails pass through untouched.', 'sflwa-system-email-wrapper' ) . '</p>';
	}

	/**
	 * Renders the header display mode radio buttons horizontally.
	 *
	 * @return void
	 */
	public function render_header_mode_field(): void {
		$opts = sflwa_sew_plugin()->get_options();
		$mode = (string) $opts['header_mode'];

		$choices = array(
			'both' => __( 'Logo and text together', 'sflwa-system-email-wrapper' ),
			'logo' => __( 'Logo image only', 'sflwa-system-email-wrapper' ),
			'text' => __( 'Header text only', 'sflwa-system-email-wrapper' ),
		);

		echo '<div class="sflwa-sew-radio-row">';
		foreach ( $choices as $value => $label ) {
			printf(
				'<label><input type="radio" name="%s[header_mode]" value="%s" %s> %s</label>',
				esc_attr( SFLWA_SEW_OPTION_KEY ),
				esc_attr( $value ),
				checked( $mode, $value, false ),
				esc_html( $label )
			);
		}
		echo '</div>';
	}

	/**
	 * Renders the logo image URL field with media picker support.
	 *
	 * @return void
	 */
	public function render_logo_url_field(): void {
		$opts = sflwa_sew_plugin()->get_options();
		?>
		<input type="url" id="sflwa_sew_logo_url" name="<?php echo esc_attr( SFLWA_SEW_OPTION_KEY ); ?>[logo_url]" value="<?php echo esc_attr( (string) $opts['logo_url'] ); ?>" class="regular-text">
		<button type="button" class="button" id="sflwa_sew_select_logo"><?php esc_html_e( 'Select Image', 'sflwa-system-email-wrapper' ); ?></button>
		<script>
		jQuery(function($) {
			$('#sflwa_sew_select_logo').on('click', function(e) {
				e.preventDefault();
				var frame = wp.media({
					title: '<?php echo esc_js( __( 'Select Email Logo', 'sflwa-system-email-wrapper' ) ); ?>',
					button: { text: '<?php echo esc_js( __( 'Use Logo', 'sflwa-system-email-wrapper' ) ); ?>' },
					library: { type: 'image' },
					multiple: false
				});
				frame.on('select', function() {
					var attachment = frame.state().get('selection').first().toJSON();
					if (attachment && attachment.url) {
						$('#sflwa_sew_logo_url').val(attachment.url).trigger('change');
					}
				});
				frame.open();
			});
		});
		</script>
		<?php
	}

	/**
	 * Renders the logo width input field.
	 *
	 * @return void
	 */
	public function render_logo_width_field(): void {
		$opts = sflwa_sew_plugin()->get_options();
		printf(
			'<input type="number" min="32" max="400" step="1" name="%s[logo_width]" value="%d" class="small-text"> px',
			esc_attr( SFLWA_SEW_OPTION_KEY ),
			(int) $opts['logo_width']
		);
	}

	/**
	 * Renders the header title field.
	 *
	 * @return void
	 */
	public function render_header_title_field(): void {
		$opts = sflwa_sew_plugin()->get_options();
		printf(
			'<input type="text" name="%s[header_title]" value="%s" placeholder="%s" class="regular-text"><p class="description">%s</p>',
			esc_attr( SFLWA_SEW_OPTION_KEY ),
			esc_attr( (string) $opts['header_title'] ),
			esc_attr( (string) get_bloginfo( 'name' ) ),
			esc_html__( 'Leave blank to use the current site title dynamically.', 'sflwa-system-email-wrapper' )
		);
	}

	/**
	 * Renders header background and text color pickers.
	 *
	 * @return void
	 */
	public function render_header_colors_field(): void {
		$opts = sflwa_sew_plugin()->get_options();
		echo '<div class="sflwa-sew-color-grid">';
		printf(
			'<div class="sflwa-sew-color-item"><span>%s</span> <input type="text" class="sflwa-sew-color-input" name="%s[header_bg]" value="%s" data-default-color="#111827"></div>',
			esc_html__( 'Background', 'sflwa-system-email-wrapper' ),
			esc_attr( SFLWA_SEW_OPTION_KEY ),
			esc_attr( (string) $opts['header_bg'] )
		);
		printf(
			'<div class="sflwa-sew-color-item"><span>%s</span> <input type="text" class="sflwa-sew-color-input" name="%s[header_text_color]" value="%s" data-default-color="#ffffff"></div>',
			esc_html__( 'Text', 'sflwa-system-email-wrapper' ),
			esc_attr( SFLWA_SEW_OPTION_KEY ),
			esc_attr( (string) $opts['header_text_color'] )
		);
		echo '</div>';
	}

	/**
	 * Renders outer background, card background, and body text color pickers.
	 *
	 * @return void
	 */
	public function render_frame_colors_field(): void {
		$opts = sflwa_sew_plugin()->get_options();
		echo '<div class="sflwa-sew-color-grid">';
		printf(
			'<div class="sflwa-sew-color-item"><span>%s</span> <input type="text" class="sflwa-sew-color-input" name="%s[outer_bg]" value="%s" data-default-color="#f3f4f6"></div>',
			esc_html__( 'Outer BG', 'sflwa-system-email-wrapper' ),
			esc_attr( SFLWA_SEW_OPTION_KEY ),
			esc_attr( (string) $opts['outer_bg'] )
		);
		printf(
			'<div class="sflwa-sew-color-item"><span>%s</span> <input type="text" class="sflwa-sew-color-input" name="%s[card_bg]" value="%s" data-default-color="#ffffff"></div>',
			esc_html__( 'Card BG', 'sflwa-system-email-wrapper' ),
			esc_attr( SFLWA_SEW_OPTION_KEY ),
			esc_attr( (string) $opts['card_bg'] )
		);
		printf(
			'<div class="sflwa-sew-color-item"><span>%s</span> <input type="text" class="sflwa-sew-color-input" name="%s[body_text_color]" value="%s" data-default-color="#000000"></div>',
			esc_html__( 'Body Text', 'sflwa-system-email-wrapper' ),
			esc_attr( SFLWA_SEW_OPTION_KEY ),
			esc_attr( (string) $opts['body_text_color'] )
		);
		echo '</div>';
	}

	/**
	 * Renders the container max width input.
	 *
	 * @return void
	 */
	public function render_container_width_field(): void {
		$opts = sflwa_sew_plugin()->get_options();
		printf(
			'<input type="number" min="480" max="1000" step="10" name="%s[container_width]" value="%d" class="small-text"> px',
			esc_attr( SFLWA_SEW_OPTION_KEY ),
			(int) $opts['container_width']
		);
	}

	/**
	 * Renders the footer text input.
	 *
	 * @return void
	 */
	public function render_footer_text_field(): void {
		$opts = sflwa_sew_plugin()->get_options();
		printf(
			'<textarea name="%s[footer_text]" rows="3" class="large-text">%s</textarea>',
			esc_attr( SFLWA_SEW_OPTION_KEY ),
			esc_textarea( (string) $opts['footer_text'] )
		);
	}

	/**
	 * Renders individual card rows for mail-capable plugins with Active/Inactive and Opted Out/Wrapped badges.
	 *
	 * @return void
	 */
	public function render_opted_out_plugins_field(): void {
		$opts      = sflwa_sew_plugin()->get_options();
		$opted_out = isset( $opts['opted_out_plugins'] ) && is_array( $opts['opted_out_plugins'] )
			? $opts['opted_out_plugins']
			: array();
		$plugins   = $this->exclusions->get_selectable_plugins();

		if ( empty( $plugins ) ) {
			echo '<p class="description">' . esc_html__( 'No other mail-capable plugins detected.', 'sflwa-system-email-wrapper' ) . '</p>';
			return;
		}

		echo '<div class="sflwa-sew-plugin-list">';
		foreach ( $plugins as $plugin_file => $plugin ) {
			$checked     = in_array( $plugin_file, $opted_out, true );
			$is_active   = (bool) $plugin['active'];
			$status      = $is_active
				? __( 'Active', 'sflwa-system-email-wrapper' )
				: __( 'Inactive', 'sflwa-system-email-wrapper' );
			$badge_class = $is_active ? 'sflwa-sew-badge--active' : 'sflwa-sew-badge--inactive';
			$mode_label  = $checked
				? __( 'Opted Out', 'sflwa-system-email-wrapper' )
				: __( 'Wrapped', 'sflwa-system-email-wrapper' );
			$card_class  = $checked ? 'sflwa-sew-plugin-card is-opted-out' : 'sflwa-sew-plugin-card';
			$pill_class  = $checked ? 'sflwa-sew-mode-pill is-opted-out' : 'sflwa-sew-mode-pill';

			printf(
				'<label class="%s"><span class="sflwa-sew-plugin-main"><input type="checkbox" name="%s[opted_out_plugins][]" value="%s" %s> <span class="sflwa-sew-plugin-name">%s</span></span><span class="sflwa-sew-plugin-meta"><span class="sflwa-sew-badge %s">%s</span><span class="sflwa-sew-mode-pill %s">%s</span></span></label>',
				esc_attr( $card_class ),
				esc_attr( SFLWA_SEW_OPTION_KEY ),
				esc_attr( $plugin_file ),
				checked( $checked, true, false ),
				esc_html( (string) $plugin['name'] ),
				esc_attr( $badge_class ),
				esc_html( $status ),
				esc_attr( $pill_class ),
				esc_html( $mode_label )
			);
		}
		echo '</div>';
	}
}
