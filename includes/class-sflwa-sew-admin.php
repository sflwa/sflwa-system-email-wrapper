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

		$header_bg         = sanitize_hex_color( (string) ( $raw['header_bg'] ?? '' ) );
		$header_bg         = $header_bg ? $header_bg : (string) $defaults['header_bg'];

		$header_text_color = sanitize_hex_color( (string) ( $raw['header_text_color'] ?? '' ) );
		$header_text_color = $header_text_color ? $header_text_color : (string) $defaults['header_text_color'];

		$outer_bg          = sanitize_hex_color( (string) ( $raw['outer_bg'] ?? '' ) );
		$outer_bg          = $outer_bg ? $outer_bg : (string) $defaults['outer_bg'];

		$card_bg           = sanitize_hex_color( (string) ( $raw['card_bg'] ?? '' ) );
		$card_bg           = $card_bg ? $card_bg : (string) $defaults['card_bg'];

		$body_text_color   = sanitize_hex_color( (string) ( $raw['body_text_color'] ?? '' ) );
		$body_text_color   = $body_text_color ? $body_text_color : (string) $defaults['body_text_color'];

		$container_width = isset( $raw['container_width'] ) ? absint( $raw['container_width'] ) : (int) $defaults['container_width'];
		$container_width = max( 480, min( 900, $container_width ) );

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
	 * Renders the settings page.
	 *
	 * @return void
	 */
	public function render_settings_page(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		?>
		<div class="wrap">
			<h1><?php echo esc_html( get_admin_page_title() ); ?></h1>
			<?php $this->render_smtp_status_notice(); ?>
			<form method="post" action="options.php">
				<?php
				settings_fields( self::OPTION_GROUP );
				do_settings_sections( self::MENU_SLUG );
				submit_button();
				?>
			</form>
		</div>
		<?php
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
		echo '<p>' . esc_html__( 'Display a logo image, header text, or both together at the top of wrapped emails.', 'sflwa-system-email-wrapper' ) . '</p>';
	}

	/**
	 * Section description for footer settings.
	 *
	 * @return void
	 */
	public function render_footer_section_desc(): void {
		echo '<p>' . esc_html__( 'Site name, site URL, and year are resolved dynamically each time an email is sent. Supported tokens: {year}, {site_name}, {site_url}.', 'sflwa-system-email-wrapper' ) . '</p>';
	}

	/**
	 * Section description for plugin opt-outs.
	 *
	 * @return void
	 */
	public function render_exclusions_section_desc(): void {
		echo '<p>' . esc_html__( 'Select installed plugins that should opt out of wrapping (for example, plugins that send their own complete emails or security alerts).', 'sflwa-system-email-wrapper' ) . '</p>';
	}

	/**
	 * Renders the header display mode field.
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

		foreach ( $choices as $value => $label ) {
			printf(
				'<label style="display:block;margin-bottom:6px;"><input type="radio" name="%s[header_mode]" value="%s" %s> %s</label>',
				esc_attr( SFLWA_SEW_OPTION_KEY ),
				esc_attr( $value ),
				checked( $mode, $value, false ),
				esc_html( $label )
			);
		}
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
		(function($) {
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
						$('#sflwa_sew_logo_url').val(attachment.url);
					}
				});
				frame.open();
			});
		})(jQuery);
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
	 * Renders header background and text color inputs.
	 *
	 * @return void
	 */
	public function render_header_colors_field(): void {
		$opts = sflwa_sew_plugin()->get_options();
		printf(
			'<label style="margin-right:16px;">%s <input type="text" name="%s[header_bg]" value="%s" class="regular-text" style="width:110px;"></label>',
			esc_html__( 'Background:', 'sflwa-system-email-wrapper' ),
			esc_attr( SFLWA_SEW_OPTION_KEY ),
			esc_attr( (string) $opts['header_bg'] )
		);
		printf(
			'<label>%s <input type="text" name="%s[header_text_color]" value="%s" class="regular-text" style="width:110px;"></label>',
			esc_html__( 'Text:', 'sflwa-system-email-wrapper' ),
			esc_attr( SFLWA_SEW_OPTION_KEY ),
			esc_attr( (string) $opts['header_text_color'] )
		);
	}

	/**
	 * Renders outer background, card background, and body text color inputs.
	 *
	 * @return void
	 */
	public function render_frame_colors_field(): void {
		$opts = sflwa_sew_plugin()->get_options();
		printf(
			'<label style="display:inline-block;margin-right:16px;margin-bottom:6px;">%s <input type="text" name="%s[outer_bg]" value="%s" style="width:110px;"></label>',
			esc_html__( 'Outer BG:', 'sflwa-system-email-wrapper' ),
			esc_attr( SFLWA_SEW_OPTION_KEY ),
			esc_attr( (string) $opts['outer_bg'] )
		);
		printf(
			'<label style="display:inline-block;margin-right:16px;margin-bottom:6px;">%s <input type="text" name="%s[card_bg]" value="%s" style="width:110px;"></label>',
			esc_html__( 'Card BG:', 'sflwa-system-email-wrapper' ),
			esc_attr( SFLWA_SEW_OPTION_KEY ),
			esc_attr( (string) $opts['card_bg'] )
		);
		printf(
			'<label style="display:inline-block;margin-bottom:6px;">%s <input type="text" name="%s[body_text_color]" value="%s" style="width:110px;"></label>',
			esc_html__( 'Body Text:', 'sflwa-system-email-wrapper' ),
			esc_attr( SFLWA_SEW_OPTION_KEY ),
			esc_attr( (string) $opts['body_text_color'] )
		);
	}

	/**
	 * Renders the container max width input.
	 *
	 * @return void
	 */
	public function render_container_width_field(): void {
		$opts = sflwa_sew_plugin()->get_options();
		printf(
			'<input type="number" min="480" max="900" step="10" name="%s[container_width]" value="%d" class="small-text"> px',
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
	 * Renders checkboxes for installed plugins so admins can opt them out of wrapping.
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
			echo '<p class="description">' . esc_html__( 'No other installed plugins detected.', 'sflwa-system-email-wrapper' ) . '</p>';
			return;
		}

		echo '<fieldset>';
		foreach ( $plugins as $plugin_file => $plugin ) {
			$checked = in_array( $plugin_file, $opted_out, true );
			$status  = $plugin['active']
				? __( 'Active', 'sflwa-system-email-wrapper' )
				: __( 'Inactive', 'sflwa-system-email-wrapper' );

			printf(
				'<label style="display:block;margin-bottom:6px;"><input type="checkbox" name="%s[opted_out_plugins][]" value="%s" %s> %s <span class="description">(%s)</span></label>',
				esc_attr( SFLWA_SEW_OPTION_KEY ),
				esc_attr( $plugin_file ),
				checked( $checked, true, false ),
				esc_html( (string) $plugin['name'] ),
				esc_html( $status )
			);
		}
		echo '</fieldset>';
	}
}
