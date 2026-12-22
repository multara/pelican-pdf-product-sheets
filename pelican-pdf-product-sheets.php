<?php
/**
 * Plugin Name: Pelican – PDF Product Sheets for WooCommerce
 * Description: Generate downloadable product sheets for WooCommerce.
 * Version: 1.0.2
 * Requires at least: 7.0
 * Requires PHP: 8.1
 * Requires Plugins: woocommerce
 * WC requires at least: 11.3.2
 * License: GPL-3.0-or-later
 * Text Domain: pelican-pdf-product-sheets
 *
 * @package Pelican
 */

namespace Pelican;

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/src/Core/Environment.php';

register_activation_hook( __FILE__, array( Core\Environment::class, 'activate' ) );
register_deactivation_hook( __FILE__, array( Core\Environment::class, 'deactivate' ) );

add_action(
	'init',
	static function () {
		$problem = Core\Environment::problem( __DIR__ );
		if ( null !== $problem ) {
			Core\Environment::notice( $problem );
			return;
		}
		try {
			require_once __DIR__ . '/vendor/autoload.php';
		} catch ( \Throwable $exception ) {
			Core\Environment::notice( __( 'Pelican’s PDF library is missing. Install the complete plugin package.', 'pelican-pdf-product-sheets' ) );
			return;
		}
		Core\Plugin::boot( __DIR__, plugin_dir_url( __FILE__ ) );
	},
	20
);
