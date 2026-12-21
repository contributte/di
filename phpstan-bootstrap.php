<?php declare(strict_types = 1);

use Nette\DI\Definitions\Definition;

// Load Nette's compatibility alias so PHPStan sees both names as the same type.
class_exists(Definition::class);
