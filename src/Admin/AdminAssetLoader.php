<?php
/**
 * Admin asset loader
 *
 * Only loads admin assets on plugin-specific pages.
 * Prevents global admin hook pollution.
 * Lightweight admin UI patterns.
 *
 * @package WCProductGallery\Admin
 */

namespace WCProductGallery\Admin;

class AdminAssetLoader {
	/**
	 * Register admin asset hooks
	 *
	 * @return void
	 */
	public function register() {
		add_action( 'admin_enqueue_scripts', [ $this, 'maybe_enqueue_admin_assets' ] );
	}

	/**
	 * Conditionally enqueue admin assets
	 *
	 * Only loads on plugin settings pages.
	 *
	 * @return void
	 */
	public function maybe_enqueue_admin_assets() {
		// Check if we're on a plugin admin page
		if ( ! $this->is_plugin_page() ) {
			return;
		}

		// Register and enqueue admin styles
		wp_register_style(
			'wc-gallery-admin-styles',
			WC_GALLERY_ASSETS_URL . 'css/admin.css',
			[],
			WC_GALLERY_VERSION
		);

		wp_enqueue_style( 'wc-gallery-admin-styles' );
	}

	/**
	 * Check if current page is a plugin admin page
	 *
	 * @return bool
	 */
	private function is_plugin_page() {
		global $pagenow;

		// Check if we're on the plugin settings page
		if ( 'admin.php' === $pagenow && isset( $_GET['page'] ) && 'wc-gallery' === $_GET['page'] ) {
			return true;
		}

		return false;
	}
}
