<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Annotations;

use Attribute;
use TheCodingMachine\GraphQLite\Utils\Deprecation;

use function class_alias;
use function is_string;

/**
 * Use this attribute to autowire a service from the container into a given parameter of a field/query/mutation.
 */
#[Attribute(Attribute::TARGET_PARAMETER)]
class Autowire
{
    private string|null $identifier;

    /** @param array<string, mixed>|string $params */
    public function __construct(array|string $params = [], string|null $identifier = null)
    {
        if (is_string($params)) {
            $this->identifier = $params;

            return;
        }

        $this->identifier = $identifier ?? $params['identifier'] ?? $params['value'] ?? null;
        Deprecation::arrayArgument('Autowire', $params, ['identifier'], ['value' => 'identifier']);
    }

    public function getIdentifier(): string|null
    {
        return $this->identifier;
    }
}

class_alias(Autowire::class, 'TheCodingMachine\GraphQLite\Attributes\Autowire');
