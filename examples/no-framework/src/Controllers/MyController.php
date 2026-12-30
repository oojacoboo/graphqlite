<?php
namespace App\Controllers;

use TheCodingMachine\GraphQLite\Attributes\Query;

class MyController
{
    #[Query]
    public function hello(string $name): string
    {
        return 'Hello '.$name;
    }
}

