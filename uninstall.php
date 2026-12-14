<?php
/**
 * Remove only the plugin option, on sites that explicitly enabled removal.
 *
 * @package Pelican
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

$pelican_delete_settings = static function () {
	$option   = 'pelican_pdf_product_sheets_settings';
	$settings = get_option( $option );
	if ( is_array( $settings ) && true === ( $settings['remove_on_uninstall'] ?? false ) ) {
		delete_option( $option );
	}
};

if ( ! is_multisite() ) {
	$pelican_delete_settings();
	return;
}

$pelican_offset = 0;
do {
	$pelican_sites = get_sites(
		array(
			'fields'  => 'ids',
			'number'  => 100,
			'offset'  => $pelican_offset,
			'orderby' => 'id',
			'order'   => 'ASC',
		)
	);
	foreach ( $pelican_sites as $pelican_site ) {
		switch_to_blog( (int) $pelican_site );
		try {
			$pelican_delete_settings();
		} finally {
			restore_current_blog();
		}
	}
	$pelican_count   = count( $pelican_sites );
	$pelican_offset += $pelican_count;
} while ( 100 === $pelican_count );
