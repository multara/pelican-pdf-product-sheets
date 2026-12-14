<?php
namespace Pelican\Templates;

use InvalidArgumentException;

final class SchemaException extends InvalidArgumentException {
	public function __construct( public readonly string $field, string $reason ) {
		parent::__construct( $field . ': ' . $reason );
	}
}
