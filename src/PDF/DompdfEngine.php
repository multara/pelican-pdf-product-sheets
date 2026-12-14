<?php
namespace Pelican\PDF;

use DOMXPath;
use Dompdf\Dompdf;
use Dompdf\Image\Cache;
use Dompdf\Options;
use InvalidArgumentException;
use Pelican\Core\Input;
use ReflectionClass;
use RuntimeException;

final class DompdfEngine implements PdfEngineInterface {
	private const MAX_HTML_BYTES = 3 * 1024 * 1024 + 4096;
	private const MAX_ELEMENTS   = 1800;
	private const MAX_PAGES      = 40;

	public function __construct( private readonly string $library_root ) {}

	public function render( string $html, string $paper, int $vertical_margin = 38, int $horizontal_margin = 44 ): string {
		if ( ! in_array( $paper, array( 'a4', 'letter' ), true ) || min( $vertical_margin, $horizontal_margin ) < 18 || max( $vertical_margin, $horizontal_margin ) > 90 ) {
			throw new InvalidArgumentException( 'Unsupported page format or margins.' );
		}
		if ( strlen( $html ) > self::MAX_HTML_BYTES ) {
			throw new RuntimeException( 'Document markup exceeds the size limit.' );
		}

		$library = realpath( $this->library_root );
		$loaded  = ( new ReflectionClass( Dompdf::class ) )->getFileName();
		if ( false === $library || ! is_string( $loaded ) || ! str_starts_with( $loaded, $library . DIRECTORY_SEPARATOR ) ) {
			throw new RuntimeException( 'Pelican could not load its bundled PDF engine.' );
		}

		$scratch  = $this->scratch_directory();
		$locale   = setlocale( LC_NUMERIC, '0' );
		$encoding = mb_internal_encoding();
		$jit      = ini_get( 'pcre.jit' );
		try {
			$options = new Options();
			$options->setChroot( array( $library ) );
			$options->setAllowedProtocols(
				array(
					'data://' => array(
						'rules' => array(
							static fn ( string $uri ): array => array( str_starts_with( $uri, 'data:image/jpeg;base64,' ), 'Only normalized JPEG resources are allowed.' ),
						),
					),
				)
			);
			$options->setIsRemoteEnabled( false );
			$options->setIsPhpEnabled( false );
			$options->setIsJavascriptEnabled( false );
			$options->setPdfBackend( 'CPDF' );
			$options->setDefaultFont( 'DejaVu Sans' );
			$options->setIsFontSubsettingEnabled( true );
			$options->setTempDir( $scratch );
			$options->setFontDir( $scratch );
			$options->setFontCache( $scratch );
			$options->setLogOutputFile( '' );

			$engine = new Dompdf( $options );
			$engine->setPaper( $paper, 'portrait' );
			$engine->loadHtml( $html, 'UTF-8' );
			$document = $engine->getDom();
			if ( $document->getElementsByTagName( '*' )->length > self::MAX_ELEMENTS ) {
				throw new RuntimeException( 'Document contains too many elements.' );
			}
			if ( ( new DOMXPath( $document ) )->evaluate( 'boolean(//*[count(ancestor::*) > 48])' ) ) {
				throw new RuntimeException( 'Document markup is nested too deeply.' );
			}
			$page_css = sprintf( '@page { margin: %dpt %dpt; }', $vertical_margin, $horizontal_margin );
			$document->getElementsByTagName( 'head' )->item( 0 )->appendChild( $document->createElement( 'style', $page_css ) );
			$pages    = 0;
			$deadline = hrtime( true ) + 12_000_000_000;
			$engine->setCallbacks(
				array(
					array(
						'event' => 'begin_page_reflow',
						'f'     => static function () use ( &$pages, $deadline ): void {
							if ( hrtime( true ) > $deadline ) {
								throw new RuntimeException( 'Document exceeds the rendering time limit.' );
							}
							if ( ++$pages > self::MAX_PAGES ) {
								throw new RuntimeException( 'Document exceeds the page limit.' );
							}
						},
					),
				)
			);
			$engine->render();
			return $engine->output();
		} finally {
			// Dompdf can exit render before restoring these settings when a callback throws.
			if ( false !== $locale && setlocale( LC_NUMERIC, '0' ) !== $locale ) {
				setlocale( LC_NUMERIC, $locale );
			}
			if ( mb_internal_encoding() !== $encoding ) {
				mb_internal_encoding( $encoding );
			}
			if ( false !== $jit && ini_get( 'pcre.jit' ) !== $jit && function_exists( 'ini_set' ) ) {
				// phpcs:ignore WordPress.PHP.IniSet.Risky, Squiz.PHP.DiscouragedFunctions.Discouraged -- Restore the request setting after a render failure.
				ini_set( 'pcre.jit', $jit );
			}
			Cache::clear();
			$files = scandir( $scratch );
			foreach ( is_array( $files ) ? $files : array() as $file ) {
				if ( '.' !== $file && '..' !== $file ) {
					// phpcs:ignore WordPress.WP.AlternativeFunctions.unlink_unlink, WordPress.PHP.NoSilencedErrors.Discouraged -- Files in the private per-render directory.
					@unlink( $scratch . DIRECTORY_SEPARATOR . $file );
				}
			}
			// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_rmdir, WordPress.PHP.NoSilencedErrors.Discouraged -- Private scratch, cleaned best-effort.
			@rmdir( $scratch );
		}
	}

	private function scratch_directory(): string {
		$temp = realpath( sys_get_temp_dir() );
		$site = realpath( ABSPATH );
		$web  = Input::document_root();
		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_is_writable -- Dompdf needs a writable local, private directory.
		if ( false === $temp || ! is_writable( $temp ) ) {
			throw new RuntimeException( 'A private writable temporary directory is required.' );
		}
		foreach ( array( $site, $web ) as $root ) {
			if ( false !== $root && str_starts_with( $temp . DIRECTORY_SEPARATOR, rtrim( $root, DIRECTORY_SEPARATOR ) . DIRECTORY_SEPARATOR ) ) {
				throw new RuntimeException( 'Temporary storage must be outside the web root.' );
			}
		}
		$scratch = $temp . DIRECTORY_SEPARATOR . 'pelican-' . bin2hex( random_bytes( 16 ) );
		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_mkdir, WordPress.PHP.NoSilencedErrors.Discouraged -- Atomic creation of a mode 0700 scratch path.
		if ( ! @mkdir( $scratch, 0700 ) ) {
			throw new RuntimeException( 'A private temporary directory could not be created.' );
		}
		return $scratch;
	}
}
