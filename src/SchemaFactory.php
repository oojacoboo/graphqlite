<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite;

use Composer\Autoload\ClassLoader;
use Composer\InstalledVersions;
use GraphQL\Type\SchemaConfig;
use Kcs\ClassFinder\FileFinder\CachedFileFinder;
use Kcs\ClassFinder\FileFinder\DefaultFileFinder;
use Kcs\ClassFinder\Finder\ComposerFinder;
use Kcs\ClassFinder\Finder\FinderInterface;
use Psr\Container\ContainerInterface;
use Psr\SimpleCache\CacheInterface;
use ReflectionClass;
use ReflectionProperty;
use Symfony\Component\Cache\Adapter\ArrayAdapter;
use Symfony\Component\Cache\Adapter\Psr16Adapter;
use Symfony\Component\ExpressionLanguage\ExpressionLanguage;
use TheCodingMachine\GraphQLite\Cache\ClassBoundCache;
use TheCodingMachine\GraphQLite\Cache\FilesSnapshot;
use TheCodingMachine\GraphQLite\Cache\ModificationTimes;
use TheCodingMachine\GraphQLite\Cache\SnapshotClassBoundCache;
use TheCodingMachine\GraphQLite\Directives\DirectiveApplier;
use TheCodingMachine\GraphQLite\Directives\DirectiveAstBuilder;
use TheCodingMachine\GraphQLite\Directives\DirectiveRegistry;
use TheCodingMachine\GraphQLite\Directives\Discovery\DirectiveClassFinder;
use TheCodingMachine\GraphQLite\Discovery\Cache\HardClassFinderComputedCache;
use TheCodingMachine\GraphQLite\Discovery\Cache\SnapshotClassFinderComputedCache;
use TheCodingMachine\GraphQLite\Discovery\ClassFinder;
use TheCodingMachine\GraphQLite\Discovery\KcsClassFinder;
use TheCodingMachine\GraphQLite\Discovery\SnapshotFileFinder;
use TheCodingMachine\GraphQLite\Discovery\StaticClassFinder;
use TheCodingMachine\GraphQLite\Mappers\ClassFinderTypeMapper;
use TheCodingMachine\GraphQLite\Mappers\CompositeTypeMapper;
use TheCodingMachine\GraphQLite\Mappers\Parameters\ContainerParameterHandler;
use TheCodingMachine\GraphQLite\Mappers\Parameters\InjectUserParameterHandler;
use TheCodingMachine\GraphQLite\Mappers\Parameters\ParameterMiddlewareInterface;
use TheCodingMachine\GraphQLite\Mappers\Parameters\ParameterMiddlewarePipe;
use TheCodingMachine\GraphQLite\Mappers\Parameters\PrefetchParameterMiddleware;
use TheCodingMachine\GraphQLite\Mappers\Parameters\ResolveInfoParameterHandler;
use TheCodingMachine\GraphQLite\Mappers\RecursiveTypeMapper;
use TheCodingMachine\GraphQLite\Mappers\Root\BaseTypeMapper;
use TheCodingMachine\GraphQLite\Mappers\Root\CompoundTypeMapper;
use TheCodingMachine\GraphQLite\Mappers\Root\EnumTypeMapper;
use TheCodingMachine\GraphQLite\Mappers\Root\FinalRootTypeMapper;
use TheCodingMachine\GraphQLite\Mappers\Root\LastDelegatingTypeMapper;
use TheCodingMachine\GraphQLite\Mappers\Root\NullableTypeMapperAdapter;
use TheCodingMachine\GraphQLite\Mappers\Root\PorpaginasTypeMapper;
use TheCodingMachine\GraphQLite\Mappers\Root\RootTypeMapperFactoryInterface;
use TheCodingMachine\GraphQLite\Mappers\Root\RootTypeMapperInterface;
use TheCodingMachine\GraphQLite\Mappers\TypeMapperFactoryInterface;
use TheCodingMachine\GraphQLite\Mappers\TypeMapperInterface;
use TheCodingMachine\GraphQLite\Middlewares\AccessMiddleware;
use TheCodingMachine\GraphQLite\Middlewares\CostFieldMiddleware;
use TheCodingMachine\GraphQLite\Middlewares\FieldMiddlewareInterface;
use TheCodingMachine\GraphQLite\Middlewares\InputFieldMiddlewareInterface;
use TheCodingMachine\GraphQLite\Reflection\DocBlock\CachedDocBlockFactory;
use TheCodingMachine\GraphQLite\Reflection\DocBlock\PhpDocumentorDocBlockFactory;
use TheCodingMachine\GraphQLite\Security\AccessCheck;
use TheCodingMachine\GraphQLite\Security\AuthenticationServiceInterface;
use TheCodingMachine\GraphQLite\Security\AuthorizationServiceInterface;
use TheCodingMachine\GraphQLite\Security\FailAuthenticationService;
use TheCodingMachine\GraphQLite\Security\FailAuthorizationService;
use TheCodingMachine\GraphQLite\Security\SecurityExpressionLanguageProvider;
use TheCodingMachine\GraphQLite\Types\ArgumentResolver;
use TheCodingMachine\GraphQLite\Types\InputTypeValidatorInterface;
use TheCodingMachine\GraphQLite\Types\TypeResolver;
use TheCodingMachine\GraphQLite\Utils\Deprecation;
use TheCodingMachine\GraphQLite\Utils\DescriptionResolver;
use TheCodingMachine\GraphQLite\Utils\FieldAccessorPrefixes;
use TheCodingMachine\GraphQLite\Utils\NamespacedCache;

use function array_reverse;
use function array_unshift;
use function array_walk_recursive;
use function assert;
use function class_alias;
use function class_exists;
use function get_cfg_var;
use function implode;
use function is_object;
use function md5;
use function preg_replace;
use function serialize;
use function str_contains;
use function substr;

/**
 * A class to help getting started with GraphQLite.
 * It is in charge of creating a schema with most sensible defaults.
 */
class SchemaFactory
{
    /** What has the same name in the Annotations and the Attributes namespace */
    private const ATTRIBUTES = [
        'AbstractGraphQLElement',
        'Autowire',
        'Cost',
        'Decorate',
        'EnumValue',
        'ExtendType',
        'Factory',
        'FailWith',
        'Field',
        'HideIfUnauthorized',
        'HideParameter',
        'InjectUser',
        'Input',
        'Logged',
        'MagicField',
        'Mutation',
        'Prefetch',
        'Query',
        'Right',
        'Security',
        'SourceField',
        'Subscription',
        'Type',
        'UseInputType',
        'Exceptions\ClassNotFoundException',
        'Exceptions\DuplicateDescriptionOnTypeException',
        'Exceptions\InvalidParameterException',
    ];

    /** @var array<int,string> */
    private array $namespaces = [];

    /** @var list<QueryProviderInterface> */
    private array $queryProviders = [];

    /** @var QueryProviderFactoryInterface[] */
    private array $queryProviderFactories = [];

    /** @var RootTypeMapperFactoryInterface[] */
    private array $rootTypeMapperFactories = [];

    /** @var list<TypeMapperInterface> */
    private array $typeMappers = [];

    /** @var TypeMapperFactoryInterface[] */
    private array $typeMapperFactories = [];

    /** @var ParameterMiddlewareInterface[] */
    private array $parameterMiddlewares = [];

    private AuthenticationServiceInterface|null $authenticationService = null;

    private AuthorizationServiceInterface|null $authorizationService = null;

    private InputTypeValidatorInterface|null $inputTypeValidator = null;

    private NamingStrategyInterface|null $namingStrategy = null;

    private FieldAccessorPrefixes|null $fieldAccessorPrefixes = null;

    private ClassFinder|FinderInterface|null $finder = null;

    private SchemaConfig|null $schemaConfig = null;

    private bool $devMode = true;

    /**
     * When true (default), docblock summaries are used as a fallback description for any schema
     * element whose attribute did not specify an explicit description. When false, only explicit
     * descriptions populate the schema, preventing internal developer docblocks from leaking to
     * public API consumers.
     */
    private bool $useDocblockDescriptions = true;

    /** When true (default), arguments and input fields typed `T|Undefined` say in their description whether null is accepted */
    private bool $useUndefinedDescriptions = true;

    /** @var array<int, FieldMiddlewareInterface> */
    private array $fieldMiddlewares = [];

    /** @var array<int, InputFieldMiddlewareInterface> */
    private array $inputFieldMiddlewares = [];

    private ExpressionLanguage|null $expressionLanguage = null;

    private string $cacheNamespace;

    /**
     * @param ClassBoundCache|null $classBoundCache Removed in GraphQLite 9; choose {@see prodMode()} or {@see devMode()},
     *     or wrap the PSR-16 cache you pass
     */
    public function __construct(
        private readonly CacheInterface $cache,
        private readonly ContainerInterface $container,
        private ClassBoundCache|null $classBoundCache = null,
    ) {
        $this->cacheNamespace = substr(md5(InstalledVersions::getVersion('thecodingmachine/graphqlite') ?? ''), 0, 8);
        self::declareNewNames();
        self::noticeClassBoundCache($classBoundCache);
    }

    /** opcache preloading can declare a class without running its file, which is what gives the class its new name */
    private static function declareNewNames(): void
    {
        if (! get_cfg_var('opcache.preload')) {
            return;
        }

        $names = [
            'MissingAttributeException' => 'MissingAnnotationException',
            'Attributes\TooManyAttributesException' => 'Annotations\TooManyAnnotationsException',
        ];
        foreach (self::ATTRIBUTES as $name) {
            $names['Attributes\\' . $name] = 'Annotations\\' . $name;
        }

        foreach ($names as $newName => $oldName) {
            if (! class_exists(__NAMESPACE__ . '\\' . $oldName, false) || class_exists(__NAMESPACE__ . '\\' . $newName, false)) {
                continue;
            }

            class_alias(__NAMESPACE__ . '\\' . $oldName, __NAMESPACE__ . '\\' . $newName);
        }
    }

    /**
     * Registers a namespace that can contain GraphQL types or controllers.
     */
    public function addNamespace(string $namespace): self
    {
        $this->namespaces[] = $namespace;

        return $this;
    }

    /**
     * Registers a query provider.
     */
    public function addQueryProvider(QueryProviderInterface $queryProvider): self
    {
        $this->queryProviders[] = $queryProvider;

        return $this;
    }

    /**
     * Registers a query provider factory.
     */
    public function addQueryProviderFactory(QueryProviderFactoryInterface $queryProviderFactory): self
    {
        $this->queryProviderFactories[] = $queryProviderFactory;

        return $this;
    }

    /**
     * Registers a root type mapper factory.
     */
    public function addRootTypeMapperFactory(RootTypeMapperFactoryInterface $rootTypeMapperFactory): self
    {
        $this->rootTypeMapperFactories[] = $rootTypeMapperFactory;

        return $this;
    }

    /**
     * Registers a type mapper.
     */
    public function addTypeMapper(TypeMapperInterface $typeMapper): self
    {
        $this->typeMappers[] = $typeMapper;

        return $this;
    }

    /**
     * Registers a type mapper factory.
     */
    public function addTypeMapperFactory(TypeMapperFactoryInterface $typeMapperFactory): self
    {
        $this->typeMapperFactories[] = $typeMapperFactory;

        return $this;
    }

    /**
     * Registers a parameter middleware.
     */
    public function addParameterMiddleware(ParameterMiddlewareInterface $parameterMiddleware): self
    {
        $this->parameterMiddlewares[] = $parameterMiddleware;

        return $this;
    }

    public function setAuthenticationService(AuthenticationServiceInterface $authenticationService): self
    {
        $this->authenticationService = $authenticationService;

        return $this;
    }

    public function setAuthorizationService(AuthorizationServiceInterface $authorizationService): self
    {
        $this->authorizationService = $authorizationService;

        return $this;
    }

    public function setInputTypeValidator(InputTypeValidatorInterface|null $inputTypeValidator): self
    {
        $this->inputTypeValidator = $inputTypeValidator;

        return $this;
    }

    public function setNamingStrategy(NamingStrategyInterface $namingStrategy): self
    {
        $this->namingStrategy = $namingStrategy;

        return $this;
    }

    /**
     * Configures the method-name prefixes stripped to derive field names and matched when resolving
     * property accessors. Getter prefixes map read methods to output fields; setter prefixes map
     * write methods to input fields. A prefix is only stripped on a camelCase boundary, so
     * "isEnabled" becomes "enabled" while "issue" is left untouched. The defaults preserve
     * GraphQLite's historical behavior.
     *
     * @param list<string> $getters
     * @param list<string> $setters
     */
    public function stripFieldPrefixes(array $getters = ['get', 'is'], array $setters = ['set']): self
    {
        $this->fieldAccessorPrefixes = new FieldAccessorPrefixes($getters, $setters);

        return $this;
    }

    /** Each schema gets a copy; read what createSchema() adds to it from {@see Schema::getConfig()} */
    public function setSchemaConfig(SchemaConfig $schemaConfig): self
    {
        $this->schemaConfig = $schemaConfig;

        return $this;
    }

    public function setFinder(ClassFinder|FinderInterface $finder): self
    {
        $this->finder = $finder;

        return $this;
    }

    /**
     * Set a custom class bound cache. By default in dev mode it looks at file modification times.
     *
     * @deprecated Choose {@see prodMode()} or {@see devMode()}, or wrap the PSR-16 cache you pass. Removed in GraphQLite 9.
     */
    public function setClassBoundCache(ClassBoundCache|null $classBoundCache): self
    {
        self::noticeClassBoundCache($classBoundCache);
        $this->classBoundCache = $classBoundCache;

        return $this;
    }

    /**
     * Sets GraphQLite in "prod" mode (cache settings optimized for best performance).
     * Passing `false` switches to "dev" mode instead, e.g. `->prodMode($isProd)`.
     */
    public function prodMode(bool $enabled = true): self
    {
        $this->devMode = ! $enabled;

        return $this;
    }

    /**
     * Sets GraphQLite in "dev" mode (this is the default mode: cache settings optimized for best developer experience).
     * Passing `false` switches to "prod" mode instead, e.g. `->devMode($isDev)`.
     */
    public function devMode(bool $enabled = true): self
    {
        $this->devMode = $enabled;

        return $this;
    }

    /**
     * Controls whether docblock summaries are used as a fallback description for schema elements
     * whose attributes did not provide an explicit `description` argument.
     *
     * Enabled by default for backwards compatibility. Disable this to ensure only explicit
     * descriptions populate the GraphQL schema, preventing internal developer docblocks
     * (implementation notes, @see references, reminders) from leaking to API consumers.
     */
    public function setDocblockDescriptionsEnabled(bool $enabled): self
    {
        $this->useDocblockDescriptions = $enabled;

        return $this;
    }

    /**
     * Controls whether arguments and input fields whose PHP type contains `Undefined` list an item after their
     * description: "May be omitted; null is accepted." or "May be omitted; null is not accepted."
     *
     * GraphQL types can't express "optional but not nullable", and applied directives aren't exposed by
     * introspection, so the description is the only place every client sees it. Enabled by default.
     */
    public function setUndefinedDescriptionsEnabled(bool $enabled): self
    {
        $this->useUndefinedDescriptions = $enabled;

        return $this;
    }

    /**
     * Registers a field middleware (used to parse custom annotations that modify the GraphQLite behaviour in Fields/Queries/Mutations.
     */
    public function addFieldMiddleware(FieldMiddlewareInterface $fieldMiddleware): self
    {
        $this->fieldMiddlewares[] = $fieldMiddleware;

        return $this;
    }

    /**
     * Registers a input field middleware (used to parse custom annotations that modify the GraphQLite behaviour in Fields/Queries/Mutations.
     */
    public function addInputFieldMiddleware(InputFieldMiddlewareInterface $inputFieldMiddleware): self
    {
        $this->inputFieldMiddlewares[] = $inputFieldMiddleware;

        return $this;
    }

    /**
     * Sets a custom expression language to use.
     * ExpressionLanguage is used to evaluate expressions in the "Security" tag.
     */
    public function setExpressionLanguage(ExpressionLanguage $expressionLanguage): self
    {
        $this->expressionLanguage = $expressionLanguage;

        return $this;
    }

    public function createSchema(): Schema
    {
        // 1. The shared services
        $namespacedCache = new NamespacedCache($this->cache);
        $modificationTimes = new ModificationTimes();
        $classBoundCache = $this->classBoundCache ?: new SnapshotClassBoundCache(
            $this->cache,
            $this->devMode
                ? static fn (ReflectionClass $class, bool $withInheritance) => FilesSnapshot::forClass($class, $withInheritance, $modificationTimes)
                : FilesSnapshot::alwaysUnchanged(...),
            $modificationTimes,
        );
        $classFinder = $this->createClassFinder($modificationTimes);
        $classFinderComputedCache = $this->devMode ?
            new SnapshotClassFinderComputedCache($this->cache, $modificationTimes) :
            new HardClassFinderComputedCache($this->cache);

        $annotationReader = new AnnotationReader();
        $docBlockFactory = new CachedDocBlockFactory($classBoundCache, PhpDocumentorDocBlockFactory::default());
        $descriptionResolver = new DescriptionResolver($this->useDocblockDescriptions, $this->useUndefinedDescriptions);
        $fieldAccessorPrefixes = $this->fieldAccessorPrefixes ?? new FieldAccessorPrefixes();
        $namingStrategy = $this->namingStrategy ?: new NamingStrategy($fieldAccessorPrefixes);
        $typeRegistry = new TypeRegistry();
        $typeResolver = new TypeResolver();
        $callableResolver = new CallableResolver($this->container);

        $directiveRegistry = new DirectiveRegistry(
            $annotationReader,
            new DirectiveClassFinder($classFinder, $classFinderComputedCache),
        );
        $directiveRegistry->discover();
        $directiveAstBuilder = new DirectiveAstBuilder($directiveRegistry);

        // 2. What changes fields, input fields and types
        $authenticationService = $this->authenticationService ?: new FailAuthenticationService();
        $authorizationService = $this->authorizationService ?: new FailAuthorizationService();
        $expressionLanguage = $this->expressionLanguage ?: new ExpressionLanguage(new Psr16Adapter($this->cache, $this->cacheNamespace));
        $expressionLanguage->registerProvider(new SecurityExpressionLanguageProvider());
        $accessMiddleware = new AccessMiddleware(
            new AccessCheck($expressionLanguage, $authenticationService, $authorizationService, $callableResolver),
        );
        $directiveApplier = new DirectiveApplier($directiveRegistry, $directiveAstBuilder);
        $fieldMiddlewares = [...$this->fieldMiddlewares, $accessMiddleware, new CostFieldMiddleware(), $directiveApplier];
        $inputFieldMiddlewares = [...$this->inputFieldMiddlewares, $accessMiddleware, $directiveApplier];

        // 3. The builders of fields and types, and the context that gives them to the factories
        $compositeTypeMapper = new CompositeTypeMapper();
        $recursiveTypeMapper = new RecursiveTypeMapper($compositeTypeMapper, $namingStrategy, $namespacedCache, $typeRegistry, $annotationReader);
        $lastTopRootTypeMapper = new LastDelegatingTypeMapper();
        $topRootTypeMapper = new NullableTypeMapperAdapter($lastTopRootTypeMapper);

        $parameterMiddlewarePipe = new ParameterMiddlewarePipe();
        $fieldsBuilder = new FieldsBuilder(
            $annotationReader,
            $recursiveTypeMapper,
            new ArgumentResolver(),
            $typeResolver,
            $docBlockFactory,
            $namingStrategy,
            $topRootTypeMapper,
            $parameterMiddlewarePipe,
            $fieldMiddlewares,
            $inputFieldMiddlewares,
            $descriptionResolver,
            $fieldAccessorPrefixes,
        );
        foreach ($this->parameterMiddlewares as $parameterMiddleware) {
            $parameterMiddlewarePipe->pipe($parameterMiddleware);
        }
        $parameterMiddlewarePipe->pipe(new ResolveInfoParameterHandler());
        $parameterMiddlewarePipe->pipe(new PrefetchParameterMiddleware(new ParameterizedCallableResolver($fieldsBuilder, $callableResolver)));
        $parameterMiddlewarePipe->pipe(new ContainerParameterHandler($this->container));
        $parameterMiddlewarePipe->pipe(new InjectUserParameterHandler($authenticationService));

        $inputTypeUtils = new InputTypeUtils($annotationReader, $namingStrategy);
        $context = new FactoryContext(
            $annotationReader,
            $typeResolver,
            $namingStrategy,
            $typeRegistry,
            $recursiveTypeMapper,
            $topRootTypeMapper,
            $fieldsBuilder,
            new TypeGenerator($annotationReader, $namingStrategy, $typeRegistry, $this->container, $recursiveTypeMapper, $fieldsBuilder, $docBlockFactory, $descriptionResolver, $directiveApplier),
            new InputTypeGenerator($inputTypeUtils, $fieldsBuilder, $this->inputTypeValidator, $annotationReader, $docBlockFactory, $descriptionResolver, $directiveApplier),
            $inputTypeUtils,
            $this->inputTypeValidator,
            $this->container,
            $namespacedCache,
            $classFinder,
            $classFinderComputedCache,
            $classBoundCache,
        );

        // 4. The rest of the root type mappers, from the last one to the first
        $rootTypeMapper = new FinalRootTypeMapper($recursiveTypeMapper);
        $rootTypeMapper = new BaseTypeMapper($rootTypeMapper, $recursiveTypeMapper, $topRootTypeMapper);
        $rootTypeMapper = new PorpaginasTypeMapper($rootTypeMapper, $recursiveTypeMapper, $typeRegistry);
        $rootTypeMapper = new EnumTypeMapper($rootTypeMapper, $annotationReader, $docBlockFactory, $classFinder, $classFinderComputedCache, $descriptionResolver, $directiveRegistry, $directiveAstBuilder);
        $lastTopRootTypeMapper->setNext($this->createRootTypeMapper($rootTypeMapper, $context));

        // 5. The type mappers, the query providers and the schema
        if ($this->namespaces) {
            // Before the factories run, because they may map a class of a namespace
            $compositeTypeMapper->addTypeMapper(new ClassFinderTypeMapper(
                $classFinder,
                $context->typeGenerator,
                $context->inputTypeGenerator,
                $inputTypeUtils,
                $this->container,
                $annotationReader,
                $namingStrategy,
                $recursiveTypeMapper,
                $classFinderComputedCache,
            ));
        }
        foreach ($this->createTypeMappers($context) as $typeMapper) {
            $compositeTypeMapper->addTypeMapper($typeMapper);
        }

        return new Schema(
            new AggregateQueryProvider($this->createQueryProviders($context)),
            $recursiveTypeMapper,
            $typeResolver,
            $topRootTypeMapper,
            $this->schemaConfig === null ? null : clone $this->schemaConfig,
            $directiveRegistry->webonyxDirectives(),
        );
    }

    /** Puts the root type mappers of the factories before $last, in the order they were added */
    private function createRootTypeMapper(RootTypeMapperInterface $last, FactoryContext $context): RootTypeMapperInterface
    {
        foreach (array_reverse($this->rootTypeMapperFactories) as $rootTypeMapperFactory) {
            $last = $rootTypeMapperFactory->create($last, $context);
        }

        return new CompoundTypeMapper($last, $context->rootTypeMapper, $context->namingStrategy, $context->typeRegistry, $context->recursiveTypeMapper);
    }

    /**
     * The type mappers that were added, then those of the factories
     *
     * @return list<TypeMapperInterface>
     */
    private function createTypeMappers(FactoryContext $context): array
    {
        $typeMappers = $this->typeMappers;
        foreach ($this->typeMapperFactories as $typeMapperFactory) {
            $typeMappers[] = $typeMapperFactory->create($context);
        }

        if (! $this->namespaces && ! $typeMappers) {
            throw new GraphQLRuntimeException('Cannot create schema: no namespace for types found (You must call the SchemaFactory::addNamespace() at least once).');
        }

        return $typeMappers;
    }

    /**
     * The controllers of the namespaces, then the query providers that were added, then those of the factories
     *
     * @return list<QueryProviderInterface>
     */
    private function createQueryProviders(FactoryContext $context): array
    {
        $queryProviders = $this->queryProviders;
        if ($this->namespaces) {
            array_unshift($queryProviders, new GlobControllerQueryProvider(
                $context->fieldsBuilder,
                $context->container,
                $context->classFinder,
                $context->classFinderComputedCache,
            ));
        }

        foreach ($this->queryProviderFactories as $queryProviderFactory) {
            $queryProviders[] = $queryProviderFactory->create($context);
        }

        if ($queryProviders === []) {
            throw new GraphQLRuntimeException('Cannot create schema: no namespace for controllers found (You must call the SchemaFactory::addNamespace() at least once).');
        }

        return $queryProviders;
    }

    private static function noticeClassBoundCache(ClassBoundCache|null $classBoundCache): void
    {
        if ($classBoundCache === null) {
            return;
        }

        Deprecation::once(
            'Passing a ClassBoundCache to SchemaFactory is deprecated and removed in GraphQLite 9. Choose prodMode() or '
            . 'devMode(), or wrap the PSR-16 cache you pass.',
        );
    }

    private function createClassFinder(ModificationTimes $modificationTimes): ClassFinder
    {
        if ($this->finder instanceof ClassFinder) {
            return $this->finder;
        }

        // When no namespaces are specified, class finder uses all available namespaces to discover classes.
        // While this is technically okay, it doesn't follow SchemaFactory's semantics that allow it's
        // users to manually specify classes (see SchemaFactory::testCreateSchemaOnlyWithFactories()),
        // without having to specify namespaces to glob. This solves it by providing an empty iterator.
        if (! $this->namespaces) {
            return new StaticClassFinder([]);
        }

        $finder = (clone ($this->finder ?? new ComposerFinder()));
        $hash = md5(implode(',', $this->namespaces));
        $snapshotFileFinder = null;

        foreach ($this->namespaces as $namespace) {
            $finder = $finder->inNamespace($namespace);
        }

        // Because this finder may be iterated more than once, we need to make
        // sure that the filesystem is only hit once in the lifetime of the application,
        // as that may be expensive for larger projects or non-native filesystems.
        // In dev mode the list is also kept between requests, for as long as the names in the directories are the same.
        if ($finder instanceof ComposerFinder) {
            if ($this->devMode) {
                $hash = md5(serialize(self::finderSettings($finder)));
                $loader = (new ReflectionProperty($finder, 'loader'))->getValue($finder);
                assert($loader instanceof ClassLoader);
                $snapshotFileFinder = new SnapshotFileFinder($this->cache, $hash, $modificationTimes, $loader);
            }

            $finder = $finder->withFileFinder($snapshotFileFinder ?? new CachedFileFinder(new DefaultFileFinder(), new ArrayAdapter()));
        }

        return new KcsClassFinder($finder, $hash, $snapshotFileFinder);
    }

    /**
     * What tells two finders apart that search the same namespaces, such as their directories. The finder has no
     * getters for it. An object, such as a filter, is only known by its class, and an anonymous class by its file and
     * line.
     *
     * @return array<string, mixed>
     */
    private static function finderSettings(ComposerFinder $finder): array
    {
        $settings = (array) $finder;

        array_walk_recursive($settings, static function (mixed &$setting): void {
            if (! is_object($setting)) {
                return;
            }

            // The name of an anonymous class ends in a counter, which depends on what PHP compiled before it.
            $setting = str_contains($setting::class, '@anonymous') ?
                preg_replace('/\$[0-9a-f]+$/D', '', $setting::class) :
                $setting::class;
        });

        return $settings;
    }
}
