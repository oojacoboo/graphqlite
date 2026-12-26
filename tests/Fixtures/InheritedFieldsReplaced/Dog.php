<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\InheritedFieldsReplaced;

use TheCodingMachine\GraphQLite\Attributes\Field;
use TheCodingMachine\GraphQLite\Attributes\Logged;
use TheCodingMachine\GraphQLite\Attributes\MagicField;
use TheCodingMachine\GraphQLite\Attributes\SourceField;
use TheCodingMachine\GraphQLite\Attributes\Type;

#[Type]
#[SourceField(name: 'price')]
#[SourceField(name: 'fee', attributes: [new Logged()])]
#[SourceField(name: 'license')]
#[SourceField(name: 'vet', attributes: [new Logged()])]
#[SourceField(name: 'collar')]
#[MagicField(name: 'motto', phpType: 'string', attributes: [new Logged()])]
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
