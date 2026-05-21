<?php
/**
 * Plugin Name: WC Product Gallery
 * Plugin URI: https://github.com/elsayedfadlon/wc-product-gallery
 * Description: Enterprise-grade product gallery system for WooCommerce with progressive enhancement and optimized performance
 * Version: 1.0.0
 * Requires: WooCommerce 8.0+
 * Requires PHP: 8.2
 * Author: ElSayedFadlon
 * License: GPL-2.0+
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: wc-product-gallery
 * Domain Path: /languages
 *
 * @package WCProductGallery
 * @since 1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Define plugin constants
define( 'WC_GALLERY_VERSION', '1.0.0' );
define( 'WC_GALLERY_PATH', plugin_dir_path( __FILE__ ) );
define( 'WC_GALLERY_URL', plugin_dir_url( __FILE__ ) );
define( 'WC_GALLERY_ASSETS_URL', WC_GALLERY_URL . 'assets/' );
define( 'WC_GALLERY_CACHE_KEY_PREFIX', 'wc_gallery_' );
define( 'WC_GALLERY_CACHE_TTL', 12 * HOUR_IN_SECONDS );

// Autoload classes
require_once WC_GALLERY_PATH . 'src/Autoloader.php';
WCProductGallery\Autoloader::register();

/**
 * Initialize the plugin
 *
 * @return void
 */
function wc_gallery_init() {
	if ( ! class_exists( 'WooCommerce' ) ) {
		add_action( 'admin_notices', function() {
			?>
			<div class="notice notice-error is-dismissible">
				<p><?php esc_html_e( 'WC Product Gallery requires WooCommerce to be active.', 'wc-product-gallery' ); ?></p>
			</div>
			<?php
		});
		return;
	}

	// Bootstrap the plugin
	$bootstrap = new WCProductGallery\PluginBootstrap();
	$bootstrap->initialize();
}

// Hook into plugins_loaded for proper WooCommerce initialization
add_action( 'plugins_loaded', 'wc_gallery_init', 20 );

/**
 * Activation hook
 *
 * @return void
 */
function wc_gallery_activate() {
	// Set up initial plugin state
	add_option( 'wc_gallery_version', WC_GALLERY_VERSION );
	// Clear any existing cache on activation
	wp_cache_flush();
}
register_activation_hook( __FILE__, 'wc_gallery_activate' );

/**
 * Deactivation hook
 *
 * @return void
 */
function wc_gallery_deactivate() {
	// Clean up any transients
	delete_transient( WC_GALLERY_CACHE_KEY_PREFIX . 'all_galleries' );
}
register_deactivation_hook( __FILE__, 'wc_gallery_deactivate' );
