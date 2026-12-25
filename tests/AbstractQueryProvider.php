<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests;

use GraphQL\Type\Definition\Type;
use Kcs\ClassFinder\FileFinder\CachedFileFinder;
use Kcs\ClassFinder\FileFinder\DefaultFileFinder;
use Kcs\ClassFinder\Finder\ComposerFinder;
use phpDocumentor\Reflection\TypeResolver as PhpDocumentorTypeResolver;
use PHPUnit\Framework\TestCase;
use Psr\Container\ContainerInterface;
use ReflectionProperty;
use Symfony\Component\Cache\Adapter\ArrayAdapter;
use Symfony\Component\Cache\Psr16Cache;
use TheCodingMachine\GraphQLite\AggregateQueryProvider;
use TheCodingMachine\GraphQLite\AnnotationReader;
use TheCodingMachine\GraphQLite\Cache\FilesSnapshot;
use TheCodingMachine\GraphQLite\Cache\SnapshotClassBoundCache;
use TheCodingMachine\GraphQLite\Containers\BasicAutoWiringContainer;
use TheCodingMachine\GraphQLite\Discovery\Cache\ClassFinderComputedCache;
use TheCodingMachine\GraphQLite\Discovery\Cache\HardClassFinderComputedCache;
use TheCodingMachine\GraphQLite\Discovery\ClassFinder;
use TheCodingMachine\GraphQLite\Discovery\KcsClassFinder;
use TheCodingMachine\GraphQLite\FactoryContext;
use TheCodingMachine\GraphQLite\FieldsBuilder;
use TheCodingMachine\GraphQLite\InputTypeGenerator;
use TheCodingMachine\GraphQLite\InputTypeUtils;
use TheCodingMachine\GraphQLite\Mappers\Parameters\ParameterMiddlewarePipe;
use TheCodingMachine\GraphQLite\Mappers\Parameters\ResolveInfoParameterHandler;
use TheCodingMachine\GraphQLite\Mappers\RecursiveTypeMapperInterface;
use TheCodingMachine\GraphQLite\Mappers\Root\RootTypeMapperInterface;
use TheCodingMachine\GraphQLite\Mappers\TypeMapperInterface;
use TheCodingMachine\GraphQLite\Reflection\DocBlock\CachedDocBlockFactory;
use TheCodingMachine\GraphQLite\Reflection\DocBlock\DocBlockFactory;
use TheCodingMachine\GraphQLite\Reflection\DocBlock\PhpDocumentorDocBlockFactory;
use TheCodingMachine\GraphQLite\SchemaFactory;
use TheCodingMachine\GraphQLite\Security\AuthenticationServiceInterface;
use TheCodingMachine\GraphQLite\Security\AuthorizationServiceInterface;
use TheCodingMachine\GraphQLite\Security\VoidAuthenticationService;
use TheCodingMachine\GraphQLite\Security\VoidAuthorizationService;
use TheCodingMachine\GraphQLite\Tests\Fixtures\Mocks\CapturingTypeMapperFactory;
use TheCodingMachine\GraphQLite\Tests\Fixtures\Mocks\MockResolvableInputObjectType;
use TheCodingMachine\GraphQLite\Tests\Fixtures\Mocks\TestObjectTypeMapper;
use TheCodingMachine\GraphQLite\Tests\Fixtures\TestObject;
use TheCodingMachine\GraphQLite\Tests\Loggers\ExceptionLogger;
use TheCodingMachine\GraphQLite\TypeGenerator;
use TheCodingMachine\GraphQLite\TypeRegistry;
use TheCodingMachine\GraphQLite\Types\ArgumentResolver;
use TheCodingMachine\GraphQLite\Types\MutableObjectType;
use TheCodingMachine\GraphQLite\Types\TypeResolver;

use function implode;
use function md5;

/** Gives tests the services of a schema that SchemaFactory built. */
abstract class AbstractQueryProvider extends TestCase
{
    private MutableObjectType|null $testObjectType = null;
    private MutableObjectType|null $testObjectType2 = null;
    private MockResolvableInputObjectType|null $inputTestObjectType = null;
    private FactoryContext|null $factoryContext = null;
    private ArgumentResolver|null $argumentResolver = null;
    private InputTypeUtils|null $inputTypeUtils = null;
    private ParameterMiddlewarePipe|null $parameterMiddlewarePipe = null;

    /** @param list<string> $namespaces */
    protected function createFactoryContext(
        TypeMapperInterface|null $typeMapper = null,
        array $namespaces = [],
        ContainerInterface|null $container = null,
        AuthenticationServiceInterface|null $authenticationService = null,
        AuthorizationServiceInterface|null $authorizationService = null,
    ): FactoryContext {
        $typeMapperFactory = new CapturingTypeMapperFactory($typeMapper);
        $schemaFactory = (new SchemaFactory($this->createCache(), $container ?? new AutowiringContainer()))
            ->prodMode()
            ->setAuthenticationService($authenticationService ?? new VoidAuthenticationService())
            ->setAuthorizationService($authorizationService ?? new VoidAuthorizationService())
            ->addTypeMapperFactory($typeMapperFactory)
            // The factory refuses to build a schema without a query provider.
            ->addQueryProvider(new AggregateQueryProvider([]));

        foreach ($namespaces as $namespace) {
            $schemaFactory->addNamespace($namespace);
        }

        $schemaFactory->createSchema();

        return $typeMapperFactory->context;
    }

    /** The context that the getters below read */
    protected function getFactoryContext(): FactoryContext
    {
        return $this->factoryContext ??= $this->createFactoryContext($this->getTestObjectTypeMapper());
    }

    protected function getTestObjectTypeMapper(): TestObjectTypeMapper
    {
        return new TestObjectTypeMapper($this->getTestObjectType(), $this->getTestObjectType2(), $this->getInputTestObjectType());
    }

    protected function getTestObjectType(): MutableObjectType
    {
        return $this->testObjectType ??= new MutableObjectType([
            'name' => 'TestObject',
            'fields' => [
                'test' => Type::string(),
            ],
        ]);
    }

    protected function getTestObjectType2(): MutableObjectType
    {
        return $this->testObjectType2 ??= new MutableObjectType([
            'name' => 'TestObject2',
            'fields' => [
                'test' => Type::string(),
            ],
        ]);
    }

    protected function getInputTestObjectType(): MockResolvableInputObjectType
    {
        return $this->inputTestObjectType ??= new MockResolvableInputObjectType([
            'name' => 'TestObjectInput',
            'fields' => [
                'test' => Type::string(),
            ],
        ], static function ($source, $args) {
            return new TestObject($args['test']);
        });
    }

    protected function getTypeMapper(): RecursiveTypeMapperInterface
    {
        return $this->getFactoryContext()->recursiveTypeMapper;
    }

    protected function getArgumentResolver(): ArgumentResolver
    {
        return $this->argumentResolver ??= new ArgumentResolver();
    }

    protected function getRegistry(): ContainerInterface
    {
        return $this->getFactoryContext()->container;
    }

    protected function buildAutoWiringContainer(ContainerInterface $container): BasicAutoWiringContainer
    {
        return new BasicAutoWiringContainer($container);
    }

    protected function getAnnotationReader(): AnnotationReader
    {
        return $this->getFactoryContext()->annotationReader();
    }

    protected function getParameterMiddlewarePipe(): ParameterMiddlewarePipe
    {
        if ($this->parameterMiddlewarePipe === null) {
            $this->parameterMiddlewarePipe = new ParameterMiddlewarePipe();
            $this->parameterMiddlewarePipe->pipe(new ResolveInfoParameterHandler());
        }

        return $this->parameterMiddlewarePipe;
    }

    protected function getDocBlockFactory(): DocBlockFactory
    {
        return new CachedDocBlockFactory(
            new SnapshotClassBoundCache($this->createCache(), FilesSnapshot::alwaysUnchanged(...)),
            PhpDocumentorDocBlockFactory::default(),
        );
    }

    protected function getRootTypeMapper(): RootTypeMapperInterface
    {
        return (new ReflectionProperty(FieldsBuilder::class, 'rootTypeMapper'))->getValue($this->getFieldsBuilder());
    }

    protected function getFieldsBuilder(): FieldsBuilder
    {
        return $this->getFactoryContext()->fieldsBuilder;
    }

    protected function getTypeGenerator(): TypeGenerator
    {
        return $this->getFactoryContext()->typeGenerator;
    }

    protected function getInputTypeGenerator(): InputTypeGenerator
    {
        return $this->getFactoryContext()->inputTypeGenerator;
    }

    protected function getInputTypeUtils(): InputTypeUtils
    {
        return $this->inputTypeUtils ??= new InputTypeUtils(
            $this->getAnnotationReader(),
            $this->getFactoryContext()->namingStrategy,
        );
    }

    protected function getTypeResolver(): TypeResolver
    {
        return $this->getFactoryContext()->typeResolver;
    }

    protected function getTypeRegistry(): TypeRegistry
    {
        return $this->getFactoryContext()->typeRegistry;
    }

    protected static function resolveType(string $type): \phpDocumentor\Reflection\Type
    {
        return (new PhpDocumentorTypeResolver())->resolve($type);
    }

    protected function getClassFinder(array|string $namespaces): ClassFinder
    {
        $finder = new ComposerFinder();

        foreach ((array) $namespaces as $namespace) {
            $finder->inNamespace($namespace);
        }

        $arrayAdapter = new ArrayAdapter();
        $arrayAdapter->setLogger(new ExceptionLogger());

        $finder = $finder->withFileFinder(new CachedFileFinder(new DefaultFileFinder(), $arrayAdapter));

        $hash = md5(implode(',', (array) $namespaces));

        return new KcsClassFinder($finder, $hash);
    }

    protected function getClassFinderComputedCache(): ClassFinderComputedCache
    {
        return new HardClassFinderComputedCache($this->createCache());
    }

    /** A cache that throws what it would only log */
    private function createCache(): Psr16Cache
    {
        $arrayAdapter = new ArrayAdapter();
        $arrayAdapter->setLogger(new ExceptionLogger());

        return new Psr16Cache($arrayAdapter);
    }
}
