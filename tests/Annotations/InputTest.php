<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Annotations;

use Error;
use PHPUnit\Framework\TestCase;
use TheCodingMachine\GraphQLite\Annotations\Input;

class InputTest extends TestCase
{
    public function testUpdateIsNotAnArgument(): void
    {
        $this->expectException(Error::class);
        $this->expectExceptionMessage('Unknown named parameter $update');
        new Input(...['update' => true]);
    }
}
