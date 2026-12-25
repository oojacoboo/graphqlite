<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Annotations;

use Error;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use TheCodingMachine\GraphQLite\Annotations\Input;
use TheCodingMachine\GraphQLite\GraphQLRuntimeException;

class InputTest extends TestCase
{
    public function testException(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Empty class for #[Input] attribute. You MUST create the Input attribute object using the GraphQLite AnnotationReader');
        (new Input())->getClass();
    }

    public function testUpdateIsNotAnArgument(): void
    {
        $this->expectException(Error::class);
        $this->expectExceptionMessage('Unknown named parameter $update');
        new Input(...['update' => true]);
    }

    public function testUpdateIsRefusedInTheArray(): void
    {
        $this->expectException(GraphQLRuntimeException::class);
        $this->expectExceptionMessage('#[Input(update: ...)] was removed in GraphQLite 9. Write a separate #[Input] class whose optional fields are typed T|Undefined.');
        new Input(['update' => true]);
    }
}
