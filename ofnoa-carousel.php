<?php
/**
 * Plugin Name:       Ofnoa Carousel
 * Plugin URI:        https://github.com/lirish1973/ofnoa-carousel
 * Description:       קרוסלת/גריד פוסטים מקצועית ומתקדמת לוורדפרס — תצוגת פוסט בודד, סליידר או גריד, עם עשרות אפשרויות עיצוב, אפקטי Hover, שורטקוד, בלוק גוטנברג, ווידג'ט ותמיכה באלמנטור.
 * Version:           1.0.0
 * Requires at least: 5.8
 * Requires PHP:      7.4
 * Author:            Ofnoa
 * Author URI:        https://github.com/lirish1973
 * License:           GPL v2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       ofnoa-carousel
 * Domain Path:       /languages
 *
 * @package Ofnoa_Carousel
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Core plugin constants.
 */
define( 'OFNOA_CAROUSEL_VERSION', '1.0.0' );
define( 'OFNOA_CAROUSEL_FILE', __FILE__ );
define( 'OFNOA_CAROUSEL_BASENAME', plugin_basename( __FILE__ ) );
define( 'OFNOA_CAROUSEL_PATH', plugin_dir_path( __FILE__ ) );
define( 'OFNOA_CAROUSEL_URL', plugin_dir_url( __FILE__ ) );
define( 'OFNOA_CAROUSEL_GITHUB_REPO', 'lirish1973/ofnoa-carousel' );

/**
 * Autoload plugin classes.
 */
require_once OFNOA_CAROUSEL_PATH . 'includes/class-ofnoa-carousel.php';
require_once OFNOA_CAROUSEL_PATH . 'includes/class-activator.php';
require_once OFNOA_CAROUSEL_PATH . 'includes/class-github-updater.php';

/**
 * Activation / deactivation hooks.
 */
register_activation_hook( __FILE__, array( 'Ofnoa_Carousel_Activator', 'activate' ) );
register_deactivation_hook( __FILE__, array( 'Ofnoa_Carousel_Activator', 'deactivate' ) );

/**
 * Boot the plugin once all plugins are loaded, so we can safely detect
 * integrations such as Elementor.
 */
function ofnoa_carousel_run() {
	$plugin = Ofnoa_Carousel::instance();
	$plugin->run();

	// GitHub-based update checker (same mechanism used by ofnoa-cards / ofnoa-forms).
	if ( is_admin() ) {
		new Ofnoa_Carousel_GitHub_Updater(
			OFNOA_CAROUSEL_FILE,
			OFNOA_CAROUSEL_GITHUB_REPO,
			OFNOA_CAROUSEL_VERSION
		);
	}
}
add_action( 'plugins_loaded', 'ofnoa_carousel_run' );
