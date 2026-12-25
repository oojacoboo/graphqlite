<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Directives;

use GraphQL\Language\DirectiveLocation as WebonyxDirectiveLocation;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use TheCodingMachine\GraphQLite\Directives\BuiltIn\Deprecated;
use TheCodingMachine\GraphQLite\Directives\DirectiveLocation;
use TheCodingMachine\GraphQLite\Directives\TypeSystemDirective;

final class DirectiveLocationTest extends TestCase
{
    /** @return iterable<string, array{DirectiveLocation}> */
    public static function locationProvider(): iterable
    {
        foreach (DirectiveLocation::cases() as $location) {
            yield $location->name => [$location];
        }
    }

    #[DataProvider('locationProvider')]
    public function testEachLocationHasAnInterfaceOfItsOwn(DirectiveLocation $location): void
    {
        $this->assertSame([$location], DirectiveLocation::of($location->family()));
    }

    #[DataProvider('locationProvider')]
    public function testValuesAreThoseOfTheSpecification(DirectiveLocation $location): void
    {
        $this->assertArrayHasKey($location->value, WebonyxDirectiveLocation::TYPE_SYSTEM_LOCATIONS);
    }

    public function testBehavioralInterfacesCountAsTheirFamily(): void
    {
        $this->assertSame(
            [DirectiveLocation::FIELD_DEFINITION, DirectiveLocation::ENUM_VALUE],
            DirectiveLocation::of(Deprecated::class),
        );
    }

    public function testNoFamilyInterfaceMeansNoLocation(): void
    {
        $this->assertSame([], DirectiveLocation::of(TypeSystemDirective::class));
    }
}
