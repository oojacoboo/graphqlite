<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Integration;

use GraphQL\Error\InvariantViolation;
use GraphQL\Error\SerializationError;
use GraphQL\GraphQL;
use GraphQL\Type\Definition\EnumType;
use GraphQL\Type\Definition\ObjectType;
use GraphQL\Type\Introspection;
use GraphQL\Utils\SchemaPrinter;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use ReflectionClass;
use Symfony\Component\Cache\Adapter\ArrayAdapter;
use Symfony\Component\Cache\Psr16Cache;
use TheCodingMachine\GraphQLite\Mappers\CannotMapTypeException;
use TheCodingMachine\GraphQLite\Mappers\DuplicateMappingException;
use TheCodingMachine\GraphQLite\Mappers\TypeNotFoundException;
use TheCodingMachine\GraphQLite\Schema;
use TheCodingMachine\GraphQLite\SchemaFactory;
use TheCodingMachine\GraphQLite\Security\VoidAuthenticationService;
use TheCodingMachine\GraphQLite\Security\VoidAuthorizationService;
use TheCodingMachine\GraphQLite\Tests\Fixtures\Containers\BasicAutoWiringContainer;
use TheCodingMachine\GraphQLite\Tests\Fixtures\Containers\EmptyContainer;
use TheCodingMachine\GraphQLite\Tests\Fixtures\EnumExposure\PublishStatus;
use TheCodingMachine\GraphQLite\Tests\Fixtures\EnumExposureLegacy\Weekday;
use TheCodingMachine\GraphQLite\Tests\Fixtures\EnumExposureLegacy\WeekdayController;
use TheCodingMachine\GraphQLite\Tests\Fixtures\EnumHiddenCase\Moderation;
use TheCodingMachine\GraphQLite\Tests\Fixtures\EnumHiddenCase\Post;
use TheCodingMachine\GraphQLite\Tests\Fixtures\EnumHiddenDefault\PostFilter;
use TheCodingMachine\GraphQLite\Tests\Fixtures\EnumNames\Department;
use TheCodingMachine\GraphQLite\Tests\Fixtures\EnumNamesDuplicate\Billing;
use TheCodingMachine\GraphQLite\Tests\Fixtures\EnumNamesDuplicate\Lease;
use TheCodingMachine\GraphQLite\Tests\Fixtures\EnumNamesDuplicate\StatusController;

use function array_map;
use function json_encode;

/** Only the cases with #[EnumValue] reach the schema, and an enum without one is refused. */
class EnumExposureTest extends TestCase
{
    /** @param class-string $fixtureClass Any class from the fixture namespace to build over. */
    private function buildSchema(string $fixtureClass, bool $docblockDescriptions = true): Schema
    {
        $factory = new SchemaFactory(
            new Psr16Cache(new ArrayAdapter()),
            new BasicAutoWiringContainer(new EmptyContainer()),
        );
        $factory->setAuthenticationService(new VoidAuthenticationService());
        $factory->setAuthorizationService(new VoidAuthorizationService());
        $factory->addNamespace((new ReflectionClass($fixtureClass))->getNamespaceName());
        $factory->setDocblockDescriptionsEnabled($docblockDescriptions);

        return $factory->createSchema();
    }

    public function testMixedEnumExposesOnlyAnnotatedCases(): void
    {
        $schema = $this->buildSchema(PublishStatus::class);

        $enum = $schema->getType('PublishStatus');
        $this->assertInstanceOf(EnumType::class, $enum);

        $exposedNames = array_map(static fn ($value) => $value->name, $enum->getValues());
        $this->assertSame(['Published', 'Scheduled'], $exposedNames);

        // Annotated cases reach the schema, unannotated internal cases are hidden.
        $this->assertNotNull($enum->getValue('Published'));
        $this->assertNotNull($enum->getValue('Scheduled'));
        $this->assertNull($enum->getValue('Draft'));
        $this->assertNull($enum->getValue('Archived'));

        // Metadata wiring stays intact for exposed cases.
        $this->assertSame('Visible to everyone.', $enum->getValue('Published')->description);
    }

    public function testCaseDescriptionFallsBackToTheDocblockUnlessDisabled(): void
    {
        foreach ([[true, 'Goes live later.'], [false, null]] as [$docblockDescriptions, $description]) {
            $enum = $this->buildSchema(PublishStatus::class, $docblockDescriptions)->getType('PublishStatus');
            $this->assertInstanceOf(EnumType::class, $enum);
            $this->assertSame($description, $enum->getValue('Scheduled')->description);
        }
    }

    public function testExposedCaseIsSerializedByNameOrValue(): void
    {
        $result = GraphQL::executeQuery($this->buildSchema(Post::class), '{ post { moderation origin } }')->toArray();

        $this->assertSame(['data' => ['post' => ['moderation' => 'Visible', 'origin' => 'author']]], $result);
    }

    /** @param array<string, string|null> $post */
    #[DataProvider('hiddenCaseProvider')]
    public function testHiddenCaseIsNotSent(string $query, array $post, string $field): void
    {
        $executionResult = GraphQL::executeQuery($this->buildSchema(Post::class), '{ post: ' . $query . ' { moderation origin } }');

        $this->assertSame(['post' => $post], $executionResult->data);
        $this->assertCount(1, $executionResult->errors);
        $this->assertSame(['post', $field], $executionResult->errors[0]->getPath());
        $this->assertStringContainsString('does not expose this case', $executionResult->errors[0]->getMessage());

        $response = (string) json_encode($executionResult->toArray());
        $this->assertStringNotContainsString('Muted', $response);
        $this->assertStringNotContainsString('internally', $response);
    }

    /** @return iterable<string, array{string, array<string, string|null>, string}> */
    public static function hiddenCaseProvider(): iterable
    {
        yield 'enum published by case name' => ['mutedPost', ['moderation' => null, 'origin' => 'author'], 'moderation'];
        yield 'enum published by backing value' => ['importedPost', ['moderation' => 'Visible', 'origin' => null], 'origin'];
    }

    public function testSerializingAHiddenCaseThrows(): void
    {
        $enum = $this->buildSchema(Post::class)->getType('Moderation');
        $this->assertInstanceOf(EnumType::class, $enum);

        $this->expectException(SerializationError::class);
        $this->expectExceptionMessage(
            'Cannot serialize ' . Moderation::class . '::Muted: the enum type "Moderation" does not expose this case. Add #[EnumValue] to it to expose it.',
        );
        $enum->serialize(Moderation::Muted);
    }

    public function testHiddenCaseIsRefusedAsInput(): void
    {
        $schema = $this->buildSchema(Post::class);

        foreach (['Moderation' => 'Muted', 'Origin' => 'imported_internally'] as $type => $value) {
            $argument = $type === 'Moderation' ? 'moderation' : 'origin';
            $message = 'Value "' . $value . '" does not exist in "' . $type . '" enum.';

            $errors = GraphQL::executeQuery($schema, '{ countPosts(' . $argument . ': ' . $value . ') }')->toArray()['errors'] ?? [];
            $this->assertSame([$message], array_map(static fn (array $error): string => $error['message'], $errors));

            $query = 'query($value: ' . $type . ') { countPosts(' . $argument . ': $value) }';
            $errors = GraphQL::executeQuery($schema, $query, variableValues: ['value' => $value])->toArray()['errors'] ?? [];
            $this->assertCount(1, $errors);
            $this->assertStringEndsWith($message, $errors[0]['message']);
        }
    }

    public function testHiddenDefaultIsLeftOutOfTheSchema(): void
    {
        $schema = $this->buildSchema(PostFilter::class);
        $schema->assertValid();

        $printed = SchemaPrinter::doPrint($schema);
        $this->assertStringContainsString('exposed(moderation: Moderation! = Visible): String!', $printed);
        $this->assertStringContainsString('single(moderation: Moderation): String!', $printed);
        $this->assertStringContainsString('nullable(moderation: Moderation): String!', $printed);
        $this->assertStringContainsString('several(moderations: [Moderation!]): String!', $printed);
        $this->assertStringContainsString('untyped(moderation: Moderation): String!', $printed);
        $this->assertStringContainsString('filteredByDefault(filter: PostFilterInput): String!', $printed);
        $this->assertStringContainsString("\n  title: String! = \"any\"\n", $printed);
        $this->assertStringContainsString("\n  moderation: Moderation\n", $printed);

        $introspected = GraphQL::executeQuery($schema, Introspection::getIntrospectionQuery())->toArray();
        $this->assertArrayNotHasKey('errors', $introspected);
        $this->assertStringNotContainsString('Muted', $printed . json_encode($introspected));
    }

    #[DataProvider('omittedHiddenDefaultProvider')]
    public function testHiddenDefaultAppliesWhenOmitted(string $query, string $expected): void
    {
        $result = GraphQL::executeQuery($this->buildSchema(PostFilter::class), '{ result: ' . $query . ' }')->toArray();

        $this->assertSame(['data' => ['result' => $expected]], $result);
    }

    /** @return iterable<string, array{string, string}> */
    public static function omittedHiddenDefaultProvider(): iterable
    {
        yield 'argument' => ['single', 'Muted'];
        yield 'nullable argument' => ['nullable', 'Muted'];
        yield 'list' => ['several', 'Visible, Muted'];
        yield 'argument typed in the docblock' => ['untyped', 'Muted'];
        yield 'input field' => ['filtered(filter: {})', 'any Muted'];
        yield 'input object' => ['filteredByDefault', 'any Muted'];
        yield 'an exposed case is sent' => ['single(moderation: Visible)', 'Visible'];
        yield 'null is sent for a nullable argument' => ['nullable(moderation: null)', 'none'];
    }

    #[DataProvider('nullForHiddenDefaultProvider')]
    public function testNullIsRefusedForANonNullHiddenDefault(string $query, string $name): void
    {
        $result = GraphQL::executeQuery($this->buildSchema(PostFilter::class), '{ ' . $query . ' }')->toArray();

        $this->assertCount(1, $result['errors'] ?? []);
        $this->assertSame("Argument '" . $name . "' may be omitted but cannot be null", $result['errors'][0]['message']);
    }

    /** @return iterable<string, array{string, string}> */
    public static function nullForHiddenDefaultProvider(): iterable
    {
        yield 'argument' => ['single(moderation: null)', 'moderation'];
        yield 'list' => ['several(moderations: null)', 'moderations'];
        yield 'argument typed in the docblock' => ['untyped(moderation: null)', 'moderation'];
        yield 'input field' => ['filtered(filter: { moderation: null })', 'moderation'];
    }

    public function testEnumWithoutEnumValueIsRefused(): void
    {
        $schema = $this->buildSchema(Weekday::class);

        $message = 'cannot map enum "' . Weekday::class . '": none of its cases has #[EnumValue]. Add it to every case you want in the schema.';
        try {
            $schema->getQueryType()?->getField('weekday');
            $this->fail('The enum was mapped');
        } catch (CannotMapTypeException $e) {
            $this->assertSame('For return type of ' . WeekdayController::class . '::weekday, ' . $message, $e->getMessage());
        }

        try {
            $schema->getType('Weekday');
            $this->fail('The enum was mapped');
        } catch (TypeNotFoundException $e) {
            $this->assertSame('Unknown type "Weekday"', $e->getMessage());
            $this->assertSame($message, $e->getMistake()?->getMessage());
        }
    }

    public function testPlainEnumDoesNotAnswerForATypeOfItsName(): void
    {
        $schema = $this->buildSchema(Department::class);

        // Asked by name before any field has made the type, as a client's `__type(name:)` does.
        $this->assertInstanceOf(ObjectType::class, $schema->getType('Department'));
        $schema->assertValid();
    }

    public function testTwoEnumsUnderOneNameAreRefused(): void
    {
        $schema = $this->buildSchema(StatusController::class);

        // Another name is still found: only the shared one is refused.
        $this->assertInstanceOf(ObjectType::class, $schema->getType('Invoice'));

        try {
            $schema->getType('Status');
            $this->fail('Both enums were mapped');
        } catch (TypeNotFoundException $e) {
            $this->assertSame('Unknown type "Status"', $e->getMessage());
            $mistake = $e->getMistake();
            $this->assertInstanceOf(DuplicateMappingException::class, $mistake);
            $this->assertStringStartsWith("The type 'Status' is created by 2 different classes: ", $mistake->getMessage());
            $this->assertStringContainsString("'" . Billing\Status::class . "'", $mistake->getMessage());
            $this->assertStringContainsString("'" . Lease\Status::class . "'", $mistake->getMessage());
        }

        // Mapped by class, as the fields that return them do
        $this->expectException(InvariantViolation::class);
        $this->expectExceptionMessage('Schema must contain unique named types but contains multiple types named "Status"');
        $schema->assertValid();
    }
}
