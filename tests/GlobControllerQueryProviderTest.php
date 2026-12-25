<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests;

use Kcs\ClassFinder\Finder\ComposerFinder;
use Psr\Container\ContainerInterface;
use ReflectionClass;
use Symfony\Component\Cache\Adapter\NullAdapter;
use Symfony\Component\Cache\Psr16Cache;
use TheCodingMachine\GraphQLite\Annotations\Query;
use TheCodingMachine\GraphQLite\Discovery\Cache\HardClassFinderComputedCache;
use TheCodingMachine\GraphQLite\Discovery\KcsClassFinder;
use TheCodingMachine\GraphQLite\Discovery\StaticClassFinder;
use TheCodingMachine\GraphQLite\FieldsBuilder;
use TheCodingMachine\GraphQLite\GlobControllerQueryProvider;
use TheCodingMachine\GraphQLite\NamingStrategy;
use TheCodingMachine\GraphQLite\Operation;
use TheCodingMachine\GraphQLite\Tests\Fixtures\Containers\BasicAutoWiringContainer;
use TheCodingMachine\GraphQLite\Tests\Fixtures\Containers\EmptyContainer;
use TheCodingMachine\GraphQLite\Tests\Fixtures\LazyRootFields\PlainController;
use TheCodingMachine\GraphQLite\Tests\Fixtures\TestController;
use TheCodingMachine\GraphQLite\Utils\DescriptionResolver;
use TheCodingMachine\GraphQLite\Utils\FieldAccessorPrefixes;

use function array_diff_key;
use function array_keys;
use function md5;

class GlobControllerQueryProviderTest extends AbstractQueryProvider
{
    public function testGlob(): void
    {
        $controller = new TestController();

        $container = new class ([TestController::class => $controller]) implements ContainerInterface {
            /** @var array */
            private $controllers;

            public function __construct(array $controllers)
            {
                $this->controllers = $controllers;
            }

            public function get($id): mixed
            {
                return $this->controllers[$id];
            }

            public function has($id): bool
            {
                return isset($this->controllers[$id]);
            }
        };

        $namespace = 'TheCodingMachine\\GraphQLite\\Tests\\Fixtures';
        $finder = new ComposerFinder();
        $finder->inNamespace($namespace);
        $finder->filter(static fn (ReflectionClass $class) => $class->getNamespaceName() === $namespace); // Fix for recursive:false
        $hash = md5($namespace);

        $globControllerQueryProvider = new GlobControllerQueryProvider(
            $this->getFieldsBuilder(),
            $container,
            new KcsClassFinder($finder, $hash),
            new HardClassFinderComputedCache(new Psr16Cache(new NullAdapter())),
        );

        $queries = $globControllerQueryProvider->getFields(Operation::Query);
        $this->assertCount(11, $queries);

        $mutations = $globControllerQueryProvider->getFields(Operation::Mutation);
        $this->assertCount(2, $mutations);

        $subscriptions = $globControllerQueryProvider->getFields(Operation::Subscription);
        $this->assertCount(2, $subscriptions);
    }

    /** A subclass that filters the fields of a controller has to be asked for them. */
    public function testQueryRemovedByASubclassOfFieldsBuilderIsNotFound(): void
    {
        $fieldsBuilder = new class (
            $this->getAnnotationReader(),
            $this->getTypeMapper(),
            $this->getArgumentResolver(),
            $this->getTypeResolver(),
            $this->getDocBlockFactory(),
            new NamingStrategy(),
            $this->getRootTypeMapper(),
            $this->getParameterMiddlewarePipe(),
            [],
            [],
            new DescriptionResolver(true),
            new FieldAccessorPrefixes(),
        ) extends FieldsBuilder {
            public function getOperations(object $controller, Operation $operation): array
            {
                return array_diff_key(parent::getOperations($controller, $operation), ['plain' => true]);
            }
        };

        $queryProvider = new GlobControllerQueryProvider(
            $fieldsBuilder,
            new BasicAutoWiringContainer(new EmptyContainer()),
            new StaticClassFinder([PlainController::class]),
            new HardClassFinderComputedCache(new Psr16Cache(new NullAdapter())),
        );

        $this->assertSame(['named'], array_keys($queryProvider->getFields(Operation::Query)));
        $this->assertNull($queryProvider->findField(Operation::Query, 'plain'));
        $this->assertSame('named', $queryProvider->findField(Operation::Query, 'named')?->getName());
    }

    public function testAttributesOfAClassOutsideTheContainerAreNotRead(): void
    {
        $outsideContainer = new class {
            #[Query]
            public function valid(): string
            {
                return 'valid';
            }

            #[Query(unknownArgument: true)]
            public function invalid(): string
            {
                return 'invalid';
            }
        };
        $container = $this->createStub(ContainerInterface::class);
        $container->method('has')->willReturnCallback(static fn (string $id): bool => $id === PlainController::class);
        $container->method('get')->willReturn(new PlainController());

        $queryProvider = new GlobControllerQueryProvider(
            $this->getFieldsBuilder(),
            $container,
            new StaticClassFinder([$outsideContainer::class, PlainController::class]),
            new HardClassFinderComputedCache(new Psr16Cache(new NullAdapter())),
        );

        $this->assertSame(['plain', 'named'], array_keys($queryProvider->getFields(Operation::Query)));
    }
}
