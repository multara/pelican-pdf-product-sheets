<?php
/**
 * Generate PDF fixtures in a dedicated WordPress installation.
 *
 * Usage: php tests/woocommerce-fixtures.php /path/to/test-wordpress /path/to/output
 * The test install must define PELICAN_PHASE2_FIXTURE in wp-config.php.
 */

if ( 'cli' !== PHP_SAPI || 3 !== $argc ) {
	exit( "Provide the fixture WordPress root and an existing output directory.\n" );
}
require rtrim( $argv[1], '/\\' ) . '/wp-load.php';
if ( ! defined( 'PELICAN_PHASE2_FIXTURE' ) || true !== PELICAN_PHASE2_FIXTURE ) {
	throw new RuntimeException( 'Use a dedicated test site with PELICAN_PHASE2_FIXTURE enabled.' );
}
require_once ABSPATH . 'wp-admin/includes/plugin.php';

foreach ( array( 'woocommerce/woocommerce.php', 'pelican-pdf-product-sheets/pelican-pdf-product-sheets.php' ) as $plugin ) {
	$activation = activate_plugin( $plugin );
	if ( is_wp_error( $activation ) ) {
		throw new RuntimeException( $activation->get_error_message() );
	}
}

/**
 * Save a real test attachment through WordPress.
 */
function fixture_image( string $name, int $width, int $height, int $parent = 0 ): int {
	$canvas = imagecreatetruecolor( $width, $height );
	imagefill( $canvas, 0, 0, imagecolorallocate( $canvas, 28, 83, 103 ) );
	imagefilledrectangle( $canvas, (int) ( $width / 5 ), (int) ( $height / 5 ), (int) ( $width * .8 ), (int) ( $height * .8 ), imagecolorallocate( $canvas, 228, 182, 96 ) );
	ob_start();
	imagepng( $canvas );
	$png = ob_get_clean();
	$uploaded = wp_upload_bits( $name . '.png', null, $png );
	if ( $uploaded['error'] ) {
		throw new RuntimeException( $uploaded['error'] );
	}
	$id = wp_insert_attachment( array( 'post_title' => $name, 'post_mime_type' => 'image/png' ), $uploaded['file'], $parent, true );
	if ( is_wp_error( $id ) ) {
		throw new RuntimeException( $id->get_error_message() );
	}
	return $id;
}

/**
 * Save a simple product through WooCommerce CRUD.
 */
function fixture_product( string $title, array $props = array() ): WC_Product_Simple {
	$product = new WC_Product_Simple();
	$result  = $product->set_props( $props + array( 'name' => $title, 'status' => 'publish' ) );
	if ( is_wp_error( $result ) ) {
		throw new RuntimeException( $result->get_error_message() );
	}
	$product->save();
	return $product;
}

if ( ! class_exists( WC_Product_Simple::class ) || ! class_exists( Pelican\Core\Settings::class ) ) {
	throw new RuntimeException( 'Run the fixture script again after plugin activation.' );
}

update_option( 'blogname', 'Alder Supply' );
update_option( 'woocommerce_coming_soon', 'no' );
update_option( 'woocommerce_currency', 'EUR' );
update_option( 'woocommerce_price_thousand_sep', ' ' );
update_option( 'woocommerce_price_decimal_sep', ',' );
update_option( 'woocommerce_currency_pos', 'right_space' );
update_option( 'woocommerce_default_country', 'UA' );
update_option( 'woocommerce_calc_taxes', 'yes' );
update_option( 'woocommerce_prices_include_tax', 'no' );
update_option( 'woocommerce_tax_display_shop', 'incl' );
update_option( 'woocommerce_hide_out_of_stock_items', 'yes' );
if ( ! WC_Tax::get_base_tax_rates() ) {
	WC_Tax::_insert_tax_rate( array( 'tax_rate_country' => 'UA', 'tax_rate' => '20.0000', 'tax_rate_name' => 'Fixture VAT', 'tax_rate_shipping' => 1 ) );
}

$attributes = array();
foreach ( range( 1, 29 ) as $index ) {
	$attribute = new WC_Product_Attribute();
	$attribute->set_name( sprintf( 'Характеристика %02d', $index ) );
	$attribute->set_options( array( str_repeat( 'Міцна сталь, синє покриття. ', 9 ) ) );
	$attribute->set_position( $index );
	$attribute->set_visible( true );
	$attributes[] = $attribute;
}
$taxonomy = 'pa_pelican_fixture';
$attribute_id = wc_attribute_taxonomy_id_by_name( $taxonomy );
if ( ! $attribute_id ) {
	$attribute_id = wc_create_attribute( array( 'name' => 'Характеристика 30', 'slug' => 'pelican_fixture' ) );
}
if ( is_wp_error( $attribute_id ) ) {
	throw new RuntimeException( $attribute_id->get_error_message() );
}
if ( ! taxonomy_exists( $taxonomy ) ) {
	register_taxonomy( $taxonomy, 'product' );
}
$term = term_exists( 'Глобальна характеристика', $taxonomy ) ?: wp_insert_term( 'Глобальна характеристика', $taxonomy );
if ( is_wp_error( $term ) ) {
	throw new RuntimeException( $term->get_error_message() );
}
$global = new WC_Product_Attribute();
$global->set_id( $attribute_id );
$global->set_name( $taxonomy );
$global->set_options( array( (int) $term['term_id'] ) );
$global->set_position( 30 );
$global->set_visible( true );
$attributes[] = $global;

$hidden = new WC_Product_Attribute();
$hidden->set_name( 'Hidden fixture attribute' );
$hidden->set_options( array( 'PRIVATE ATTRIBUTE SENTINEL' ) );
$hidden->set_visible( false );
$attributes[] = $hidden;

$paragraphs = array();
foreach ( range( 1, 32 ) as $index ) {
	$paragraphs[] = '<p><strong>Розділ ' . $index . '.</strong> ' . str_repeat( 'Цей виріб підходить для щоденного використання. Размеры указаны в спецификации. ', 4 ) . '</p>';
}
$long = fixture_product(
	'Друкована картка товару',
	array(
		'description'       => implode( '', $paragraphs ) . '<p>КІНЕЦЬ ОПИСУ</p>',
		'short_description' => 'Короткий опис: сталевий виріб.',
		'sku'               => 'PEL-CYR-' . bin2hex( random_bytes( 3 ) ),
		'regular_price'     => '125',
		'sale_price'        => '95',
		'price'             => '95',
		'length'            => '25',
		'width'             => '14',
		'height'            => '10',
		'weight'            => '1.2',
		'attributes'        => $attributes,
	)
);
update_post_meta( $long->get_id(), '_pelican_private_fixture', 'PRIVATE METADATA SENTINEL' );
$long->set_image_id( fixture_image( 'catalog-image', 2500, 1600, $long->get_id() ) );
$long->save();

$retail_attributes = array();
foreach ( array( 'Frame' => 'Powder-coated steel', 'Upholstery' => 'Woven fabric', 'Assembly' => 'Required' ) as $label => $value ) {
	$attribute = new WC_Product_Attribute();
	$attribute->set_name( $label );
	$attribute->set_options( array( $value ) );
	$attribute->set_position( count( $retail_attributes ) );
	$attribute->set_visible( true );
	$retail_attributes[] = $attribute;
}
$retail = fixture_product(
	'Alder Studio Chair',
	array(
		'description'   => 'A compact side chair with a curved back and upholstered seat. The powder-coated frame is suitable for dining rooms, workspaces and reception areas.',
		'sku'           => 'PEL-ALDER-' . bin2hex( random_bytes( 3 ) ),
		'regular_price' => '150',
		'price'         => '150',
		'length'        => '21',
		'width'         => '19',
		'height'        => '31',
		'weight'        => '14',
		'attributes'    => $retail_attributes,
	)
);
$retail->set_image_id( fixture_image( 'retail-image', 1200, 760, $retail->get_id() ) );
$retail->save();

$draft = fixture_product( 'Draft fixture', array( 'status' => 'draft' ) );
$oversize = fixture_product( 'Oversized image fixture', array( 'image_id' => fixture_image( 'oversize', 4100, 4 ) ) );
$private_media = fixture_product( 'Private attachment fixture', array( 'image_id' => fixture_image( 'private-image', 40, 40, $draft->get_id() ) ) );
$minimal = fixture_product( 'Minimal product' );
$zero = fixture_product( 'Free product', array( 'regular_price' => '0', 'price' => '0' ) );
$hidden_product = fixture_product( 'Hidden product', array( 'catalog_visibility' => 'hidden' ) );
$stock = fixture_product( 'Out of stock', array( 'stock_status' => 'outofstock' ) );
$protected = fixture_product( 'Protected product' );
wp_update_post( array( 'ID' => $protected->get_id(), 'post_password' => 'fixture-only' ) );

$fixtures = array(
	'a4-cyrillic-sale' => $long,
	'letter-cyrillic-sale' => $long,
	'a4-retail' => $retail,
	'a4-minimal' => $minimal,
	'a4-zero' => $zero,
	'a4-oversized-image' => $oversize,
	'a4-private-image' => $private_media,
	'a4-hidden' => $hidden_product,
	'a4-draft' => $draft,
	'a4-protected' => $protected,
	'a4-out-of-stock' => $stock,
);
$logo = fixture_image( 'store-logo', 420, 140 );
$output = rtrim( $argv[2], '/\\' );
foreach ( $fixtures as $name => $product ) {
	update_option( 'woocommerce_currency', 'a4-zero' === $name ? 'JPY' : ( 'a4-retail' === $name ? 'USD' : 'EUR' ) );
	$letter = str_starts_with( $name, 'letter-' );
	$has_images = 'a4-retail' === $name || str_ends_with( $name, 'cyrillic-sale' );
	update_option(
		Pelican\Core\Settings::OPTION,
		array(
			'paper' => $letter ? 'letter' : 'a4',
			'margin_vertical' => $letter ? 62 : 38,
			'margin_horizontal' => $letter ? 68 : 44,
			'logo_id' => $has_images ? $logo : 0,
			'contact' => "Київ, Україна\nsales@example.test",
		)
	);

	$eligible = in_array( $name, array( 'a4-hidden', 'a4-draft', 'a4-protected', 'a4-out-of-stock' ), true ) ? 404 : 200;
	$url = Pelican\Frontend\PdfResponse::url( $product->get_id() );
	$headers = array();
	$request = curl_init( $url );
	curl_setopt_array(
		$request,
		array(
			CURLOPT_RETURNTRANSFER => true,
			CURLOPT_TIMEOUT => 20,
			CURLOPT_HEADERFUNCTION => static function ( $handle, string $line ) use ( &$headers ): int {
				$field = explode( ':', $line, 2 );
				if ( 2 === count( $field ) ) {
					$headers[ strtolower( $field[0] ) ] = trim( $field[1] );
				}
				return strlen( $line );
			},
		)
	);
	$pdf  = curl_exec( $request );
	$code = curl_getinfo( $request, CURLINFO_RESPONSE_CODE );
	curl_close( $request );
	if ( $eligible !== $code || ! is_string( $pdf ) ) {
		throw new RuntimeException( "Unexpected HTTP status $code for $name (expected $eligible)." );
	}
	if ( 200 === $code ) {
		if ( ! str_starts_with( $pdf, '%PDF-' ) ||
			'application/pdf' !== ( $headers['content-type'] ?? '' ) ||
			'nosniff' !== ( $headers['x-content-type-options'] ?? '' ) ||
			! str_contains( $headers['cache-control'] ?? '', 'no-store' ) ||
			! str_contains( $headers['content-disposition'] ?? '', "filename*=UTF-8''" )
		) {
			throw new RuntimeException( "Invalid response headers or body for $name." );
		}
		$embedded_images = substr_count( $pdf, '/Subtype /Image' );
		$expected_images = $has_images ? 2 : 0;
		if ( $expected_images !== $embedded_images ) {
			throw new RuntimeException( "Unexpected embedded image count for $name: $embedded_images (expected $expected_images)." );
		}
		file_put_contents( "$output/$name.pdf", $pdf );
	}
	printf( "%d %s (%d bytes)\n", $code, $name, strlen( $pdf ) );
}
