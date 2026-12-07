<?php
/**
 * Plugin Name:       Academica Companion
 * Plugin URI:        https://www.wpzoom.com/themes/academica/
 * Description:       Events calendar, people directory, site-wide alert banner, block patterns and a one-click site setup for schools, universities and organisations. Designed for the Academica theme.
 * Version:           1.0.2
 * Requires at least: 6.3
 * Requires PHP:      7.4
 * Author:            WPZOOM
 * Author URI:        https://www.wpzoom.com/
 * License:           GPLv2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       academica-companion
 * Domain Path:       /languages
 *
 * @package Academica_Companion
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'ACADEMICA_COMPANION_VERSION', '1.0.2' );
define( 'ACADEMICA_COMPANION_FILE', __FILE__ );

// Internal constants (kept from the original School Kit module).
define( 'ACADEMICA_SCHOOL_KIT_VERSION', ACADEMICA_COMPANION_VERSION );
define( 'ACADEMICA_SCHOOL_KIT_DIR', untrailingslashit( plugin_dir_path( __FILE__ ) ) );
define( 'ACADEMICA_SCHOOL_KIT_URI', untrailingslashit( plugin_dir_url( __FILE__ ) ) );

require ACADEMICA_SCHOOL_KIT_DIR . '/includes/school-kit.php';

/**
 * Flush rewrite rules on the next request after activation/deactivation,
 * once the post types are (or are no longer) registered.
 */
function academica_companion_activate() {
	delete_option( 'academica_school_kit_rewrite_version' );
}
register_activation_hook( __FILE__, 'academica_companion_activate' );

/**
 * Remove our rewrite rules on deactivation.
 */
function academica_companion_deactivate() {
	flush_rewrite_rules( false );
}
register_deactivation_hook( __FILE__, 'academica_companion_deactivate' );
