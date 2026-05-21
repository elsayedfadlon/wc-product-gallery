<?php
/**
 * Server-side gallery renderer
 *
 * Generates semantic HTML markup for progressive enhancement.
 * All galleries are fully functional without JavaScript.
 * Supports multiple layout strategies (single, carousel, grid).
 *
 * @package WCProductGallery\Frontend
 */

namespace WCProductGallery\Frontend;

use WCProductGallery\Core\GalleryMetadataCache;

class GalleryRenderer {
	/**
	 * Render product gallery
	 *
	 * @param int $product_id Product ID.
	 * @return string Gallery HTML markup.
	 */
	public static function render( $product_id ) {
		$gallery_data = GalleryMetadataCache::get_product_gallery( $product_id );

		if ( empty( $gallery_data['images'] ) ) {
			return self::render_empty_gallery( $product_id );
		}

		// Allow filtering of gallery data before render
		do_action( 'wc_gallery_before_render', $product_id, $gallery_data['images'] );

		$layout_type = $gallery_data['layout_type'];
		$method = "render_{$layout_type}_gallery";

		if ( ! method_exists( __CLASS__, $method ) ) {
			$method = 'render_single_gallery';
		}

		$html = call_user_func( [ __CLASS__, $method ], $gallery_data );

		// Allow filtering of rendered markup
		$html = apply_filters( 'wc_gallery_markup', $html, $product_id, $gallery_data['images'] );

		// Hook after rendering
		do_action( 'wc_gallery_after_render', $product_id, $gallery_data['images'] );

		return $html;
	}

	/**
	 * Render single image gallery
	 *
	 * Optimal for products with single or minimal images.
	 * No thumbnails, no carousel - just a prominent image.
	 *
	 * @param array $gallery_data Gallery metadata.
	 * @return string Gallery HTML.
	 */
	private static function render_single_gallery( $gallery_data ) {
		$images = $gallery_data['images'];
		$primary_image = $images[0] ?? null;

		if ( ! $primary_image ) {
			return '';
		}

		$html = sprintf(
			'<div class="wc-gallery wc-gallery--single" data-product-id="%d" data-layout="single">',
			escattr( $gallery_data['product_id'] )
		);

		$html .= sprintf(
			'<figure class="wc-gallery__main"><img src="%s" alt="%s" class="wc-gallery__image" loading="lazy" /></figure>',
			escattr( $primary_image['src'] ),
			escattr( $primary_image['alt'] )
		);

		$html .= '</div>';

		return $html;
	}

	/**
	 * Render carousel gallery
	 *
	 * Optimal for 2-5 images. Mobile-first with thumbnail navigation.
	 * JavaScript enhances with swipe and keyboard navigation.
	 *
	 * @param array $gallery_data Gallery metadata.
	 * @return string Gallery HTML.
	 */
	private static function render_carousel_gallery( $gallery_data ) {
		$images = $gallery_data['images'];
		$product_id = $gallery_data['product_id'];

		$html = sprintf(
			'<div class="wc-gallery wc-gallery--carousel" data-product-id="%d" data-layout="carousel" role="region" aria-label="%s">',
			escattr( $product_id ),
			escattr__( 'Product gallery', 'wc-product-gallery' )
		);

		// Main image area
		$html .= '<div class="wc-gallery__main">';
		$html .= sprintf(
			'<figure><img src="%s" alt="%s" class="wc-gallery__image" loading="lazy" data-image-id="%d" /></figure>',
			escattr( $images[0]['src'] ),
			escattr( $images[0]['alt'] ),
			escattr( $images[0]['id'] )
		);
		$html .= '</div>';

		// Thumbnail navigation
		if ( count( $images ) > 1 ) {
			$html .= '<div class="wc-gallery__thumbnails" role="tablist">';
			foreach ( $images as $index => $image ) {
				$is_active = $index === 0 ? 'aria-selected="true"' : 'aria-selected="false"';
				$html .= sprintf(
					'<button type="button" class="wc-gallery__thumbnail %s" data-image-id="%d" %s role="tab" aria-controls="wc-gallery-main-%d"><img src="%s" alt="%s" loading="lazy" /></button>',
					$index === 0 ? 'is-active' : '',
					escattr( $image['id'] ),
					$is_active,
					escattr( $product_id ),
					escattr( $image['thumb_src'] ),
					escattr( $image['alt'] )
				);
			}
			$html .= '</div>';
		}

		$html .= '</div>';

		return $html;
	}

	/**
	 * Render grid gallery
	 *
	 * Optimal for 6+ images. Responsive grid layout.
	 * JavaScript enhances with lightbox and virtualization for large galleries.
	 *
	 * @param array $gallery_data Gallery metadata.
	 * @return string Gallery HTML.
	 */
	private static function render_grid_gallery( $gallery_data ) {
		$images = $gallery_data['images'];
		$product_id = $gallery_data['product_id'];

		$html = sprintf(
			'<div class="wc-gallery wc-gallery--grid" data-product-id="%d" data-layout="grid" role="region" aria-label="%s">',
			escattr( $product_id ),
			escattr__( 'Product gallery', 'wc-product-gallery' )
		);

		// Main image
		$html .= '<div class="wc-gallery__main">';
		$html .= sprintf(
			'<figure id="wc-gallery-main-%d"><img src="%s" alt="%s" class="wc-gallery__image" loading="lazy" data-image-id="%d" /></figure>',
			escattr( $product_id ),
			escattr( $images[0]['src'] ),
			escattr( $images[0]['alt'] ),
			escattr( $images[0]['id'] )
		);
		$html .= '</div>';

		// Grid thumbnails
		$html .= '<div class="wc-gallery__grid" role="tablist" aria-label="' . esc_attr__( 'Image thumbnails', 'wc-product-gallery' ) . '">';
		foreach ( $images as $index => $image ) {
			$is_active = $index === 0 ? 'aria-selected="true"' : 'aria-selected="false"';
			$html .= sprintf(
				'<button type="button" class="wc-gallery__grid-item %s" data-image-id="%d" %s role="tab" aria-controls="wc-gallery-main-%d"><img src="%s" alt="%s" loading="lazy" /></button>',
				$index === 0 ? 'is-active' : '',
				escattr( $image['id'] ),
				$is_active,
				escattr( $product_id ),
				escattr( $image['thumb_src'] ),
				escattr( $image['alt'] )
			);
		}
		$html .= '</div>';

		$html .= '</div>';

		return $html;
	}

	/**
	 * Render empty gallery (fallback)
	 *
	 * @param int $product_id Product ID.
	 * @return string Empty gallery HTML.
	 */
	private static function render_empty_gallery( $product_id ) {
		return sprintf(
			'<div class="wc-gallery wc-gallery--empty" data-product-id="%d"><p>%s</p></div>',
			escattr( $product_id ),
			eschtml__( 'No product images available', 'wc-product-gallery' )
		);
	}
}
