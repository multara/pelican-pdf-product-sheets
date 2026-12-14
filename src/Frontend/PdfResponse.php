<?php
namespace Pelican\Frontend;

use Pelican\Api\DocumentTypeRegistry;
use Pelican\Core\Input;
use Pelican\Product\ProductProvider;
use Pelican\Templates\SchemaValidator;
use Throwable;

final class PdfResponse {
	public const DOWNLOAD = 'pelican_product_sheet_download';
	public const PREVIEW  = 'pelican_product_sheet_preview';

	public function __construct( private readonly DocumentTypeRegistry $documents, private readonly ProductProvider $products, private readonly DownloadLimit $limit ) {}

	public function register(): void {
		add_action( 'admin_post_nopriv_' . self::DOWNLOAD, $this->download( ... ) );
		add_action( 'admin_post_' . self::DOWNLOAD, $this->download( ... ) );
		add_action( 'admin_post_' . self::PREVIEW, $this->preview( ... ) );
		add_action( 'admin_post_nopriv_' . self::PREVIEW, $this->preview( ... ) );
	}

	public static function url( int $id, bool $preview = false, ?string $template = null, bool $attachment = false ): string {
		$url = add_query_arg(
			array(
				'action'     => $preview ? self::PREVIEW : self::DOWNLOAD,
				'product_id' => $id,
			),
			admin_url( 'admin-post.php' )
		);
		if ( ! $preview ) {
			return $url;
		}
		$args = array( '_wpnonce' => wp_create_nonce( self::preview_nonce( $id, $template, $attachment ) ) );
		if ( null !== $template ) {
			$args['template_id'] = rawurlencode( $template );
		}
		if ( $attachment ) {
			$args['download'] = '1';
		}
		return add_query_arg( $args, $url );
	}

	private static function preview_nonce( int $id, ?string $template, bool $attachment ): string {
		$action = self::PREVIEW . '_' . $id;
		return null === $template && ! $attachment ? $action : $action . '_' . ( $template ?? 'pelican/classic' ) . ( $attachment ? '_download' : '_inline' );
	}

	public function download(): void {
		$this->serve( false );
	}

	public function preview(): void {
		$this->serve( true );
	}

	private function serve( bool $preview ): never {
		if ( function_exists( 'ini_set' ) ) {
			// phpcs:ignore WordPress.PHP.IniSet.display_errors_Disallowed, PluginCheck.CodeAnalysis.PHPErrorReporting.IniDirectiveDisplay_errors, Squiz.PHP.DiscouragedFunctions.Discouraged -- Keep renderer warnings and fatal details out of HTTP responses.
			ini_set( 'display_errors', '0' );
		}
		nocache_headers();
		header( 'Cache-Control: private, no-store, max-age=0' );
		header( 'X-Content-Type-Options: nosniff' );
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- Accept only the exact server method.
		if ( 'GET' !== ( $_SERVER['REQUEST_METHOD'] ?? '' ) ) {
			header( 'Allow: GET' );
			$this->error( 405, __( 'This request method is unavailable.', 'pelican-pdf-product-sheets' ) );
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended, WordPress.Security.ValidatedSanitizedInput -- Input::id accepts only canonical positive integers. Public route. The preview nonce is checked below.
		$id         = Input::id( $_GET['product_id'] ?? null );
		$template   = null;
		$attachment = ! $preview;
		if ( $preview ) {
			// phpcs:disable WordPress.Security.NonceVerification.Recommended -- These values determine the nonce action verified below.
			$template = isset( $_GET['template_id'] ) && is_string( $_GET['template_id'] ) ? sanitize_text_field( wp_unslash( $_GET['template_id'] ) ) : null;
			// phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- Accept only the exact flag bound to the nonce.
			$attachment = '1' === ( $_GET['download'] ?? '' );
			$nonce      = isset( $_GET['_wpnonce'] ) && is_string( $_GET['_wpnonce'] ) ? sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) ) : '';
			if ( ( isset( $_GET['template_id'] ) && ! SchemaValidator::valid_identifier( $template ) ) || ! current_user_can( 'manage_woocommerce' ) || $id < 1 || ! current_user_can( 'edit_post', $id ) || ! wp_verify_nonce( $nonce, self::preview_nonce( $id, $template, $attachment ) ) ) {
				$this->error( 403, __( 'You cannot preview this product sheet.', 'pelican-pdf-product-sheets' ) );
			}
			// phpcs:enable
		} elseif ( 0 === $id ) {
			$this->error( 400, __( 'A valid product ID is required.', 'pelican-pdf-product-sheets' ) );
		}

		$status   = 200;
		$filename = 'product-sheet-' . $id;
		$slot     = false;
		ob_start();
		try {
			$product = ( $preview || $this->products->storefront_is_public() ) ? $this->products->eligible_product( $id ) : null;
			$pdf     = null;
			if ( null !== $product ) {
				$slot = $this->limit->acquire_slot();
				if ( false === $slot ) {
					$status = 503;
				} elseif ( ! $preview ) {
					// phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- The limiter validates the server address as an IP before use.
					$status = $this->limit->admit( (string) ( $_SERVER['REMOTE_ADDR'] ?? '' ) );
				}
				if ( 200 === $status ) {
					$pdf  = $this->documents->generate(
						'pelican/product-sheet',
						array(
							'product_id'  => $id,
							'preview'     => $preview,
							'template_id' => $template,
						)
					);
					$name = preg_replace( '/[^\p{L}\p{N}]+/u', '-', $product->get_name( 'edit' ) ) ?? '';
					$name = trim( mb_substr( $name, 0, 60, 'UTF-8' ), '-' );
					if ( '' !== $name ) {
						$filename = $name . '-' . $id;
					}
				}
			}
		} catch ( Throwable ) {
			$pdf = false;
		} finally {
			if ( false !== $slot ) {
				// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose -- Release the render slot.
				fclose( $slot );
			}
			ob_end_clean();
		}
		if ( 429 === $status || 503 === $status ) {
			header( 'Retry-After: ' . ( 429 === $status ? DownloadLimit::WINDOW : 1 ) );
			$this->error( $status, __( 'Product sheet generation is temporarily limited. Please try again shortly.', 'pelican-pdf-product-sheets' ) );
		}
		if ( null === $pdf ) {
			$this->error( 404, __( 'Product sheet unavailable.', 'pelican-pdf-product-sheets' ) );
		}
		if ( false === $pdf || headers_sent() ) {
			$this->error( 500, __( 'Pelican could not generate this PDF.', 'pelican-pdf-product-sheets' ) );
		}

		header( 'Content-Type: application/pdf' );
		$fallback = trim( preg_replace( '/[^a-zA-Z0-9-]+/', '', remove_accents( $filename ) ) ?? '', '-' );
		$fallback = (string) $id === $fallback ? 'product-sheet-' . $id : $fallback;
		header( 'Content-Disposition: ' . ( $attachment ? 'attachment' : 'inline' ) . '; filename="' . $fallback . '.pdf"; filename*=UTF-8\'\'' . rawurlencode( $filename . '.pdf' ) );
		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Verified binary PDF generated by the renderer.
		echo $pdf;
		exit;
	}

	private function error( int $status, string $message ): never {
		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Integer HTTP status, not response HTML.
		wp_die( esc_html( $message ), '', array( 'response' => $status ) );
		exit;
	}
}
