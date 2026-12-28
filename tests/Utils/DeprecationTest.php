<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Utils;

use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;
use ReflectionClass;
use stdClass;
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
        $this->assertSame([], $this->collectDeprecations(static fn () => Deprecation::oldName($name, new ReflectionClass(self::class))));
    }
}
