<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Annotations;

use Attribute;
use BadMethodCallException;
use TheCodingMachine\GraphQLite\Utils\Deprecation;

use function class_alias;
use function is_string;

/**
 * Use this attribute to force using a specific input type for an input argument.
 */
#[Attribute(Attribute::TARGET_PARAMETER)]
class UseInputType
{
    private string $inputType;

    /**
     * @param array<string, mixed>|string $inputType
     *
     * @throws BadMethodCallException
     */
    public function __construct(array|string $inputType = [])
    {
        if (is_string($inputType)) {
            $this->inputType = $inputType;

            return;
        }

        Deprecation::arrayArgument('UseInputType', $inputType, ['inputType']);
        if (! isset($inputType['inputType'])) {
            throw new BadMethodCallException('The #[UseInputType] attribute must be passed an input type. For instance: #[UseInputType("MyInputType")]');
        }
        $this->inputType = $inputType['inputType'];
    }

    public function getInputType(): string
    {
        return $this->inputType;
    }
}

class_alias(UseInputType::class, 'TheCodingMachine\GraphQLite\Attributes\UseInputType');
