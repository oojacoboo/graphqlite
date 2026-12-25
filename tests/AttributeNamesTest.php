<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests;

use Attribute;
use Closure;
use ErrorException;
use GraphQL\Error\DebugFlag;
use GraphQL\GraphQL;
use GraphQL\Type\Definition\NonNull;
use GraphQL\Utils\SchemaPrinter;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestWith;
use Psr\SimpleCache\CacheInterface;
use ReflectionClass;
use ReflectionClassConstant;
use ReflectionEnumUnitCase;
use ReflectionMethod;
use ReflectionParameter;
use ReflectionProperty;
use Symfony\Component\Cache\Adapter\ArrayAdapter;
use Symfony\Component\Cache\Psr16Cache;
use TheCodingMachine\GraphQLite\Annotations;
use TheCodingMachine\GraphQLite\AttributeReader;
use TheCodingMachine\GraphQLite\Attributes;
use TheCodingMachine\GraphQLite\Context\Context;
use TheCodingMachine\GraphQLite\Schema;
use TheCodingMachine\GraphQLite\SchemaFactory;
use TheCodingMachine\GraphQLite\Security\AuthenticationServiceInterface;
use TheCodingMachine\GraphQLite\Security\AuthorizationServiceInterface;
use TheCodingMachine\GraphQLite\Utils\Deprecation;

use function array_diff;
use function array_map;
use function array_values;
use function basename;
use function dirname;
use function escapeshellarg;
use function exec;
use function file_get_contents;
use function glob;
use function in_array;
use function preg_match;
use function restore_error_handler;
use function set_error_handler;
use function sort;
use function sprintf;
use function str_replace;
use function strpos;
use function substr;
use function var_export;

use const E_USER_DEPRECATED;
use const PHP_BINARY;

/** The old names of the attributes and their exceptions work next to the current ones. */
final class AttributeNamesTest extends AbstractQueryProvider
{
    use CollectsDeprecations;

    private const RENAMED = [
        'Annotations\TooManyAnnotationsException' => 'Attributes\TooManyAttributesException',
        'MissingAnnotationException' => 'MissingAttributeException',
    ];

    /** @return iterable<string, array{string, string}> The old name and the current one */
    public static function nameProvider(): iterable
    {
        $files = [
            ...glob(__DIR__ . '/../src/Annotations/*.php'),
            ...glob(__DIR__ . '/../src/Annotations/Exceptions/*.php'),
            __DIR__ . '/../src/MissingAnnotationException.php',
        ];
        foreach ($files as $file) {
            $oldName = basename($file, '.php');
            $folder = basename(dirname($file));
            $oldName = match ($folder) {
                'Annotations' => 'Annotations\\' . $oldName,
                'Exceptions' => 'Annotations\Exceptions\\' . $oldName,
                default => $oldName,
            };

            yield $oldName => [$oldName, self::RENAMED[$oldName] ?? str_replace('Annotations\\', 'Attributes\\', $oldName)];
        }
    }

    public function testEveryAttributeHasItsOldName(): void
    {
        $newNames = array_map(static fn (array $names): string => $names[1], [...self::nameProvider()]);

        $this->assertCount(29, $newNames);
        foreach (glob(__DIR__ . '/../src/Attributes/*.php') as $file) {
            if (preg_match('/^#\[Attribute/m', file_get_contents($file)) !== 1) {
                continue;
            }

            $this->assertContains('Attributes\\' . basename($file, '.php'), $newNames);
        }
    }

    #[DataProvider('nameProvider')]
    public function testOldNameIsTheSameClass(string $oldName, string $newName): void
    {
        $this->assertSame(
            'TheCodingMachine\GraphQLite\\' . $newName,
            (new ReflectionClass('TheCodingMachine\GraphQLite\\' . $oldName))->getName(),
        );
    }

    #[DataProvider('nameProvider')]
    public function testDeclarationForStaticAnalysisMatchesTheClass(string $oldName, string $newName): void
    {
        $oldFile = file_get_contents(__DIR__ . '/../src/' . str_replace('\\', '/', $oldName) . '.php');
        $newFile = file_get_contents(__DIR__ . '/../src/' . str_replace('\\', '/', $newName) . '.php');

        $this->assertSame(self::attributeLine($newFile), self::attributeLine($oldFile));
        // Composer's class map lists what it finds in the text
        $this->assertMatchesRegularExpression(sprintf('/^    (abstract |final )?class %s\b/m', basename(str_replace('\\', '/', $oldName))), $oldFile);
        $this->assertStringContainsString('@deprecated Use TheCodingMachine\GraphQLite\\' . $newName . '. Removed in GraphQLite 10.', $oldFile);
    }

    private static function attributeLine(string $file): string|null
    {
        return preg_match('/^\s*(#\[Attribute.*\])$/m', $file, $matches) === 1 ? $matches[1] : null;
    }

    public function testATypeHintAcceptsTheOtherName(): void
    {
        // Neither a type-hint nor instanceof loads a class, so the old name has to exist as soon as the object does
        $this->assertSame(['false', 'true', '3', 'true'], $this->runInNewProcess(<<<'PHP'
            use TheCodingMachine\GraphQLite\{Annotations, Attributes};

            echo json_encode(class_exists('TheCodingMachine\GraphQLite\Annotations\Cost', false)), "\n";
            $cost = new Attributes\Cost(complexity: 3);
            echo json_encode($cost instanceof Annotations\Cost), "\n";
            echo (static fn (Annotations\Cost $cost): int => $cost->complexity)($cost), "\n";
            echo json_encode(new Annotations\Logged() instanceof Attributes\Logged), "\n";
            PHP));
    }

    public function testOldNameWorksForAClassLoadedWithoutItsFile(): void
    {
        // As opcache preloading does with opcache_compile_file()
        $this->assertSame([Attributes\Logged::class], $this->runInNewProcess(<<<'PHP'
            eval('namespace TheCodingMachine\GraphQLite\Attributes; class Logged {}');
            echo (new ReflectionClass(TheCodingMachine\GraphQLite\Annotations\Logged::class))->getName(), "\n";
            PHP));
    }

    public function testAttributesAreFoundByTheOldNameOfAClassLoadedWithoutItsFile(): void
    {
        $this->assertSame(['1', '1', '1'], $this->runInNewProcess(<<<'PHP'
            use TheCodingMachine\GraphQLite\{Annotations, Attributes};

            eval('namespace TheCodingMachine\GraphQLite\Attributes;
                #[\Attribute] class Cost {}
                #[\Attribute] class Logged {}');
            $element = new class { #[Attributes\Cost] public function field() {} #[Annotations\Cost] public function old() {} };
            echo count((new Attributes\AttributeBag([], new ReflectionMethod($element, 'field')))->all(Annotations\Cost::class)), "\n";
            echo count((new Attributes\AttributeBag([], new ReflectionMethod($element, 'old')))->all(Attributes\Cost::class)), "\n";
            echo count((new Attributes\AttributeBag([new Attributes\Logged()]))->all(Annotations\Logged::class)), "\n";
            PHP));
    }

    public function testSchemaFactoryDeclaresTheOldNamesOfClassesLoadedWithoutTheirFiles(): void
    {
        $names = array_map(
            static fn (array $names): array => ['TheCodingMachine\GraphQLite\\' . $names[0], 'TheCodingMachine\GraphQLite\\' . $names[1]],
            [...self::nameProvider()],
        );

        // Neither instanceof, a type hint nor catch loads the old name
        $this->assertSame([], $this->runInNewProcess('$names = ' . var_export($names, true) . ';' . <<<'PHP'
            foreach ($names as [, $newName]) {
                eval('namespace ' . substr($newName, 0, strrpos($newName, '\\')) . '; class ' . substr(strrchr($newName, '\\'), 1) . ' {}');
            }
            new TheCodingMachine\GraphQLite\SchemaFactory(
                new Symfony\Component\Cache\Psr16Cache(new Symfony\Component\Cache\Adapter\ArrayAdapter()),
                new TheCodingMachine\GraphQLite\Tests\Fixtures\Containers\EmptyContainer(),
            );
            foreach ($names as [$oldName]) {
                if (! class_exists($oldName, false)) {
                    echo $oldName, "\n";
                }
            }
            PHP, isPreloaded: true));
    }

    public function testSchemaFactoryDeclaresNoNamesWithoutPreloading(): void
    {
        $code = <<<'PHP'
            eval('namespace TheCodingMachine\GraphQLite\Attributes; class Logged {}');
            new TheCodingMachine\GraphQLite\SchemaFactory(
                new Symfony\Component\Cache\Psr16Cache(new Symfony\Component\Cache\Adapter\ArrayAdapter()),
                new TheCodingMachine\GraphQLite\Tests\Fixtures\Containers\EmptyContainer(),
            );
            echo json_encode(class_exists('TheCodingMachine\GraphQLite\Annotations\Logged', false));
            PHP;

        $this->assertSame(['false'], $this->runInNewProcess($code));
        $this->assertSame(['true'], $this->runInNewProcess($code, isPreloaded: true));
    }

    public function testSchemaFactoryLoadsNoAttributeClass(): void
    {
        $this->assertSame([], $this->runInNewProcess(<<<'PHP'
            new TheCodingMachine\GraphQLite\SchemaFactory(
                new Symfony\Component\Cache\Psr16Cache(new Symfony\Component\Cache\Adapter\ArrayAdapter()),
                new TheCodingMachine\GraphQLite\Tests\Fixtures\Containers\EmptyContainer(),
            );
            echo implode("\n", preg_grep('/GraphQLite.(Annotations|Attributes)./', get_declared_classes()));
            PHP));
    }

    /**
     * Not PHPUnit's process isolation, which blocks when dependencies fill its pipes with deprecations
     *
     * @param bool $isPreloaded Whether opcache preloading is configured, which does not run as opcache is off
     *
     * @return list<string>
     */
    private function runInNewProcess(string $code, bool $isPreloaded = false): array
    {
        exec(sprintf(
            '%s -d error_reporting=0 -d display_errors=0 -d log_errors=0 %s -r %s',
            escapeshellarg(PHP_BINARY),
            $isPreloaded ? '-d opcache.enable_cli=0 -d opcache.preload=any' : '-d opcache.preload=',
            escapeshellarg('require ' . var_export(dirname(__DIR__) . '/vendor/autoload.php', true) . '; ' . $code),
        ), $output, $exitCode);
        $this->assertSame(0, $exitCode);

        return $output;
    }

    #[TestWith([true])]
    #[TestWith([false])]
    public function testSchemaIsTheSameUnderEitherName(bool $devMode): void
    {
        $cache = new Psr16Cache(new ArrayAdapter());
        $printed = SchemaPrinter::doPrint($this->createSchema('NoDeprecations', $devMode, $cache));

        // Every attribute is used but HideIfUnauthorized, which AccessTest covers
        $oldNames = [];
        foreach (self::nameProvider() as [$oldName, $newName]) {
            $attribute = new ReflectionClass('TheCodingMachine\GraphQLite\\' . $newName);
            if ($attribute->getAttributes(Attribute::class) !== [] && $attribute->getShortName() !== 'HideIfUnauthorized') {
                $oldNames[] = 'TheCodingMachine\GraphQLite\\' . $oldName;
            }
        }

        // The class scan reads these two, which a warm cache saves
        $scanned = [Annotations\Decorate::class, Annotations\Input::class];
        foreach (['cold cache' => $oldNames, 'warm cache' => array_values(array_diff($oldNames, $scanned))] as $message => $expected) {
            $notices = $this->collectDeprecations(function () use ($printed, $devMode, $cache, $message): void {
                $this->assertSame($printed, SchemaPrinter::doPrint($this->createSchema('AttributeNames', $devMode, $cache)), $message);
            });

            // Each name once, whatever the number of its uses
            $reported = array_map(static fn (string $notice): string => substr($notice, 2, strpos($notice, ']') - 2), $notices);
            sort($reported);
            $this->assertSame($expected, $reported, $message);
        }
    }

    /**
     * @param list<string> $rights
     * @param string|array<string, mixed> $noted
     */
    #[TestWith([true, ['SEE_SALES', 'EDIT_NOTE'], 100, ['updateBook' => ['title' => 'Lelia']]])]
    #[TestWith([true, [], null, 'Access denied.'])]
    #[TestWith([false, ['SEE_SALES'], null, 'Access denied.'])]
    public function testFieldsAreGuardedUnderEitherName(bool $isLogged, array $rights, int|null $sales, string|array $noted): void
    {
        foreach (['NoDeprecations', 'AttributeNames'] as $fixtures) {
            foreach ([true, false] as $devMode) {
                $cache = new Psr16Cache(new ArrayAdapter());
                foreach (['cold cache', 'warm cache'] as $state) {
                    $this->collectDeprecations(function () use ($fixtures, $devMode, $cache, $state, $isLogged, $rights, $sales, $noted): void {
                        $schema = $this->createSchema($fixtures, $devMode, $cache, $isLogged, $rights);
                        $message = $fixtures . ', ' . ($devMode ? 'dev' : 'prod') . ' mode, ' . $state;

                        // Before assertValid(), so that the request finds the attributes itself
                        $this->assertGuarded($schema, $sales, $noted, $message);
                        $schema->assertValid();
                        $this->assertGuarded($schema, $sales, $noted, $message);
                    });
                }
            }
        }
    }

    /** @param string|array<string, mixed> $noted */
    private function assertGuarded(Schema $schema, int|null $sales, string|array $noted, string $message): void
    {
        $books = GraphQL::executeQuery($schema, '{ books(filter: {title: "Indiana"}) { summary sales } }', null, new Context());
        $this->assertSame(
            ['data' => ['books' => [['summary' => 'Summary of Indiana', 'sales' => $sales], ['summary' => null, 'sales' => $sales]]]],
            $books->toArray(DebugFlag::RETHROW_INTERNAL_EXCEPTIONS),
            $message,
        );

        $refused = GraphQL::executeQuery($schema, 'mutation { updateBook(reference: {title: ""}, input: {title: ""}) { text } }', null, new Context());
        $this->assertSame('Not published yet', $refused->toArray()['errors'][0]['message'], $message);

        $update = GraphQL::executeQuery($schema, 'mutation { updateBook(reference: {title: "Lelia"}, input: {title: "Lelia", note: "Read"}) { title } }', null, new Context());
        $this->assertSame($noted, $update->toArray()['errors'][0]['message'] ?? $update->data, $message);
    }

    /** The first request with an old name fails when the error handler throws, and the schema is whole for the later ones */
    public function testAGuardSurvivesANoticeThatIsThrown(): void
    {
        foreach ([true, false] as $devMode) {
            $schema = $this->createSchema('AttributeNames', $devMode, new Psr16Cache(new ArrayAdapter()));
            Deprecation::forget();
            set_error_handler(static fn (int $level, string $message): never => throw new ErrorException($message, 0, $level), E_USER_DEPRECATED);

            $thrown = 0;
            try {
                while (true) {
                    try {
                        $schema->assertValid();

                        break;
                    } catch (ErrorException) {
                        $thrown++;
                        $this->assertLessThan(30, $thrown);
                    }
                }
            } finally {
                restore_error_handler();
                Deprecation::forget();
            }

            $this->assertSame(22, $thrown);
            $this->collectDeprecations(fn () => $this->assertGuarded($schema, null, 'Access denied.', $devMode ? 'dev mode' : 'prod mode'));
        }
    }

    /** @param Closure(): (ReflectionClass<object>|ReflectionMethod|ReflectionProperty|ReflectionParameter|ReflectionClassConstant) $element */
    #[DataProvider('elementProvider')]
    public function testTheNoticeNamesTheElement(Closure $element, string $attribute, string $name): void
    {
        $element = $element();
        $read = $this->collectDeprecations(static fn () => AttributeReader::all($element, 'TheCodingMachine\GraphQLite\Attributes\\' . $attribute));

        $this->assertSame([
            '#[TheCodingMachine\GraphQLite\Annotations\\' . $attribute . '] on ' . $name . ': this name is deprecated and will be removed in GraphQLite 10. '
                . 'Use TheCodingMachine\GraphQLite\Attributes\\' . $attribute . ', the same class.',
        ], $read);

        if (! $element instanceof ReflectionClass && ! $element instanceof ReflectionClassConstant) {
            $this->assertSame($read, $this->collectDeprecations(
                static fn () => (new Attributes\AttributeBag([], $element))->all('TheCodingMachine\GraphQLite\Attributes\\' . $attribute),
            ));
        }
    }

    /** @return iterable<string, array{Closure, string, string}> */
    public static function elementProvider(): iterable
    {
        yield 'class' => [static fn () => new ReflectionClass(OldNames::class), 'ExtendType', OldNames::class];
        yield 'method' => [static fn () => new ReflectionMethod(OldNames::class, 'setTitle'), 'Field', OldNames::class . '::setTitle()'];
        yield 'parameter' => [static fn () => new ReflectionParameter([OldNames::class, 'setTitle'], 'title'), 'UseInputType', OldNames::class . '::setTitle($title)'];
        yield 'property' => [static fn () => new ReflectionProperty(OldNames::class, 'pages'), 'Logged', OldNames::class . '::$pages'];
        yield 'enum case' => [static fn () => new ReflectionEnumUnitCase(OldCase::class, 'Value'), 'EnumValue', OldCase::class . '::Value'];
    }

    public function testCurrentNamesRaiseNothing(): void
    {
        $this->assertSame([], $this->collectDeprecations(static function (): void {
            AttributeReader::first(new ReflectionClass(NewNames::class), Annotations\ExtendType::class);
            (new Attributes\AttributeBag([], new ReflectionMethod(NewNames::class, 'setTitle')))->all(Annotations\Field::class);
        }));
    }

    public function testEveryLookupByNameFindsBothNames(): void
    {
        $this->collectDeprecations(function (): void {
            foreach ([OldNames::class, NewNames::class] as $class) {
                $refClass = new ReflectionClass($class);
                $setTitle = new ReflectionMethod($class, 'setTitle');

                $this->assertInstanceOf(Annotations\ExtendType::class, AttributeReader::first($refClass, Annotations\ExtendType::class), $class);
                $this->assertInstanceOf(Annotations\Decorate::class, AttributeReader::first(new ReflectionMethod($class, 'decorate'), Annotations\Decorate::class), $class);
                $this->assertNotNull(AttributeReader::first($setTitle->getParameters()[0], Annotations\UseInputType::class), $class);
                // Whoever asks may use either name as well
                $this->assertNotNull(AttributeReader::first($setTitle->getParameters()[0], Attributes\UseInputType::class), $class);

                // The type named with #[UseInputType] is published as written, although the setter has a default
                $fields = $this->getFieldsBuilder()->getInputFields($class, 'Names');
                $this->assertInstanceOf(NonNull::class, $fields['title']->getType(), $class);
            }

            foreach ([OldCase::class, NewCase::class] as $enum) {
                $this->assertSame('Read', AttributeReader::first(new ReflectionEnumUnitCase($enum, 'Value'), Annotations\EnumValue::class)?->description, $enum);
            }
        });
    }

    /** @param list<string> $rights */
    private function createSchema(string $fixtures, bool $devMode, CacheInterface $cache, bool $isLogged = true, array $rights = []): Schema
    {
        return (new SchemaFactory($cache, new AutowiringContainer()))
            ->devMode($devMode)
            ->addNamespace('TheCodingMachine\GraphQLite\Tests\Fixtures\\' . $fixtures)
            ->setAuthenticationService(new class ($isLogged) implements AuthenticationServiceInterface {
                public function __construct(private readonly bool $isLogged)
                {
                }

                public function isLogged(): bool
                {
                    return $this->isLogged;
                }

                public function getUser(): object|null
                {
                    return null;
                }
            })
            ->setAuthorizationService(new class ($rights) implements AuthorizationServiceInterface {
                /** @param list<string> $rights */
                public function __construct(private readonly array $rights)
                {
                }

                public function isAllowed(string $right, mixed $subject = null): bool
                {
                    return in_array($right, $this->rights, true);
                }
            })
            ->createSchema();
    }
}

#[Annotations\ExtendType(class: self::class)]
class OldNames
{
    #[Annotations\Logged]
    public int $pages = 0;

    #[Annotations\Field]
    public function setTitle(#[Annotations\UseInputType('String!')] string $title = 'Indiana'): void
    {
    }

    #[Annotations\Decorate('NamesInput')]
    public function decorate(): void
    {
    }
}

#[Attributes\ExtendType(class: self::class)]
class NewNames
{
    #[Attributes\Field]
    public function setTitle(#[Attributes\UseInputType('String!')] string $title = 'Indiana'): void
    {
    }

    #[Attributes\Decorate('NamesInput')]
    public function decorate(): void
    {
    }
}

enum OldCase
{
    #[Annotations\EnumValue(description: 'Read')]
    case Value;
}

enum NewCase
{
    #[Attributes\EnumValue(description: 'Read')]
    case Value;
}
