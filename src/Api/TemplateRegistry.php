<?php
namespace Pelican\Api;

use Pelican\Templates\SchemaException;
use Pelican\Templates\SchemaValidator;
use stdClass;

final class TemplateRegistry {
	private array $definitions = array();
	private bool $frozen       = false;

	public function __construct( private readonly SchemaValidator $validator, stdClass $classic, string $label ) {
		$this->store( $this->validator->validate( $classic ), $label );
	}

	public function register( stdClass $definition, string $label ): bool {
		$id = $definition->id ?? null;
		if ( $this->frozen || ! SchemaValidator::valid_identifier( $id ) || str_starts_with( $id, 'pelican/' ) || isset( $this->definitions[ $id ] ) ) {
			return false;
		}
		try {
			$this->store( $this->validator->validate( $definition ), $label );
			return true;
		} catch ( SchemaException ) {
			return false;
		}
	}

	public function get( string $id ): ?stdClass {
		return isset( $this->definitions[ $id ] ) ? json_decode( $this->definitions[ $id ]['json'], false, 13, JSON_THROW_ON_ERROR ) : null;
	}

	public function label( string $id ): ?string {
		return $this->definitions[ $id ]['label'] ?? null;
	}

	/** @return array<string, string> Registered template IDs and display labels. */
	public function labels(): array {
		return array_map( static fn ( array $definition ): string => $definition['label'], $this->definitions );
	}

	public function freeze(): void {
		$this->frozen = true;
	}

	private function store( stdClass $definition, string $label ): void {
		$this->definitions[ $definition->id ] = array(
			// phpcs:ignore WordPress.WP.AlternativeFunctions.json_encode_json_encode -- Preserve already validated JSON without coercion.
			'json'  => json_encode( $definition, JSON_THROW_ON_ERROR ),
			'label' => $label,
		);
	}
}
