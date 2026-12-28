<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests;

use Composer\Autoload\ClassLoader;
use Composer\InstalledVersions;
use FilesystemIterator;
use Kcs\ClassFinder\Finder\ComposerFinder;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use SplFileInfo;
use Symfony\Component\Cache\Adapter\ArrayAdapter;
use Symfony\Component\Cache\Psr16Cache;
use TheCodingMachine\GraphQLite\SchemaFactory;
use TheCodingMachine\GraphQLite\Security\VoidAuthenticationService;
use TheCodingMachine\GraphQLite\Security\VoidAuthorizationService;
use TheCodingMachine\GraphQLite\Tests\Fixtures\Containers\BasicAutoWiringContainer;
use TheCodingMachine\GraphQLite\Tests\Fixtures\Containers\EmptyContainer;

use function array_keys;
use function assert;
use function class_exists;
use function dirname;
use function explode;
use function is_dir;
use function preg_grep;
use function Safe\file_put_contents;
use function Safe\mkdir;
use function Safe\realpath;
use function Safe\rmdir;
use function Safe\unlink;
use function sprintf;
use function strrpos;
use function strtr;
use function substr;
use function sys_get_temp_dir;
use function uniqid;
use function version_compare;

use const PREG_GREP_INVERT;

/** Building a schema loads the classes of the added namespaces and no other. */
#[CoversClass(SchemaFactory::class)]
class SchemaFactoryNamespacesTest extends TestCase
{
    private const QUERY = '#[\TheCodingMachine\GraphQLite\Attributes\Query] public function %s(): string { return ""; }';

    private string $directory;

    /** A root namespace of its own for each test, as PHP cannot forget a class. */
    private string $root;

    private ClassLoader $loader;

    protected function setUp(): void
    {
        $this->root = 'SchemaFactoryNamespacesTest' . uniqid();
        $this->directory = realpath(sys_get_temp_dir()) . '/' . uniqid('graphqlite', true);
        mkdir($this->directory);

        $this->loader = new ClassLoader();
        $this->loader->addPsr4($this->root . '\\', $this->directory . '/src');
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

    #[TestWith([true], 'dev mode')]
    #[TestWith([false], 'prod mode')]
    public function testLoadsOnlyTheClassesOfTheAddedNamespaces(bool $devMode): void
    {
        if (! self::classFinderSkipsOtherNamespaces()) {
            self::markTestSkipped('kcs/class-finder before 0.7 loads every class under a Composer prefix.');
        }

        $this->declareClass('GraphQL\PostController', 'post');
        $outside = $this->declareClass('Model\Post');
        $cache = new ArrayAdapter();

        $schema = (new SchemaFactory(new Psr16Cache($cache), new BasicAutoWiringContainer(new EmptyContainer())))
            ->setAuthenticationService(new VoidAuthenticationService())
            ->setAuthorizationService(new VoidAuthorizationService())
            ->setFinder(new ComposerFinder($this->loader))
            ->addNamespace($this->root . '\GraphQL')
            ->devMode($devMode)
            ->createSchema();

        self::assertSame(['post'], $schema->getQueryType()?->getFieldNames());
        self::assertFalse(class_exists($outside, false));

        // The stored list of the files in each directory names them all. The entries which are checked for changes on
        // each request in dev mode name only the files of the namespaces.
        $values = $cache->getValues();
        foreach (preg_grep('/classFinderDirectories/', array_keys($values), PREG_GREP_INVERT) ?: [] as $key) {
            self::assertStringNotContainsString('Model/Post.php', (string) $values[$key], (string) $key);
        }
    }

    /** From 0.7, which needs PHP 8.4. An alias counts, as a branch of it may be installed. */
    private static function classFinderSkipsOtherNamespaces(): bool
    {
        foreach (explode(' || ', InstalledVersions::getVersionRanges('kcs/class-finder')) as $version) {
            if (version_compare($version, '0.7', '>=')) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param string $class Without the root namespace
     *
     * @return string The class
     */
    private function declareClass(string $class, string|null $query = null): string
    {
        $file = $this->directory . '/src/' . strtr($class, '\\', '/') . '.php';
        $class = $this->root . '\\' . $class;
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
}
