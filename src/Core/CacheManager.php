<?php
/**
 * Cache management for gallery metadata
 *
 * Implements dual-layer caching (object cache + transients) to minimize database
 * queries and provide fallback persistence when object cache is unavailable.
 *
 * @package WCProductGallery\Core
 */

namespace WCProductGallery\Core;

class CacheManager {
	/**
	 * Get cached data with fallback to database
	 *
	 * @param string $key Cache key.
	 * @param callable $fallback Callable to fetch data if cache miss.
	 * @param int $ttl Time-to-live in seconds (default: 12 hours).
	 * @return mixed Cached or freshly fetched data.
	 */
	public static function get_or_fetch( $key, $fallback, $ttl = WC_GALLERY_CACHE_TTL ) {
		$cache_key = WC_GALLERY_CACHE_KEY_PREFIX . $key;

		// Try object cache first (fastest)
		$cached = wp_cache_get( $cache_key );
		if ( false !== $cached ) {
			return $cached;
		}

		// Try persistent transients (fallback)
		$transient = get_transient( $cache_key );
		if ( false !== $transient ) {
			// Promote back to object cache
			wp_cache_set( $cache_key, $transient, '', $ttl );
			return $transient;
		}

		// Cache miss - fetch fresh data
		$data = call_user_func( $fallback );

		// Store in both layers
		wp_cache_set( $cache_key, $data, '', $ttl );
		set_transient( $cache_key, $data, $ttl );

		return $data;
	}

	/**
	 * Invalidate cache entry
	 *
	 * @param string $key Cache key.
	 * @return void
	 */
	public static function invalidate( $key ) {
		$cache_key = WC_GALLERY_CACHE_KEY_PREFIX . $key;
		wp_cache_delete( $cache_key );
		delete_transient( $cache_key );
	}

	/**
	 * Clear all gallery cache
	 *
	 * @return void
	 */
	public static function flush() {
		global $wpdb;

		// Clear object cache
		wp_cache_flush();

		// Clear transients matching pattern
		$wpdb->query(
			$wpdb->prepare(
				"DELETE FROM {$wpdb->options} WHERE option_name LIKE %s",
				'%transient_' . WC_GALLERY_CACHE_KEY_PREFIX . '%'
			)
		);
	}
}
