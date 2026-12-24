<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Utils;

use PHPUnit\Framework\TestCase;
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
}
