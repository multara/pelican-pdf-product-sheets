<?php
namespace Pelican\Core;

use Pelican\Admin\Administration;
use Pelican\Api\BlockRegistry;
use Pelican\Api\DocumentTypeRegistry;
use Pelican\Api\TemplateRegistry;
use Pelican\Frontend\DownloadLimit;
use Pelican\Frontend\Frontend;
use Pelican\Frontend\PdfResponse;
use Pelican\PDF\DompdfEngine;
use Pelican\PDF\GenerationService;
use Pelican\Product\ProductProvider;
use Pelican\Security\RasterImage;
use Pelican\Templates\ClassicBlock;
use Pelican\Templates\HtmlRenderer;
use Pelican\Templates\SchemaValidator;
use Throwable;

final class Plugin {
	public static function boot( string $root, string $url ): void {
		try {
			$blocks = new BlockRegistry( ClassicBlock::definitions( new RasterImage() ) );
			do_action( 'pelican_register_blocks', $blocks );
			$blocks->freeze();

			$validator = new SchemaValidator( $blocks );
			$template  = json_decode( self::resource( $root . '/templates/classic/template.json' ), false, 13, JSON_THROW_ON_ERROR );
			$templates = new TemplateRegistry( $validator, $template, __( 'Classic', 'pelican-pdf-product-sheets' ) );
			do_action( 'pelican_register_templates', $templates );
			$templates->freeze();

			$settings  = new Settings();
			$products  = new ProductProvider();
			$documents = new DocumentTypeRegistry(
				static function ( array $request ) use ( $root, $settings, $products, $templates, $validator, $blocks ): ?string {
					$service = new GenerationService(
						$settings,
						$products,
						$templates,
						$validator,
						new HtmlRenderer( $blocks, self::resource( $root . '/templates/classic/print.css' ) ),
						new DompdfEngine( $root . '/vendor/dompdf/dompdf' )
					);
					return $service->generate(
						Input::id( $request['product_id'] ?? null ),
						true === ( $request['preview'] ?? false ),
						is_string( $request['template_id'] ?? null ) ? $request['template_id'] : null
					);
				}
			);
			do_action( 'pelican_register_document_types', $documents );
			$documents->freeze();

			( new Administration( $settings, $products, $templates ) )->register( $root, $url );
			( new Frontend( $settings, $products ) )->register( $root, $url );
			( new PdfResponse( $documents, $products, new DownloadLimit() ) )->register();
		} catch ( Throwable ) {
			Environment::notice( __( 'Pelican could not load its templates or extensions. Verify the plugin files and active add-ons.', 'pelican-pdf-product-sheets' ) );
		}
	}

	private static function resource( string $path ): string {
		if ( ! is_readable( $path ) ) {
			throw new \RuntimeException( 'A packaged template asset is unavailable.' );
		}
		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Local packaged asset.
		$content = file_get_contents( $path );
		if ( false === $content ) {
			throw new \RuntimeException( 'A packaged template asset could not be read.' );
		}
		return $content;
	}
}
