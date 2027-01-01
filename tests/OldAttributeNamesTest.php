<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests;

use Closure;
use GraphQL\GraphQL;
use GraphQL\Type\Definition\ResolveInfo;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestWith;
use ReflectionClass;
use ReflectionClassConstant;
use ReflectionEnum;
use ReflectionEnumUnitCase;
use ReflectionMethod;
use ReflectionParameter;
use ReflectionProperty;
use Symfony\Component\Cache\Adapter\ArrayAdapter;
use Symfony\Component\Cache\Psr16Cache;
use TheCodingMachine\GraphQLite\Annotations;
use TheCodingMachine\GraphQLite\AttributeReader;
use TheCodingMachine\GraphQLite\Attributes;
use TheCodingMachine\GraphQLite\Attributes\Exceptions\OldAttributeNameException;
use TheCodingMachine\GraphQLite\Mappers\Root\EnumTypeMapper;
use TheCodingMachine\GraphQLite\Operation;
use TheCodingMachine\GraphQLite\SchemaFactory;
use TheCodingMachine\GraphQLite\Tests\Fixtures\OldAttributeNames\SecretController;
use TheCodingMachine\GraphQLite\Tests\Fixtures\OldAttributeNamesInTraits\ProductController;
use TheCodingMachine\GraphQLite\Tests\Fixtures\OldAttributeNamesInTraits\Shop\ShopProductController;

use function class_exists;
use function dirname;
use function is_dir;

/** GraphQLite 9 has no Annotations namespace, and refuses an attribute that PHP would skip for it. */
final class OldAttributeNamesTest extends AbstractQueryProvider
{
    #[TestWith(['TheCodingMachine\GraphQLite\Annotations\Query'])]
    #[TestWith(['TheCodingMachine\GraphQLite\Annotations\Exceptions\ClassNotFoundException'])]
    #[TestWith(['TheCodingMachine\GraphQLite\Annotations\TooManyAnnotationsException'])]
    #[TestWith(['TheCodingMachine\GraphQLite\MissingAnnotationException'])]
    public function testOldNamesAreGone(string $oldName): void
    {
        $this->assertFalse(class_exists($oldName));
        $this->assertFalse(is_dir(dirname(__DIR__) . '/src/Annotations'));
    }

    /** @param Closure(): (ReflectionClass<object>|ReflectionMethod|ReflectionProperty|ReflectionParameter|ReflectionClassConstant) $element */
    #[DataProvider('elementProvider')]
    public function testAnOldNameIsRefusedOnEveryKindOfElement(Closure $element, string $attribute, string $name): void
    {
        $element = $element();
        $newName = 'TheCodingMachine\GraphQLite\Attributes\\' . $attribute;
        $message = '#[TheCodingMachine\GraphQLite\Annotations\\' . $attribute . '] on ' . $name
            . ': this class does not exist in GraphQLite 9, so PHP would skip the attribute. Use ' . $newName . '.';

        // Whatever is asked for: the element may hold the old name beside the one that is read
        $reads = [
            'all' => static fn () => AttributeReader::all($element, $newName),
            'first' => static fn () => AttributeReader::first($element, Attributes\Cost::class),
        ];
        if (! $element instanceof ReflectionClass && ! $element instanceof ReflectionClassConstant) {
            $reads['bag'] = static fn () => (new Attributes\AttributeBag([], $element))->get(Attributes\Cost::class);
        }

        foreach ($reads as $how => $read) {
            try {
                $read();
                $this->fail($how . ' read the element');
            } catch (OldAttributeNameException $e) {
                $this->assertSame($message, $e->getMessage(), $how);
            }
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

    /** `#[Annotations\Logged]` that was left below an import that is gone or renamed resolves to the namespace of its file */
    #[TestWith(['logged', 'TheCodingMachine\GraphQLite\Tests\Annotations\Logged', 'TheCodingMachine\GraphQLite\Attributes\Logged'])]
    #[TestWith(['title', 'TheCodingMachine\GraphQLite\Tests\Fixtures\OldAttributeNames\Shared\Annotations\Logged', 'TheCodingMachine\GraphQLite\Attributes\Logged'])]
    #[TestWith(['ofAnImportOfTheLibrary', 'TheCodingMachine\GraphQLite\Tests\GraphQLite\Annotations\Logged', 'TheCodingMachine\GraphQLite\Attributes\Logged'])]
    #[TestWith(['otherCase', 'thecodingmachine\graphqlite\annotations\Right', 'TheCodingMachine\GraphQLite\Attributes\Right'])]
    public function testANameThatResolvesToTheNamespaceOfItsFileIsRefused(string $method, string $writtenName, string $newName): void
    {
        $this->expectException(OldAttributeNameException::class);
        $this->expectExceptionMessage('#[' . $writtenName . '] on ' . LeftBehind::class . '::' . $method . '(): this class does not exist in GraphQLite 9, '
            . 'so PHP would skip the attribute. Use ' . $newName . '.');

        AttributeReader::first(new ReflectionMethod(LeftBehind::class, $method), Attributes\Field::class);
    }

    /**
     * @param Closure(): (ReflectionMethod|ReflectionProperty|ReflectionParameter) $element
     * @param class-string $newName
     */
    #[DataProvider('elementOfATraitProvider')]
    public function testAnOldNameInATraitThatATraitUsesIsRefused(Closure $element, string $name, string $newName): void
    {
        $this->expectException(OldAttributeNameException::class);
        $this->expectExceptionMessage('] on ' . ProductController::class . '::' . $name . ': this class does not exist in GraphQLite 9, '
            . 'so PHP would skip the attribute. Use ' . $newName . '.');

        AttributeReader::first($element(), Attributes\Field::class);
    }

    /** @return iterable<string, array{Closure, string, class-string}> */
    public static function elementOfATraitProvider(): iterable
    {
        foreach (['the class that uses the trait' => ProductController::class, 'its child' => ShopProductController::class] as $of => $class) {
            yield 'method of ' . $of => [static fn (): ReflectionMethod => new ReflectionMethod($class, 'purchasePrice'), 'purchasePrice()', Attributes\Logged::class];
            yield 'property of ' . $of => [static fn (): ReflectionProperty => new ReflectionProperty($class, 'margin'), '$margin', Attributes\Logged::class];
            yield 'parameter of ' . $of => [static fn (): ReflectionParameter => new ReflectionParameter([$class, 'priceFor'], 'contact'), 'priceFor($contact)', Attributes\HideParameter::class];
        }
    }

    /** By its GraphQL name an enum is found without a lookup by class, which would leave one with old names out as a plain PHP enum */
    #[TestWith([OldCase::class, '#[TheCodingMachine\GraphQLite\Annotations\EnumValue] on ' . OldCase::class . '::Value: '])]
    #[TestWith([OldEnum::class, '#[TheCodingMachine\GraphQLite\Annotations\Type] on ' . OldEnum::class . ': '])]
    public function testAnEnumWithAnOldNameIsRefusedWhenItIsLookedUpByName(string $enum, string $message): void
    {
        $isDeclaredForSchema = new ReflectionMethod(EnumTypeMapper::class, 'isDeclaredForSchema');

        $this->expectException(OldAttributeNameException::class);
        $this->expectExceptionMessage($message);

        $isDeclaredForSchema->invoke(null, new ReflectionEnum($enum));
    }

    /** As PHP skips them: attributes of a package that is not installed, and names GraphQLite never had */
    #[TestWith(['notInstalled'])]
    #[TestWith(['neverExisted'])]
    #[TestWith(['ofAnApplication'])]
    #[TestWith(['ofAnotherPackage'])]
    #[TestWith(['ofAPackageWithTheSameShortName'])]
    public function testOtherAttributesWithoutAClassAreSkipped(string $method): void
    {
        $refMethod = new ReflectionMethod(Skipped::class, $method);

        $this->assertInstanceOf(Attributes\Field::class, AttributeReader::first($refMethod, Attributes\Field::class));
        $this->assertCount(1, (new Attributes\AttributeBag([], $refMethod))->all(Attributes\Field::class));
    }

    public function testAnApplicationClassInAnAnnotationsNamespaceIsRead(): void
    {
        $this->assertInstanceOf(
            Fixtures\OldAttributeNames\Annotations\Logged::class,
            AttributeReader::first(new ReflectionMethod(Skipped::class, 'ofTheApplication'), Fixtures\OldAttributeNames\Annotations\Logged::class),
        );
    }

    /** What no lookup by class reads: the class of a listed controller, and a parameter that is mapped before its attributes are asked for */
    #[TestWith([GuardedClass::class, '#[TheCodingMachine\GraphQLite\Annotations\Logged] on ' . GuardedClass::class . ': '])]
    #[TestWith([HiddenInfo::class, '#[TheCodingMachine\GraphQLite\Annotations\HideParameter] on ' . HiddenInfo::class . '::open($info): '])]
    #[TestWith([ProductController::class, '#[TheCodingMachine\GraphQLite\Tests\Fixtures\OldAttributeNamesInTraits\Pricing\Annotations\Logged] on ' . ProductController::class . '::$margin: '])]
    #[TestWith([GuardedField::class, '#[TheCodingMachine\GraphQLite\Annotations\Security] on ' . GuardedField::class . '::open(): '])]
    public function testFieldsOfAClassWithAnOldNameAreNotBuilt(string $controller, string $message): void
    {
        $fieldsBuilder = $this->getFieldsBuilder();

        foreach (['first request', 'second request'] as $request) {
            try {
                $fieldsBuilder->getOperations(new $controller(), Operation::Query);
                $this->fail($request . ' built the fields');
            } catch (OldAttributeNameException $e) {
                $this->assertStringStartsWith($message, $e->getMessage(), $request);
            }
        }
    }

    #[TestWith([true])]
    #[TestWith([false])]
    public function testAGuardUnderItsOldNameIsRefusedAndItsFieldIsNotServed(bool $devMode): void
    {
        $cache = new Psr16Cache(new ArrayAdapter());
        $message = '#[TheCodingMachine\GraphQLite\Annotations\Logged] on ' . SecretController::class . '::secret(): this class does not exist in '
            . 'GraphQLite 9, so PHP would skip the attribute. Use TheCodingMachine\GraphQLite\Attributes\Logged.';

        // A second factory finds what the first one stored in the cache
        foreach (['cold cache', 'warm cache'] as $state) {
            $schema = (new SchemaFactory($cache, new AutowiringContainer()))
                ->devMode($devMode)
                ->addNamespace('TheCodingMachine\GraphQLite\Tests\Fixtures\OldAttributeNames')
                ->createSchema();

            foreach (['first request', 'second request'] as $request) {
                try {
                    GraphQL::executeQuery($schema, '{ secret }');
                    $this->fail($state . ', ' . $request . ' was answered');
                } catch (OldAttributeNameException $e) {
                    $this->assertSame($message, $e->getMessage(), $state . ', ' . $request);
                }
            }
        }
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
}

enum OldCase
{
    #[Annotations\EnumValue(description: 'Read')]
    case Value;
}

#[Annotations\Type(name: 'Old')]
enum OldEnum
{
    case Value;
}

class LeftBehind
{
    use Fixtures\OldAttributeNames\Shared\TitleTrait;

    #[Attributes\Field]
    #[namespace\Annotations\Logged]
    public function logged(): void
    {
    }

    /** What `use TheCodingMachine\GraphQLite;` leaves behind */
    #[Attributes\Field]
    #[GraphQLite\Annotations\Logged]
    public function ofAnImportOfTheLibrary(): void
    {
    }

    #[Attributes\Field]
    #[\thecodingmachine\graphqlite\annotations\Right('SEE')]
    public function otherCase(): void
    {
    }
}

class Skipped
{
    #[Attributes\Field]
    #[\Vendor\Package\NotInstalled]
    public function notInstalled(): void
    {
    }

    #[Attributes\Field]
    #[Annotations\EnumType]
    public function neverExisted(): void
    {
    }

    #[Attributes\Field]
    #[\App\Annotations\OnlyDebug]
    public function ofAnApplication(): void
    {
    }

    #[Attributes\Field]
    #[\TheCodingMachine\GraphQLite\Validator\Annotations\Assertion]
    public function ofAnotherPackage(): void
    {
    }

    #[Attributes\Field]
    #[\Vendor\Package\Annotations\Security('ROLE_ADMIN')]
    public function ofAPackageWithTheSameShortName(): void
    {
    }

    #[Fixtures\OldAttributeNames\Annotations\Logged]
    public function ofTheApplication(): void
    {
    }
}

#[Annotations\Logged]
class GuardedClass
{
    #[Attributes\Query]
    public function open(): string
    {
        return 'secret';
    }
}

class HiddenInfo
{
    #[Attributes\Query]
    public function open(#[Annotations\HideParameter] ResolveInfo $info): string
    {
        return 'secret';
    }
}

class GuardedField
{
    #[Attributes\Query]
    #[Annotations\Security('is_logged()')]
    public function open(): string
    {
        return 'secret';
    }
}
