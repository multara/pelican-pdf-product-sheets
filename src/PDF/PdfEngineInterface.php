<?php
namespace Pelican\PDF;

interface PdfEngineInterface {
	/** Return PDF bytes for prepared, trusted HTML. Margins are in points. */
	public function render( string $html, string $paper, int $vertical_margin = 38, int $horizontal_margin = 44 ): string;
}
