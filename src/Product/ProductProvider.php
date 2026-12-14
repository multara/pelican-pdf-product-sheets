<?php
namespace Pelican\Product;

use Pelican\Api\ProductSheetContext;
use Pelican\Core\Input;
use Pelican\Core\Settings;
use Pelican\Security\PrintMarkup;
use WC_Product;
use WC_Product_Attribute;
use WC_Tax;

final class ProductProvider {
	public function storefront_is_public(): bool {
		return 'yes' !== get_option( 'woocommerce_coming_soon' );
	}

	public function eligible_product( int $id ): ?WC_Product {
		if ( $id < 1 ) {
			return null;
		}

		$post = get_post( $id );
		if ( ! $post || 'product' !== $post->post_type || 'publish' !== $post->post_status || '' !== $post->post_password || ! is_post_publicly_viewable( $post ) ) {
			return null;
		}
		$product = wc_get_product( $id );
		if ( ! $product instanceof WC_Product || ! $product->is_type( array( 'simple', 'variable' ) ) || ! in_array( $product->get_catalog_visibility( 'edit' ), array( 'visible', 'catalog', 'search' ), true ) ) {
			return null;
		}
		if ( 'yes' === get_option( 'woocommerce_hide_out_of_stock_items' ) && 'outofstock' === $product->get_stock_status( 'edit' ) ) {
			return null;
		}
		// The PDF has no catalog/search query context. The core visibility rules above
		// apply in either context, and extensions can further restrict access.
		// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Apply WooCommerce's existing visibility contract.
		return apply_filters( 'woocommerce_product_is_visible', true, $id ) ? $product : null;
	}

	public function context( int $id, array $settings ): ?ProductSheetContext {
		$product = $this->eligible_product( $id );
		if ( null === $product ) {
			return null;
		}

		$short = $settings['fields']['description'] ? $this->description( $product->get_short_description( 'edit' ), 6000 ) : '';
		$full  = $settings['fields']['description'] ? $this->description( $product->get_description( 'edit' ), 32000 ) : '';

		// A variable parent's stored price can reflect a child that is unavailable on the storefront.
		$price   = $settings['fields']['price'] && $product->is_type( 'simple' ) ? $product->get_price( 'edit' ) : '';
		$regular = '' !== $price ? $product->get_regular_price( 'edit' ) : '';
		$on_sale = is_numeric( $price ) && is_numeric( $regular ) && $product->is_on_sale( 'edit' ) && (float) $price < (float) $regular;

		$contact   = implode( "\n", array( $settings['address'], $settings['contact_email'], $settings['phone'], $settings['contact'] ) );
		$permalink = get_permalink( $id );
		$data      = array(
			'title'                  => $this->plain( $product->get_name( 'edit' ), 250 ),
			'price'                  => $this->price( $product, $price ),
			'regular_price'          => $on_sale ? $this->price( $product, $regular ) : '',
			'sku'                    => $this->plain( $product->get_sku( 'edit' ), 120 ),
			'description_html'       => '' !== $full ? $full : $short,
			'short_description_html' => '' !== $full && $short !== $full ? $short : '',
			'attributes'             => $settings['fields']['attributes'] ? $this->attributes( $product ) : array(),
			'dimensions'             => $product->has_dimensions() ? $this->plain( wc_format_dimensions( $product->get_dimensions( false ) ), 120 ) : '',
			'weight'                 => $product->has_weight() ? $this->plain( wc_format_weight( $product->get_weight( 'edit' ) ), 120 ) : '',
			'url'                    => is_string( $permalink ) && in_array( wp_parse_url( $permalink, PHP_URL_SCHEME ), array( 'http', 'https' ), true ) ? esc_url_raw( $permalink, array( 'http', 'https' ) ) : '',
			'image_attachment_id'    => Input::id( $product->get_image_id( 'edit' ) ),
			'logo_attachment_id'     => $settings['logo_id'],
			'store_name'             => '' !== $settings['company_name'] ? $settings['company_name'] : $this->plain( get_bloginfo( 'name' ), 120 ),
			'store_contact'          => array_values( array_filter( array_map( 'trim', explode( "\n", $contact ) ), 'strlen' ) ),
			'store_website'          => $settings['website'],
			'store_footer'           => $settings['footer'],
		);
		foreach ( Settings::PDF_FIELDS as $field => $empty_values ) {
			if ( ! $settings['fields'][ $field ] ) {
				$data = $empty_values + $data;
			}
		}

		$extra         = apply_filters( 'pelican_product_sheet_extra_data', array(), new ProductSheetContext( $id, $data ) );
		$json          = wp_json_encode( is_array( $extra ) ? $extra : array(), 0, 8 );
		$data['extra'] = is_string( $json ) && strlen( $json ) <= 8192 ? json_decode( $json, true, 8 ) : array();

		return new ProductSheetContext( $id, $data );
	}

	private function description( string $description, int $limit ): string {
		$html = PrintMarkup::sanitize( wpautop( strip_shortcodes( mb_strcut( $description, 0, $limit, 'UTF-8' ) ) ) );
		return '' === $this->plain( $html, 1 ) ? '' : $html;
	}

	private function price( WC_Product $product, string $price ): string {
		if ( ! is_numeric( $price ) || ! is_finite( (float) $price ) ) {
			return '';
		}
		$price = (float) $price;
		$incl  = wc_prices_include_tax();
		$show  = 'incl' === get_option( 'woocommerce_tax_display_shop' );
		if ( wc_tax_enabled() && 'taxable' === $product->get_tax_status( 'edit' ) && $incl !== $show ) {
			$taxes  = WC_Tax::calc_tax( $price, WC_Tax::get_base_tax_rates( $product->get_tax_class( 'edit' ) ), $incl );
			$tax    = array_sum( 'yes' === get_option( 'woocommerce_tax_round_at_subtotal' ) ? $taxes : array_map( 'wc_round_tax_total', $taxes ) );
			$price += $show ? $tax : -$tax;
		}
		return $this->plain( wc_price( $price, array( 'currency' => get_option( 'woocommerce_currency' ) ) ), 120 );
	}

	private function attributes( WC_Product $product ): array {
		$rows = array();
		foreach ( $product->get_attributes( 'edit' ) as $attribute ) {
			if ( ! $attribute instanceof WC_Product_Attribute || ! $attribute->get_visible() ) {
				continue;
			}
			$values = $attribute->is_taxonomy()
				? wc_get_product_terms(
					$product->get_id(),
					$attribute->get_name(),
					array(
						'fields' => 'names',
						'number' => 30,
					)
				)
				: $attribute->get_options();
			if ( ! is_array( $values ) || ! $values ) {
				continue;
			}
			$row = array(
				'label' => $this->plain( wc_attribute_label( $attribute->get_name(), $product ), 120 ),
				'value' => $this->plain( implode( ', ', array_slice( $values, 0, 30 ) ), 500 ),
			);
			if ( '' === $row['label'] || '' === $row['value'] ) {
				continue;
			}
			$rows[] = $row;
			if ( count( $rows ) >= 30 ) {
				break;
			}
		}
		return $rows;
	}

	private function plain( string $value, int $limit ): string {
		$text = html_entity_decode( wp_strip_all_tags( $value ), ENT_QUOTES | ENT_HTML5, 'UTF-8' );
		return mb_substr( trim( $text ), 0, $limit, 'UTF-8' );
	}
}
