<?php
namespace Pelican\Templates;

use Pelican\Api\ProductSheetContext;
use stdClass;

interface TemplateRendererInterface {
	public function render( stdClass $definition, ProductSheetContext $context ): string;
}
