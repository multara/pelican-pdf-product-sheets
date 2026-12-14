<?php
/**
 * Exercise storefront entry points on the disposable WooCommerce site.
 *
 * Usage: php tests/storefront-workflows.php /path/to/fixture-wordpress
 */
use Pelican\Core\Settings;
use Pelican\Frontend\DownloadLimit;
use Pelican\Frontend\PdfResponse;
use Pelican\Product\ProductProvider;

if ( 'cli' !== PHP_SAPI || 2 !== $argc ) {
	throw new RuntimeException( 'Provide the fixture WordPress root.' );
}
require rtrim( $argv[1], '/\\' ) . '/wp-load.php';
if ( ! defined( 'PELICAN_PHASE2_FIXTURE' ) || true !== PELICAN_PHASE2_FIXTURE ) {
	throw new RuntimeException( 'Use the isolated test site.' );
}

function verify_storefront( bool $condition, string $message ): void {
	if ( ! $condition ) {
		throw new RuntimeException( $message );
	}
}

function storefront_request( string $url, string $cookie = '', string $method = 'GET', string $nonce = '' ): array {
	$request = curl_init( $url );
	curl_setopt_array(
		$request,
		array(
			CURLOPT_RETURNTRANSFER => true,
			CURLOPT_HEADER         => true,
			CURLOPT_COOKIE         => $cookie,
			CURLOPT_CUSTOMREQUEST  => $method,
			CURLOPT_HTTPHEADER     => $nonce ? array( 'X-WP-Nonce: ' . $nonce ) : array(),
			CURLOPT_TIMEOUT        => 20,
		)
	);
	$response = curl_exec( $request );
	verify_storefront( is_string( $response ), 'HTTP request failed for ' . $url );
	$size = curl_getinfo( $request, CURLINFO_HEADER_SIZE );
	return array( curl_getinfo( $request, CURLINFO_RESPONSE_CODE ), substr( $response, 0, $size ), substr( $response, $size ) );
}

function storefront_cookie( int $id ): string {
	wp_set_current_user( $id );
	$expiry = time() + 600;
	$token  = WP_Session_Tokens::get_instance( $id )->create( $expiry );
	$_COOKIE[LOGGED_IN_COOKIE] = wp_generate_auth_cookie( $id, $expiry, 'logged_in', $token );
	return LOGGED_IN_COOKIE . '=' . $_COOKIE[LOGGED_IN_COOKIE];
}

update_option( 'woocommerce_coming_soon', 'no' );
$simple = new WC_Product_Simple();
$simple->set_props( array( 'name' => 'Storefront fixture', 'status' => 'publish', 'regular_price' => '15', 'description' => '[pelican_pdf label="Contextual shortcode"]' ) );
$id = $simple->save();

$variable = new WC_Product_Variable();
$variable->set_props( array( 'name' => 'Variable storefront fixture', 'status' => 'publish' ) );
$parent_id = $variable->save();
$variation = new WC_Product_Variation();
$variation->set_props( array( 'parent_id' => $parent_id, 'status' => 'publish', 'regular_price' => '25' ) );
$variation_id = $variation->save();
WC_Product_Variable::sync( $parent_id );

foreach ( array( 'draft', 'private', 'protected', 'hidden' ) as $state ) {
	$product = new WC_Product_Simple();
	$product->set_props( array( 'name' => ucfirst( $state ) . ' storefront fixture', 'status' => in_array( $state, array( 'draft', 'private' ), true ) ? $state : 'publish', 'catalog_visibility' => 'hidden' === $state ? 'hidden' : 'visible' ) );
	$blocked[ $state ] = $product->save();
}
wp_update_post( array( 'ID' => $blocked['protected'], 'post_password' => 'fixture-password' ) );

$page = wp_insert_post(
	array(
		'post_title'   => 'Manual storefront fixture',
		'post_type'    => 'page',
		'post_status'  => 'publish',
		'post_content' => '[pelican_pdf label="Unexpected implicit link"] [pelican_pdf product_id="invalid" label="Unexpected invalid link"] [pelican_pdf product_id="' . $id . '" label="Outside product"]'
			. '<!-- wp:pelican/download {"productId":' . $parent_id . ',"label":"Parent block","textAlign":"right"} /-->',
	)
);

foreach ( array( 'twentytwentyone', 'twentytwentythree' ) as $theme ) {
	verify_storefront( wp_get_theme( $theme )->exists(), 'Install ' . $theme . ' in the fixture.' );
	switch_theme( $theme );
	update_option( 'wc_blocks_use_blockified_product_grid_block_as_template', 'yes' );
	foreach ( Settings::POSITIONS as $position => $hook ) {
		update_option( Settings::OPTION, array( 'position' => $position, 'button_label' => 'Configured PDF' ) );
		list( $code, , $html ) = storefront_request( get_permalink( $id ) );
		$link = strpos( $html, '>Configured PDF</a>' );
		$cart = strpos( $html, 'class="cart' );
		if ( 'twentytwentythree' === $theme ) {
			verify_storefront( str_contains( $html, 'wp-block-add-to-cart-form' ), 'The fixture did not render the native WooCommerce product template.' );
		}
		$tabs = strpos( $html, 'woocommerce-tabs' );
		if ( false === $tabs ) {
			$tabs = strpos( $html, 'class="wp-block-woocommerce-product-details' );
		}
		verify_storefront( 200 === $code && false !== $link && 1 === substr_count( $html, '>Configured PDF</a>' ), "Expected one automatic button in $theme at $position (HTTP $code)." );
		$ordered = match ( $position ) {
			'before-cart' => false !== $cart && $link < $cart,
			'after-cart' => false !== $cart && $link > $cart,
			'before-tabs' => false !== $tabs && $link < $tabs,
		};
		verify_storefront( $ordered, "Unexpected button order in $theme at $position." );
		verify_storefront( ! str_contains( $html, 'pelican-pdf-product-sheets-editor-js' ), 'Editor script reached the storefront.' );
		echo "PASS $theme $position\n";
	}

	update_option( Settings::OPTION, array( 'automatic' => false ) );
	list( $code, , $html ) = storefront_request( get_permalink( $id ) );
	verify_storefront( 200 === $code && ! str_contains( $html, 'pelican-download-placement' ) && str_contains( $html, '>Contextual shortcode</a>' ), "Automatic toggle or implicit shortcode failed in $theme." );
	list( $code, , $html ) = storefront_request( get_permalink( $page ) );
	verify_storefront( 200 === $code && ! str_contains( $html, '>Unexpected implicit link</a>' ) && ! str_contains( $html, '>Unexpected invalid link</a>' ) && str_contains( $html, '>Outside product</a>' ) && str_contains( $html, '>Parent block</a>' ) && str_contains( $html, 'text-align:right' ), "Manual page placement failed in $theme (HTTP $code)." );
	echo "PASS $theme manual shortcode and block placements\n";
}

$customer = wp_insert_user( array( 'user_login' => 'pelican-fixture-' . wp_generate_password( 8, false ), 'user_pass' => wp_generate_password(), 'role' => 'customer' ) );
foreach ( array( '', storefront_cookie( $customer ) ) as $cookie ) {
	foreach ( array( $id, $parent_id ) as $eligible ) {
		list( $code, $headers, $pdf ) = storefront_request( PdfResponse::url( $eligible ), $cookie );
		verify_storefront( 200 === $code && str_starts_with( $pdf, '%PDF-' ) && str_contains( $headers, 'private, no-store' ) && str_contains( $headers, 'Content-Disposition: attachment' ) && str_contains( $headers, 'nosniff' ), "Download failed for product $eligible (HTTP $code)." );
	}
	foreach ( array_merge( $blocked, array( $variation_id ) ) as $ineligible ) {
		list( $code ) = storefront_request( PdfResponse::url( $ineligible ), $cookie );
		verify_storefront( 404 === $code, "Ineligible product $ineligible returned HTTP $code." );
	}
}
list( $code, $headers ) = storefront_request( PdfResponse::url( $id ), '', 'POST' );
verify_storefront( 405 === $code && str_contains( $headers, 'Allow: GET' ), 'Disallowed method did not return 405.' );
list( $code ) = storefront_request( add_query_arg( 'product_id', array( $id ), PdfResponse::url( $id ) ) );
verify_storefront( 400 === $code, 'Malformed ID did not return 400.' );
update_option( 'woocommerce_coming_soon', 'yes' );
list( $code ) = storefront_request( PdfResponse::url( $id ) );
verify_storefront( 404 === $code, 'Coming Soon download did not return 404.' );
update_option( 'woocommerce_coming_soon', 'no' );
echo "PASS guest and customer PDF responses, visibility, method and ID validation\n";

$deny_visibility = static fn ( bool $visible, int $product_id ): bool => $id !== $product_id && $visible;
add_filter( 'woocommerce_product_is_visible', $deny_visibility, 10, 2 );
verify_storefront( null === ( new ProductProvider() )->eligible_product( $id ), 'WooCommerce visibility filter did not prevent PDF eligibility.' );
verify_storefront( '' === do_shortcode( '[pelican_pdf product_id="' . $id . '"]' ), 'Visibility filter did not hide the Pelican link.' );
remove_filter( 'woocommerce_product_is_visible', $deny_visibility, 10 );

$limit = new DownloadLimit();
$slots = array( $limit->acquire_slot(), $limit->acquire_slot() );
verify_storefront( is_resource( $slots[0] ) && is_resource( $slots[1] ), 'Expected two local render slots.' );
try {
	list( $code, $headers ) = storefront_request( PdfResponse::url( $id ) );
	verify_storefront( 503 === $code && str_contains( $headers, 'Retry-After:' ), 'A third concurrent render was admitted.' );
	list( $code, , $body ) = storefront_request( get_permalink( $id ) );
	verify_storefront( 200 === $code && str_contains( $body, '>Contextual shortcode</a>' ), 'Rendering the product page depends on an open PDF slot.' );
} finally {
	foreach ( $slots as $slot ) {
		fclose( $slot );
	}
}
list( $code ) = storefront_request( PdfResponse::url( $id ) );
verify_storefront( 200 === $code, 'Closing render slots did not restore download availability.' );
echo "PASS WooCommerce visibility filter, render contention, slot release and storefront independence\n";

$admin = get_users( array( 'role' => 'administrator', 'number' => 1 ) )[0];
$cookie = storefront_cookie( (int) $admin->ID );
$url = add_query_arg(
	array( 'post_id' => $id, 'attributes' => array( 'label' => 'Server preview', 'textAlign' => 'center' ), 'context' => 'edit' ),
	rest_url( '/wp/v2/block-renderer/pelican/download' )
);
list( $code, , $body ) = storefront_request( esc_url_raw( $url ), $cookie, 'GET', wp_create_nonce( 'wp_rest' ) );
$html = json_decode( $body, true )['rendered'] ?? '';
verify_storefront( 200 === $code && str_contains( $html, '>Server preview</a>' ) && str_contains( $html, 'text-align:center' ), "Contextual editor preview failed (HTTP $code)." );
echo "PASS authenticated contextual editor preview\n";
echo get_permalink( $id ) . PHP_EOL . get_permalink( $page ) . PHP_EOL;
