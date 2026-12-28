<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Discovery;

use Composer\Autoload\ClassLoader;
use Kcs\ClassFinder\PathNormalizer;

use function array_map;
use function array_merge;
use function array_values;
use function preg_replace;
use function str_replace;
use function str_starts_with;
use function strlen;
use function strtolower;
use function substr;

/**
 * Where Composer looks for the classes of some namespaces.
 *
 * This makes up for kcs/class-finder, which picks the Composer prefixes to search by the first segment of a namespace.
 * Asked for `App\GraphQL`, it loads every class under each prefix that starts with `App`, and drops those of other
 * namespaces only afterwards. It asks its path filter before it loads a class, so refusing the other files keeps them
 * from being loaded.
 *
 * A refused file holds no class that Composer would load from it for these namespaces. An included one may still hold
 * another class, which the class finder drops as before.
 *
 * Make a new one for each schema build: the maps of the loader are read once, the first time a file is asked about.
 *
 * @internal
 */
final class NamespacePaths
{
    /** @var list<string> In lower case, each ending in a backslash, or empty to take every class */
    private readonly array $classNamePrefixes;

    /** @var list<string>|null See {@see comparable()} */
    private array|null $directories = null;

    /** @var array<string, true>|null By path, see {@see comparable()} */
    private array|null $classMapFiles = null;

    /** @param array<string> $namespaces */
    public function __construct(private readonly ClassLoader $loader, array $namespaces)
    {
        $this->classNamePrefixes = array_map(
            static fn (string $namespace): string => $namespace === '' ? '' : strtolower($namespace) . '\\',
            array_values($namespaces),
        );
    }

    public function includesFile(string $path): bool
    {
        $path = self::comparable($path);
        $this->classMapFiles ??= $this->classMapFiles();

        if (isset($this->classMapFiles[$path])) {
            return true;
        }

        $this->directories ??= $this->directories();

        foreach ($this->directories as $directory) {
            if (str_starts_with($path, $directory)) {
                return true;
            }
        }

        return false;
    }

    /** @return list<string> */
    private function directories(): array
    {
        $directoriesByPrefix = $this->loader->getPrefixesPsr4();

        // Below these the whole namespace is in the path.
        $directoriesByPrefix[''] = array_merge(
            $this->loader->getFallbackDirsPsr4(),
            $this->loader->getFallbackDirs(),
            ...array_values($this->loader->getPrefixes()),
        );

        $found = [];

        foreach ($directoriesByPrefix as $prefix => $directories) {
            $prefix = strtolower($prefix);

            foreach ($this->classNamePrefixes as $classNamePrefix) {
                if (str_starts_with($prefix, $classNamePrefix)) {
                    $subdirectory = '';
                } elseif (str_starts_with($classNamePrefix, $prefix)) {
                    $subdirectory = str_replace('\\', '/', substr($classNamePrefix, strlen($prefix)));
                } else {
                    continue;
                }

                foreach ($directories as $directory) {
                    $found[] = self::comparable($directory . '/' . $subdirectory);
                }
            }
        }

        return $found;
    }

    /** @return array<string, true> */
    private function classMapFiles(): array
    {
        $files = [];

        foreach ($this->loader->getClassMap() as $class => $file) {
            $class = strtolower($class);

            foreach ($this->classNamePrefixes as $classNamePrefix) {
                if (! str_starts_with($class, $classNamePrefix)) {
                    continue;
                }

                $files[self::comparable($file)] = true;

                break;
            }
        }

        return $files;
    }

    /** In lower case, as PHP finds a class by a path that differs from its name in case. */
    private static function comparable(string $path): string
    {
        $path = PathNormalizer::normalize(PathNormalizer::resolvePath($path));

        return strtolower(preg_replace('~/{2,}~', '/', $path) ?? $path);
    }
}
