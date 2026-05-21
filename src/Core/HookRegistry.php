<?php
/**
 * Central hook registry for enterprise extensibility
 *
 * Documents all available hooks and filters for third-party developers.
 * Ensures predictable naming conventions and safe extension patterns.
 *
 * @package WCProductGallery\Core
 */

namespace WCProductGallery\Core;

class HookRegistry {
	/**
	 * Register all available hooks
	 *
	 * @return void
	 */
	public static function register() {
		/**
		 * RENDERING HOOKS
		 * ===============
		 */

		/**
		 * Filter: Gallery renderer layout type
		 *
		 * Allows developers to override gallery layout strategy (single/carousel/grid).
		 *
		 * @hook wc_gallery_layout_type
		 * @param {string} $layout_type Gallery layout type
		 * @param {int} $product_id Product ID
		 * @param {array} $images Product images
		 * @return {string} Modified layout type
		 *
		 * @example
		 * add_filter( 'wc_gallery_layout_type', function( $layout, $product_id, $images ) {
		 *     return 'grid'; // Force grid layout
		 * }, 10, 3 );
		 */
		apply_filters( 'wc_gallery_layout_type', 'single', 0, [] );

		/**
		 * Filter: Gallery markup before rendering
		 *
		 * Allows developers to modify gallery HTML before output.
		 *
		 * @hook wc_gallery_markup
		 * @param {string} $markup Gallery HTML markup
		 * @param {int} $product_id Product ID
		 * @param {array} $images Product images
		 * @return {string} Modified gallery markup
		 */
		apply_filters( 'wc_gallery_markup', '', 0, [] );

		/**
		 * ACTION HOOKS
		 * ============
		 */

		/**
		 * Action: Before gallery renders
		 *
		 * Fires immediately before gallery HTML output.
		 *
		 * @hook wc_gallery_before_render
		 * @param {int} $product_id Product ID
		 * @param {array} $images Product images
		 */
		do_action( 'wc_gallery_before_render', 0, [] );

		/**
		 * Action: After gallery renders
		 *
		 * Fires immediately after gallery HTML output.
		 *
		 * @hook wc_gallery_after_render
		 * @param {int} $product_id Product ID
		 * @param {array} $images Product images
		 */
		do_action( 'wc_gallery_after_render', 0, [] );

		/**
		 * FRONTEND RUNTIME HOOKS
		 * ======================
		 */

		/**
		 * Filter: Runtime initialization delay
		 *
		 * Allows developers to delay gallery initialization for performance tuning.
		 *
		 * @hook wc_gallery_init_delay
		 * @param {int} $delay_ms Delay in milliseconds (default: 0)
		 * @return {int} Modified delay
		 *
		 * @example
		 * add_filter( 'wc_gallery_init_delay', function() {
		 *     return 500; // Delay by 500ms for performance
		 * });
		 */
		apply_filters( 'wc_gallery_init_delay', 0 );

		/**
		 * Filter: Hydration config
		 *
		 * Allows developers to customize hydration behavior.
		 *
		 * @hook wc_gallery_hydration_config
		 * @param {array} $config Hydration configuration
		 * @return {array} Modified configuration
		 */
		apply_filters( 'wc_gallery_hydration_config', [] );

		/**
		 * CACHING HOOKS
		 * ==============
		 */

		/**
		 * Filter: Cache TTL for gallery metadata
		 *
		 * Allows developers to customize cache duration.
		 *
		 * @hook wc_gallery_cache_ttl
		 * @param {int} $ttl Cache time-to-live in seconds (default: 12 hours)
		 * @return {int} Modified TTL
		 */
		apply_filters( 'wc_gallery_cache_ttl', WC_GALLERY_CACHE_TTL );

		/**
		 * ASSET LOADING HOOKS
		 * ====================
		 */

		/**
		 * Filter: Conditionally disable frontend assets
		 *
		 * Allows developers to disable gallery assets on specific pages.
		 *
		 * @hook wc_gallery_load_frontend_assets
		 * @param {bool} $should_load Whether to load assets (default: true)
		 * @return {bool} Modified flag
		 */
		apply_filters( 'wc_gallery_load_frontend_assets', true );
	}
}
