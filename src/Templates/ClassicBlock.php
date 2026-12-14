<?php
namespace Pelican\Templates;

use Closure;
use InvalidArgumentException;
use Pelican\Api\BlockDefinitionInterface;
use Pelican\Api\ProductSheetContext;
use Pelican\Security\RasterImage;
use stdClass;

final class ClassicBlock implements BlockDefinitionInterface {
	/**
	 * @param Closure $fragment Renders normalized product data and settings.
	 * @param array<string, bool|array> $schema Boolean defaults or ordered preset lists with the default first.
	 */
	private function __construct( private readonly Closure $fragment, private readonly array $schema = array() ) {}

	public static function definitions( RasterImage $images ): array {
		$detail = array( 'showLabel' => true );

		return array(
			'pelican/store-logo'           => new self(
				static fn ( array $data, stdClass $settings ) => self::image(
					$images,
					$data['logo_attachment_id'],
					__( 'Store logo', 'pelican-pdf-product-sheets' ),
					'store-logo',
					'compact' === $settings->size ? 100 : 150,
					'compact' === $settings->size ? 28 : 44
				),
				array( 'size' => array( 'standard', 'compact' ) )
			),
			'pelican/store-contact'        => new self( self::store_contact( ... ), array( 'showStoreName' => true ) ),
			'pelican/product-title'        => new self(
				static fn ( array $data, stdClass $settings ) => '<h1 class="title-' . esc_attr( $settings->size ) . '">' .
					esc_html( '' !== $data['title'] ? $data['title'] : __( 'Product', 'pelican-pdf-product-sheets' ) ) . '</h1>',
				array( 'size' => array( 'large', 'standard' ) )
			),
			'pelican/product-image'        => new self(
				static fn ( array $data, stdClass $settings ) => self::image(
					$images,
					$data['image_attachment_id'],
					$data['title'],
					'product-image',
					'large' === $settings->size ? 400 : 310,
					'large' === $settings->size ? 214 : 170
				),
				array( 'size' => array( 'large', 'standard' ) )
			),
			'pelican/product-price'        => new self( self::price( ... ), array( 'showRegularPrice' => true ) ),
			'pelican/product-sku'          => new self(
				static fn ( array $data, stdClass $settings ) => self::detail( __( 'SKU', 'pelican-pdf-product-sheets' ), $data['sku'], $settings ),
				$detail
			),
			'pelican/product-description'  => new self(
				self::description( ... ),
				array(
					'showHeading' => true,
					'showSummary' => true,
				)
			),
			'pelican/product-attributes'   => new self(
				self::attributes( ... ),
				array(
					'density'     => array( 'comfortable', 'compact' ),
					'showHeading' => true,
				)
			),
			'pelican/product-dimensions'   => new self(
				static fn ( array $data, stdClass $settings ) => self::detail( __( 'Dimensions', 'pelican-pdf-product-sheets' ), $data['dimensions'], $settings ),
				$detail
			),
			'pelican/product-weight'       => new self(
				static fn ( array $data, stdClass $settings ) => self::detail( __( 'Weight', 'pelican-pdf-product-sheets' ), $data['weight'], $settings ),
				$detail
			),
			'pelican/product-url'          => new self(
				static fn ( array $data, stdClass $settings ) => '' !== $data['url'] ?
					'<p class="product-url"><a href="' . esc_url( $data['url'] ) . '">' .
					esc_html( 'address' === $settings->display ? $data['url'] : __( 'View product', 'pelican-pdf-product-sheets' ) ) . '</a></p>' : '',
				array( 'display' => array( 'label', 'address' ) )
			),
			'pelican/divider'              => new self(
				static fn ( array $data, stdClass $settings ) => '<div class="divider divider-' . esc_attr( $settings->weight ) . '"></div>',
				array( 'weight' => array( 'thin', 'strong' ) )
			),
			'pelican/spacer'               => new self(
				static fn ( array $data, stdClass $settings ) => '<div class="spacer" style="height:' . (int) $settings->height . 'pt"></div>',
				array( 'height' => array( 12, 4, 8, 16, 24, 32 ) )
			),
			'pelican/store-footer'         => new self(
				static fn ( array $data ) => '' !== ( $data['store_footer'] ?? '' ) ?
					'<p class="sheet-footer">' . nl2br( esc_html( $data['store_footer'] ), false ) . '</p>' : ''
			),
			// Keep the initial v1 block available to existing definitions.
			'pelican/product-measurements' => new self(
				static fn ( array $data, stdClass $settings ) =>
					self::detail( __( 'Dimensions', 'pelican-pdf-product-sheets' ), $data['dimensions'], $settings ) .
					self::detail( __( 'Weight', 'pelican-pdf-product-sheets' ), $data['weight'], $settings ),
				$detail
			),
		);
	}

	public function normalize_settings( stdClass $settings ): stdClass {
		$values = get_object_vars( $settings );
		if ( array_diff_key( $values, $this->schema ) ) {
			throw new InvalidArgumentException( 'Unknown block setting.' );
		}

		foreach ( $this->schema as $key => $rule ) {
			$options = is_array( $rule ) ? $rule : array( $rule, ! $rule );
			if ( ! array_key_exists( $key, $values ) ) {
				$values[ $key ] = $options[0];
			} elseif ( ! in_array( $values[ $key ], $options, true ) ) {
				throw new InvalidArgumentException( 'Invalid block setting value.' );
			}
		}

		return (object) $values;
	}

	public function render( ProductSheetContext $context, stdClass $settings ): string {
		return ( $this->fragment )( $context->data(), $settings );
	}

	private static function image( RasterImage $images, int $id, string $alt, string $css_class, int $max_width, int $max_height ): string {
		$image = $images->render_data( $id );
		if ( null === $image ) {
			return '';
		}
		$scale = min( 0.75, $max_width / $image['width'], $max_height / $image['height'] );
		$style = sprintf( 'width:%.2Fpt;height:%.2Fpt', $image['width'] * $scale, $image['height'] * $scale );
		return '<p class="' . esc_attr( $css_class ) . '"><img style="' . esc_attr( $style ) . '" src="' . esc_attr( $image['source'] ) . '" alt="' . esc_attr( $alt ) . '"></p>';
	}

	private static function detail( string $label, string $value, stdClass $settings ): string {
		if ( '' === $value ) {
			return '';
		}
		// phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- Public JSON setting.
		$prefix = $settings->showLabel ? '<strong>' . esc_html( $label ) . '</strong> ' : '';
		return '<p class="detail">' . $prefix . esc_html( $value ) . '</p>';
	}

	private static function store_contact( array $data, stdClass $settings ): string {
		$lines = array_map( 'esc_html', $data['store_contact'] );
		$name  = $data['store_name'] ?? '';
		// phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- Public JSON setting.
		if ( $settings->showStoreName && '' !== $name ) {
			array_unshift( $lines, '<span class="store-name">' . esc_html( $name ) . '</span>' );
		}
		$website = $data['store_website'] ?? '';
		if ( '' !== $website ) {
			$lines[] = '<a href="' . esc_url( $website ) . '">' . esc_html( $website ) . '</a>';
		}
		return $lines ? '<p class="contact">' . implode( '<br>', $lines ) . '</p>' : '';
	}

	private static function price( array $data, stdClass $settings ): string {
		if ( '' === $data['price'] ) {
			return '';
		}
		$regular = $data['regular_price'] ?? '';
		if ( '' === $regular || $regular === $data['price'] ) {
			return '<p class="price">' . esc_html( $data['price'] ) . '</p>';
		}
		$html = '<p class="price"><span class="price-label">' . esc_html__( 'Sale price', 'pelican-pdf-product-sheets' ) . '</span> ' . esc_html( $data['price'] );
		// phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- Public JSON setting.
		if ( $settings->showRegularPrice ) {
			$html .= '<br><span class="regular-price">' . esc_html__( 'Regular price', 'pelican-pdf-product-sheets' ) . ' <del>' . esc_html( $regular ) . '</del></span>';
		}
		return $html . '</p>';
	}

	private static function description( array $data, stdClass $settings ): string {
		if ( '' === $data['description_html'] ) {
			return '';
		}
		// phpcs:disable WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- Public JSON settings.
		$heading = $settings->showHeading ? '<h2>' . esc_html__( 'Description', 'pelican-pdf-product-sheets' ) . '</h2>' : '';
		$summary = $settings->showSummary ? ( $data['short_description_html'] ?? '' ) : '';
		// phpcs:enable
		return '<div class="description">' . $heading . ( '' !== $summary ? '<div class="summary">' . $summary . '</div>' : '' ) . $data['description_html'] . '</div>';
	}

	private static function attributes( array $data, stdClass $settings ): string {
		if ( ! $data['attributes'] ) {
			return '';
		}
		// phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- Public JSON setting.
		$html  = $settings->showHeading ? '<h2>' . esc_html__( 'Specifications', 'pelican-pdf-product-sheets' ) . '</h2>' : '';
		$html .= '<table class="attributes attributes-' . esc_attr( $settings->density ) . '"><thead><tr><th scope="col">' .
			esc_html__( 'Attribute', 'pelican-pdf-product-sheets' ) . '</th><th scope="col">' .
			esc_html__( 'Value', 'pelican-pdf-product-sheets' ) . '</th></tr></thead><tbody>';
		foreach ( $data['attributes'] as $attribute ) {
			$html .= '<tr><th scope="row">' . esc_html( $attribute['label'] ) . '</th><td>' . esc_html( $attribute['value'] ) . '</td></tr>';
		}
		return $html . '</tbody></table>';
	}
}
