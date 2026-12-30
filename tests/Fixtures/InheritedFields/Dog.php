<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\InheritedFields;

use TheCodingMachine\GraphQLite\Annotations\Field;
use TheCodingMachine\GraphQLite\Annotations\Logged;
use TheCodingMachine\GraphQLite\Annotations\MagicField;
use TheCodingMachine\GraphQLite\Annotations\SourceField;
use TheCodingMachine\GraphQLite\Annotations\Type;

#[Type]
#[SourceField(name: 'price')]
#[SourceField(name: 'fee', annotations: [new Logged()])]
#[SourceField(name: 'license')]
#[SourceField(name: 'vet', annotations: [new Logged()])]
#[SourceField(name: 'collar')]
#[MagicField(name: 'motto', phpType: 'string', annotations: [new Logged()])]
class Dog extends Animal
{
    #[Field]
    public string $bone = 'open';

    #[Field(for: ['Dog'])]
    #[Logged]
    public function getNest(): string
    {
        return 'guarded ' . $this->nest;
    }

    #[Field]
    public function getRank(): string
    {
        return 'own';
    }

    #[Field]
    #[Logged]
    public function getSong(): string
    {
        return 'guarded open';
    }

    public function getVet(): string
    {
        return 'guarded ' . $this->vet;
    }

    public function getCollar(): string
    {
        return 'source field';
    }

    #[Field(name: 'collar')]
    public function getLeash(): string
    {
        return 'member';
    }

    public function getGuardedCost(): string
    {
        return 'guarded ' . $this->cost;
    }

    public function getPrice(): string
    {
        return 'open';
    }
}
