<?php
namespace Pelican\Api;

use Closure;
use Pelican\Templates\SchemaValidator;

final class DocumentTypeRegistry {
	private array $generators;
	private bool $frozen = false;

	public function __construct( Closure $product_sheet ) {
		$this->generators = array( 'pelican/product-sheet' => $product_sheet );
	}

	/** Register a generator that accepts a document request array and returns PDF bytes or null. */
	public function register( string $type, callable $generator ): bool {
		if ( $this->frozen || ! SchemaValidator::valid_identifier( $type ) || str_starts_with( $type, 'pelican/' ) || isset( $this->generators[ $type ] ) ) {
			return false;
		}
		$this->generators[ $type ] = Closure::fromCallable( $generator );
		return true;
	}

	public function generate( string $type, array $request ): ?string {
		return isset( $this->generators[ $type ] ) ? ( $this->generators[ $type ] )( $request ) : null;
	}

	public function freeze(): void {
		$this->frozen = true;
	}
}
