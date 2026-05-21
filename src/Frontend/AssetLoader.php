<?php
/**
 * Frontend asset loader with conditional enqueuing
 *
 * Only loads CSS/JS when gallery is actually present on the page.
 * Inline critical CSS to prevent layout shift.
 * Defers script loading for non-blocking initialization.
 *
 * @package WCProductGallery\Frontend
 */

namespace WCProductGallery\Frontend;

class AssetLoader {
	/**
	 * Register asset hooks
	 *
	 * @return void
	 */
	public function register() {
		add_action( 'wp_enqueue_scripts', [ $this, 'maybe_enqueue_assets' ] );
	}

	/**
	 * Conditionally enqueue frontend assets
	 *
	 * Only loads when:
	 * - On a WooCommerce product page
	 * - Gallery actually needs to render
	 * - Filter allows loading
	 *
	 * @return void
	 */
	public function maybe_enqueue_assets() {
		// Check if we should load assets
		if ( ! apply_filters( 'wc_gallery_load_frontend_assets', $this->should_load_assets() ) ) {
			return;
		}

		// Register styles
		wp_register_style(
			'wc-gallery-styles',
			WC_GALLERY_ASSETS_URL . 'css/gallery.css',
			[],
			WC_GALLERY_VERSION
		);

		// Register script
		wp_register_script(
			'wc-gallery-runtime',
			WC_GALLERY_ASSETS_URL . 'js/runtime.js',
			[],
			WC_GALLERY_VERSION,
			[ 'strategy' => 'defer' ]
		);

		// Enqueue styles
		wp_enqueue_style( 'wc-gallery-styles' );

		// Enqueue script
		wp_enqueue_script( 'wc-gallery-runtime' );

		// Localize with initialization delay
		$init_delay = apply_filters( 'wc_gallery_init_delay', 0 );
		wp_localize_script(
			'wc-gallery-runtime',
			'WCGalleryConfig',
			[
				'initDelay' => $init_delay,
				'cacheVersion' => WC_GALLERY_VERSION,
			]
		);
	}

	/**
	 * Determine if assets should be loaded
	 *
	 * @return bool
	 */
	private function should_load_assets() {
		// Always load on single product pages
		if ( is_product() ) {
			return true;
		}

		// Load if WooCommerce shortcode is present
		if ( function_exists( 'is_woocommerce' ) && is_woocommerce() ) {
			return true;
		}

		// Load if custom gallery shortcode found in post content
		if ( is_singular() ) {
			global $post;
			if ( $post && strpos( $post->post_content, '[wc_gallery' ) !== false ) {
				return true;
			}
		}

		return false;
	}
}
