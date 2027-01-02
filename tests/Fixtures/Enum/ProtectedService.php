<?php declare(strict_types = 1);

namespace Tests\Fixtures\Enum;

class ProtectedService
{

	protected function __construct()
	{
		// Created only by descendants
	}

}
