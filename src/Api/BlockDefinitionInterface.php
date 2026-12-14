<?php
namespace Pelican\Api;

use stdClass;

interface BlockDefinitionInterface {
	public function normalize_settings( stdClass $settings ): stdClass;

	public function render( ProductSheetContext $context, stdClass $settings ): string;
}
