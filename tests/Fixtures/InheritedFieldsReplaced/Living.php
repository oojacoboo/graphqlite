<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\InheritedFieldsReplaced;

use TheCodingMachine\GraphQLite\Attributes\Field;
use TheCodingMachine\GraphQLite\Attributes\Logged;
use TheCodingMachine\GraphQLite\Attributes\MagicField;
use TheCodingMachine\GraphQLite\Attributes\SourceField;
use TheCodingMachine\GraphQLite\Attributes\Type;

#[Type]
#[SourceField(name: 'fee')]
#[SourceField(name: 'mate')]
#[SourceField(name: 'license', attributes: [new Logged()])]
#[SourceField(name: 'rank')]
#[SourceField(name: 'song')]
#[MagicField(name: 'motto', phpType: 'string')]
class Living
{
    #[Field]
    public string $habitat = 'open';

    #[Field]
    public string $genus = 'open';

    #[Field]
    public string $weight = 'open';

    #[Field]
    public string $chip = 'open';

    #[Field]
    public string $secret = 'open';

    #[Field]
    public string $size = 'open';

    #[Field]
    public string $nest = 'open';

    #[Field]
    public string $cost = 'open';

    #[Field]
    public string $vet = 'open';

    #[Field]
    #[Logged]
    public string $origin = 'guarded';

    public function __get(string $name): string
    {
        return 'open';
    }

    #[Field]
    public function getTag(): string
    {
        return 'open';
    }

    public function getFee(): string
    {
        return 'open';
    }

    public function getLicense(): string
    {
        return 'open';
    }

    public function getRank(): string
    {
        return 'open';
    }

    public function getSong(): string
    {
        return 'open';
    }

    #[Field]
    public function getTwin(): self
    {
        return new static();
    }

    public function getMate(): Living
    {
        return new Living();
    }
}
