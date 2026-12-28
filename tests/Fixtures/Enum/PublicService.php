<?php declare(strict_types = 1);

namespace Tests\Fixtures\Enum;

final class PublicService extends ProtectedService implements ServiceContract
{

	use SharedMethods;

	public function __construct()
	{
		parent::__construct();
	}

}
