<?php
namespace Pelican\Core;

final class Environment {
	public static function problem( string $root ): ?string {
		if ( version_compare( PHP_VERSION, '8.1', '<' ) || version_compare( get_bloginfo( 'version' ), '7.0', '<' ) ) {
			return __( 'Pelican requires PHP 8.1 and WordPress 7.0 or newer.', 'pelican-pdf-product-sheets' );
		}
		if ( ! defined( 'WC_VERSION' ) || ! function_exists( 'wc_get_product' ) || version_compare( WC_VERSION, '11.3.2', '<' ) ) {
			return __( 'Activate WooCommerce 11.3.2 or newer to use Pelican.', 'pelican-pdf-product-sheets' );
		}
		foreach ( array( 'dom', 'gd', 'iconv', 'mbstring' ) as $extension ) {
			if ( ! extension_loaded( $extension ) ) {
				return sprintf(
					/* translators: %s: PHP extension name. */
					__( 'Pelican requires the PHP %s extension.', 'pelican-pdf-product-sheets' ),
					$extension
				);
			}
		}
		if ( ! ( imagetypes() & IMG_JPG ) || ! ( imagetypes() & IMG_PNG ) ) {
			return __( 'Pelican requires GD with JPEG and PNG support.', 'pelican-pdf-product-sheets' );
		}
		if ( ! is_readable( $root . '/vendor/autoload.php' ) || ! is_readable( $root . '/vendor/dompdf/dompdf/src/Dompdf.php' ) ) {
			return __( 'Pelican’s dependencies are missing. Install the complete plugin package.', 'pelican-pdf-product-sheets' );
		}
		return null;
	}

	public static function activate(): void {
		$problem = self::problem( dirname( __DIR__, 2 ) );
		if ( null !== $problem ) {
			wp_die( esc_html( $problem ), '', array( 'back_link' => true ) );
		}
		// Settings are initialized on first use, including on newly created sites.
	}

	public static function deactivate(): void {
		// There are no scheduled tasks or rewrite rules. Preserve all settings.
	}

	public static function notice( string $problem ): void {
		$render = static function () use ( $problem ) {
			if ( current_user_can( 'activate_plugins' ) || current_user_can( 'manage_woocommerce' ) ) {
				echo '<div class="notice notice-error"><p>' . esc_html( $problem ) . '</p></div>';
			}
		};
		add_action( 'admin_notices', $render );
		add_action( 'network_admin_notices', $render );
	}
}
