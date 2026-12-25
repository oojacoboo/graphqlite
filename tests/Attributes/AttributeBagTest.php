<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Attributes;

use ArgumentCountError;
use Attribute;
use Countable;
use Error;
use GraphQL\GraphQL;
use GraphQL\Utils\SchemaPrinter;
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
use TheCodingMachine\GraphQLite\Annotations\Right;
use TheCodingMachine\GraphQLite\Annotations\Security;
use TheCodingMachine\GraphQLite\Annotations\TooManyAnnotationsException;
use TheCodingMachine\GraphQLite\Attributes\AttributeBag;
use TheCodingMachine\GraphQLite\Attributes\TooManyAttributesException;
use TheCodingMachine\GraphQLite\Context\Context;
use TheCodingMachine\GraphQLite\SchemaFactory;
use TheCodingMachine\GraphQLite\Security\VoidAuthenticationService;
use TheCodingMachine\GraphQLite\Tests\AutowiringContainer;
use TheCodingMachine\GraphQLite\Tests\CollectsDeprecations;
use TheCodingMachine\GraphQLite\Tests\Fixtures\AttributeBag\FixedMiddleware;
use TheCodingMachine\GraphQLite\Tests\Fixtures\AttributeBag\SuffixMiddleware;

use function serialize;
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
        $this->assertCount(1, $bag->all(Cost::class));
        $this->assertSame([], $bag->all(Right::class));
    }

    public function testReadsAPropertyAndAParameter(): void
    {
        $property = new AttributeBag([], new ReflectionProperty(TaggedElements::class, 'property'));
        $this->assertSame('property', $property->get(Unmarked::class)?->name);

        $parameter = new AttributeBag([], new ReflectionParameter([TaggedElements::class, 'parameters'], 'tagged'));
        $this->assertSame('parameter', $parameter->get(Unmarked::class)?->name);
        $this->assertInstanceOf(HideParameter::class, $parameter->get(HideParameter::class));
    }

    public function testBuildsAnAttributeOnce(): void
    {
        $bag = new AttributeBag([], new ReflectionMethod(TaggedElements::class, 'method'));

        // Asked for by its class, by a parent class and by an interface
        $rule = $bag->get(RuleTag::class);
        $this->assertSame($rule, $bag->get(RuleTag::class));
        $this->assertSame($rule, $bag->get(Security::class));
        $this->assertSame($rule, $bag->get(Tag::class));
        $this->assertSame(1, CountedRule::$built);
    }

    public function testBuildsOnlyWhatIsAskedFor(): void
    {
        $bag = new AttributeBag([], new ReflectionMethod(TaggedElements::class, 'broken'));

        $this->assertInstanceOf(Logged::class, $bag->get(Logged::class));

        $this->expectException(ArgumentCountError::class);
        $bag->get(Unmarked::class);
    }

    public function testABagThatReadsAnElementCannotBeSerialized(): void
    {
        $this->assertCount(1, unserialize(serialize(new AttributeBag([new Logged()])))->all(Logged::class));

        $this->expectExceptionMessage("Serialization of 'ReflectionMethod' is not allowed");
        serialize(new AttributeBag([], new ReflectionMethod(TaggedElements::class, 'method')));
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

    #[TestWith([null])]
    #[TestWith(['method'])]
    public function testAskingForAClassThatDoesNotExistThrows(string|null $method): void
    {
        $bag = new AttributeBag([], $method === null ? null : new ReflectionMethod(TaggedElements::class, $method));
        // Exists but is not found
        $this->assertNull($bag->get(Right::class));
        $this->assertSame([], $bag->all(Countable::class));

        foreach ([$bag->all(...), $bag->get(...)] as $ask) {
            try {
                $ask('Optional\Package\Tag');
                $this->fail('Expected an error.');
            } catch (Error $error) {
                $this->assertSame('Class "Optional\Package\Tag" not found', $error->getMessage());
            }
        }
    }
}

#[Attribute(Attribute::TARGET_ALL | Attribute::IS_REPEATABLE)]
class Unmarked
{
    public function __construct(public readonly string $name)
    {
    }
}

interface Tag
{
}

class CountedRule
{
    public static int $built = 0;

    public function __construct()
    {
        self::$built++;
    }

    public function __invoke(): bool
    {
        return true;
    }
}

#[Attribute]
class RuleTag extends Security implements Tag
{
}

class TaggedElements
{
    #[Unmarked('property')]
    public string $property = '';

    #[Unmarked('first')]
    #[Cost]
    #[RuleTag(rule: new CountedRule())]
    #[Unmarked('second')]
    #[NotInstalled]
    public function method(): void
    {
    }

    #[Logged]
    #[Unmarked]
    public function broken(): void
    {
    }

    public function parameters(#[Unmarked('parameter')] #[HideParameter] int $tagged = 0): void
    {
    }
}
