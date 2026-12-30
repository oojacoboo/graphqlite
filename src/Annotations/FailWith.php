<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Annotations;

use Attribute;
use BadMethodCallException;
use TheCodingMachine\GraphQLite\Utils\Deprecation;

use function array_key_exists;
use function class_alias;
use function is_array;

/** @final In GraphQLite 9 PHP refuses a class that extends it */
#[Attribute(Attribute::TARGET_PROPERTY | Attribute::TARGET_METHOD)]
class FailWith implements MiddlewareAnnotationInterface
{
    /**
     * The default value to use if the right is not enforced.
     */
    private mixed $value;

    /** @throws BadMethodCallException */
    public function __construct(mixed $values = [], mixed $value = '__fail__with__magic__key__')
    {
        if ($value !== '__fail__with__magic__key__') {
            $this->value = $value;
        } elseif (is_array($values) && array_key_exists('value', $values)) {
            $this->value = $values['value'];
        } elseif (! is_array($values)) {
            $this->value = $values;
        } else {
            throw new BadMethodCallException('The #[FailWith] attribute must be passed a defaultValue. For instance: "#[FailWith(null)]"');
        }

        if (! is_array($values) || ! array_key_exists('value', $values)) {
            return;
        }

        Deprecation::once(
            '#[FailWith([\'value\' => ...])] is deprecated: in GraphQLite 9 the array itself is the answer. Pass the value '
            . 'itself: #[FailWith(value: ...)].',
        );
    }

    /**
     * Returns the default value to use if the right is not enforced.
     */
    public function getValue(): mixed
    {
        return $this->value;
    }
}

class_alias(FailWith::class, 'TheCodingMachine\GraphQLite\Attributes\FailWith');
