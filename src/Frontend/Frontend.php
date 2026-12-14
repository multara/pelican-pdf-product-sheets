<?php
namespace Pelican\Frontend;

use Pelican\Core\Input;
use Pelican\Core\Settings;
use Pelican\Product\ProductProvider;
use WP_Block;

final class Frontend {
	private bool $placed     = false;
	private string $position = 'after-cart';

	public function __construct( private readonly Settings $settings, private readonly ProductProvider $products ) {}

	public function register( string $root, string $url ): void {
		add_action( 'wp', $this->register_automatic( ... ) );
		add_shortcode( 'pelican_pdf', $this->shortcode( ... ) );
		add_shortcode( 'pelican_download', $this->shortcode( ... ) );

		wp_register_script(
			'pelican-pdf-product-sheets-editor',
			$url . 'blocks/download/editor.js',
			array( 'wp-blocks', 'wp-block-editor', 'wp-components', 'wp-element', 'wp-i18n', 'wp-server-side-render' ),
			'1.0.0',
			true
		);
		wp_set_script_translations( 'pelican-pdf-product-sheets-editor', 'pelican-pdf-product-sheets' );
		register_block_type( $root . '/blocks/download', array( 'render_callback' => $this->block( ... ) ) );
	}

	public function register_automatic(): void {
		if ( ! is_singular( 'product' ) ) {
			return;
		}
		$settings = $this->settings->get();
		if ( ! $settings['automatic'] ) {
			return;
		}

		$this->position = $settings['position'];

		list( $hook, $priority ) = Settings::POSITIONS[ $this->position ];
		add_action( $hook, $this->automatic( ... ), $priority );

		$anchors = 'before-tabs' === $this->position
			? array( 'woocommerce/product-details' )
			: array( 'woocommerce/add-to-cart-form', 'woocommerce/add-to-cart-with-options' );
		foreach ( $anchors as $anchor ) {
			add_filter( 'render_block_' . $anchor, $this->automatic_block( ... ), 10, 3 );
		}
	}

	public function automatic(): void {
		// WooCommerce replays classic hooks on native block templates. Use the block anchors there.
		if ( doing_filter( 'render_block' ) || ! is_singular( 'product' ) || get_the_ID() !== get_queried_object_id() ) {
			return;
		}
		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- The link builder escapes its markup.
		echo $this->automatic_link( get_queried_object_id() );
	}

	public function automatic_block( string $content, array $parsed, WP_Block $block ): string {
		$id = get_queried_object_id();
		if ( ! is_singular( 'product' ) || Input::id( $block->context['postId'] ?? $id ) !== $id ) {
			return $content;
		}

		$link = $this->automatic_link( $id );
		return 'after-cart' === $this->position ? $content . $link : $link . $content;
	}

	private function automatic_link( int $id ): string {
		if ( $this->placed ) {
			return '';
		}
		$link         = $this->link( $id );
		$this->placed = '' !== $link;
		return $this->placed ? '<div class="pelican-download-placement">' . $link . '</div>' : '';
	}

	public function shortcode( array|string $attributes = array() ): string {
		$attributes = is_array( $attributes ) ? $attributes : array();
		$id         = array_key_exists( 'product_id', $attributes ) ? Input::id( $attributes['product_id'] ) : $this->current_product();
		return $this->link( $id, $attributes['label'] ?? '' );
	}

	public function block( array $attributes, string $content, WP_Block $block ): string {
		$explicit = $attributes['productId'] ?? 0;
		$id       = 0 !== $explicit ? Input::id( $explicit ) : Input::id( $block->context['postId'] ?? $this->current_product() );
		$link     = $this->link( $id, $attributes['label'] ?? '' );
		if ( '' === $link ) {
			return '';
		}

		$alignment = $attributes['textAlign'] ?? '';
		$wrapper   = in_array( $alignment, array( 'left', 'center', 'right' ), true )
			? array( 'style' => 'text-align:' . $alignment )
			: array();
		return '<div ' . get_block_wrapper_attributes( $wrapper ) . '>' . $link . '</div>';
	}

	private function current_product(): int {
		$id = get_the_ID();
		if ( $id && 'product' === get_post_type( $id ) ) {
			return $id;
		}
		return is_singular( 'product' ) ? get_queried_object_id() : 0;
	}

	private function link( int $product_id, mixed $custom_label = '' ): string {
		if ( ! $this->products->storefront_is_public() || null === $this->products->eligible_product( $product_id ) ) {
			return '';
		}
		$label = is_string( $custom_label ) ? sanitize_text_field( $custom_label ) : '';
		$label = mb_substr( $label, 0, Settings::TEXT_LIMITS['button_label'], 'UTF-8' );
		if ( '' === $label ) {
			$label = $this->settings->get()['button_label'];
		}
		return sprintf(
			'<a class="button wp-element-button pelican-download" href="%s">%s</a>',
			esc_url( PdfResponse::url( $product_id ) ),
			esc_html( '' !== $label ? $label : __( 'Download product sheet (PDF)', 'pelican-pdf-product-sheets' ) )
		);
	}
}
