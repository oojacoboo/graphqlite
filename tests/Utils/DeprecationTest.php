<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Utils;

use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;
use ReflectionClass;
use stdClass;
use TheCodingMachine\GraphQLite\Attributes\AbstractGraphQLElement;
use TheCodingMachine\GraphQLite\Attributes\Cost;
use TheCodingMachine\GraphQLite\Attributes\HideIfUnauthorized;
use TheCodingMachine\GraphQLite\Tests\CollectsDeprecations;
use TheCodingMachine\GraphQLite\Utils\Deprecation;

final class DeprecationTest extends TestCase
{
    use CollectsDeprecations;

    public function testEachTextIsRaisedOnce(): void
    {
        $raise = static function (): void {
            Deprecation::once('First');
            Deprecation::once('Second');
            Deprecation::once('First');
        };

        $this->assertSame(['First', 'Second'], $this->collectDeprecations($raise));
        $this->assertSame(['First', 'Second'], $this->collectDeprecations($raise), 'Raised again after forget()');
    }

    public function testTheFileOfAnAnonymousClassIsLeftOut(): void
    {
        $plain = new class {
        };
        $child = new class extends stdClass {
        };

        $this->assertSame(
            ['class@anonymous::products() and stdClass@anonymous.'],
            $this->collectDeprecations(static fn () => Deprecation::once($plain::class . '::products() and ' . $child::class . '.')),
        );
    }

    public function testEveryAnonymousClassIsReported(): void
    {
        $first = new class {
        };
        $second = new class {
        };

        $this->assertSame(
            ['class@anonymous is not protected', 'class@anonymous is not protected'],
            $this->collectDeprecations(static function () use ($first, $second): void {
                foreach ([$first, $second, $first] as $controller) {
                    Deprecation::once($controller::class . ' is not protected');
                }
            }),
        );
    }

    public function testATopicIsRaisedOnce(): void
    {
        $this->assertSame(['First'], $this->collectDeprecations(static function (): void {
            Deprecation::once('First', topic: 'keys');
            Deprecation::once('Second', topic: 'keys');
        }));
    }

    #[TestWith(['TheCodingMachine\GraphQLite\Attributes\Logged'])]
    #[TestWith(['TheCodingMachine\GraphQLite\Annotations\MiddlewareAnnotationInterface'])]
    #[TestWith(['TheCodingMachine\GraphQLite\Annotations\MiddlewareAnnotations'])]
    #[TestWith(['TheCodingMachine\GraphQLite\Annotations\Missing'])]
    #[TestWith(['TheCodingMachine\GraphQLite\Laravel\Annotations\Validate'])]
    #[TestWith(['App\Annotations\Logged'])]
    public function testANameWithoutANewOneRaisesNothing(string $name): void
    {
        $this->assertSame([], $this->collectDeprecations(static fn () => Deprecation::attribute($name, new ReflectionClass(self::class))));
    }

    public function testASubclassOfAnAttributeIsReportedOnce(): void
    {
        $this->assertSame(
            ['#[' . PublicCost::class . '] on ' . self::class . ' extends #[Cost]. GraphQLite 9 makes its attributes final, so PHP refuses to load this class there. Use #[Cost] itself, or write an attribute of your own that a field middleware reads.'],
            $this->collectDeprecations(static function (): void {
                Deprecation::attribute(PublicCost::class, new ReflectionClass(self::class));
                Deprecation::attribute(PublicCost::class, new ReflectionClass(stdClass::class));
            }),
        );
    }

    public function testASubclassOfWhatIsNotFinalIsNotReported(): void
    {
        $operation = new class extends AbstractGraphQLElement {
        };

        $this->assertSame([], $this->collectDeprecations(static function () use ($operation): void {
            foreach ([$operation::class, HideFromGuests::class, self::class] as $name) {
                Deprecation::attribute($name, new ReflectionClass(self::class));
            }
        }));
    }
}

final class PublicCost extends Cost
{
}

/** Its parent raises the notice that GraphQLite 9 removes it. */
final class HideFromGuests extends HideIfUnauthorized
{
}
