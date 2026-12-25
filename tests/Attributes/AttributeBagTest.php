<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Attributes;

use Attribute;
use Closure;
use GraphQL\GraphQL;
use GraphQL\Utils\SchemaPrinter;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;
use ReflectionMethod;
use ReflectionParameter;
use ReflectionProperty;
use Symfony\Component\Cache\Adapter\ArrayAdapter;
use Symfony\Component\Cache\Psr16Cache;
use TheCodingMachine\GraphQLite\Annotations\Cost;
use TheCodingMachine\GraphQLite\Annotations\HideParameter;
use TheCodingMachine\GraphQLite\Annotations\Logged;
use TheCodingMachine\GraphQLite\Annotations\MiddlewareAnnotationInterface;
use TheCodingMachine\GraphQLite\Annotations\MiddlewareAnnotations;
use TheCodingMachine\GraphQLite\Annotations\ParameterAnnotationInterface;
use TheCodingMachine\GraphQLite\Annotations\ParameterAnnotations;
use TheCodingMachine\GraphQLite\Annotations\Right;
use TheCodingMachine\GraphQLite\Annotations\TooManyAnnotationsException;
use TheCodingMachine\GraphQLite\AttributeReader;
use TheCodingMachine\GraphQLite\Attributes;
use TheCodingMachine\GraphQLite\Attributes\AttributeBag;
use TheCodingMachine\GraphQLite\Attributes\TooManyAttributesException;
use TheCodingMachine\GraphQLite\Context\Context;
use TheCodingMachine\GraphQLite\SchemaFactory;
use TheCodingMachine\GraphQLite\Security\VoidAuthenticationService;
use TheCodingMachine\GraphQLite\Tests\AutowiringContainer;
use TheCodingMachine\GraphQLite\Tests\CollectsDeprecations;
use TheCodingMachine\GraphQLite\Tests\Fixtures\AttributeBag\FixedMiddleware;
use TheCodingMachine\GraphQLite\Tests\Fixtures\AttributeBag\SuffixMiddleware;
use TheCodingMachine\GraphQLite\Tests\Fixtures\ChangedInV9\Attributes\Broken;

use function array_filter;
use function array_keys;
use function class_exists;
use function count;
use function serialize;
use function spl_autoload_register;
use function spl_autoload_unregister;
use function sprintf;
use function str_contains;
use function str_starts_with;
use function strlen;
use function unserialize;

final class AttributeBagTest extends TestCase
{
    use CollectsDeprecations;

    public function testReadsTheElementBeforeTheGivenAttributes(): void
    {
        $given = new Unmarked('given');
        $bag = new AttributeBag([$given, new Logged()], new ReflectionMethod(TaggedElements::class, 'method'));

        $unmarked = $bag->all(Unmarked::class);
        $this->assertCount(3, $unmarked);
        $this->assertSame(['first', 'second', 'given'], [$unmarked[0]->name, $unmarked[1]->name, $unmarked[2]->name]);
        $this->assertSame($given, $unmarked[2]);
        // On its own the bag reads marked attributes from the element as well
        $this->assertCount(1, $bag->all(Cost::class));
        $this->assertSame([], $bag->all(Right::class));
        $this->assertSame([], $bag->all('Not\Installed'));
    }

    public function testBuildsAnAttributeOnce(): void
    {
        $bag = new AttributeBag([], new ReflectionProperty(TaggedElements::class, 'property'));

        $this->assertSame($bag->get(Unmarked::class), $bag->get(Unmarked::class));
    }

    public function testGetRefusesMoreThanOne(): void
    {
        $bag = new AttributeBag([], new ReflectionMethod(TaggedElements::class, 'method'));

        $this->assertNull($bag->get(Right::class));
        $this->assertInstanceOf(Cost::class, $bag->get(Cost::class));

        try {
            $bag->get(Unmarked::class);
            $this->fail('Expected an exception.');
        } catch (TooManyAttributesException $exception) {
            $this->assertInstanceOf(TooManyAnnotationsException::class, $exception);
        }
    }

    public function testReadsWhatWasNotGiven(): void
    {
        $bag = self::forMember(new ReflectionMethod(TaggedElements::class, 'method'));

        $this->assertCount(2, $bag->all(Unmarked::class));
        // Given already, so not a second time from the element
        $this->assertCount(1, $bag->all(Cost::class));
        $this->assertSame($bag->getAnnotationByType(Cost::class), $bag->get(Cost::class));
        // Has the marker of the other collection only
        $this->assertCount(1, $bag->all(ForParameter::class));

        $property = self::forMember(new ReflectionProperty(TaggedElements::class, 'property'));
        $this->assertSame('property', $property->get(Unmarked::class)?->name);

        $parameter = new ReflectionParameter([TaggedElements::class, 'parameters'], 'tagged');
        $bag = self::forParameter($parameter);
        $this->assertSame('parameter', $bag->get(Unmarked::class)?->name);
        $this->assertCount(1, $bag->all(HideParameter::class));
        $this->assertCount(1, $bag->all(ForField::class));
    }

    public function testSerializesTheGivenAttributes(): void
    {
        $forField = self::forMember(new ReflectionMethod(TaggedElements::class, 'method'));
        $forParameter = self::forParameter(new ReflectionParameter([TaggedElements::class, 'parameters'], 'tagged'));

        $forField = unserialize(serialize($forField));
        $this->assertInstanceOf(MiddlewareAnnotations::class, $forField);
        $this->assertCount(1, $forField->getAnnotationsByType(Cost::class));
        $this->assertInstanceOf(Cost::class, $forField->get(Cost::class));

        $forParameter = unserialize(serialize($forParameter));
        $this->assertInstanceOf(ParameterAnnotations::class, $forParameter);
        $this->assertCount(1, $forParameter->all(HideParameter::class));
    }

    /** @param class-string<AttributeBag> $class */
    #[TestWith([MiddlewareAnnotations::class])]
    #[TestWith([ParameterAnnotations::class])]
    public function testReadsWhat85Serialized(string $class): void
    {
        $property = "\0" . $class . "\0annotations";
        $serialized = sprintf('O:%d:"%s":1:{%s%s}', strlen($class), $class, serialize($property), serialize([new Logged()]));

        $this->assertCount(1, unserialize($serialized)->all(Logged::class));
    }

    public function testSerializesThePropertiesOfASubclass(): void
    {
        $annotations = new CachedAnnotations([new Logged()], new ReflectionMethod(TaggedElements::class, 'method'));
        $annotations->label = 'mine';
        $annotations->rename('private');
        $annotations->all(Logged::class);

        $annotations = unserialize(serialize($annotations));

        $this->assertInstanceOf(CachedAnnotations::class, $annotations);
        $this->assertCount(1, $annotations->all(Logged::class));
        $this->assertSame([], $annotations->all(Unmarked::class));
        $this->assertSame(['mine', 'private'], [$annotations->label, $annotations->name()]);
    }

    public function testASubclassLeavesOutPropertiesWithSleep(): void
    {
        $annotations = new SleepingAnnotations([new Logged()], new ReflectionMethod(TaggedElements::class, 'method'));
        $annotations->load = static fn (): string => 'not serializable';
        $annotations->all(Logged::class);
        $annotations->label = 'mine';

        $annotations = unserialize(serialize($annotations));

        $this->assertInstanceOf(SleepingAnnotations::class, $annotations);
        $this->assertCount(1, $annotations->all(Logged::class));
        $this->assertSame([], $annotations->all(Unmarked::class));
        $this->assertSame(['mine', 'secret', 'guarded'], [$annotations->label, ...$annotations->hidden()]);
        $this->assertNull($annotations->load);
    }

    public function testSleepCanNameThePropertyOf85(): void
    {
        $annotations = unserialize(serialize(new NamingAnnotations([new Logged()])));

        $this->assertCount(1, $annotations->all(Logged::class));
    }

    /** Before PHP 8.4 only the class that declares a readonly property can write it */
    public function testSerializesAReadonlyPropertyOfAnIntermediateClass(): void
    {
        $annotations = unserialize(serialize(new InheritingAnnotations([new Logged()], 'config', 'guarded')));

        $this->assertInstanceOf(InheritingAnnotations::class, $annotations);
        $this->assertCount(1, $annotations->all(Logged::class));
        $this->assertSame(['config', 'guarded'], [$annotations->source, $annotations->guarded()]);
    }

    public function testWakesUpASubclass(): void
    {
        $annotations = unserialize(serialize(new WakingAnnotations([new Logged(), new Logged()])));

        $this->assertInstanceOf(WakingAnnotations::class, $annotations);
        $this->assertSame(2, $annotations->countOnWakeup);
    }

    public function testOldGettersAnswerMarkedAttributesOnly(): void
    {
        $hidden = new HideParameter();
        $annotations = self::forParameter(new ReflectionParameter([TaggedElements::class, 'parameters'], 'tagged'));
        $annotations->merge(new ParameterAnnotations([new Unmarked('merged'), $hidden]));

        $this->assertSame([], $annotations->getAnnotationsByType(Unmarked::class));
        $this->assertCount(2, $annotations->getAnnotationsByType(HideParameter::class));
        $this->assertCount(2, $annotations->getAllAnnotations());
        $this->assertContains($hidden, $annotations->getAllAnnotations());
        $this->assertCount(2, $annotations->all(Unmarked::class));

        $middlewareAnnotations = self::forMember(new ReflectionMethod(TaggedElements::class, 'method'));
        $this->assertSame([], $middlewareAnnotations->getAnnotationsByType(Unmarked::class));
        $this->assertNull($middlewareAnnotations->getAnnotationByType(ForParameter::class));
    }

    public function testMiddlewaresReadAttributesWithoutALibraryInterface(): void
    {
        $notices = $this->collectDeprecations(function (): void {
            $schema = (new SchemaFactory(new Psr16Cache(new ArrayAdapter()), new AutowiringContainer()))
                ->addNamespace('TheCodingMachine\GraphQLite\Tests\Fixtures\AttributeBag')
                ->setAuthenticationService(new VoidAuthenticationService())
                ->addFieldMiddleware(new SuffixMiddleware())
                ->addParameterMiddleware(new FixedMiddleware())
                ->createSchema();
            $schema->assertValid();

            $sdl = SchemaPrinter::doPrint($schema);
            $this->assertStringContainsString('hello: String!', $sdl);
            $this->assertStringContainsString('text(mark: String!): String!', $sdl);

            $result = GraphQL::executeQuery($schema, '{ hello greeting { text(mark: ".") magic } }', null, new Context());
            $this->assertSame(
                ['data' => ['hello' => 'Hello World!', 'greeting' => ['text' => 'Hello reader.?', 'magic' => 'magic?']]],
                $result->toArray(),
            );

            foreach (['secret', 'magicSecret'] as $guarded) {
                $refused = GraphQL::executeQuery($schema, '{ greeting { ' . $guarded . ' } }', null, new Context());
                $this->assertSame('You need to be logged to access this field', $refused->toArray()['errors'][0]['message']);
            }
        });

        $this->assertSame([], $notices);
    }

    /** @param callable(string): mixed $ask */
    #[DataProvider('askProvider')]
    public function testAskingForAClassThatDoesNotExistIsReported(callable $ask): void
    {
        $this->assertSame(
            ['Attributes of class "Optional\Package\Tag" were asked for, which does not exist. GraphQLite 9 throws. Check class_exists() first.'],
            $this->collectDeprecations(static fn () => $ask('Optional\Package\Tag')),
        );
        $this->assertSame([], $this->collectDeprecations(static function () use ($ask): void {
            // Exists but is not found, as a class and as an interface
            $ask(Right::class);
            $ask(MiddlewareAnnotationInterface::class);
            // Exists but cannot be loaded, because the package of its interface is not installed
            $ask(Broken::class);
        }));
    }

    /** @return iterable<string, array{callable(string): mixed}> */
    public static function askProvider(): iterable
    {
        yield 'AttributeBag::all()' => [(new AttributeBag())->all(...)];
        yield 'AttributeBag::get()' => [(new AttributeBag())->get(...)];
    }

    /** Loading a class can end the process, and 8.5 did not load the class it was asked for */
    #[TestWith([new MiddlewareAnnotations([]), Attributes\Right::class])]
    #[TestWith([new ParameterAnnotations([]), Attributes\HideParameter::class])]
    public function testTheMethodsOf85OnlyLoadTheNamesOfTheLibrary(MiddlewareAnnotations|ParameterAnnotations $annotations, string $newName): void
    {
        $ask = static function (string $className) use ($annotations): void {
            $annotations->getAnnotationsByType($className);
            $annotations->getAnnotationByType($className);
        };

        $this->assertSame([], $this->collectDeprecations(function () use ($ask, $newName): void {
            $this->assertSame([], $this->collectAutoloads(static fn () => $ask('Optional\Package\Tag')));
            $this->assertSame([], $this->collectAutoloads(static fn () => $ask('TheCodingMachine\GraphQLite\Annotations\Missing')));
            $ask($newName);
        }));
        $this->assertTrue(class_exists($newName, false));
    }

    public function testAClassIsLookedUpOnce(): void
    {
        $bag = new AttributeBag();
        $notices = $this->collectDeprecations(function () use ($bag): void {
            $this->assertSame(
                // As a class and as an interface
                ['Optional\Package\Tag', 'Optional\Package\Tag'],
                $this->collectAutoloads(static function () use ($bag): void {
                    $bag->all('Optional\Package\Tag');
                    $bag->get('Optional\Package\Tag');
                    (new AttributeBag())->all('Optional\Package\Tag');
                    $bag->all('TheCodingMachine\GraphQLite\Annotations\Missing');
                }),
            );
        });

        $this->assertCount(1, $notices);
    }

    /** What FieldsBuilder gives to a middleware */
    private static function forMember(ReflectionMethod|ReflectionProperty $member): MiddlewareAnnotations
    {
        return new MiddlewareAnnotations(AttributeReader::all($member, MiddlewareAnnotationInterface::class), $member);
    }

    /** What FieldsBuilder gives to a parameter middleware */
    private static function forParameter(ReflectionParameter $parameter): ParameterAnnotations
    {
        return new ParameterAnnotations(AttributeReader::all($parameter, ParameterAnnotationInterface::class), $parameter);
    }

    /** @return list<string> The names that reach the autoloaders while $run runs */
    private function collectAutoloads(callable $run): array
    {
        $names = [];
        $autoloader = static function (string $className) use (&$names): void {
            $names[] = $className;
        };
        spl_autoload_register($autoloader, prepend: true);

        try {
            $run();
        } finally {
            spl_autoload_unregister($autoloader);
        }

        return $names;
    }
}

#[Attribute(Attribute::TARGET_ALL | Attribute::IS_REPEATABLE)]
class Unmarked
{
    public function __construct(public readonly string $name)
    {
    }
}

#[Attribute]
class ForParameter implements ParameterAnnotationInterface
{
    public function getTarget(): string
    {
        return 'tagged';
    }
}

#[Attribute]
class ForField implements MiddlewareAnnotationInterface
{
}

class TaggedElements
{
    #[Unmarked('property')]
    public string $property = '';

    #[Unmarked('first')]
    #[Cost]
    #[ForParameter]
    #[Unmarked('second')]
    #[NotInstalled]
    public function method(): void
    {
    }

    public function parameters(#[Unmarked('parameter')] #[HideParameter] #[ForField] int $tagged = 0): void
    {
    }
}

class CachedAnnotations extends MiddlewareAnnotations
{
    public string $label = '';

    private string $name = '';

    public function rename(string $name): void
    {
        $this->name = $name;
    }

    public function name(): string
    {
        return $this->name;
    }
}

class SleepingAnnotations extends MiddlewareAnnotations
{
    public string $label = '';

    public Closure|null $load = null;

    protected string $guarded = 'guarded';

    private string $secret = 'secret';

    /** @return list<string> */
    public function hidden(): array
    {
        return [$this->secret, $this->guarded];
    }

    /** @return list<string> */
    public function __sleep(): array
    {
        return [
            'label',
            'guarded',
            'secret',
            ...array_filter(
                array_keys((array) $this),
                static fn (string $name): bool => str_starts_with($name, "\0") && ! str_contains($name, 'guarded'),
            ),
        ];
    }
}

class NamingAnnotations extends MiddlewareAnnotations
{
    /** @return list<string> */
    public function __sleep(): array
    {
        return ["\0" . MiddlewareAnnotations::class . "\0annotations"];
    }
}

class SourcedAnnotations extends MiddlewareAnnotations
{
    /** @param array<int, MiddlewareAnnotationInterface> $annotations */
    public function __construct(array $annotations, public readonly string $source = '', protected readonly string $guarded = '')
    {
        parent::__construct($annotations);
    }

    public function guarded(): string
    {
        return $this->guarded;
    }
}

class InheritingAnnotations extends SourcedAnnotations
{
}

class WakingAnnotations extends MiddlewareAnnotations
{
    public int $countOnWakeup = 0;

    public function __wakeup(): void
    {
        $this->countOnWakeup = count($this->getAnnotationsByType(Logged::class));
    }
}
