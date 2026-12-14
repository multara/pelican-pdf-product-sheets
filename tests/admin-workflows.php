<?php
/**
 * Exercise Pelican's Settings API, authorization and PDF preview in a disposable WooCommerce site.
 *
 * Usage: php tests/admin-workflows.php /path/to/test-wordpress /path/to/output.pdf
 */

use Pelican\Core\Settings;
use Pelican\Frontend\PdfResponse;

if ( 'cli' !== PHP_SAPI || 3 !== $argc ) {
	throw new RuntimeException( 'Provide the fixture WordPress root and a PDF output path.' );
}
require rtrim( $argv[1], '/\\' ) . '/wp-load.php';
if ( ! defined( 'PELICAN_PHASE2_FIXTURE' ) || true !== PELICAN_PHASE2_FIXTURE ) {
	throw new RuntimeException( 'Use the isolated test site.' );
}

function verify_admin( bool $condition, string $message ): void {
	if ( ! $condition ) {
		throw new RuntimeException( $message );
	}
}

function admin_cookie( int $user_id ): string {
	wp_set_current_user( $user_id );
	$expiry  = time() + 600;
	$session = WP_Session_Tokens::get_instance( $user_id )->create( $expiry );
	$_COOKIE[LOGGED_IN_COOKIE] = wp_generate_auth_cookie( $user_id, $expiry, 'logged_in', $session );
	return AUTH_COOKIE . '=' . wp_generate_auth_cookie( $user_id, $expiry, 'auth', $session ) . '; ' . LOGGED_IN_COOKIE . '=' . $_COOKIE[LOGGED_IN_COOKIE];
}

function admin_request( string $url, string $cookie, ?array $post = null ): array {
	$request = curl_init( $url );
	curl_setopt_array(
		$request,
		array(
			CURLOPT_RETURNTRANSFER => true,
			CURLOPT_HEADER         => true,
			CURLOPT_COOKIE         => $cookie,
			CURLOPT_TIMEOUT        => 20,
		)
	);
	if ( null !== $post ) {
		curl_setopt( $request, CURLOPT_POST, true );
		curl_setopt( $request, CURLOPT_POSTFIELDS, http_build_query( $post ) );
	}
	$response = curl_exec( $request );
	verify_admin( is_string( $response ), 'HTTP request failed' );
	$code = curl_getinfo( $request, CURLINFO_RESPONSE_CODE );
	$size = curl_getinfo( $request, CURLINFO_HEADER_SIZE );
	return array( $code, substr( $response, 0, $size ), substr( $response, $size ) );
}

function read_settings(): array {
	wp_cache_delete( Settings::OPTION, 'options' );
	wp_cache_delete( 'alloptions', 'options' );
	wp_cache_delete( 'notoptions', 'options' );
	return ( new Settings() )->get();
}

$user = get_users( array( 'role' => 'administrator', 'number' => 1 ) )[0];
$admin = admin_cookie( (int) $user->ID );
$test_products = wc_get_products( array( 'status' => 'publish', 'sku' => 'PEL-ALDER-', 'limit' => 1, 'orderby' => 'id', 'order' => 'DESC' ) );
verify_admin( (bool) $test_products, 'Generate WooCommerce fixtures before running this test.' );
$product = $test_products[0];
$id      = $product->get_id();
$group   = 'pelican-pdf-product-sheets';
$general = admin_url( 'admin.php?page=' . $group );
$options = admin_url( 'options.php' );
$save    = array(
	'action'           => 'update',
	'option_page'      => $group,
	'_wpnonce'         => wp_create_nonce( $group . '-options' ),
	'_wp_http_referer' => '/wp-admin/admin.php?page=' . $group . '&section=general',
);
$branding = array(
	'option_page'      => $group . '-branding',
	'_wpnonce'         => wp_create_nonce( $group . '-branding-options' ),
	'_wp_http_referer' => '/wp-admin/admin.php?page=' . $group . '&section=branding',
) + $save;

foreach ( array( 'general', 'branding', 'templates', 'help' ) as $section ) {
	list( $code, , $body ) = admin_request( $general . '&section=' . $section, $admin );
	verify_admin( 200 === $code && str_contains( $body, 'aria-current="page"' ) && str_contains( $body, 'assets/css/admin.css' ), "Admin screen unavailable: $section" );
	verify_admin( str_contains( $body, 'assets/js/admin.js' ) === in_array( $section, array( 'branding', 'templates' ), true ), "Unexpected script loading: $section" );
}
list( , , $dashboard ) = admin_request( admin_url( 'index.php' ), $admin );
verify_admin( ! str_contains( $dashboard, 'assets/css/admin.css' ) && ! str_contains( $dashboard, 'assets/js/admin.js' ), 'Pelican assets leaked to another screen.' );

$first = array(
	'paper'         => 'letter',
	'position'      => 'before-tabs',
	'automatic'     => '0',
	'button_label'  => '<b>Save product PDF</b>',
	'fields'        => array( 'sku' => '0', 'attributes' => '0' ),
);
$company = array(
	'company_name'  => 'Alder Admin Test',
	'website'       => 'https://example.test/catalog',
	'contact_email' => 'orders@example.test',
	'phone'         => '+1 (202) 555-0101 ext. 21',
	'address'       => "4 Alder Way\nBristol",
	'footer'        => 'Fixture footer text',
	'logo_id'       => (string) $product->get_image_id(),
);
list( $code, $headers ) = admin_request( $options, $admin, $save + array( Settings::OPTION => $first ) );
verify_admin( 302 === $code && str_contains( $headers, 'settings-updated=true' ), 'WordPress Settings API did not accept the form.' );
list( $code, $headers ) = admin_request( $options, $admin, $branding + array( Settings::OPTION => $company ) );
verify_admin( 302 === $code && str_contains( $headers, 'section=branding' ) && str_contains( $headers, 'settings-updated=true' ), 'WordPress Settings API did not accept the branding form.' );
$saved = read_settings();
verify_admin( 'letter' === $saved['paper'] && 'before-tabs' === $saved['position'] && ! $saved['automatic'], 'General settings did not persist.' );
verify_admin( 'Save product PDF' === $saved['button_label'] && ! $saved['fields']['sku'] && ! $saved['fields']['attributes'] && $saved['fields']['price'], 'Field flags or label were not saved correctly.' );
verify_admin( $company['footer'] === $saved['footer'] && $company['company_name'] === $saved['company_name'] && (int) $company['logo_id'] === $saved['logo_id'], 'Branding did not persist.' );

list( $code ) = admin_request( $options, $admin, array( '_wpnonce' => 'forged', Settings::OPTION => array( 'paper' => 'a4' ) ) + $save );
verify_admin( 403 === $code && $saved === read_settings(), 'The save route accepted a forged nonce.' );

foreach ( array( array( 'paper' => 'tabloid' ), array( 'contact_email' => 'invalid' ), array( 'website' => 'file:///tmp/file' ), array( 'margin_vertical' => '91' ), array( 'logo_id' => $id ), array( 'fields' => array( 'sku' => array( 1 ) ) ) ) as $invalid ) {
	list( $code ) = admin_request( $options, $admin, $save + array( Settings::OPTION => $invalid ) );
	verify_admin( 302 === $code && $saved === read_settings(), 'Invalid input overwrote saved settings: ' . implode( ', ', array_keys( $invalid ) ) );
}
list( , , $error_page ) = admin_request( $general . '&settings-updated=true', $admin );
verify_admin( str_contains( $error_page, 'Choose only the available PDF fields.' ), 'Validation error was not presented on return.' );

$preview = PdfResponse::url( $id, true, 'pelican/classic' );
list( , , $template_page ) = admin_request( $general . '&section=templates&product_id=' . $id, $admin );
verify_admin( str_contains( $template_page, 'data-pdf-url=' ) && str_contains( $template_page, 'Download PDF' ), 'Templates screen did not render signed preview links.' );
list( $code, $headers, $pdf ) = admin_request( $preview, $admin );
verify_admin( 200 === $code && str_contains( $headers, 'filename*=' ) && str_contains( $headers, 'Content-Disposition: inline' ) && str_starts_with( $pdf, '%PDF-' ) && str_contains( $pdf, '612.000 792.000' ), 'Inline preview did not return a US Letter PDF.' );
file_put_contents( $argv[2], $pdf );
list( $code, $headers, $preview_download ) = admin_request( PdfResponse::url( $id, true, 'pelican/classic', true ), $admin );
verify_admin( 200 === $code && str_contains( $headers, 'Content-Disposition: attachment' ), 'The dedicated preview download did not deliver an attachment.' );
list( $code, , $public_download ) = admin_request( PdfResponse::url( $id ), '' );
$reproducible_pdf = static fn ( string $bytes ): string => preg_replace(
	array( '~/(CreationDate|ModDate) \(D:[^)]+\)~', '~/ID\s*\[\s*<[a-f0-9]+>\s*<[a-f0-9]+>\s*\]~i' ),
	array( '/$1 (timestamp)', '/ID [identifier]' ),
	$bytes
);
verify_admin(
	200 === $code && $reproducible_pdf( $pdf ) === $reproducible_pdf( $preview_download ) && $reproducible_pdf( $pdf ) === $reproducible_pdf( $public_download ),
	'Inline preview, its download and the public download differ for the same Classic settings.'
);
list( $code ) = admin_request( add_query_arg( 'download', '1', $preview ), $admin );
verify_admin( 403 === $code, 'A signed inline preview allowed a different disposition.' );
list( $code ) = admin_request( $preview, '' );
verify_admin( 400 === $code || 403 === $code, 'Guests could access the preview route.' );

$subscriber = get_user_by( 'login', 'pelican-test-subscriber' );
if ( ! $subscriber ) {
	$user_id = wp_create_user( 'pelican-test-subscriber', wp_generate_password(), 'subscriber@example.test' );
	verify_admin( ! is_wp_error( $user_id ), 'Could not create the subscriber fixture.' );
	$subscriber = get_user_by( 'id', $user_id );
	$subscriber->set_role( 'subscriber' );
}
$subscriber_cookie = admin_cookie( (int) $subscriber->ID );
list( $code, $headers ) = admin_request( $options, $subscriber_cookie, array( '_wpnonce' => wp_create_nonce( $group . '-options' ), Settings::OPTION => array( 'paper' => 'a4' ) ) + $save );
// WooCommerce can redirect subscribers away from wp-admin before WordPress checks the settings group.
verify_admin( in_array( $code, array( 302, 403 ), true ) && ! str_contains( $headers, 'settings-updated=true' ) && $saved === read_settings(), 'A subscriber could save plugin settings.' );
$admin = admin_cookie( (int) $user->ID );

$reset = array( 'action' => 'pelican_restore_defaults', '_wpnonce' => wp_create_nonce( 'pelican_restore_defaults' ) );
list( $code, $headers ) = admin_request( admin_url( 'admin-post.php' ), $admin, $reset );
verify_admin( 302 === $code && str_contains( $headers, 'pelican_reset=confirmation' ) && $saved === read_settings(), 'Restore changed settings without confirmation.' );
list( $code, $headers ) = admin_request( admin_url( 'admin-post.php' ), $admin, $reset + array( 'pelican_confirm_reset' => '1' ) );
verify_admin( 302 === $code && str_contains( $headers, 'pelican_reset=restored' ) && Settings::defaults() == read_settings(), 'Defaults were not restored.' );
echo "PASS screen assets, valid settings, invalid settings, permissions, inline preview, PDF download and confirmed reset.\n";
