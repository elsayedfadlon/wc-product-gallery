<?php
/**
 * Main plugin bootstrap coordinator
 *
 * Orchestrates initialization of all plugin components in dependency order.
 * Ensures safe initialization with proper lifecycle management.
 *
 * @package WCProductGallery
 */

namespace WCProductGallery;

use WCProductGallery\Frontend\AssetLoader;
use WCProductGallery\Frontend\GalleryHydrator;
use WCProductGallery\Admin\AdminAssetLoader;
use WCProductGallery\Core\HookRegistry;

class PluginBootstrap {
	/**
	 * Track initialization state
	 *
	 * @var bool
	 */
	private static $initialized = false;

	/**
	 * Initialize the plugin
	 *
	 * Loads components in dependency order:
	 * 1. Hook registry (establishes extension points)
	 * 2. Asset loader (enqueues conditional styles/scripts)
	 * 3. Gallery hydrator (enables frontend runtime)
	 * 4. Admin asset loader (plugin admin pages only)
	 *
	 * @return void
	 */
	public function initialize() {
		// Prevent double-initialization
		if ( self::$initialized ) {
			return;
		}

		self::$initialized = true;

		// 1. Register hooks first (establish extension points)
		HookRegistry::register();

		// 2. Load frontend assets (conditional)
		$frontend_loader = new AssetLoader();
		$frontend_loader->register();

		// 3. Initialize hydration system (enables JS runtime)
		$hydrator = new GalleryHydrator();
		$hydrator->register();

		// 4. Load admin assets (if on plugin page)
		if ( is_admin() ) {
			$admin_loader = new AdminAssetLoader();
			$admin_loader->register();
		}

		/**
		 * Allow developers to hook into plugin initialization
		 *
		 * @since 1.0.0
		 */
		do_action( 'wc_gallery_initialized' );
	}
}
