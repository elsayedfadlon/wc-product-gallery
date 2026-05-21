<?php
/**
 * Gallery metadata cache system
 *
 * Caches product image data and metadata to prevent repeated queries.
 * Auto-detects gallery type based on image count and provides variation mapping.
 *
 * @package WCProductGallery\Core
 */

namespace WCProductGallery\Core;

class GalleryMetadataCache {
	/**
	 * Get gallery metadata for a product
	 *
	 * Caches all product image metadata including variation mappings.
	 *
	 * @param int $product_id Product ID.
	 * @return array Gallery metadata with images and layout info.
	 */
	public static function get_product_gallery( $product_id ) {
		return CacheManager::get_or_fetch(
			"product_{$product_id}",
			function() use ( $product_id ) {
				return self::build_gallery_metadata( $product_id );
			}
		);
	}

	/**
	 * Build gallery metadata from product
	 *
	 * @param int $product_id Product ID.
	 * @return array Gallery metadata.
	 */
	private static function build_gallery_metadata( $product_id ) {
		$product = wc_get_product( $product_id );

		if ( ! $product ) {
			return self::get_empty_gallery();
		}

		$images = self::get_product_images( $product );
		$layout_type = self::detect_layout_type( count( $images ) );

		return [
			'product_id' => $product_id,
			'images' => $images,
			'layout_type' => $layout_type,
			'image_count' => count( $images ),
			'has_variations' => $product->is_type( 'variable' ),
			'variation_images' => self::get_variation_images( $product ),
			'cached_at' => time(),
		];
	}

	/**
	 * Get all product images with metadata
	 *
	 * @param \WC_Product $product WooCommerce product object.
	 * @return array Array of image data.
	 */
	private static function get_product_images( $product ) {
		$images = [];

		// Featured image first
		if ( has_post_thumbnail( $product->get_id() ) ) {
			$images[] = self::build_image_data(
				get_post_thumbnail_id( $product->get_id() ),
				is_a( $product, '\WC_Product_Variable' )
			);
		}

		// Gallery images
		$gallery_ids = $product->get_gallery_image_ids();
		foreach ( $gallery_ids as $image_id ) {
			$images[] = self::build_image_data( $image_id, is_a( $product, '\WC_Product_Variable' ) );
		}

		return $images;
	}

	/**
	 * Build individual image data
	 *
	 * @param int $image_id Attachment ID.
	 * @param bool $is_variable Is variable product.
	 * @return array Image data.
	 */
	private static function build_image_data( $image_id, $is_variable = false ) {
		return [
			'id' => $image_id,
			'alt' => get_post_meta( $image_id, '_wp_attachment_image_alt', true ),
			'title' => get_the_title( $image_id ),
			'src' => wp_get_attachment_image_url( $image_id, 'full' ),
			'thumb_src' => wp_get_attachment_image_url( $image_id, 'woocommerce_thumbnail' ),
		];
	}

	/**
	 * Get variation to image mappings
	 *
	 * Maps variation IDs to their associated images (from variable product attributes).
	 *
	 * @param \WC_Product $product WooCommerce product object.
	 * @return array Variation ID to image ID mappings.
	 */
	private static function get_variation_images( $product ) {
		if ( ! is_a( $product, '\WC_Product_Variable' ) ) {
			return [];
		}

		$variation_images = [];
		$variations = $product->get_children();

		foreach ( $variations as $variation_id ) {
			$variation = wc_get_product( $variation_id );
			if ( ! $variation ) {
				continue;
			}

			$image_id = $variation->get_image_id();
			if ( $image_id ) {
				$variation_images[ $variation_id ] = $image_id;
			}
		}

		return $variation_images;
	}

	/**
	 * Auto-detect gallery layout type based on image count
	 *
	 * - Single image: 'single' layout
	 * - 2-5 images: 'carousel' layout (optimized for mobile)
	 * - 6+ images: 'grid' layout (optimized for browsing)
	 *
	 * @param int $image_count Number of images.
	 * @return string Layout type: 'single', 'carousel', or 'grid'.
	 */
	private static function detect_layout_type( $image_count ) {
		// Allow override via filter
		return apply_filters(
			'wc_gallery_layout_type',
			match ( true ) {
				$image_count === 1 => 'single',
				$image_count <= 5 => 'carousel',
				default => 'grid',
			},
			gettype( $image_count ) . ':' . $image_count
		);
	}

	/**
	 * Get empty gallery structure
	 *
	 * @return array Empty gallery data.
	 */
	private static function get_empty_gallery() {
		return [
			'images' => [],
			'layout_type' => 'single',
			'image_count' => 0,
			'has_variations' => false,
			'variation_images' => [],
		];
	}

	/**
	 * Invalidate gallery cache for product
	 *
	 * Should be called when product images are updated.
	 *
	 * @param int $product_id Product ID.
	 * @return void
	 */
	public static function invalidate( $product_id ) {
		CacheManager::invalidate( "product_{$product_id}" );
	}
}
