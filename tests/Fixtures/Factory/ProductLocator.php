<?php declare(strict_types = 1);

namespace Tests\Fixtures\Factory;

interface ProductLocator
{

	public function get(string $name): object;

}
