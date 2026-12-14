<?php
namespace Pelican\Core;

final class Input {
	public static function document_root(): string|false {
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Resolve the server path without changing its characters.
		$root = isset( $_SERVER['DOCUMENT_ROOT'] ) && is_string( $_SERVER['DOCUMENT_ROOT'] ) ? wp_unslash( $_SERVER['DOCUMENT_ROOT'] ) : '';
		return '' !== $root ? realpath( $root ) : false;
	}

	public static function id( mixed $value ): int {
		if ( is_int( $value ) ) {
			return max( 0, $value );
		}
		if ( ! is_string( $value ) || ! preg_match( '/\A[1-9][0-9]{0,18}\z/', $value ) ) {
			return 0;
		}
		$number = (int) $value;
		return (string) $number === $value ? $number : 0;
	}
}
