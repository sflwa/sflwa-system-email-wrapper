<?php
/**
 * Plugin Name:       SFLWA System Email Wrapper
 * Plugin URI:        https://sflwa.org/plugins/sflwa-system-email-wrapper
 * Description:       Wraps WordPress system email bodies in a clean HTML frame with plugin opt-outs and dynamic site details.
 * Version:           1.1
 * Requires at least: 7.1
 * Requires PHP:      8.3
 * Author:            SFLWA
 * Author URI:        https://sflwa.org
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       sflwa-system-email-wrapper
 * Domain Path:       /languages
 *
 * @package SFLWA_System_Email_Wrapper
 */

defined( 'ABSPATH' ) || exit;

define( 'SFLWA_SEW_VERSION', '0.1.0' );
define( 'SFLWA_SEW_PLUGIN_FILE', __FILE__ );
define( 'SFLWA_SEW_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'SFLWA_SEW_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'SFLWA_SEW_OPTION_KEY', 'sflwa_sew_options' );

require_once SFLWA_SEW_PLUGIN_DIR . 'includes/class-sflwa-sew-exclusions.php';
require_once SFLWA_SEW_PLUGIN_DIR . 'includes/class-sflwa-sew-renderer.php';
require_once SFLWA_SEW_PLUGIN_DIR . 'includes/class-sflwa-sew-admin.php';
require_once SFLWA_SEW_PLUGIN_DIR . 'includes/class-sflwa-sew-plugin.php';

// Include the shared support handler
require_once plugin_dir_path( __FILE__ ) . 'sflwa-support-handler.php';

// Register this plugin into the SFLWA Support Hub
sflwa_register_support_page( array(
    'plugin_name'   => 'SFLWA System Email Wrapper',
    'plugin_slug'   => 'sflwa-system-email-wrapper',
    'text_domain'   => 'sflwa-system-email-wrapper',
    'plugin_file'   => __FILE__,
    'submenu_title' => 'Email Wrapper',
    'description'   => 'Wraps WordPress system email bodies in a clean HTML frame with plugin opt-outs and dynamic site details.',
    'version'       => '1.1'
) );


/**
 * Returns the main plugin instance.
 *
 * @return SFLWA_SEW_Plugin
 */
function sflwa_sew_plugin(): SFLWA_SEW_Plugin {
	static $instance = null;

	if ( null === $instance ) {
		$instance = new SFLWA_SEW_Plugin();
	}

	return $instance;
}

/**
 * Boots the plugin after all plugins are loaded.
 *
 * @return void
 */
function sflwa_sew_init(): void {
	sflwa_sew_plugin()->init();
}
add_action( 'plugins_loaded', 'sflwa_sew_init', 20 );
