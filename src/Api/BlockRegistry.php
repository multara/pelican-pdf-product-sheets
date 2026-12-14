<?php
namespace Pelican\Api;

use Pelican\Templates\SchemaValidator;

final class BlockRegistry {
	private array $definitions = array();
	private bool $frozen       = false;

	/** @param array<string, BlockDefinitionInterface> $builtins Built-in definitions. */
	public function __construct( array $builtins ) {
		$this->definitions = $builtins;
	}

	public function register( string $type, BlockDefinitionInterface $definition ): bool {
		if ( $this->frozen || ! SchemaValidator::valid_identifier( $type ) || str_starts_with( $type, 'pelican/' ) || isset( $this->definitions[ $type ] ) ) {
			return false;
		}
		$this->definitions[ $type ] = $definition;
		return true;
	}

	public function get( string $type ): ?BlockDefinitionInterface {
		return $this->definitions[ $type ] ?? null;
	}

	public function freeze(): void {
		$this->frozen = true;
	}
}
