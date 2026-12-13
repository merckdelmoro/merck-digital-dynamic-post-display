<?php
/**
 * Plugin Name:       Merck Digital - Dynamic Post Display
 * Description:       Elementor widget that displays any post type as a grid, masonry, list or slider, with AJAX pagination and Elementor-aware popups.
 * Version:           1.0.0
 * Requires at least: 6.2
 * Requires PHP:      8.1
 * Requires Plugins:  elementor
 * Author:            merckdelmoro
 * Author URI:        https://profiles.wordpress.org/merckdelmoro
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       merck-digital-dynamic-post-display
 *
 * @package DynamicPostDisplay
 */

defined( 'ABSPATH' ) || exit;

define( 'MDDPD_VERSION', '1.0.0' );
define( 'MDDPD_FILE', __FILE__ );
define( 'MDDPD_PATH', plugin_dir_path( __FILE__ ) );
define( 'MDDPD_URL', plugin_dir_url( __FILE__ ) );
define( 'MDDPD_MIN_ELEMENTOR_VERSION', '3.20.0' );

require_once MDDPD_PATH . 'includes/Autoloader.php';

MerckDigital\DynamicPostDisplay\Autoloader::register();

add_action( 'plugins_loaded', array( MerckDigital\DynamicPostDisplay\Plugin::class, 'boot' ) );
