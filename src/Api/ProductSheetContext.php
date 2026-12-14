<?php
namespace Pelican\Api;

final class ProductSheetContext {
	public function __construct( private readonly int $product_id, private readonly array $data ) {}

	public function product_id(): int {
		return $this->product_id;
	}

	public function data(): array {
		return $this->data;
	}
}
