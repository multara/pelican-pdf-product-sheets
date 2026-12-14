<?php
namespace Pelican\PDF;

use Pelican\Api\TemplateRegistry;
use Pelican\Core\Settings;
use Pelican\Product\ProductProvider;
use Pelican\Templates\SchemaValidator;
use Pelican\Templates\TemplateRendererInterface;
use RuntimeException;

final class GenerationService {
	public function __construct(
		private readonly Settings $settings,
		private readonly ProductProvider $products,
		private readonly TemplateRegistry $templates,
		private readonly SchemaValidator $validator,
		private readonly TemplateRendererInterface $renderer,
		private readonly PdfEngineInterface $engine
	) {}

	public function generate( int $product_id, bool $preview = false, ?string $preview_template = null ): ?string {
		$switched = switch_to_locale( get_locale() );
		try {
			return $this->render_sheet( $product_id, $preview, $preview_template );
		} finally {
			if ( $switched ) {
				restore_previous_locale();
			}
		}
	}

	private function render_sheet( int $product_id, bool $preview, ?string $preview_template ): ?string {
		$settings = $this->settings->get();
		$context  = $this->products->context( $product_id, $settings );
		if ( null === $context ) {
			return null;
		}

		$id       = $preview ? ( $preview_template ?? 'pelican/classic' ) : apply_filters( 'pelican_product_sheet_template_id', 'pelican/classic', $context );
		$template = is_string( $id ) ? $this->templates->get( $id ) : null;
		if ( ! $preview ) {
			$template ??= $this->templates->get( 'pelican/classic' );
		}
		if ( null === $template ) {
			return null;
		}

		foreach ( $template->blocks as $block ) {
			$block->settings = apply_filters( 'pelican_product_sheet_block_settings', $block->settings, $block->type, $template->id, $block->id, $context );
		}
		$template = $this->validator->validate( $template );
		$pdf      = $this->engine->render(
			$this->renderer->render( $template, $context ),
			$template->page->size ?? $settings['paper'],
			$template->page->margins->vertical ?? $settings['margin_vertical'],
			$template->page->margins->horizontal ?? $settings['margin_horizontal']
		);
		if ( ! str_starts_with( $pdf, '%PDF-' ) || strlen( $pdf ) > 10 * 1024 * 1024 ) {
			throw new RuntimeException( 'Invalid or oversized PDF output.' );
		}
		return $pdf;
	}
}
