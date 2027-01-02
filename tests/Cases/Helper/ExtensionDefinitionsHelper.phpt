<?php declare(strict_types = 1);

use Contributte\DI\Decorator\Decorator;
use Contributte\DI\Extension\InjectValueExtension;
use Contributte\DI\Helper\ExtensionDefinitionsHelper;
use Contributte\Tester\Environment;
use Contributte\Tester\Toolkit;
use Nette\DI\Compiler;
use Nette\DI\CompilerExtension;
use Nette\DI\Container;
use Nette\DI\ContainerLoader;
use Tester\Assert;
use Tester\FileMock;
use Tests\Fixtures\Factory\FirstFactory;
use Tests\Fixtures\Factory\Product;
use Tests\Fixtures\Factory\ProductAccessor;
use Tests\Fixtures\Factory\ProductLocator;

require_once __DIR__ . '/../../bootstrap.php';

function createContainer(string $config, string $key): Container
{
	$loader = new ContainerLoader(Environment::getTestDir(), true);
	$class = $loader->load(static function (Compiler $compiler) use ($config): void {
		$compiler->addExtension('inject', new InjectValueExtension());
		$compiler->addExtension('decorator', new class extends CompilerExtension
		{

			public function beforeCompile(): void
			{
				Decorator::of($this->getContainerBuilder(), new ExtensionDefinitionsHelper($this->compiler))
					->decorate(Product::class)
					->addSetup('setup');
			}

		});
		$compiler->loadConfig(FileMock::create($config, 'neon'));
	}, $key);

	return new $class();
}

// Factories creating the same class are not duplicates
Toolkit::test(static function (): void {
	$container = createContainer('
		parameters:
			foo: bar
		inject:
			all: true
		services:
			first: Tests\Fixtures\Factory\FirstFactory
			second: Tests\Fixtures\Factory\SecondFactory
	', 'factories');

	foreach (['first', 'second'] as $name) {
		$product = $container->getService($name)->create();
		Assert::same('bar', $product->value);
		Assert::same(1, $product->setup);
	}
});

// Definitions are returned once in the original order, accessors and imported services are skipped
Toolkit::test(static function (): void {
	$compiler = new Compiler();
	$builder = $compiler->getContainerBuilder();
	$first = $builder->addDefinition('first')->setType(Product::class);
	$second = $builder->addDefinition('second')->setType(Product::class);
	$factory = $builder->addFactoryDefinition('factory')->setImplement(FirstFactory::class);
	$accessor = $builder->addAccessorDefinition('accessor')->setImplement(ProductAccessor::class)->setReference('@first');
	$imported = $builder->addImportedDefinition('imported')->setType(Product::class);

	$definitions = (new ExtensionDefinitionsHelper($compiler))
		->getServiceDefinitionsFromDefinitions([$second, $first, $accessor, $imported, $factory, $second, $factory]);

	Assert::count(3, $definitions);
	Assert::same($second, $definitions[0]);
	Assert::same($first, $definitions[1]);
	Assert::same($factory->getResultDefinition(), $definitions[2]);
});

// Locator referring to a service and a generated factory
Toolkit::test(static function (): void {
	$container = createContainer('
		parameters:
			foo: bar
		inject:
			all: true
		services:
			product: Tests\Fixtures\Factory\Product
			first: Tests\Fixtures\Factory\FirstFactory
			locator: Tests\Fixtures\Factory\ProductLocator(product: @product, factory: @first)
	', 'locator');

	$locator = $container->getService('locator');

	foreach ([$locator->get('product'), $locator->get('factory')->create()] as $product) {
		Assert::same('bar', $product->value);
		Assert::same(1, $product->setup);
	}
});

// Locator referring to an imported service
Toolkit::test(static function (): void {
	$container = createContainer('
		parameters:
			foo: bar
		inject:
			all: true
		services:
			product: Tests\Fixtures\Factory\Product
			imported:
				type: Tests\Fixtures\Factory\Product
				imported: true
			locator: Tests\Fixtures\Factory\ProductLocator(product: @product, imported: @imported)
	', 'importedLocator');
	$imported = new Product();
	$container->addService('imported', $imported);

	$locator = $container->getService('locator');

	Assert::same(1, $locator->get('product')->setup);
	Assert::same($imported, $locator->get('imported'));
	Assert::same(0, $imported->setup);
});

// Definitions behind a locator are found even if the referenced definitions are not given
Toolkit::test(static function (): void {
	$compiler = new Compiler();
	$builder = $compiler->getContainerBuilder();
	$product = $builder->addDefinition('product')->setType(Product::class);
	$factory = $builder->addFactoryDefinition('factory')->setImplement(FirstFactory::class);
	$locator = $builder->addLocatorDefinition('locator')
		->setImplement(ProductLocator::class)
		->setReferences(['factory' => '@factory', 'product' => '@product']);

	$definitions = (new ExtensionDefinitionsHelper($compiler))->getServiceDefinitionsFromDefinitions([$locator]);

	Assert::count(2, $definitions);
	Assert::same($factory->getResultDefinition(), $definitions[0]);
	Assert::same($product, $definitions[1]);
});
