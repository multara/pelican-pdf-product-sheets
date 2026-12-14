<?php
namespace Pelican\Templates;

use InvalidArgumentException;
use JsonException;
use Pelican\Api\BlockRegistry;
use Pelican\Core\Settings;
use stdClass;

// phpcs:disable WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Structured errors are never sent to clients.
final class SchemaValidator {
	private const MAX_BYTES = 65536;

	public function __construct( private readonly BlockRegistry $blocks ) {}

	public static function valid_identifier( mixed $value ): bool {
		return is_string( $value ) && strlen( $value ) <= 80 && 1 === preg_match( '~\A[a-z][a-z0-9-]*/[a-z][a-z0-9-]*\z~', $value );
	}

	public function validate( stdClass $definition ): stdClass {
		$definition = $this->snapshot( $definition, '$', 13 );
		$definition = $this->migrate( $definition );

		if ( ! self::valid_identifier( $definition->id ?? null ) ) {
			throw new SchemaException( 'id', 'Invalid template identifier' );
		}
		if ( array_diff( array_keys( get_object_vars( $definition ) ), array( 'schemaVersion', 'id', 'documentType', 'page', 'blocks' ) ) ) {
			throw new SchemaException( '$', 'Unknown template field' );
		}
		$fields = get_object_vars( $definition );
		if ( array_key_exists( 'documentType', $fields ) && 'pelican/product-sheet' !== $fields['documentType'] ) {
			throw new SchemaException( 'documentType', 'Unsupported document type' );
		}
		if ( array_key_exists( 'page', $fields ) ) {
			$this->validate_page( $fields['page'] );
		}
		if ( ! is_array( $definition->blocks ?? null ) || ! array_is_list( $definition->blocks ) || count( $definition->blocks ) < 1 || count( $definition->blocks ) > 50 ) {
			throw new SchemaException( 'blocks', 'Expected 1–50 blocks' );
		}

		$seen = array();
		foreach ( $definition->blocks as $index => $block ) {
			$path = "blocks[$index]";
			if ( ! $block instanceof stdClass || array_diff( array_keys( get_object_vars( $block ) ), array( 'id', 'type', 'settings', 'style' ) ) ) {
				throw new SchemaException( $path, 'Invalid block object' );
			}
			if ( ! is_string( $block->id ?? null ) || ! preg_match( '/\A[a-z][a-z0-9-]{0,63}\z/', $block->id ) || isset( $seen[ $block->id ] ) ) {
				throw new SchemaException( $path . '.id', 'Invalid or duplicate block identifier' );
			}
			$seen[ $block->id ] = true;
			if ( ! self::valid_identifier( $block->type ?? null ) || null === $this->blocks->get( $block->type ) ) {
				throw new SchemaException( $path . '.type', 'Unregistered block type' );
			}
			$block->settings = $this->normalize_settings(
				$block->type,
				property_exists( $block, 'settings' ) ? $block->settings : new stdClass(),
				$path . '.settings'
			);
			if ( property_exists( $block, 'style' ) ) {
				$this->validate_style( $block->style, $path . '.style' );
			}
		}
		return $this->snapshot( $definition, '$', 13 );
	}

	private function validate_page( mixed $page ): void {
		if ( ! $page instanceof stdClass || array_diff( array_keys( get_object_vars( $page ) ), array( 'size', 'orientation', 'margins' ) ) ) {
			throw new SchemaException( 'page', 'Invalid page object' );
		}
		if ( property_exists( $page, 'size' ) && ! in_array( $page->size, array( 'a4', 'letter' ), true ) ) {
			throw new SchemaException( 'page.size', 'Unsupported paper size' );
		}
		if ( property_exists( $page, 'orientation' ) && 'portrait' !== $page->orientation ) {
			throw new SchemaException( 'page.orientation', 'Unsupported orientation' );
		}
		if ( ! property_exists( $page, 'margins' ) ) {
			return;
		}
		if ( ! $page->margins instanceof stdClass || array_diff( array_keys( get_object_vars( $page->margins ) ), array( 'vertical', 'horizontal' ) ) ) {
			throw new SchemaException( 'page.margins', 'Invalid page margins' );
		}
		foreach ( get_object_vars( $page->margins ) as $axis => $points ) {
			if ( ! is_int( $points ) || $points < Settings::MIN_MARGIN || $points > Settings::MAX_MARGIN ) {
				throw new SchemaException( 'page.margins.' . $axis, 'Margin outside the allowed range' );
			}
		}
	}

	private function validate_style( mixed $style, string $path ): void {
		$presets = array(
			'align'        => array( 'left', 'center', 'right' ),
			'spacing'      => array( 'none', 'small', 'medium', 'large' ),
			'keepWithNext' => array( false, true ),
		);
		if ( ! $style instanceof stdClass ) {
			throw new SchemaException( $path, 'Expected style object' );
		}
		foreach ( get_object_vars( $style ) as $key => $value ) {
			if ( ! isset( $presets[ $key ] ) || ! in_array( $value, $presets[ $key ], true ) ) {
				throw new SchemaException( $path . '.' . $key, 'Unknown style or invalid preset' );
			}
		}
	}

	public function normalize_settings( string $type, mixed $value, string $path ): stdClass {
		$block = $this->blocks->get( $type );
		if ( ! $value instanceof stdClass || null === $block ) {
			throw new SchemaException( $path, 'Expected settings object for a registered block' );
		}
		try {
			return $this->snapshot( $block->normalize_settings( $this->snapshot( $value, $path, 10 ) ), $path, 10 );
		} catch ( InvalidArgumentException ) {
			throw new SchemaException( $path, 'Invalid block settings' );
		}
	}

	private function migrate( stdClass $definition ): stdClass {
		// Dispatch by source version here when a second schema version is introduced.
		// phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- Public JSON field.
		if ( 1 !== ( $definition->schemaVersion ?? null ) ) {
			throw new SchemaException( 'schemaVersion', 'Unsupported schema version' );
		}
		return $definition;
	}

	private function snapshot( stdClass $value, string $path, int $depth ): stdClass {
		$this->check_json_value( $value, $path, $depth );
		try {
			// phpcs:ignore WordPress.WP.AlternativeFunctions.json_encode_json_encode -- Reject invalid JSON instead of repairing it.
			$json = json_encode( $value, JSON_THROW_ON_ERROR, $depth );
			if ( strlen( $json ) > self::MAX_BYTES ) {
				throw new SchemaException( $path, 'Maximum document size exceeded' );
			}
			return json_decode( $json, false, $depth, JSON_THROW_ON_ERROR );
		} catch ( JsonException ) {
			throw new SchemaException( $path, 'Invalid JSON data or depth' );
		}
	}

	private function check_json_value( mixed $value, string $path, int $remaining_depth ): void {
		if ( is_scalar( $value ) || null === $value ) {
			return;
		}
		if ( $remaining_depth < 2 || ( ! is_array( $value ) && ! $value instanceof stdClass ) ) {
			throw new SchemaException( $path, 'Invalid JSON data or depth' );
		}
		if ( is_array( $value ) && ! array_is_list( $value ) ) {
			throw new SchemaException( $path, 'Use an object for named keys' );
		}
		foreach ( $value as $child ) {
			$this->check_json_value( $child, $path, $remaining_depth - 1 );
		}
	}
}
