<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\AttributeBag;

class Greeting
{
    public function getText(string $name, string $mark): string
    {
        return 'Hello ' . $name . $mark;
    }

    public function getSecret(): string
    {
        return 'secret';
    }

    public function __get(string $name): string
    {
        return $name;
    }
}
