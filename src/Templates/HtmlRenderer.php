<?php
namespace Pelican\Templates;

use Pelican\Api\BlockRegistry;
use Pelican\Api\ProductSheetContext;
use Pelican\Security\PrintMarkup;
use RuntimeException;
use stdClass;

final class HtmlRenderer implements TemplateRendererInterface {
	public function __construct( private readonly BlockRegistry $blocks, private readonly string $css ) {}

	public function render( stdClass $definition, ProductSheetContext $context ): string {
		// Classic keeps its first two block instances independently configurable.
		$classic     = 'pelican/classic' === $definition->id;
		$body        = '';
		$decoration  = '';
		$header_logo = '';
		foreach ( $definition->blocks as $instance ) {
			$block = $this->blocks->get( $instance->type );
			if ( null === $block ) {
				throw new RuntimeException( 'The document contains an unavailable block.' );
			}
			$fragment = $block->render( $context, $instance->settings );
			$builtin  = str_starts_with( $instance->type, 'pelican/' );
			if ( strlen( $fragment ) > ( $builtin ? 2 * 1024 * 1024 : 32768 ) ) {
				throw new RuntimeException( 'Block output exceeds the size limit.' );
			}
			$fragment = $builtin ? $fragment : PrintMarkup::sanitize( $fragment );
			if ( '' === trim( $fragment ) && ! ( $classic && 'contact' === $instance->id ) ) {
				continue;
			}
			$is_decoration = in_array( $instance->type, array( 'pelican/divider', 'pelican/spacer' ), true );
			$style         = (array) ( $instance->style ?? null );
			if ( $style ) {
				$alignment = $style['align'] ?? 'inherit';
				$spacing   = $style['spacing'] ?? 'none';
				$class     = 'block-align-' . $alignment . ' block-spacing-' . $spacing;
				if ( $style['keepWithNext'] ?? false ) {
					$class .= ' block-keep-next';
				}
				if ( $is_decoration ) {
					$class .= ' block-decoration';
				}
				$fragment = '<div class="' . esc_attr( $class ) . '">' . $fragment . '</div>';
			}
			if ( $classic && 'logo' === $instance->id ) {
				$header_logo = $fragment;
				continue;
			}
			if ( $classic && 'contact' === $instance->id ) {
				$fragment = self::classic_header( $header_logo, $fragment );
				if ( '' === $fragment ) {
					continue;
				}
			}
			if ( strlen( $body ) + strlen( $decoration ) + strlen( $fragment ) > 3 * 1024 * 1024 ) {
				throw new RuntimeException( 'Document markup exceeds the size limit.' );
			}
			if ( $is_decoration ) {
				if ( '' !== $body ) {
					$decoration .= $fragment;
				}
				continue;
			}
			$body      .= $decoration . $fragment;
			$decoration = '';
		}
		if ( '' === $body ) {
			throw new RuntimeException( 'The template produced no printable content.' );
		}
		return '<!doctype html><html lang="' . esc_attr( get_bloginfo( 'language' ) ) .
			'" dir="' . ( is_rtl() ? 'rtl' : 'ltr' ) . '"><head><meta charset="utf-8"><title>' .
			esc_html( $context->data()['title'] ) . '</title><style>' . $this->css .
			'</style></head><body' . ( $classic ? ' class="classic-sheet"' : '' ) . '>' . $body . '</body></html>';
	}

	private static function classic_header( string $logo, string $contact ): string {
		if ( '' === $logo && '' === $contact ) {
			return '';
		}
		$logo_cell    = '' === $logo ? '' : '<td class="classic-header-logo">' . $logo . '</td>';
		$contact_cell = '' === $contact ? '' : '<td class="classic-header-contact">' . $contact . '</td>';
		return '<table class="classic-header" role="presentation"><tbody><tr>' .
			$logo_cell . $contact_cell . '</tr></tbody></table>';
	}
}
