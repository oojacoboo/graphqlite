<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Annotations;

use Attribute;
use BadMethodCallException;
use TheCodingMachine\GraphQLite\Utils\Deprecation;

use function class_alias;
use function ltrim;

/**
 * Use this attribute to tell GraphQLite to inject the current logged user as an input parameter.
 * If the parameter is not nullable, the user MUST be logged to access the resource.
 *
 * @final In GraphQLite 9 PHP refuses a class that extends it
 */
#[Attribute(Attribute::TARGET_PARAMETER)]
class InjectUser implements ParameterAnnotationInterface
{
    private string|null $for = null;

    /** @param array<string, mixed> $values */
    public function __construct(array $values = [])
    {
        if (! isset($values['for'])) {
            return;
        }

        $this->for = ltrim($values['for'], '$');
        Deprecation::forArgument('InjectUser', $this->for);
    }

    public function getTarget(): string
    {
        if ($this->for === null) {
            throw new BadMethodCallException('The #[InjectUser] attribute must be passed a target. For instance: "#[InjectUser(for: "$user")]"');
        }
        return $this->for;
    }
}

class_alias(InjectUser::class, 'TheCodingMachine\GraphQLite\Attributes\InjectUser');
