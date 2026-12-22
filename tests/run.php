<?php
/**
 * Core tests and a PDF engine smoke test. Run with composer test.
 */

use Pelican\Api\BlockDefinitionInterface;
use Pelican\Api\BlockRegistry;
use Pelican\Api\DocumentTypeRegistry;
use Pelican\Api\ProductSheetContext;
use Pelican\Api\TemplateRegistry;
use Pelican\Core\Input;
use Pelican\Core\Settings;
use Pelican\PDF\DompdfEngine;
use Pelican\Security\RasterImage;
use Pelican\Templates\ClassicBlock;
use Pelican\Templates\HtmlRenderer;
use Pelican\Templates\SchemaException;
use Pelican\Templates\SchemaValidator;

define( 'ABSPATH', rtrim( $argv[1] ?? dirname( __DIR__ ), '/\\' ) . '/' );
if ( isset( $argv[2] ) ) {
	require $argv[2];
	foreach ( array( Dompdf\Dompdf::class, Masterminds\HTML5::class, FontLib\Font::class, Svg\Document::class, Sabberworm\CSS\Parser::class ) as $dependency ) {
		if ( ! class_exists( $dependency ) ) {
			throw new RuntimeException( 'Unscoped dependency fixture missing: ' . $dependency );
		}
	}
}
require ABSPATH . 'vendor/autoload.php';
if ( isset( $argv[2] ) && ( ! class_exists( PelicanPdfVendor\Dompdf\Dompdf::class ) || ! str_starts_with( ( new ReflectionClass( DompdfEngine::class ) )->getFileName(), realpath( ABSPATH ) . DIRECTORY_SEPARATOR ) ) ) {
	throw new RuntimeException( 'The installed package did not load its own engine.' );
}

// Use a disposable uploads base for the standalone PDF renderer.
function wp_upload_dir(): array {
	static $base;
	if ( ! isset( $base ) ) {
		$base = sys_get_temp_dir() . '/pelican-test-' . bin2hex( random_bytes( 8 ) );
		register_shutdown_function(
			static function () use ( $base ): void {
				$directory = $base . '/pelican-pdf-product-sheets';
				foreach ( array_keys( Pelican\Core\RuntimeStorage::PROTECTION ) as $file ) {
					unlink( $directory . '/' . $file );
				}
				rmdir( $directory );
				rmdir( $base );
			}
		);
	}
	return array( 'basedir' => $base );
}

function wp_mkdir_p( string $path ): bool {
	return is_dir( $path ) || mkdir( $path, 0700, true );
}

function trailingslashit( string $path ): string {
	return rtrim( $path, '/\\' ) . '/';
}

// Minimal WordPress text functions for the standalone Classic renderer test.
function __( string $text, string $domain = '' ): string {
	return $text;
}

function esc_html( string $text ): string {
	return htmlspecialchars( $text, ENT_QUOTES, 'UTF-8' );
}

function esc_attr( string $text ): string {
	return esc_html( $text );
}

function esc_html__( string $text, string $domain ): string {
	return esc_html( $text );
}

function get_bloginfo( string $field ): string {
	return 'en-US';
}

function wp_unslash( string $value ): string {
	return stripslashes( $value );
}

function is_rtl(): bool {
	return false;
}

function check( bool $condition, string $message ): void {
	if ( ! $condition ) {
		throw new RuntimeException( $message );
	}
}

function rejects_schema( callable $test, string $field ): void {
	try {
		$test();
	} catch ( SchemaException $exception ) {
		check( $exception->field === $field, 'Unexpected schema error at ' . $exception->field );
		return;
	}
	throw new RuntimeException( 'Expected schema failure at ' . $field );
}

set_error_handler(
	static function ( int $severity, string $message, string $file, int $line ): bool {
		if ( ! ( error_reporting() & $severity ) ) {
			return false;
		}
		throw new ErrorException( $message, 0, $severity, $file, $line );
	}
);

$block = new class() implements BlockDefinitionInterface {
	public function normalize_settings( stdClass $settings ): stdClass {
		if ( ! is_string( $settings->text ?? '' ) ) {
			throw new InvalidArgumentException( 'Invalid text' );
		}
		return (object) array( 'text' => $settings->text ?? '' );
	}

	public function render( ProductSheetContext $context, stdClass $settings ): string {
		return $settings->text;
	}
};

$definition = static fn (): stdClass => json_decode( '{"schemaVersion":1,"id":"test/sheet","blocks":[{"id":"title","type":"test/text"}]}', false, 13, JSON_THROW_ON_ERROR );

$tests = array(
	'strict positive identifier parsing' => static function () {
		check( 19 === Input::id( '19' ), 'A positive decimal ID should be accepted' );
		foreach ( array( '-1', ' 19', '019', '19e1', '1.0', '9999999999999999999', array( 19 ), true, -19 ) as $invalid ) {
			check( 0 === Input::id( $invalid ), 'Invalid identifier passed validation' );
		}
	},
	'settings migration preserves values' => static function () {
		$legacy = array( 'paper' => 'letter', 'automatic' => false, 'custom' => 'retain' );
		$result = Settings::migrate( $legacy );
		check( 1 === $result['version'] && $legacy === array_intersect_key( $result, $legacy ), 'Settings were lost during migration' );
		check( $result === Settings::migrate( $result ), 'Migration must be idempotent' );
		check( array( 'version' => 2 ) === Settings::migrate( array( 'version' => 2 ) ), 'A newer version was down-migrated' );
	},
	'registry IDs, snapshots and freeze' => static function () use ( $block, $definition ) {
		$blocks = new BlockRegistry( array() );
		check( $blocks->register( 'test/text', $block ), 'The block could not register' );
		check( ! $blocks->register( 'test/text', $block ) && ! $blocks->register( 'pelican/text', $block ), 'A duplicate or reserved block registered' );
		$blocks->freeze();
		check( ! $blocks->register( 'test/extra', $block ), 'The frozen block registry accepted a write' );

		$validator = new SchemaValidator( $blocks );
		$classic = $definition();
		$classic->id = 'pelican/classic';
		$templates = new TemplateRegistry( $validator, $classic, 'Classic' );
		$template = $definition();
		check( $templates->register( $template, 'Example' ), 'The template could not register' );
		check( ! $templates->register( $template, 'Duplicate' ) && ! $templates->register( $classic, 'Duplicate' ), 'A duplicate template registered' );
		$template->blocks[0]->id = 'mutated';
		$templates->get( 'test/sheet' )->blocks[0]->id = 'overwritten';
		check( 'title' === $templates->get( 'test/sheet' )->blocks[0]->id && 'Example' === $templates->label( 'test/sheet' ), 'Stored template was mutable' );
		$templates->freeze();
		$template->id = 'test/other';
		check( ! $templates->register( $template, 'Other' ), 'The frozen template registry accepted a write' );
	},
	'schema errors include a field path' => static function () use ( $block, $definition ) {
		$blocks = new BlockRegistry( array( 'test/text' => $block ) );
		$validator = new SchemaValidator( $blocks );
		$template = $definition();
		check( '' === $validator->validate( $template )->blocks[0]->settings->text, 'Default block settings were not normalized' );
		$template->schemaVersion = 2;
		rejects_schema( fn () => $validator->validate( $template ), 'schemaVersion' );
		$template = $definition();
		$template->blocks[] = clone $template->blocks[0];
		rejects_schema( fn () => $validator->validate( $template ), 'blocks[1].id' );
		$template = $definition();
		$template->blocks[0]->type = 'test/missing';
		rejects_schema( fn () => $validator->validate( $template ), 'blocks[0].type' );
		$template = $definition();
		$template->blocks[0]->settings = null;
		rejects_schema( fn () => $validator->validate( $template ), 'blocks[0].settings' );
		$template->blocks[0]->settings = (object) array( 'text' => str_repeat( 'x', 65536 ) );
		rejects_schema( fn () => $validator->validate( $template ), '$' );
	},
	'document dispatch stays explicit' => static function () {
		$documents = new DocumentTypeRegistry( static fn ( array $request ): string => (string) $request['product_id'] );
		check( '23' === $documents->generate( 'pelican/product-sheet', array( 'product_id' => 23 ) ), 'Core generator was not called' );
		check( $documents->register( 'test/type', static fn () => 'test' ), 'The add-on type failed to register' );
		check( ! $documents->register( 'pelican/type', static fn () => null ), 'A reserved type registered' );
		$documents->freeze();
		check( ! $documents->register( 'test/other', static fn () => null ), 'The frozen document registry accepted a write' );
		check( 'test' === $documents->generate( 'test/type', array() ) && null === $documents->generate( 'test/unknown', array() ), 'Document types were not routed by ID' );
	},
	'Classic validates its blocks, controlled styles and page presets' => static function () {
		$blocks    = new BlockRegistry( ClassicBlock::definitions( new RasterImage() ) );
		$validator = new SchemaValidator( $blocks );
		$classic   = json_decode( file_get_contents( ABSPATH . 'templates/classic/template.json' ), false, 13, JSON_THROW_ON_ERROR );
		$tested    = $validator->validate( $classic );
		check( 14 === count( array_unique( array_column( $tested->blocks, 'type' ) ) ), 'Classic must use all 14 distinct built-in blocks' );
		check( 'standard' === $tested->blocks[0]->settings->size, 'Logo size preset was lost' );
		check( true === $tested->blocks[1]->settings->showStoreName, 'Contact defaults were not applied' );
		check( 'center' === $tested->blocks[6]->style->align, 'Image alignment was lost' );
		check( $tested == $validator->validate( $tested ), 'Schema normalization must be idempotent' );
		$classic->page->size = 'letter';
		$classic->page->margins = (object) array( 'horizontal' => 62 );
		check( 62 === $validator->validate( $classic )->page->margins->horizontal, 'Template margin override was lost' );
		$classic->page->margins->horizontal = '62';
		rejects_schema( fn () => $validator->validate( $classic ), 'page.margins.horizontal' );
		unset( $classic->page->margins );
		$classic->page->orientation = 'landscape';
		rejects_schema( fn () => $validator->validate( $classic ), 'page.orientation' );
		$classic->page->orientation = 'portrait';
		$classic->blocks[6]->style->css = 'text-align:center';
		rejects_schema( fn () => $validator->validate( $classic ), 'blocks[6].style.css' );
		unset( $classic->blocks[6]->style->css );
		$classic->blocks[2]->settings->height = 400;
		rejects_schema( fn () => $validator->validate( $classic ), 'blocks[2].settings' );
		$classic->blocks[2]->settings->height = 12;
		$classic->blocks[1]->settings = (object) array( 'showStoreName' => 'true' );
		rejects_schema( fn () => $validator->validate( $classic ), 'blocks[1].settings' );
	},
	'Classic omits empty blocks and edge decorations in the shared renderer' => static function () {
		$blocks    = new BlockRegistry( ClassicBlock::definitions( new RasterImage() ) );
		$validator = new SchemaValidator( $blocks );
		$renderer  = new HtmlRenderer( $blocks, '' );
		$classic   = json_decode( file_get_contents( ABSPATH . 'templates/classic/template.json' ), false, 13, JSON_THROW_ON_ERROR );
		$template  = $validator->validate( $classic );
		$data      = array(
			'title' => 'Adjustable & portable',
			'logo_attachment_id' => 0,
			'image_attachment_id' => 0,
			'store_contact' => array(),
			'description_html' => '',
			'sku' => '',
			'price' => '',
			'attributes' => array(),
			'dimensions' => '',
			'weight' => '',
			'url' => '',
		);
		$html = $renderer->render( $template, new ProductSheetContext( 23, $data ) );
		check( str_contains( $html, '<h1 class="title-large">Adjustable &amp; portable</h1>' ), 'Classic title did not render safely' );
		foreach ( array( '<img', 'class="spacer"', 'class="divider', '<table', 'class="detail"', 'class="contact"' ) as $absent ) {
			check( ! str_contains( $html, $absent ), 'Classic emitted an empty or decorative block: ' . $absent );
		}
		$data['store_name'] = 'Fixture store';
		$data['dimensions'] = '80 × 50 × 40 cm';
		$data['weight']     = '1.2 kg';
		$data['attributes'] = array( array( 'label' => 'Material', 'value' => 'Steel & fabric' ) );
		$html = $renderer->render( $template, new ProductSheetContext( 23, $data ) );
		check( str_contains( $html, '<td class="classic-header-contact">' ) && ! str_contains( $html, '<td class="classic-header-logo">' ), 'Contact-only header did not render correctly' );
		check( str_contains( $html, 'Fixture store</span></p></td></tr></tbody></table><div class="spacer"' ), 'Interior spacer did not render after the header' );
		check( str_contains( $html, '<strong>Dimensions</strong> 80 × 50 × 40 cm' ) && str_contains( $html, '<strong>Weight</strong> 1.2 kg' ), 'Independent measurements were lost' );
		check( str_contains( $html, '<thead>' ) && str_contains( $html, 'Steel &amp; fabric' ), 'Specification table did not render safely' );
		$template->blocks = array( $template->blocks[2] );
		try {
			$renderer->render( $template, new ProductSheetContext( 23, $data ) );
			throw new LogicException( 'A decoration-only template emitted a blank sheet' );
		} catch ( RuntimeException $exception ) {
			check( 'The template produced no printable content.' === $exception->getMessage(), 'Unexpected empty document error' );
		}
	},
	'Dompdf embeds Unicode fonts and a JPEG on both paper sizes' => static function () {
		$engine = new DompdfEngine( ABSPATH . 'vendor/dompdf/dompdf' );
		$image = imagecreatetruecolor( 10, 10 );
		ob_start();
		imagejpeg( $image );
		$jpeg = base64_encode( ob_get_clean() );
		foreach ( array( 'letter' => '612.000 792.000', 'a4' => '595.280 841.890' ) as $paper => $size ) {
			$pdf = $engine->render( '<html><body><h1>Картка товару</h1><img src="data:image/jpeg;base64,' . $jpeg . '"></body></html>', $paper, 62, 68 );
			check( str_starts_with( $pdf, '%PDF-' ), 'Missing PDF signature' );
			check( str_contains( $pdf, '/MediaBox [0.000 0.000 ' . $size . ']' ), 'Incorrect paper dimensions for ' . $paper );
			check( str_contains( $pdf, '/Subtype /Image' ), 'The image was not embedded' );
			check( str_contains( $pdf, '/FontFile2' ) && str_contains( $pdf, '/ToUnicode' ), 'Missing embedded font or Unicode map' );
		}
	},
	'Dompdf rejects oversized pagination and cleans scratch after failure' => static function () {
		$engine = new DompdfEngine( ABSPATH . 'vendor/dompdf/dompdf' );
		$before = glob( wp_upload_dir()['basedir'] . '/pelican-pdf-product-sheets/render-work-*', GLOB_ONLYDIR );
		$html   = '<html><body><p>First page</p>' . str_repeat( '<p style="page-break-before: always">Next page</p>', 40 ) . '</body></html>';
		try {
			$engine->render( $html, 'a4' );
			throw new LogicException( 'The oversized document rendered.' );
		} catch ( RuntimeException $exception ) {
			check( 'Document exceeds the page limit.' === $exception->getMessage(), 'Unexpected render exception' );
		}
		check( $before === glob( wp_upload_dir()['basedir'] . '/pelican-pdf-product-sheets/render-work-*', GLOB_ONLYDIR ), 'Render failure leaked a scratch directory' );
	},
);

foreach ( $tests as $name => $test ) {
	$test();
	fwrite( STDOUT, "PASS $name\n" );
}
fwrite( STDOUT, count( $tests ) . " tests passed.\n" );
