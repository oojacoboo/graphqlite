<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests;

use GraphQL\Error\DebugFlag;
use GraphQL\GraphQL;
use GraphQL\Type\Definition\NonNull;
use GraphQL\Utils\SchemaPrinter;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestWith;
use ReflectionClass;
use ReflectionEnumUnitCase;
use ReflectionMethod;
use Symfony\Component\Cache\Adapter\ArrayAdapter;
use Symfony\Component\Cache\Psr16Cache;
use TheCodingMachine\GraphQLite\AnnotationReader;
use TheCodingMachine\GraphQLite\Annotations;
use TheCodingMachine\GraphQLite\Attributes;
use TheCodingMachine\GraphQLite\Context\Context;
use TheCodingMachine\GraphQLite\Schema;
use TheCodingMachine\GraphQLite\SchemaFactory;
use TheCodingMachine\GraphQLite\Security\AuthenticationServiceInterface;
use TheCodingMachine\GraphQLite\Security\AuthorizationServiceInterface;

use function array_map;
use function basename;
use function dirname;
use function escapeshellarg;
use function exec;
use function file_get_contents;
use function glob;
use function in_array;
use function preg_match;
use function sprintf;
use function str_replace;
use function var_export;

use const PHP_BINARY;

/** The names of GraphQLite 9 work on 8.6 next to the old ones. */
final class AttributeNamesTest extends AbstractQueryProvider
{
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
                new TheCodingMachine\GraphQLite\Tests\Fixtures\Containers\EmptyContainer(),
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
                new TheCodingMachine\GraphQLite\Tests\Fixtures\Containers\EmptyContainer(),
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
        $this->assertSame(
            SchemaPrinter::doPrint($this->createSchema('NoDeprecations', $devMode)),
            SchemaPrinter::doPrint($this->createSchema('AttributeNames', $devMode)),
        );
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

            $books = GraphQL::executeQuery($schema, '{ books(filter: {title: "Indiana"}) { summary sales } }', null, new Context());
            $this->assertSame(
                ['data' => ['books' => [['summary' => 'Summary of Indiana', 'sales' => $sales], ['summary' => null, 'sales' => $sales]]]],
                $books->toArray(DebugFlag::RETHROW_INTERNAL_EXCEPTIONS),
                $fixtures,
            );

            $refused = GraphQL::executeQuery($schema, 'mutation { updateBook(reference: {title: ""}, input: {title: ""}) { text } }', null, new Context());
            $this->assertSame('Not published yet', $refused->toArray()['errors'][0]['message'], $fixtures);
        }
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
    private function createSchema(string $fixtures, bool $devMode, bool $isLogged = true, array $rights = []): Schema
    {
        return (new SchemaFactory(new Psr16Cache(new ArrayAdapter()), new AutowiringContainer()))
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
