<?php declare(strict_types = 1);

namespace Tests\Fixtures\Factory;

class Product
{

	/** @value(%foo%) */
	public string $value;

	public int $setup = 0;

	public function setup(): void
	{
		$this->setup++;
	}

}
