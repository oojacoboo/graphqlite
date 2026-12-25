<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\AttributeBag;

use TheCodingMachine\GraphQLite\Attributes\Query;

class GreetingController
{
    #[Query]
    #[Suffix('!')]
    public function hello(#[Fixed('World')] string $name): string
    {
        return 'Hello ' . $name;
    }

    #[Query]
    public function greeting(): Greeting
    {
        return new Greeting();
    }
}
