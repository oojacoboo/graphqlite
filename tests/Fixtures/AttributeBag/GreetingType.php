<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\AttributeBag;

use TheCodingMachine\GraphQLite\Attributes\Logged;
use TheCodingMachine\GraphQLite\Attributes\MagicField;
use TheCodingMachine\GraphQLite\Attributes\SourceField;
use TheCodingMachine\GraphQLite\Attributes\Type;

#[Type(class: Greeting::class)]
#[SourceField(name: 'text', attributes: [new Suffix('?')], parameterAttributes: ['name' => [new Fixed('reader')]])]
#[SourceField(name: 'secret', attributes: [new Suffix('?'), new Logged()])]
#[MagicField(name: 'magic', phpType: 'string', attributes: [new Suffix('?')])]
#[MagicField(name: 'magicSecret', phpType: 'string', attributes: [new Logged()])]
class GreetingType
{
}
