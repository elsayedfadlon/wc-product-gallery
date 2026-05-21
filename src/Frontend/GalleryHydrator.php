<?php
/**
 * Frontend hydration system
 *
 * Initializes gallery JavaScript runtime on page load and AJAX content.
 * Handles dynamic gallery detection without full-document rescans.
 * Manages instance lifecycle and cleanup.
 *
 * @package WCProductGallery\Frontend
 */

namespace WCProductGallery\Frontend;

class GalleryHydrator {
	/**
	 * Register hydration hooks
	 *
	 * @return void
	 */
	public function register() {
		// Hydrate on initial page load
		add_action( 'wp_footer', [ $this, 'render_hydration_script' ], 99 );

		// Handle AJAX content insertion (QuickView, infinite scroll, etc)
		add_action( 'wp_ajax_wc_gallery_hydrate', [ $this, 'handle_ajax_hydration' ] );
		add_action( 'wp_ajax_nopriv_wc_gallery_hydrate', [ $this, 'handle_ajax_hydration' ] );
	}

	/**
	 * Render hydration script in footer
	 *
	 * Initializes all galleries on page load.
	 * This script runs after all DOM content is ready.
	 *
	 * @return void
	 */
	public function render_hydration_script() {
		// Only render if assets were loaded
		if ( ! wp_script_is( 'wc-gallery-runtime', 'enqueued' ) ) {
			return;
		}

		$hydration_config = apply_filters( 'wc_gallery_hydration_config', [
			'autoDetect' => true,
			'selector' => '.wc-gallery',
			'enableVariationSync' => true,
		] );

		?>
		<script type="module">
			(function(config) {
				// Wait for gallery runtime to be available
				if ( typeof WCGallery === 'undefined' ) {
					console.error('[WC Gallery] Runtime not loaded');
					return;
				}

				// Initialize hydration
			const init_delay = window.WCGalleryConfig?.initDelay ?? 0;
				setTimeout(() => {
					WCGallery.hydrate(config);
				}, init_delay);

			})(
				<?php echo wp_json_encode( $hydration_config ); ?>
			);
		</script>
		<?php
	}

	/**
	 * Handle AJAX hydration requests
	 *
	 * Called when new galleries are injected via AJAX (QuickView, infinite scroll).
	 * Returns JSON response with hydration data for injected content.
	 *
	 * @return void
	 */
	public function handle_ajax_hydration() {
		check_ajax_referer( 'wc_gallery_hydrate', '_nonce', false );

		// Get product IDs from request
		$product_ids = isset( $_POST['product_ids'] ) ? array_map( 'absint', (array) $_POST['product_ids'] ) : [];

		if ( empty( $product_ids ) ) {
			wp_send_json_error( [ 'message' => 'No product IDs provided' ] );
		}

		// Build hydration data for each product
		$hydration_data = [];
		foreach ( $product_ids as $product_id ) {
			$hydration_data[ $product_id ] = GalleryRenderer::render( $product_id );
		}

		wp_send_json_success( [ 'galleries' => $hydration_data ] );
	}
}
