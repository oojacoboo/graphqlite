<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Discovery;

use Composer\Autoload\ClassLoader;
use FilesystemIterator;
use Kcs\ClassFinder\Finder\ComposerFinder;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use ReflectionClass;
use SplFileInfo;
use Symfony\Component\Cache\Adapter\ArrayAdapter;
use Symfony\Component\Cache\Psr16Cache;
use TheCodingMachine\GraphQLite\Containers\BasicAutoWiringContainer;
use TheCodingMachine\GraphQLite\Containers\EmptyContainer;
use TheCodingMachine\GraphQLite\Discovery\KcsClassFinder;
use TheCodingMachine\GraphQLite\Discovery\NamespacePaths;
use TheCodingMachine\GraphQLite\SchemaFactory;
use TheCodingMachine\GraphQLite\Security\VoidAuthenticationService;
use TheCodingMachine\GraphQLite\Security\VoidAuthorizationService;

use function array_keys;
use function array_map;
use function array_values;
use function assert;
use function class_exists;
use function dirname;
use function is_dir;
use function iterator_to_array;
use function Safe\file_put_contents;
use function Safe\mkdir;
use function Safe\realpath;
use function Safe\rmdir;
use function Safe\unlink;
use function sort;
use function sprintf;
use function str_contains;
use function strrpos;
use function strtr;
use function substr;
use function sys_get_temp_dir;
use function uniqid;

/** Discovery loads the classes of the added namespaces and no other, and finds the ones the class finder finds alone. */
#[CoversClass(NamespacePaths::class)]
#[CoversClass(KcsClassFinder::class)]
#[CoversClass(SchemaFactory::class)]
class NamespacePathsTest extends TestCase
{
    private const QUERY = '#[\TheCodingMachine\GraphQLite\Annotations\Query] public function %s(): string { return ""; }';

    private string $directory;

    /** A root namespace of its own for each test, as PHP cannot forget a class. */
    private string $root;

    private ClassLoader $loader;

    protected function setUp(): void
    {
        $this->root = 'NamespacePathsTest' . uniqid();
        $this->directory = realpath(sys_get_temp_dir()) . '/' . uniqid('graphqlite', true);
        mkdir($this->directory);

        $this->loader = new ClassLoader();
        $this->loader->register();
    }

    protected function tearDown(): void
    {
        $this->loader->unregister();

        $files = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($this->directory, FilesystemIterator::SKIP_DOTS),
            RecursiveIteratorIterator::CHILD_FIRST,
        );

        foreach ($files as $file) {
            assert($file instanceof SplFileInfo);
            $file->isDir() ? rmdir($file->getPathname()) : unlink($file->getPathname());
        }

        rmdir($this->directory);
    }

    /**
     * `{R}` stands for the root namespace and `{D}` for the directory of the project.
     *
     * @param array{psr4?: array<string, list<string>>, psr0?: array<string, string>, classMap?: array<string, string>} $autoload
     * @param list<string>                                                                                           $namespaces
     * @param array<string, string>                                                                                  $inside     Classes of the namespaces, by file
     * @param array<string, string>                                                                                  $outside    Classes of other namespaces, by file
     */
    #[DataProvider('autoloads')]
    public function testRefusesTheFilesOfOtherNamespacesAndNoOther(array $autoload, array $namespaces, array $inside, array $outside): void
    {
        foreach ($autoload['psr4'] ?? [] as $prefix => $directories) {
            $this->loader->addPsr4($this->named($prefix), array_map($this->named(...), $directories));
        }

        foreach ($autoload['psr0'] ?? [] as $prefix => $directory) {
            $this->loader->add($this->named($prefix), $this->named($directory));
        }

        foreach ($autoload['classMap'] ?? [] as $class => $file) {
            $this->loader->addClassMap([$this->named($class) => $this->named($file)]);
        }

        $expected = array_values(array_map($this->named(...), $inside));
        sort($expected);

        foreach ($inside + $outside as $file => $class) {
            $this->declareClass($file, $this->named($class));
        }

        $namespaces = array_map($this->named(...), $namespaces);
        $finder = (new ComposerFinder($this->loader))->inNamespace($namespaces);
        $paths = new NamespacePaths($this->loader, $namespaces);

        self::assertSame($expected, $this->classesOf((clone $finder)->pathFilter($paths->includesFile(...))));

        foreach ($outside as $class) {
            self::assertFalse(class_exists($this->named($class), false), $class . ' was loaded');
        }

        self::assertSame($expected, $this->classesOf($finder));

        foreach (array_keys($outside) as $file) {
            self::assertFalse($paths->includesFile($this->directory . '/' . $this->named($file)), $file . ' is not refused');
        }
    }

    /** @return iterable<string, array{array<string, mixed>, list<string>, array<string, string>, array<string, string>}> */
    public static function autoloads(): iterable
    {
        yield 'one directory' => [
            ['psr4' => ['{R}\\' => ['{D}/src']]],
            ['{R}\GraphQL'],
            ['src/GraphQL/Query.php' => '{R}\GraphQL\Query', 'src/GraphQL/Types/Post.php' => '{R}\GraphQL\Types\Post'],
            [
                'src/Model/Post.php' => '{R}\Model\Post',
                // Its name starts with the namespace, and so does the class below
                'src/GraphQLExtra/Tool.php' => '{R}\GraphQLExtra\Tool',
                'src/GraphQL.php' => '{R}\GraphQL',
            ],
        ];

        yield 'several directories' => [
            ['psr4' => ['{R}\\' => ['{D}/src', '{D}/lib']]],
            ['{R}\GraphQL'],
            ['src/GraphQL/Query.php' => '{R}\GraphQL\Query', 'lib/GraphQL/Mutation.php' => '{R}\GraphQL\Mutation'],
            ['lib/Model/Post.php' => '{R}\Model\Post'],
        ];

        yield 'several namespaces, one inside another' => [
            ['psr4' => ['{R}\\' => ['{D}/src']]],
            ['{R}\GraphQL', '{R}\GraphQL\Types', '{R}\Entity'],
            [
                'src/GraphQL/Query.php' => '{R}\GraphQL\Query',
                'src/GraphQL/Types/Post.php' => '{R}\GraphQL\Types\Post',
                'src/Entity/Post.php' => '{R}\Entity\Post',
            ],
            ['src/Model/Post.php' => '{R}\Model\Post'],
        ];

        yield 'a prefix inside another' => [
            ['psr4' => ['{R}\\' => ['{D}/src'], '{R}\GraphQL\\' => ['{D}/graph']]],
            ['{R}\GraphQL'],
            ['graph/Query.php' => '{R}\GraphQL\Query', 'src/GraphQL/Mutation.php' => '{R}\GraphQL\Mutation'],
            ['src/Model/Post.php' => '{R}\Model\Post'],
        ];

        yield 'a namespace shorter than the prefix' => [
            ['psr4' => ['{R}\Domain\\' => ['{D}/domain'], '{R}More\\' => ['{D}/more']]],
            ['{R}'],
            ['domain/Post.php' => '{R}\Domain\Post', 'domain/Types/Tag.php' => '{R}\Domain\Types\Tag'],
            // The class finder takes this prefix for one of the namespace, as their first segments start the same
            ['more/Post.php' => '{R}More\Post'],
        ];

        yield 'a namespace that is the prefix' => [
            ['psr4' => ['{R}\GraphQL\\' => ['{D}/graph'], '{R}\Model\\' => ['{D}/model']]],
            ['{R}\GraphQL'],
            ['graph/Query.php' => '{R}\GraphQL\Query'],
            ['model/Post.php' => '{R}\Model\Post'],
        ];

        yield 'a prefix directory that is not written in full' => [
            ['psr4' => ['{R}\\' => ['{D}/src/../src//']]],
            ['{R}\GraphQL'],
            ['src/GraphQL/Query.php' => '{R}\GraphQL\Query'],
            ['src/Model/Post.php' => '{R}\Model\Post'],
        ];

        yield 'a directory in another case than its namespace' => [
            ['psr4' => ['{R}\\' => ['{D}/src']]],
            ['{R}\GraphQL'],
            ['src/graphql/Query.php' => '{R}\GraphQL\Query'],
            ['src/Model/Post.php' => '{R}\Model\Post'],
        ];

        yield 'PSR-0' => [
            ['psr0' => ['{R}\\' => '{D}/psr0']],
            ['{R}\GraphQL'],
            ['psr0/{R}/GraphQL/Query.php' => '{R}\GraphQL\Query'],
            ['psr0/{R}/Model/Post.php' => '{R}\Model\Post'],
        ];

        yield 'fallback directories' => [
            ['psr4' => ['' => ['{D}/fallback']], 'psr0' => ['' => '{D}/fallback0']],
            ['{R}\GraphQL'],
            ['fallback/{R}/GraphQL/Query.php' => '{R}\GraphQL\Query', 'fallback0/{R}/GraphQL/Mutation.php' => '{R}\GraphQL\Mutation'],
            ['fallback/{R}/Model/Post.php' => '{R}\Model\Post', 'fallback0/{R}/Model/Tag.php' => '{R}\Model\Tag'],
        ];

        yield 'a class map' => [
            ['classMap' => ['{R}\GraphQL\Query' => '{D}/classes/query.php', '{R}\Model\Post' => '{D}/classes/post.php']],
            ['{R}\GraphQL'],
            ['classes/query.php' => '{R}\GraphQL\Query'],
            ['classes/post.php' => '{R}\Model\Post'],
        ];

        yield 'a class map over a prefix, as an optimized autoloader has' => [
            [
                'psr4' => ['{R}\\' => ['{D}/src']],
                'classMap' => ['{R}\GraphQL\Query' => '{D}/src/GraphQL/Query.php', '{R}\Model\Post' => '{D}/src/Model/Post.php'],
            ],
            ['{R}\GraphQL'],
            ['src/GraphQL/Query.php' => '{R}\GraphQL\Query'],
            ['src/Model/Post.php' => '{R}\Model\Post'],
        ];
    }

    /** @return iterable<string, array{bool}> */
    public static function modes(): iterable
    {
        yield 'dev mode' => [true];
        yield 'prod mode' => [false];
    }

    #[DataProvider('modes')]
    public function testSchemaFactoryLoadsOnlyTheAddedNamespaces(bool $devMode): void
    {
        $this->loader->addPsr4($this->root . '\\', $this->directory . '/src');
        $this->declareClass('src/GraphQL/PostController.php', $this->root . '\GraphQL\PostController', 'post');
        $outside = $this->declareClass('src/Model/Post.php', $this->root . '\Model\Post');

        $factory = $this->schemaFactory(new ComposerFinder($this->loader))->devMode($devMode);

        self::assertSame(['post'], $this->queriesOf($factory));
        self::assertFalse(class_exists($outside, false));
    }

    /** A file outside the namespaces may hold a class that one inside them extends, and Composer does not know where. */
    #[DataProvider('modes')]
    public function testFinderThatIncludesTheFilesItselfIsLeftAlone(bool $devMode): void
    {
        $this->loader->addPsr4($this->root . '\\', $this->directory . '/src');
        $this->declareClass('src/GraphQL/PostController.php', $this->root . '\GraphQL\PostController', 'post');
        $outside = $this->declareClass('src/Model/Post.php', $this->root . '\Model\Post');

        $factory = $this->schemaFactory((new ComposerFinder($this->loader))->useAutoloading(false))->devMode($devMode);

        self::assertSame(['post'], $this->queriesOf($factory));
        self::assertTrue(class_exists($outside, false));
    }

    public function testNamespacesOfTheGivenFinderAreSearchedAsWell(): void
    {
        $this->loader->addPsr4($this->root . '\\', $this->directory . '/src');
        $this->declareClass('src/GraphQL/PostController.php', $this->root . '\GraphQL\PostController', 'post');
        $this->declareClass('src/Extra/TagController.php', $this->root . '\Extra\TagController', 'tag');
        $outside = $this->declareClass('src/Model/Post.php', $this->root . '\Model\Post');

        $factory = $this->schemaFactory((new ComposerFinder($this->loader))->inNamespace($this->root . '\Extra'));

        self::assertSame(['post', 'tag'], $this->queriesOf($factory));
        self::assertFalse(class_exists($outside, false));
    }

    /** In prod mode. In dev mode the filter of the finder is replaced, as it was before. */
    public function testPathFilterOfTheGivenFinderStillApplies(): void
    {
        $this->loader->addPsr4($this->root . '\\', $this->directory . '/src');
        $this->declareClass('src/GraphQL/PostController.php', $this->root . '\GraphQL\PostController', 'post');
        $skipped = $this->declareClass('src/GraphQL/SkippedController.php', $this->root . '\GraphQL\SkippedController', 'skipped');
        $outside = $this->declareClass('src/Model/Post.php', $this->root . '\Model\Post');

        $finder = (new ComposerFinder($this->loader))->pathFilter(static fn (string $path): bool => ! str_contains($path, 'Skipped'));
        $factory = $this->schemaFactory($finder)->prodMode();

        self::assertSame(['post'], $this->queriesOf($factory));
        self::assertFalse(class_exists($skipped, false));
        self::assertFalse(class_exists($outside, false));
    }

    public function testWithPathFilterKeepsTheFilterItWasGiven(): void
    {
        $this->loader->addPsr4($this->root . '\\', $this->directory . '/src');
        $query = $this->declareClass('src/GraphQL/Query.php', $this->root . '\GraphQL\Query');
        $this->declareClass('src/GraphQL/Mutation.php', $this->root . '\GraphQL\Mutation');
        $this->declareClass('src/GraphQL/Subscription.php', $this->root . '\GraphQL\Subscription');

        $finder = new KcsClassFinder(
            (new ComposerFinder($this->loader))->inNamespace($this->root . '\GraphQL'),
            'hash',
            pathFilter: static fn (string $path): bool => ! str_contains($path, 'Mutation'),
        );

        self::assertSame(
            [$query],
            $this->classesOf($finder->withPathFilter(static fn (string $path): bool => ! str_contains($path, 'Subscription'))),
        );
    }

    private function named(string $template): string
    {
        return strtr($template, ['{R}' => $this->root, '{D}' => $this->directory]);
    }

    /** @return string The class */
    private function declareClass(string $file, string $class, string|null $query = null): string
    {
        $file = $this->directory . '/' . $this->named($file);
        $separator = (int) strrpos($class, '\\');

        if (! is_dir(dirname($file))) {
            mkdir(dirname($file), recursive: true);
        }

        file_put_contents($file, sprintf(
            '<?php namespace %s; class %s { %s }',
            substr($class, 0, $separator),
            substr($class, $separator + 1),
            $query === null ? '' : sprintf(self::QUERY, $query),
        ));

        return $class;
    }

    /**
     * @param iterable<ReflectionClass<object>> $finder
     *
     * @return list<string>
     */
    private function classesOf(iterable $finder): array
    {
        $classes = array_map(
            static fn (ReflectionClass $class): string => $class->getName(),
            iterator_to_array($finder, false),
        );
        sort($classes);

        return $classes;
    }

    private function schemaFactory(ComposerFinder $finder): SchemaFactory
    {
        return (new SchemaFactory(new Psr16Cache(new ArrayAdapter()), new BasicAutoWiringContainer(new EmptyContainer())))
            ->setAuthenticationService(new VoidAuthenticationService())
            ->setAuthorizationService(new VoidAuthorizationService())
            ->setFinder($finder)
            ->addNamespace($this->root . '\GraphQL');
    }

    /** @return list<string> */
    private function queriesOf(SchemaFactory $factory): array
    {
        $queries = $factory->createSchema()->getQueryType()?->getFieldNames() ?? [];
        sort($queries);

        return $queries;
    }
}
