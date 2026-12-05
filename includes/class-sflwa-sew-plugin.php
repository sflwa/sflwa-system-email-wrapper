<?php
/**
 * Main coordinator class for SFLWA System Email Wrapper.
 *
 * @package SFLWA_System_Email_Wrapper
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class SFLWA_SEW_Plugin
 */
class SFLWA_SEW_Plugin {

	/**
	 * Exclusion detector instance.
	 *
	 * @var SFLWA_SEW_Exclusions
	 */
	private SFLWA_SEW_Exclusions $exclusions;

	/**
	 * Frame renderer instance.
	 *
	 * @var SFLWA_SEW_Renderer
	 */
	private SFLWA_SEW_Renderer $renderer;

	/**
	 * Admin settings controller instance.
	 *
	 * @var SFLWA_SEW_Admin
	 */
	private SFLWA_SEW_Admin $admin;

	/**
	 * Initializes component instances.
	 */
	public function __construct() {
		$this->exclusions = new SFLWA_SEW_Exclusions();
		$this->renderer   = new SFLWA_SEW_Renderer();
		$this->admin      = new SFLWA_SEW_Admin( $this->exclusions );
	}

	/**
	 * Registers WordPress hooks for email wrapping and admin settings.
	 *
	 * @return void
	 */
	public function init(): void {
		add_filter( 'wp_mail', array( $this, 'filter_wp_mail' ), 999 );
		$this->admin->init();
	}

	/**
	 * Returns merged plugin options with defaults applied.
	 *
	 * @return array<string, mixed>
	 */
	public function get_options(): array {
		$saved = get_option( SFLWA_SEW_OPTION_KEY, array() );
		return wp_parse_args(
			is_array( $saved ) ? $saved : array(),
			SFLWA_SEW_Renderer::get_defaults()
		);
	}

	/**
	 * Wraps eligible outgoing email bodies while leaving headers and SMTP routing intact.
	 *
	 * @param mixed $args Mail arguments passed to wp_mail.
	 * @return mixed
	 */
	public function filter_wp_mail( $args ) {
		if ( ! is_array( $args ) ) {
			return $args;
		}

		$opts = $this->get_options();

		if ( $this->exclusions->should_skip( $args, $opts ) ) {
			return $args;
		}

		return $this->renderer->wrap_mail_args( $args, $opts );
	}
}