<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Integration;

use Closure;
use GraphQL\GraphQL;
use GraphQL\Type\Definition\ObjectType;
use GraphQL\Type\Definition\Type;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\RequiresPhp;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Cache\Adapter\ArrayAdapter;
use Symfony\Component\Cache\Psr16Cache;
use TheCodingMachine\GraphQLite\Discovery\ClassFinder;
use TheCodingMachine\GraphQLite\Discovery\StaticClassFinder;
use TheCodingMachine\GraphQLite\Mappers\StaticTypeMapper;
use TheCodingMachine\GraphQLite\Middlewares\FieldMiddlewareInterface;
use TheCodingMachine\GraphQLite\Middlewares\ServiceResolver;
use TheCodingMachine\GraphQLite\QueryFieldDescriptor;
use TheCodingMachine\GraphQLite\Schema;
use TheCodingMachine\GraphQLite\SchemaFactory;
use TheCodingMachine\GraphQLite\Tests\Fixtures\Containers\BasicAutoWiringContainer;
use TheCodingMachine\GraphQLite\Tests\Fixtures\Containers\EmptyContainer;
use TheCodingMachine\GraphQLite\Tests\Fixtures\InheritedFieldsHandBuiltBetween;
use TheCodingMachine\GraphQLite\Tests\Fixtures\InheritedFieldsHandBuiltParent;
use TheCodingMachine\GraphQLite\Tests\Fixtures\UserAccess;

use function class_exists;
use function json_encode;
use function strtoupper;

/** A type keeps what replaced a field of its parent type, with its guard, when it only inherits the replaced member. */
final class InheritedFieldsTest extends TestCase
{
    private const array REFUSALS = [
        'You need to be logged to access this field',
        'You do not have sufficient rights to access this field',
        'Access denied.',
    ];

    private function createSchema(bool $isLogged, string $fixtures, Closure|null $createTypeMapper = null, FieldMiddlewareInterface|null $fieldMiddleware = null, ClassFinder|null $classFinder = null): Schema
    {
        $factory = new SchemaFactory(new Psr16Cache(new ArrayAdapter()), new BasicAutoWiringContainer(new EmptyContainer()));
        $factory->prodMode();
        $factory->addNamespace('TheCodingMachine\\GraphQLite\\Tests\\Fixtures\\' . $fixtures);
        $factory->setAuthenticationService(new UserAccess($isLogged));
        $factory->setAuthorizationService(new UserAccess($isLogged));
        if ($createTypeMapper !== null) {
            $factory->addTypeMapper($createTypeMapper());
        }
        if ($fieldMiddleware !== null) {
            $factory->addFieldMiddleware($fieldMiddleware);
        }
        if ($classFinder !== null) {
            $factory->setFinder($classFinder);
        }

        return $factory->createSchema();
    }

    /** @return array<string, mixed> */
    private function execute(string $query, bool $isLogged, string $fixtures = 'InheritedFieldsReplaced', Closure|null $createTypeMapper = null): array
    {
        return GraphQL::executeQuery($this->createSchema($isLogged, $fixtures, $createTypeMapper), $query)->toArray();
    }

    private function assertGuarded(string $query, string $expectedValue, string $fixtures = 'InheritedFieldsReplaced', Closure|null $createTypeMapper = null): void
    {
        $anonymous = $this->execute($query, false, $fixtures, $createTypeMapper);
        $this->assertStringNotContainsString('open', (string) json_encode($anonymous));
        $this->assertContains($anonymous['errors'][0]['message'] ?? null, self::REFUSALS);

        $loggedIn = $this->execute($query, true, $fixtures, $createTypeMapper);
        $this->assertArrayNotHasKey('errors', $loggedIn);
        $this->assertStringContainsString('"' . $expectedValue . '"', (string) json_encode($loggedIn['data']));
    }

    /** @param array<string, mixed> $expectedData */
    private function assertServedToEveryone(array $expectedData, string $query, string $fixtures = 'InheritedFieldsReplaced', Closure|null $createTypeMapper = null): void
    {
        foreach ([false, true] as $isLogged) {
            $this->assertSame(['data' => $expectedData], $this->execute($query, $isLogged, $fixtures, $createTypeMapper));
        }
    }

    #[TestWith(['InheritedFieldsReplaced'])]
    #[TestWith(['InheritedFieldsReplacedByMethod'])]
    #[TestWith(['InheritedFieldsTypeClassAbove'])]
    #[TestWith(['InheritedFieldsTypeClassBetween'])]
    #[TestWith(['InheritedFieldsTypeClassAcross'])]
    #[TestWith(['InheritedFieldsTypeClassLine'])]
    #[TestWith(['InheritedFieldsRenamed'])]
    #[TestWith(['InheritedTypeClassFields'])]
    #[TestWith(['InheritedInputFields'])]
    #[TestWith(['InheritedInputConstructors'])]
    public function testSchemaIsValid(string $fixtures): void
    {
        foreach ([false, true] as $isLogged) {
            $this->assertSame([], $this->createSchema($isLogged, $fixtures)->validate());
        }
    }

    /** @return iterable<string, array{string}> */
    public static function replacedFields(): iterable
    {
        $fields = [
            'habitat' => 'extension by class',
            'genus' => 'extension by name',
            'sound' => 'extension of a class without a type',
            'weight' => '#[Right]',
            'chip' => '#[Security]',
            'price' => 'extension replacing a source field',
            'song' => 'field replacing a source field of the class above',
            'vet' => 'source field replacing a field of the class above',
            'cost' => 'extension with a source field of getSourceFields()',
        ];
        foreach ($fields as $field => $replacement) {
            yield $replacement . ', dog' => ['{ dog { ' . $field . ' } }'];
            yield $replacement . ', puppy' => ['{ puppy { ' . $field . ' } }'];
            yield $replacement . ', newborn' => ['{ newborn { ' . $field . ' } }'];
            yield $replacement . ', type that is not the default' => ['{ shownPuppy { ' . $field . ' } }'];
            yield $replacement . ', puppy served as a dog' => ['{ dog(puppy: true) { ' . $field . ' } }'];
            yield $replacement . ', list' => ['{ dogs { ' . $field . ' } }'];
            yield $replacement . ', fragment' => ['{ dog(puppy: true) { ... on Puppy { ' . $field . ' } } }'];
        }
    }

    #[DataProvider('replacedFields')]
    public function testReplacedFieldStaysGuardedOnChildTypes(string $query): void
    {
        $this->assertGuarded($query, 'guarded open');
    }

    #[TestWith(['{ dog { sound } }'], 'dog')]
    #[TestWith(['{ puppy { sound } }'], 'puppy')]
    #[TestWith(['{ dog(puppy: true) { sound } }'], 'puppy served as a dog')]
    #[TestWith(['{ puppy { habitat } }'], 'extension of an abstract class above')]
    public function testFieldReplacedAboveOrInTheClassInBetweenStaysGuarded(string $query): void
    {
        $this->assertGuarded($query, 'guarded open', 'InheritedFieldsReplacedByMethod');
        $this->assertServedToEveryone(['animal' => ['sound' => 'open']], '{ animal { sound } }', 'InheritedFieldsReplacedByMethod');
    }

    #[TestWith(['{ dog { fee } }'], 'source field')]
    #[TestWith(['{ puppy { fee } }'], 'source field, puppy')]
    #[TestWith(['{ newborn { fee } }'], 'source field, newborn')]
    #[TestWith(['{ dog { motto } }'], 'magic field')]
    #[TestWith(['{ puppy { motto } }'], 'magic field, puppy')]
    public function testGuardedSourceFieldRepeatedOnAChildClassReplacesTheOneOfItsParent(string $query): void
    {
        $this->assertGuarded($query, 'open');
    }

    /** The nearest declaration applies as it is written, with a guard or without. */
    public function testSourceFieldRepeatedWithoutItsGuardIsServedToEveryone(): void
    {
        $this->assertGuarded('{ living { license } }', 'open');
        $this->assertServedToEveryone(['dog' => ['license' => 'open'], 'puppy' => ['license' => 'open']], '{ dog { license } puppy { license } }');
    }

    public function testFieldReplacingASourceFieldLeavesTheParentTypeAlone(): void
    {
        $this->assertServedToEveryone(['living' => ['song' => 'open']], '{ living { song } }');
    }

    public function testSourceFieldTakesThePlaceOfAMemberOfItsOwnClass(): void
    {
        $expectedData = ['dog' => ['collar' => 'source field'], 'puppy' => ['collar' => 'source field']];

        $this->assertServedToEveryone($expectedData, '{ dog { collar } puppy { collar } }');
    }

    public function testExtensionWithoutAGuardOpensTheFieldOnChildTypes(): void
    {
        $this->assertServedToEveryone(['dog' => ['origin' => 'open'], 'puppy' => ['origin' => 'open']], '{ dog { origin } puppy { origin } }');
    }

    public function testFieldForTheTypeInBetweenIsInherited(): void
    {
        $this->assertServedToEveryone(['living' => ['nest' => 'open']], '{ living { nest } }');
        $this->assertGuarded('{ dog { nest } }', 'guarded open');
        $this->assertGuarded('{ puppy { nest } }', 'guarded open');
    }

    #[TestWith(['fee'])]
    #[TestWith(['motto'])]
    public function testSourceFieldRepeatedOnAChildClassLeavesTheParentTypeAlone(string $field): void
    {
        $this->assertServedToEveryone(['living' => [$field => 'open']], '{ living { ' . $field . ' } }');
    }

    #[TestWith(['{ puppy { sound } }'], 'field')]
    #[TestWith(['{ puppy { name } }'], 'source field')]
    #[TestWith(['{ newborn { sound } }'], 'field, class with its own type')]
    #[TestWith(['{ puppy { breed } }'], 'source field of getSourceFields()')]
    #[TestWith(['{ stray { breed } }'], 'source field of getSourceFields(), type class below')]
    #[TestWith(['{ newborn { breed } }'], 'source field of getSourceFields(), class with its own type')]
    public function testReplacedFieldStaysGuardedOnTypeClassesExtendingEachOther(string $query): void
    {
        $this->assertGuarded($query, 'guarded open', 'InheritedTypeClassFields');
    }

    #[TestWith(['{ dog { sound } }'], 'dog')]
    #[TestWith(['{ puppy { sound } }'], 'puppy')]
    public function testFieldOfATypeClassStaysGuardedOnTheTypesOfTheClassesBelow(string $query): void
    {
        $this->assertGuarded($query, 'guarded open', 'InheritedFieldsTypeClassAbove');
    }

    #[TestWith(['{ dog { sound } }'], 'extension of the class above, dog')]
    #[TestWith(['{ puppy { sound } }'], 'extension of the class above, puppy')]
    #[TestWith(['{ newborn { sound } }'], 'extension of the class above, newborn')]
    #[TestWith(['{ dog { coat } }'], 'field of the type class, dog')]
    #[TestWith(['{ puppy { coat } }'], 'field of the type class, puppy')]
    #[TestWith(['{ newborn { coat } }'], 'field of the type class, newborn')]
    public function testReplacedFieldStaysGuardedBelowATypeClassInBetween(string $query): void
    {
        $this->assertGuarded($query, 'guarded open', 'InheritedFieldsTypeClassBetween');
    }

    #[TestWith(['{ newborn { tail } }', 'wagging'], 'field')]
    #[TestWith(['{ puppy { paws } }', 'padded'], 'source field, puppy')]
    #[TestWith(['{ newborn { paws } }', 'padded'], 'source field, newborn')]
    public function testGuardedFieldOfAClassWithATypeClassStaysOnTheTypesBelow(string $query, string $expectedValue): void
    {
        $this->assertGuarded($query, $expectedValue, 'InheritedFieldsTypeClassBetween');
    }

    /** A type class does not read the attributes of the class it maps: its type serves the fields of the type above. */
    public function testTypeClassLeavesTheAttributesOfItsClassUnread(): void
    {
        $this->assertServedToEveryone(['dog' => ['tail' => 'wagging', 'paws' => 'open']], '{ dog { tail paws } }', 'InheritedFieldsTypeClassBetween');
    }

    #[TestWith(['{ dog { sound } }', 'guarded open'], 'field of the class in between, dog')]
    #[TestWith(['{ puppy { sound } }', 'guarded open'], 'field of the class in between, puppy')]
    #[TestWith(['{ puppy { coat } }', 'guarded open'], 'extension of the class in between')]
    #[TestWith(['{ animal { tail } }', 'open'], 'getSourceFields() over a source field of its type class, animal')]
    #[TestWith(['{ puppy { tail } }', 'open'], 'getSourceFields() over a source field of its type class, puppy')]
    public function testReplacedFieldStaysGuardedWhenATypeClassExtendsTheOneOfAClassFurtherUp(string $query, string $expectedValue): void
    {
        $this->assertGuarded($query, $expectedValue, 'InheritedFieldsTypeClassAcross');
    }

    /** A type class that reads the field of the type class above again serves that one, not a nearer attribute of its class. */
    public function testGuardedSourceFieldOfAClassStaysBelowATypeClassThatReadsAnInheritedField(): void
    {
        $this->assertServedToEveryone(['dog' => ['sound' => 'open']], '{ dog { sound } }', 'InheritedFieldsTypeClassLine');
        $this->assertGuarded('{ puppy { sound } }', 'guarded', 'InheritedFieldsTypeClassLine');
    }

    #[TestWith(['InheritedFieldsReplaced', '{ PUPPY { HABITAT } }'], 'extension')]
    #[TestWith(['InheritedFieldsReplaced', '{ DOG { SONG } }'], 'field replacing a source field of the class above')]
    #[TestWith(['InheritedFieldsRenamed', '{ DOG { SOUND } }'], 'field replacing a source field of a class without a type, dog')]
    #[TestWith(['InheritedFieldsRenamed', '{ PUPPY { SOUND } }'], 'field replacing a source field of a class without a type, puppy')]
    public function testReplacedFieldStaysGuardedWhenAMiddlewareRenamesFields(string $fixtures, string $query): void
    {
        $middleware = new class implements FieldMiddlewareInterface {
            public function processField(QueryFieldDescriptor $field): QueryFieldDescriptor
            {
                return $field->withName(strtoupper($field->getName()));
            }
        };
        $result = GraphQL::executeQuery($this->createSchema(false, $fixtures, fieldMiddleware: $middleware), $query)->toArray();

        $this->assertSame(self::REFUSALS[0], $result['errors'][0]['message'] ?? null);
    }

    #[TestWith(['{ living { diet } }'])]
    #[TestWith(['{ dog { diet } }'])]
    #[TestWith(['{ newborn { diet } }'])]
    public function testFieldOnlyInAnExtensionIsInherited(string $query): void
    {
        $this->assertGuarded($query, 'guarded open');
    }

    public function testFieldThatNothingReplacedIsReadForTheChildType(): void
    {
        $this->assertServedToEveryone(['newborn' => ['size' => 'open']], '{ newborn { size } }');
        $this->assertServedToEveryone(['puppy' => ['twin' => ['age' => 1]]], '{ puppy { twin { ... on Puppy { age } } } }');
        // The getter of a source field, and the method a type class calls, are those of the child class.
        $this->assertServedToEveryone(['puppy' => ['mate' => ['age' => 1]]], '{ puppy { mate { age } } }');
        $this->assertServedToEveryone(['dog' => ['label' => 'a dog'], 'puppy' => ['label' => 'a puppy']], '{ dog { label } puppy { label } }', 'InheritedTypeClassFields');
    }

    public function testFieldForTheChildTypeIsServed(): void
    {
        $this->assertGuarded('{ dog { teeth } }', 'guarded open');
        $this->assertServedToEveryone(['puppy' => ['teeth' => 'open']], '{ puppy { teeth } }');
        $this->assertServedToEveryone(['newborn' => ['teeth' => 'open']], '{ newborn { teeth } }');
    }

    public function testChildClassDeclaringTheFieldAgainServesItsOwn(): void
    {
        $this->assertGuarded('{ dog { tag } }', 'guarded open');
        $this->assertServedToEveryone(['puppy' => ['tag' => 'own']], '{ puppy { tag } }');
        $this->assertServedToEveryone(['newborn' => ['tag' => 'own']], '{ newborn { tag } }');
    }

    public function testClassDeclaringAnInheritedSourceFieldKeepsItWhenAnExtensionReplacesTheOneOfItsParent(): void
    {
        $this->assertServedToEveryone(['living' => ['rank' => 'extension']], '{ living { rank } }');
        $this->assertServedToEveryone(['dog' => ['rank' => 'own'], 'puppy' => ['rank' => 'own']], '{ dog { rank } puppy { rank } }');
    }

    public function testFieldOfAClassStaysInFrontOfTheExtensionOfItsInterface(): void
    {
        $this->assertServedToEveryone(['dog' => ['call' => 'open'], 'puppy' => ['call' => 'open']], '{ dog { call } puppy { call } }');
    }

    #[TestWith(['dog'])]
    #[TestWith(['puppy'])]
    public function testHiddenFieldDoesNotLeaveTheFieldItReplaces(string $queryName): void
    {
        $query = '{ ' . $queryName . ' { secret } }';
        $hideSecretOfExtension = new class implements FieldMiddlewareInterface {
            public function processField(QueryFieldDescriptor $field): QueryFieldDescriptor|null
            {
                return $field->getName() === 'secret' && $field->getOriginalResolver() instanceof ServiceResolver ? null : $field;
            }
        };

        $anonymous = GraphQL::executeQuery($this->createSchema(false, 'InheritedFieldsReplaced', fieldMiddleware: $hideSecretOfExtension), $query)->toArray();
        $this->assertStringStartsWith('Cannot query field "secret" on type ', $anonymous['errors'][0]['message'] ?? '');
        $this->assertArrayNotHasKey('data', $anonymous);
        $this->assertSame(['data' => [$queryName => ['secret' => 'guarded open']]], $this->execute($query, true));
    }

    public function testMemberIsReadWhenTheTypeClassOfTheParentDoesNotHaveIt(): void
    {
        $this->assertServedToEveryone(['newborn' => ['legs' => 'open']], '{ newborn { legs } }', 'InheritedTypeClassFields');
    }

    public function testMemberIsReadWhenTheParentTypeIsBuiltByHand(): void
    {
        $createTypeMapper = fn (): StaticTypeMapper => $this->mapDogByHand(['label' => Type::string()]);

        $this->assertServedToEveryone(['puppy' => ['sound' => 'open']], '{ puppy { sound } }', 'InheritedFieldsHandBuiltParent', $createTypeMapper);
    }

    public function testFieldOfAParentTypeBuiltByHandIsInherited(): void
    {
        $createTypeMapper = fn (): StaticTypeMapper => $this->mapDogByHand(['sound' => ['type' => Type::string(), 'resolve' => static fn (): string => 'by hand']]);

        $this->assertServedToEveryone(['puppy' => ['sound' => 'by hand']], '{ puppy { sound } }', 'InheritedFieldsHandBuiltParent', $createTypeMapper);
    }

    public function testExtensionOfAParentTypeBuiltByHandStaysGuarded(): void
    {
        $createTypeMapper = fn (): StaticTypeMapper => $this->mapDogByHand(['weight' => ['type' => Type::string(), 'resolve' => static fn (): string => 'by hand']]);

        $this->assertGuarded('{ puppy { weight } }', 'guarded open', 'InheritedFieldsHandBuiltParent', $createTypeMapper);
    }

    /** A type class can read a field of the type class above a type built by hand; the type below it keeps a nearer definition. */
    public function testGuardedSourceFieldStaysBelowATypeClassThatReadsAFieldFromAboveATypeBuiltByHand(): void
    {
        $createTypeMapper = fn (): StaticTypeMapper => $this->mapDogByHand(['label' => Type::string()], InheritedFieldsHandBuiltBetween\Dog::class);

        $this->assertServedToEveryone(['puppy' => ['sound' => 'open']], '{ puppy { sound } }', 'InheritedFieldsHandBuiltBetween', $createTypeMapper);
        $this->assertGuarded('{ newborn { sound } }', 'guarded', 'InheritedFieldsHandBuiltBetween', $createTypeMapper);
    }

    /**
     * @param array<string, mixed> $fields
     * @param class-string $className
     */
    private function mapDogByHand(array $fields, string $className = InheritedFieldsHandBuiltParent\Dog::class): StaticTypeMapper
    {
        return new StaticTypeMapper(types: [$className => new ObjectType(['name' => 'Dog', 'fields' => $fields])]);
    }

    #[TestWith(['{ dog(dog: {sound: "open"}) }'], 'dog')]
    #[TestWith(['{ puppy(puppy: {sound: "open"}) }'], 'puppy')]
    #[TestWith(['{ puppyUpdate(puppy: {sound: "open"}) }'], 'input that is not the default')]
    public function testReplacedInputFieldStaysGuardedOnChildInputs(string $query): void
    {
        $this->assertGuarded($query, 'open, none, none, none', 'InheritedInputFields');
    }

    public function testInputFieldsThatStayTheOnesOfTheChildInput(): void
    {
        $this->assertServedToEveryone(['puppy' => 'none, open, none, none'], '{ puppy(puppy: {color: "open"}) }', 'InheritedInputFields');
        $this->assertServedToEveryone(['puppy' => 'none, none, none, own open'], '{ puppy(puppy: {tag: "open"}) }', 'InheritedInputFields');
    }

    public function testInputFieldForTheChildInputIsServed(): void
    {
        $this->assertServedToEveryone(['puppy' => 'none, none, open, none'], '{ puppy(puppy: {teeth: "open"}) }', 'InheritedInputFields');
        $this->assertGuarded('{ dog(dog: {teeth: "open"}) }', 'none, none, open, none', 'InheritedInputFields');
    }

    #[TestWith(['{ puppy(puppy: {sound: "open"}) }', 'set open'], 'setter without a default')]
    #[TestWith(['{ quietPuppy(quietPuppy: {sound: "open"}) }', 'set open'], 'setter, constructor that can do without the field')]
    #[TestWith(['{ kitten(kitten: {color: "open"}) }', 'open'], 'promoted property')]
    #[TestWith(['{ tadpole(tadpole: {tag: "open"}) }', 'set open'], 'private property with a setter')]
    #[TestWith(['{ youngSnake(youngSnake: {tag: "open"}) }', 'setRing open'], 'private property with a magic setter')]
    #[TestWith(['{ kid(kid: {tag: "open"}) }', 'open'], 'protected property the class makes public')]
    public function testReplacedInputFieldStaysGuardedWithConstructors(string $query, string $expectedValue): void
    {
        $this->assertGuarded($query, $expectedValue, 'InheritedInputConstructors');
    }

    /** The field of the input in between comes without the default that the replaced one had. */
    public function testChildInputTakesTheDefaultOfTheReplacement(): void
    {
        $result = $this->execute('{ puppy(puppy: {}) }', true, 'InheritedInputConstructors');
        $this->assertSame('Field PuppyInput.sound of required type String! was not provided.', $result['errors'][0]['message'] ?? null);
    }

    /**
     * An input that the replacement can't hydrate still works, with the field it would have without the replacement
     *
     * @param array<string, string> $expectedData
     */
    #[TestWith(['{ loudPuppy(loudPuppy: {sound: "open"}) }', ['loudPuppy' => 'loud open']], 'setter for a parameter the constructor requires')]
    #[TestWith(['{ chick(chick: {tag: "open"}) }', ['chick' => 'chick open']], 'property for a parameter the constructor requires')]
    #[TestWith(['{ foal(foal: {chip: "open"}) }', ['foal' => 'open']], 'promoted property the constructor does not take')]
    #[TestWith(['{ blackKitten(blackKitten: {color: "open"}) }', ['blackKitten' => 'black']], 'promoted property the constructor sets itself')]
    #[TestWith(['{ fry(fry: {tag: "open"}) }', ['fry' => 'open']], 'private property without a setter')]
    #[TestWith(['{ youngLizard(youngLizard: {tag: "open"}) }', ['youngLizard' => 'open']], 'readonly property')]
    #[TestWith(['{ blackKitten(blackKitten: {}) }', ['blackKitten' => 'black']], 'promoted property left out')]
    #[TestWith(['{ stripedKitten(stripedKitten: {color: "open"}) }', ['stripedKitten' => 'striped']], 'promoted property the constructor takes with another type')]
    #[TestWith(['{ lamb(lamb: {tag: "open"}) }', ['lamb' => 'open']], 'property the class writes through a setter of its own')]
    #[TestWith(['{ hatchling(hatchling: {tag: "open"}) }', ['hatchling' => 'open']], 'readonly property of a class with a magic setter')]
    public function testInputFieldStaysWhenItsReplacementCannotHydrateTheChildClass(string $query, array $expectedData): void
    {
        $this->assertServedToEveryone($expectedData, $query, 'InheritedInputConstructors');
    }

    /**
     * A final property can be written like any other
     *
     * Its classes are built with eval(): PHP before 8.4 can't compile them, and other tests load every file of tests/.
     */
    #[RequiresPhp('>= 8.4')]
    #[TestWith(['dog'])]
    #[TestWith(['puppy'])]
    public function testInputFieldReplacedByAFinalPropertyStaysGuarded(string $queryName): void
    {
        $namespace = 'TheCodingMachine\\GraphQLite\\Tests\\Fixtures\\InheritedInputFinalProperty';
        if (! class_exists($namespace . '\\Dog', false)) {
            // One eval() per class: the class finder tells files apart, and names these by the line of the call.
            eval(<<<'DOG'
                namespace TheCodingMachine\GraphQLite\Tests\Fixtures\InheritedInputFinalProperty;

                use TheCodingMachine\GraphQLite\Attributes\Field;
                use TheCodingMachine\GraphQLite\Attributes\Input;
                use TheCodingMachine\GraphQLite\Attributes\Logged;

                #[Input]
                class Dog extends Animal
                {
                    #[Field]
                    #[Logged]
                    final public string $sound = 'none';
                }
                DOG);
            eval(<<<'PUPPY'
                namespace TheCodingMachine\GraphQLite\Tests\Fixtures\InheritedInputFinalProperty;

                use TheCodingMachine\GraphQLite\Attributes\Input;

                #[Input]
                class Puppy extends Dog
                {
                }
                PUPPY);
        }

        $classFinder = new StaticClassFinder([
            $namespace . '\\Animal',
            $namespace . '\\Dog',
            $namespace . '\\Puppy',
            $namespace . '\\AnimalController',
        ]);
        $query = '{ ' . $queryName . '(' . $queryName . ': {sound: "open"}) }';

        $anonymous = GraphQL::executeQuery($this->createSchema(false, 'InheritedInputFinalProperty', classFinder: $classFinder), $query)->toArray();
        $this->assertSame(self::REFUSALS[0], $anonymous['errors'][0]['message'] ?? null);

        $loggedIn = GraphQL::executeQuery($this->createSchema(true, 'InheritedInputFinalProperty', classFinder: $classFinder), $query)->toArray();
        $this->assertSame(['data' => [$queryName => 'none, open']], $loggedIn);
    }

    /**
     * A property that is public to read but can't be set keeps the input field it would replace
     *
     * The classes are built with eval(), as for the final property.
     */
    #[RequiresPhp('>= 8.4')]
    #[TestWith(['houndPup'], 'private(set), magic setter')]
    #[TestWith(['wolfPup'], 'protected(set), magic setter')]
    #[TestWith(['foxPup'], 'hook without a setter')]
    public function testInputFieldStaysWhenItsReplacementIsAPropertyThatCannotBeSet(string $queryName): void
    {
        $namespace = 'TheCodingMachine\\GraphQLite\\Tests\\Fixtures\\InheritedInputUnsettableProperty';
        if (! class_exists($namespace . '\\Hound', false)) {
            $header = 'namespace ' . $namespace . '; use TheCodingMachine\\GraphQLite\\Attributes\\Field; use TheCodingMachine\\GraphQLite\\Attributes\\Input; use TheCodingMachine\\GraphQLite\\Attributes\\Logged;';
            $call = '{ public function __call(string $name, array $arguments): void {} }';
            // One eval() per class: the class finder tells files apart, and names these by the line of the call.
            eval($header . ' #[Input] class Hound extends Animal { #[Field] #[Logged] public private(set) string $sound = "none"; }');
            eval($header . ' #[Input] class HoundPup extends Hound ' . $call);
            eval($header . ' #[Input] class Wolf extends Animal { #[Field] #[Logged] public protected(set) string $sound = "none"; }');
            eval($header . ' #[Input] class WolfPup extends Wolf ' . $call);
            eval($header . ' #[Input] class Fox extends Animal { #[Field] #[Logged] public string $sound { get => "none"; } }');
            eval($header . ' #[Input] class FoxPup extends Fox {}');
        }

        $classFinder = new StaticClassFinder([
            $namespace . '\\Animal',
            $namespace . '\\Hound',
            $namespace . '\\HoundPup',
            $namespace . '\\Wolf',
            $namespace . '\\WolfPup',
            $namespace . '\\Fox',
            $namespace . '\\FoxPup',
            $namespace . '\\AnimalController',
        ]);
        $query = '{ ' . $queryName . '(' . $queryName . ': {sound: "open"}) }';

        foreach ([false, true] as $isLogged) {
            $result = GraphQL::executeQuery($this->createSchema($isLogged, 'InheritedInputUnsettableProperty', classFinder: $classFinder), $query)->toArray();
            $this->assertSame(['data' => [$queryName => 'open']], $result);
        }
    }
}
