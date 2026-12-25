<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Directives;

use Attribute;
use Error;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use ReflectionEnumUnitCase;
use ReflectionMethod;
use TheCodingMachine\GraphQLite\AttributeReader;
use TheCodingMachine\GraphQLite\Directives\DirectiveDefinition;
use TheCodingMachine\GraphQLite\Directives\DirectiveValidator;
use TheCodingMachine\GraphQLite\Directives\EnumValueDirective;
use TheCodingMachine\GraphQLite\Directives\Exceptions\InvalidDirectiveException;
use TheCodingMachine\GraphQLite\Directives\FieldDirective;
use TheCodingMachine\GraphQLite\Directives\ObjectTypeDirective;
use TheCodingMachine\GraphQLite\Directives\TypeSystemDirective;
use TheCodingMachine\GraphQLite\Tests\Fixtures\Directives\Invalid\BuiltInLocationOutsideWebonyxDirective;
use TheCodingMachine\GraphQLite\Tests\Fixtures\Directives\Invalid\EnumValueWithoutConstantTargetDirective;
use TheCodingMachine\GraphQLite\Tests\Fixtures\Directives\Invalid\MissingPhpTargetDirective;
use TheCodingMachine\GraphQLite\Tests\Fixtures\Directives\Invalid\NoFamilyDirective;
use TheCodingMachine\GraphQLite\Tests\Fixtures\Directives\Invalid\UnknownBuiltInDirective;

final class DirectiveValidatorTest extends TestCase
{
    public function testRejectsClassThatIsNotAnAttribute(): void
    {
        $directive = new class implements FieldDirective {
            public static function definition(): DirectiveDefinition
            {
                return new DirectiveDefinition(name: 'plain');
            }
        };

        $this->expectException(InvalidDirectiveException::class);
        $this->expectExceptionMessage('must declare a #[Attribute(...)]');

        DirectiveValidator::validate($directive::class, $directive::definition());
    }

    public function testRejectsDirectiveWithoutAFamilyInterface(): void
    {
        $this->expectException(InvalidDirectiveException::class);
        $this->expectExceptionMessageMatches('/NoFamilyDirective" implements none of the interfaces .*\\\\FieldDirective, .*\\\\EnumValueDirective\.$/');

        DirectiveValidator::validate(NoFamilyDirective::class, NoFamilyDirective::definition());
    }

    /** @return iterable<string, array{class-string<TypeSystemDirective>, string}> */
    public static function invalidBuiltInProvider(): iterable
    {
        yield 'name webonyx does not define' => [
            UnknownBuiltInDirective::class,
            '/sets builtIn: true, but webonyx\/graphql-php defines no "@widgetTag" directive \(it defines @include, @skip, @deprecated, @specifiedBy, @oneOf\)/',
        ];
        yield 'location outside the webonyx definition' => [
            BuiltInLocationOutsideWebonyxDirective::class,
            '/declares OBJECT, but webonyx\/graphql-php defines "@oneOf" only on INPUT_OBJECT\. Remove the interfaces the other locations follow from\.$/',
        ];
    }

    /** @param class-string<TypeSystemDirective> $directiveClass */
    #[DataProvider('invalidBuiltInProvider')]
    public function testRejectsBuiltInDirectiveWebonyxDoesNotCover(string $directiveClass, string $message): void
    {
        $this->expectException(InvalidDirectiveException::class);
        $this->expectExceptionMessageMatches($message);

        DirectiveValidator::validate($directiveClass, $directiveClass::definition());
    }

    public function testComparesWithWebonyxLocationsGraphQLiteDoesNotApply(): void
    {
        $directive = new #[Attribute] class implements ObjectTypeDirective {
            public static function definition(): DirectiveDefinition
            {
                return new DirectiveDefinition(name: 'deprecated', builtIn: true);
            }
        };

        $this->expectException(InvalidDirectiveException::class);
        $this->expectExceptionMessageMatches('/declares OBJECT, but .* defines "@deprecated" only on .*ARGUMENT_DEFINITION/');

        DirectiveValidator::validate($directive::class, $directive::definition());
    }

    public function testPhpRefusesAFieldDirectiveThatCannotTargetMethods(): void
    {
        DirectiveValidator::validate(MissingPhpTargetDirective::class, MissingPhpTargetDirective::definition());

        $controller = new class {
            #[MissingPhpTargetDirective]
            public function field(): void
            {
            }
        };

        $this->expectException(Error::class);
        $this->expectExceptionMessage('Attribute "' . MissingPhpTargetDirective::class . '" cannot target method');

        AttributeReader::all(new ReflectionMethod($controller, 'field'), FieldDirective::class);
    }

    public function testPhpRefusesAnEnumValueDirectiveThatCannotTargetClassConstants(): void
    {
        DirectiveValidator::validate(EnumValueWithoutConstantTargetDirective::class, EnumValueWithoutConstantTargetDirective::definition());

        $this->expectException(Error::class);
        $this->expectExceptionMessage('Attribute "' . EnumValueWithoutConstantTargetDirective::class . '" cannot target class constant');

        AttributeReader::all(new ReflectionEnumUnitCase(CaseWithoutTarget::class, 'Refused'), EnumValueDirective::class);
    }
}

enum CaseWithoutTarget
{
    #[EnumValueWithoutConstantTargetDirective]
    case Refused;
}
