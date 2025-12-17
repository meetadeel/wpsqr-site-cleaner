<?php
/**
 * Plugin Name: WPSQR Site Cleaner
 * Plugin URI: https://www.wpsqr.com/
 * Description: One stop solution to clean your WordPress.
 * Author: WP Square
 * License: GPLv2 or later
 * License URI: http://www.gnu.org/licenses/gpl-2.0.html
 * Version: 1.0.0
 * Text Domain: wpsqr-site-cleaner
 *
 * @package    Site_Cleaner
 * @since      1.0.0
 * */

namespace WPSQR\WPSQR_SiteCleaner;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Defines the current version of the WPSQR Site Cleaner plugin.
 */
define( 'WPSQSICL_VERSION', '1.0.0' );

/**
 * Defines the url of the WPSQR Site Cleaner plugin.
 */
define( 'WPSQSICL_DIR_URL', plugin_dir_url( __FILE__ ) );

/**
 * Defines the path of the WPSQR Site Cleaner plugin.
 */
define( 'WPSQSICL_DIR_PATH', plugin_dir_path( __FILE__ ) );

/**
 * The core plugin class that is used to define core working
 * of plugin.
 */
require WPSQSICL_DIR_PATH . 'inc/class-wpsqsicl-core.php';

/**
 * Register activation and deactivation hooks.
 */
register_activation_hook( __FILE__, array( __NAMESPACE__ . '\WPSQSICL_Core', 'activate' ) );
register_deactivation_hook( __FILE__, array( __NAMESPACE__ . '\WPSQSICL_Core', 'deactivate' ) );
add_filter( 'plugin_action_links_' . plugin_basename( __FILE__ ), array( __NAMESPACE__ . '\WPSQSICL_Core', 'wpsqsicl_plugin_actions_link' ) );

// Initialize the core plugin class.
WPSQSICL_Core::get_instance();
