<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\SourceFieldOnProperty;

use TheCodingMachine\GraphQLite\Annotations\Logged;
use TheCodingMachine\GraphQLite\Annotations\SourceField;
use TheCodingMachine\GraphQLite\Annotations\Type;

#[Type(class: Product::class)]
#[SourceField(name: 'name')]
#[SourceField(name: 'tags')]
#[SourceField(name: 'colors')]
#[SourceField(name: 'note')]
#[SourceField(name: 'title')]
#[SourceField(name: 'cost', attributes: [new Logged()])]
#[SourceField(name: 'code', sourceName: 'sku', description: 'The code in the catalog')]
#[SourceField(name: 'id', outputType: 'ID!')]
#[SourceField(name: 'day', sourceName: 'madeOn', phpType: 'string|null')]
#[SourceField(name: 'brand')]
final class ProductType
{
}
