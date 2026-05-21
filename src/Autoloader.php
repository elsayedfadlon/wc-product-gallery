<?php
/**
 * PSR-4 Autoloader for WC Product Gallery
 *
 * @package WCProductGallery
 */

namespace WCProductGallery;

class Autoloader {
	/**
	 * Register the autoloader
	 *
	 * @return void
	 */
	public static function register() {
		spl_autoload_register( [ __CLASS__, 'autoload' ] );
	}

	/**
	 * Autoload classes
	 *
	 * @param string $class The fully qualified class name.
	 * @return void
	 */
	public static function autoload( $class ) {
		$prefix = __NAMESPACE__ . '\\';

		if ( strpos( $class, $prefix ) !== 0 ) {
			return;
		}

		$relative_class = substr( $class, strlen( $prefix ) );
		$path           = WC_GALLERY_PATH . 'src/' . str_replace( '\\', '/', $relative_class ) . '.php';

		if ( file_exists( $path ) ) {
			require_once $path;
		}
	}
}
