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
use TheCodingMachine\GraphQLite\AnnotationReader;
use TheCodingMachine\GraphQLite\Annotations;
use TheCodingMachine\GraphQLite\AttributeReader;
use TheCodingMachine\GraphQLite\Attributes;
use TheCodingMachine\GraphQLite\Context\Context;
use TheCodingMachine\GraphQLite\Operation;
use TheCodingMachine\GraphQLite\Schema;
use TheCodingMachine\GraphQLite\SchemaFactory;
use TheCodingMachine\GraphQLite\Security\AuthenticationServiceInterface;
use TheCodingMachine\GraphQLite\Security\AuthorizationServiceInterface;
use TheCodingMachine\GraphQLite\Utils\Deprecation;

use function array_diff;
use function array_map;
use function array_values;
use function basename;
use function count;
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

/** The names of GraphQLite 9 work on 8.6 next to the old ones, which raise a notice. */
final class AttributeNamesTest extends AbstractQueryProvider
{
    use CollectsDeprecations;

    private const RENAMED = [
        'Attributes\TooManyAttributesException' => 'Annotations\TooManyAnnotationsException',
        'MissingAttributeException' => 'MissingAnnotationException',
    ];

    /** @return iterable<string, array{string, string}> */
    public static function nameProvider(): iterable
    {
        $files = [
            ...glob(__DIR__ . '/../src/Attributes/*.php'),
            ...glob(__DIR__ . '/../src/Attributes/Exceptions/*.php'),
            __DIR__ . '/../src/MissingAttributeException.php',
        ];
        foreach ($files as $file) {
            $newName = basename($file, '.php');
            $folder = basename(dirname($file));
            $newName = match ($folder) {
                'Attributes' => 'Attributes\\' . $newName,
                'Exceptions' => 'Attributes\Exceptions\\' . $newName,
                default => $newName,
            };
            if ($newName === 'Attributes\AttributeBag') {
                continue;
            }

            yield $newName => [$newName, self::RENAMED[$newName] ?? str_replace('Attributes\\', 'Annotations\\', $newName)];
        }
    }

    public function testEveryAttributeHasItsNewName(): void
    {
        $oldNames = array_map(static fn (array $names): string => $names[1], [...self::nameProvider()]);

        $this->assertCount(29, $oldNames);
        foreach (glob(__DIR__ . '/../src/Annotations/*.php') as $file) {
            if (preg_match('/^#\[Attribute/m', file_get_contents($file)) !== 1) {
                continue;
            }

            $this->assertContains('Annotations\\' . basename($file, '.php'), $oldNames);
        }
    }

    #[DataProvider('nameProvider')]
    public function testNewNameIsTheSameClass(string $newName, string $oldName): void
    {
        $this->assertSame(
            'TheCodingMachine\GraphQLite\\' . $oldName,
            (new ReflectionClass('TheCodingMachine\GraphQLite\\' . $newName))->getName(),
        );
    }

    #[DataProvider('nameProvider')]
    public function testDeclarationForStaticAnalysisMatchesTheClass(string $newName, string $oldName): void
    {
        $newFile = file_get_contents(__DIR__ . '/../src/' . str_replace('\\', '/', $newName) . '.php');
        $oldFile = file_get_contents(__DIR__ . '/../src/' . str_replace('\\', '/', $oldName) . '.php');

        $this->assertSame(self::attributeLine($oldFile), self::attributeLine($newFile));
        // Composer's class map lists what it finds in the text
        $this->assertMatchesRegularExpression(sprintf('/^    (abstract |final )?class %s\b/m', basename(str_replace('\\', '/', $newName))), $newFile);
    }

    private static function attributeLine(string $file): string|null
    {
        return preg_match('/^\s*(#\[Attribute.*\])$/m', $file, $matches) === 1 ? $matches[1] : null;
    }

    public function testATypeHintAcceptsTheOtherName(): void
    {
        // Neither a type-hint nor instanceof loads a class, so the new name has to exist as soon as the object does
        $this->assertSame(['false', 'true', '3', 'true'], $this->runInNewProcess(<<<'PHP'
            use TheCodingMachine\GraphQLite\{Annotations, Attributes};

            echo json_encode(class_exists('TheCodingMachine\GraphQLite\Attributes\Cost', false)), "\n";
            $cost = new Annotations\Cost(complexity: 3);
            echo json_encode($cost instanceof Attributes\Cost), "\n";
            echo (static fn (Attributes\Cost $cost): int => $cost->complexity)($cost), "\n";
            echo json_encode(new Attributes\Logged() instanceof Annotations\Logged), "\n";
            PHP));
    }

    public function testNewNameWorksForAClassLoadedWithoutItsFile(): void
    {
        // As opcache preloading does with opcache_compile_file()
        $this->assertSame([Annotations\Logged::class], $this->runInNewProcess(<<<'PHP'
            eval('namespace TheCodingMachine\GraphQLite\Annotations; class Logged {}');
            echo (new ReflectionClass(TheCodingMachine\GraphQLite\Attributes\Logged::class))->getName(), "\n";
            PHP));
    }

    public function testAttributesAreFoundByTheNewNameOfAClassLoadedWithoutItsFile(): void
    {
        $this->assertSame(['1', '1', '1', '1'], $this->runInNewProcess(<<<'PHP'
            use TheCodingMachine\GraphQLite\{Annotations, Attributes};

            eval('namespace TheCodingMachine\GraphQLite\Annotations;
                #[\Attribute] class Cost {}
                #[\Attribute] class Logged {}
                #[\Attribute] class Right implements MiddlewareAnnotationInterface {}
                #[\Attribute] class HideParameter implements ParameterAnnotationInterface {
                    public function getTarget(): string { return ""; }
                }');
            $element = new class { #[Annotations\Cost] public function field() {} };
            echo count((new Attributes\AttributeBag([], new ReflectionMethod($element, 'field')))->all(Attributes\Cost::class)), "\n";
            echo count((new Attributes\AttributeBag([new Annotations\Logged()]))->all(Attributes\Logged::class)), "\n";
            echo count((new Annotations\MiddlewareAnnotations([new Annotations\Right()]))->getAnnotationsByType(Attributes\Right::class)), "\n";
            echo count((new Annotations\ParameterAnnotations([new Annotations\HideParameter()]))->getAnnotationsByType(Attributes\HideParameter::class)), "\n";
            PHP));
    }

    public function testSchemaFactoryDeclaresTheNewNamesOfClassesLoadedWithoutTheirFiles(): void
    {
        $names = array_map(
            static fn (array $names): array => ['TheCodingMachine\GraphQLite\\' . $names[0], 'TheCodingMachine\GraphQLite\\' . $names[1]],
            [...self::nameProvider()],
        );

        // Neither instanceof, a type hint nor catch loads the new name
        $this->assertSame([], $this->runInNewProcess('$names = ' . var_export($names, true) . ';' . <<<'PHP'
            foreach ($names as [, $oldName]) {
                eval('namespace ' . substr($oldName, 0, strrpos($oldName, '\\')) . '; class ' . substr(strrchr($oldName, '\\'), 1) . ' {}');
            }
            new TheCodingMachine\GraphQLite\SchemaFactory(
                new Symfony\Component\Cache\Psr16Cache(new Symfony\Component\Cache\Adapter\ArrayAdapter()),
                new TheCodingMachine\GraphQLite\Containers\EmptyContainer(),
            );
            foreach ($names as [$newName]) {
                if (! class_exists($newName, false)) {
                    echo $newName, "\n";
                }
            }
            PHP, isPreloaded: true));
    }

    public function testSchemaFactoryDeclaresNoNamesWithoutPreloading(): void
    {
        $code = <<<'PHP'
            eval('namespace TheCodingMachine\GraphQLite\Annotations; class Logged {}');
            new TheCodingMachine\GraphQLite\SchemaFactory(
                new Symfony\Component\Cache\Psr16Cache(new Symfony\Component\Cache\Adapter\ArrayAdapter()),
                new TheCodingMachine\GraphQLite\Containers\EmptyContainer(),
            );
            echo json_encode(class_exists('TheCodingMachine\GraphQLite\Attributes\Logged', false));
            PHP;

        $this->assertSame(['false'], $this->runInNewProcess($code));
        $this->assertSame(['true'], $this->runInNewProcess($code, isPreloaded: true));
    }

    public function testSchemaFactoryLoadsNoAttributeClass(): void
    {
        $this->assertSame([], $this->runInNewProcess(<<<'PHP'
            new TheCodingMachine\GraphQLite\SchemaFactory(
                new Symfony\Component\Cache\Psr16Cache(new Symfony\Component\Cache\Adapter\ArrayAdapter()),
                new TheCodingMachine\GraphQLite\Containers\EmptyContainer(),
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
        $printed = SchemaPrinter::doPrint($this->createSchema('NoDeprecations', $devMode));

        // Every attribute is used but HideIfUnauthorized, which 9 refuses
        $oldNames = [];
        foreach (self::nameProvider() as [, $oldName]) {
            $attribute = new ReflectionClass('TheCodingMachine\GraphQLite\\' . $oldName);
            if ($attribute->getAttributes(Attribute::class) !== [] && $attribute->getShortName() !== 'HideIfUnauthorized') {
                $oldNames[] = $attribute->getName();
            }
        }

        // The class scan reads these two, which a warm cache saves
        $scanned = [Annotations\Decorate::class, Annotations\Input::class];
        foreach (['cold cache' => $oldNames, 'warm cache' => array_values(array_diff($oldNames, $scanned))] as $message => $expected) {
            $notices = $this->collectDeprecations(function () use ($printed, $devMode, $cache, $message): void {
                $this->assertSame($printed, SchemaPrinter::doPrint($this->createSchema('AttributeNames', $devMode, cache: $cache)), $message);
            });

            // Each name once, whatever the number of its uses
            $reported = array_map(static fn (string $notice): string => substr($notice, 2, strpos($notice, ']') - 2), $notices);
            sort($reported);
            $this->assertSame($expected, $reported, $message);
        }
    }

    /** @param list<string> $rights */
    #[TestWith([true, ['SEE_SALES'], 100])]
    #[TestWith([true, [], null])]
    #[TestWith([false, ['SEE_SALES'], null])]
    public function testFieldsAreGuardedUnderEitherName(bool $isLogged, array $rights, int|null $sales): void
    {
        foreach (['NoDeprecations', 'AttributeNames'] as $fixtures) {
            $schema = $this->createSchema($fixtures, false, $isLogged, $rights);
            $schema->assertValid();

            $this->assertGuarded($schema, $sales, $fixtures);
        }
    }

    private function assertGuarded(Schema $schema, int|null $sales, string $message): void
    {
        $books = GraphQL::executeQuery($schema, '{ books(filter: {title: "Indiana"}) { summary sales } }', null, new Context());
        $this->assertSame(
            ['data' => ['books' => [['summary' => 'Summary of Indiana', 'sales' => $sales], ['summary' => null, 'sales' => $sales]]]],
            $books->toArray(DebugFlag::RETHROW_INTERNAL_EXCEPTIONS),
            $message,
        );

        $refused = GraphQL::executeQuery($schema, 'mutation { updateBook(reference: {title: ""}, input: {title: ""}) { text } }', null, new Context());
        $this->assertSame('Not published yet', $refused->toArray()['errors'][0]['message'], $message);
    }

    /** The first request with an old name fails when the error handler throws, and the schema is whole for the later ones */
    public function testAGuardSurvivesANoticeThatIsThrown(): void
    {
        foreach ([true, false] as $devMode) {
            $schema = $this->createSchema('AttributeNames', $devMode);
            $thrown = $this->throwNoticesUntilItWorks(static fn () => $schema->assertValid());

            // One for each old name of testSchemaIsTheSameUnderEitherName()
            $this->assertCount(22, $thrown);
            $this->collectDeprecations(fn () => $this->assertGuarded($schema, null, $devMode ? 'dev mode' : 'prod mode'));
        }
    }

    /** @return list<string> The notices, each of which failed one call */
    private function throwNoticesUntilItWorks(callable $run): array
    {
        $thrown = [];
        Deprecation::forget();
        set_error_handler(static fn (int $level, string $message): never => throw new ErrorException($message, 0, $level), E_USER_DEPRECATED);

        try {
            while (true) {
                try {
                    $run();

                    return $thrown;
                } catch (ErrorException $e) {
                    $thrown[] = $e->getMessage();
                    $this->assertLessThan(30, count($thrown));
                }
            }
        } finally {
            restore_error_handler();
            Deprecation::forget();
        }
    }

    /**
     * @param Closure(): (ReflectionClass<object>|ReflectionMethod|ReflectionProperty|ReflectionParameter|ReflectionClassConstant) $element
     * @param Closure(AnnotationReader, ReflectionClass|ReflectionMethod|ReflectionProperty|ReflectionParameter|ReflectionClassConstant): mixed $build
     */
    #[DataProvider('elementProvider')]
    public function testTheNoticeNamesTheElement(Closure $element, Closure $build, string $attribute, string $name): void
    {
        $element = $element();
        $newName = 'TheCodingMachine\GraphQLite\Attributes\\' . $attribute;
        $expected = [
            '#[TheCodingMachine\GraphQLite\Annotations\\' . $attribute . '] on ' . $name . ': this name is deprecated and removed in GraphQLite 9. '
                . 'Use ' . $newName . ', the same class.',
        ];

        $this->assertSame($expected, $this->collectDeprecations(static fn () => $build(new AnnotationReader(), $element)), 'schema build');
        $this->assertSame($expected, $this->collectDeprecations(static fn () => AttributeReader::all($element, $newName)), 'all()');
        $this->assertSame($expected, $this->collectDeprecations(static fn () => AttributeReader::first($element, $newName)), 'first()');
        if (! $element instanceof ReflectionClass && ! $element instanceof ReflectionClassConstant) {
            $this->assertSame($expected, $this->collectDeprecations(static fn () => (new Attributes\AttributeBag([], $element))->all($newName)), 'bag');
        }
    }

    /** @return iterable<string, array{Closure, Closure, string, string}> */
    public static function elementProvider(): iterable
    {
        yield 'class' => [
            static fn () => new ReflectionClass(OldNames::class),
            static fn (AnnotationReader $reader, ReflectionClass $class) => $reader->getExtendTypeAnnotation($class),
            'ExtendType',
            OldNames::class,
        ];
        yield 'class, with several of the attribute' => [
            static fn () => new ReflectionClass(OldNames::class),
            static fn (AnnotationReader $reader, ReflectionClass $class) => $reader->getSourceFields($class),
            'SourceField',
            OldNames::class,
        ];
        yield 'enum' => [
            static fn () => new ReflectionClass(OldCase::class),
            static fn (AnnotationReader $reader, ReflectionClass $class) => $reader->getTypeAnnotation($class),
            'Type',
            OldCase::class,
        ];
        yield 'method' => [
            static fn () => new ReflectionMethod(OldNames::class, 'decorate'),
            static fn (AnnotationReader $reader, ReflectionMethod $method) => $reader->getDecorateAnnotation($method),
            'Decorate',
            OldNames::class . '::decorate()',
        ];
        yield 'method, with several of the attribute' => [
            static fn () => new ReflectionMethod(OldNames::class, 'setTitle'),
            static fn (AnnotationReader $reader, ReflectionMethod $method) => $reader->getMethodAnnotations($method, Annotations\Field::class),
            'Field',
            OldNames::class . '::setTitle()',
        ];
        yield 'parameter' => [
            static fn () => new ReflectionParameter([OldNames::class, 'setTitle'], 'title'),
            static fn (AnnotationReader $reader, ReflectionParameter $parameter) => $reader->getParameterAnnotationsPerParameter([$parameter]),
            'UseInputType',
            OldNames::class . '::setTitle($title)',
        ];
        yield 'property' => [
            static fn () => new ReflectionProperty(OldNames::class, 'pages'),
            static fn (AnnotationReader $reader, ReflectionProperty $property) => $reader->getMiddlewareAnnotations($property),
            'Logged',
            OldNames::class . '::$pages',
        ];
        yield 'enum case' => [
            static fn () => new ReflectionEnumUnitCase(OldCase::class, 'Value'),
            static fn (AnnotationReader $reader, ReflectionEnumUnitCase $case) => $reader->getEnumValueAnnotation($case),
            'EnumValue',
            OldCase::class . '::Value',
        ];
    }

    public function testEachOldNameIsReportedOnce(): void
    {
        $notices = $this->collectDeprecations(static function (): void {
            foreach (['pages', 'chapters'] as $property) {
                AttributeReader::all(new ReflectionProperty(OldNames::class, $property), Attributes\Logged::class);
            }
            AttributeReader::all(new ReflectionProperty(OldNames::class, 'chapters'), Attributes\Right::class);
        });

        $this->assertCount(2, $notices);
        $this->assertStringContainsString('Annotations\Logged] on ' . OldNames::class . '::$pages:', $notices[0]);
        $this->assertStringContainsString('Annotations\Right] on ' . OldNames::class . '::$chapters:', $notices[1]);
    }

    public function testNewNamesRaiseNothing(): void
    {
        $this->assertSame([], $this->collectDeprecations(static function (): void {
            // Whoever asks may still use the old name
            AttributeReader::first(new ReflectionClass(NewNames::class), Annotations\ExtendType::class);
            (new Attributes\AttributeBag([], new ReflectionMethod(NewNames::class, 'setTitle')))->all(Annotations\Field::class);
            (new AnnotationReader())->getExtendTypeAnnotation(new ReflectionClass(NewNames::class));
            (new AnnotationReader())->getEnumValueAnnotation(new ReflectionEnumUnitCase(NewCase::class, 'Value'));
        }));
    }

    public function testAnOldNameIsFoundInAnyLetterCase(): void
    {
        $element = new class {
            #[\thecodingmachine\graphqlite\ANNOTATIONS\Logged]
            public function pages(): int
            {
                return 1;
            }
        };

        $this->assertSame(
            [
                '#[thecodingmachine\graphqlite\ANNOTATIONS\Logged] on class@anonymous::pages(): this name is deprecated and removed in GraphQLite 9. '
                    . 'Use TheCodingMachine\GraphQLite\Attributes\Logged, the same class.',
            ],
            $this->collectDeprecations(static fn () => AttributeReader::all(new ReflectionMethod($element, 'pages'), Attributes\Logged::class)),
        );
    }

    /** An access attribute has no effect on a class, so it is only looked at there */
    public function testOldNamesOfAccessAttributesOnAClass(): void
    {
        $controller = new #[\thecodingmachine\graphqlite\annotations\Logged] class extends GuardedByOldName {
            #[Attributes\Query]
            public function email(): string
            {
                return 'kate@example.com';
            }
        };
        $noEffect = ' has no effect: its fields are NOT protected by it. GraphQLite 9 refuses it. Put it on each method or property it is meant for.';
        $expected = [
            '#[thecodingmachine\graphqlite\annotations\Logged] on ' . GuardedByOldName::class . '@anonymous: this name is deprecated and removed in GraphQLite 9. '
                . 'Use TheCodingMachine\GraphQLite\Attributes\Logged, the same class.',
            '#[Logged] on class ' . GuardedByOldName::class . '@anonymous' . $noEffect,
            '#[TheCodingMachine\GraphQLite\Annotations\Right] on ' . GuardedByOldName::class . ': this name is deprecated and removed in GraphQLite 9. '
                . 'Use TheCodingMachine\GraphQLite\Attributes\Right, the same class.',
            '#[Right] on class ' . GuardedByOldName::class . $noEffect,
        ];

        // Built outside the closures, because their containers raise notices of their own
        $fieldsBuilder = $this->buildFieldsBuilder();
        $this->assertSame($expected, $this->collectDeprecations(static fn () => $fieldsBuilder->getOperations($controller, Operation::Query)));

        // A notice that is thrown hides none of the others
        $fieldsBuilder = $this->buildFieldsBuilder();
        $this->assertSame($expected, $this->throwNoticesUntilItWorks(static fn () => $fieldsBuilder->getOperations($controller, Operation::Query)));
    }

    public function testEveryLookupByNameFindsBothNames(): void
    {
        $reader = new AnnotationReader();

        foreach ([OldNames::class, NewNames::class] as $class) {
            $refClass = new ReflectionClass($class);
            $setTitle = new ReflectionMethod($class, 'setTitle');

            $this->assertInstanceOf(Annotations\ExtendType::class, $reader->getExtendTypeAnnotation($refClass), $class);
            $this->assertInstanceOf(Annotations\Decorate::class, $reader->getDecorateAnnotation(new ReflectionMethod($class, 'decorate')), $class);
            $this->assertNotNull(AnnotationReader::named($setTitle->getParameters()[0], Annotations\UseInputType::class), $class);
            // Whoever asks may use either name as well
            $this->assertNotNull(AnnotationReader::named($setTitle->getParameters()[0], Attributes\UseInputType::class), $class);

            // The type named with #[UseInputType] is published as written, although the setter has a default
            $fields = $this->getFieldsBuilder()->getInputFields($class, 'Names');
            $this->assertInstanceOf(NonNull::class, $fields['title']->getType(), $class);
        }

        foreach ([OldCase::class, NewCase::class] as $enum) {
            $this->assertSame('Read', $reader->getEnumValueAnnotation(new ReflectionEnumUnitCase($enum, 'Value'))?->description, $enum);
        }
    }

    public function testASubclassIsStillNotFound(): void
    {
        $this->assertNull(AnnotationReader::named(new ReflectionMethod(NewNames::class, 'subclassed'), Annotations\Decorate::class));
    }

    /** @param list<string> $rights */
    private function createSchema(string $fixtures, bool $devMode, bool $isLogged = true, array $rights = [], CacheInterface|null $cache = null): Schema
    {
        return (new SchemaFactory($cache ?? new Psr16Cache(new ArrayAdapter()), new AutowiringContainer()))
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
#[Annotations\SourceField(name: 'pages')]
class OldNames
{
    #[Annotations\Logged]
    public int $pages = 0;

    #[Annotations\Logged]
    #[Annotations\Right('SEE_CHAPTERS')]
    public int $chapters = 0;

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

    #[OwnDecorate('NamesInput')]
    public function subclassed(): void
    {
    }
}

#[\Attribute(\Attribute::TARGET_METHOD)]
class OwnDecorate extends Attributes\Decorate
{
}

#[Annotations\Right('SEE_EMAIL')]
class GuardedByOldName
{
}

#[Annotations\Type]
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
