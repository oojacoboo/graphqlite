<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\InheritedFields;

use TheCodingMachine\GraphQLite\Annotations\ExtendType;
use TheCodingMachine\GraphQLite\Annotations\Field;
use TheCodingMachine\GraphQLite\Annotations\HideIfUnauthorized;
use TheCodingMachine\GraphQLite\Annotations\Logged;
use TheCodingMachine\GraphQLite\Annotations\Right;
use TheCodingMachine\GraphQLite\Annotations\Security;

/** Replaces fields of a class that has a type. */
#[ExtendType(class: Living::class)]
class LivingExtension
{
    #[Field]
    #[Logged]
    public function getHabitat(Living $living): string
    {
        return 'guarded ' . $living->habitat;
    }

    #[Field]
    #[Right('SEE_WEIGHT')]
    public function getWeight(Living $living): string
    {
        return 'guarded ' . $living->weight;
    }

    #[Field]
    #[Security('is_logged()')]
    public function getChip(Living $living): string
    {
        return 'guarded ' . $living->chip;
    }

    #[Field]
    #[Logged]
    public function getTag(Living $living): string
    {
        return 'guarded ' . $living->getTag();
    }

    #[Field]
    #[Logged]
    #[HideIfUnauthorized]
    public function getSecret(Living $living): string
    {
        return 'guarded ' . $living->secret;
    }

    /** Opens a field that is guarded on the class. */
    #[Field]
    public function getOrigin(Living $living): string
    {
        return 'open';
    }

    #[Field]
    public function getRank(Living $living): string
    {
        return 'extension';
    }

    /** No field of this name below the extension. */
    #[Field]
    #[Logged]
    public function getDiet(Living $living): string
    {
        return 'guarded open';
    }
}
