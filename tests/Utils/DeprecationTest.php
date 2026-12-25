<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Utils;

use PHPUnit\Framework\TestCase;
use stdClass;
use TheCodingMachine\GraphQLite\Tests\CollectsDeprecations;
use TheCodingMachine\GraphQLite\Utils\Deprecation;

final class DeprecationTest extends TestCase
{
    use CollectsDeprecations;

    public function testEachSubjectIsRaisedOnce(): void
    {
        $raise = static function (): void {
            Deprecation::once('First', 'a');
            Deprecation::once('Second', 'b');
            Deprecation::once('Another text', 'a');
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
            $this->collectDeprecations(static fn () => Deprecation::once($plain::class . '::products() and ' . $child::class . '.', 'a')),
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
                    Deprecation::once($controller::class . ' is not protected', $controller::class);
                }
            }),
        );
    }
}
