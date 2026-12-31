<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite;

use GraphQL\Type\Definition\FieldDefinition;
use GraphQL\Type\Definition\UnresolvedFieldDefinition;

use function array_filter;

/**
 * A field that a middleware leaves out of its type, where it still takes the place of the field it replaces
 *
 * The middlewares after that one, which may rename fields, are not asked about it. So it replaces the field that is
 * published under its name, and the one that was declared under the same name.
 *
 * @internal
 */
final class HiddenField extends FieldDefinition
{
    /** As in {@see QueryField::$origin} */
    public string|null $origin = null;

    public function __construct(QueryFieldDescriptor $descriptor, public readonly string $declaredName)
    {
        $this->type = $descriptor->getType();

        parent::__construct(['name' => $descriptor->getName(), 'type' => $this->type, 'visible' => false]);
    }

    /**
     * Returns the field that replaces the given one or is replaced by it, if the list has one
     *
     * @param array<string, T> $fields By name
     *
     * @return T|null
     *
     * @template T of FieldDefinition|UnresolvedFieldDefinition
     */
    public static function findCounterpart(FieldDefinition|UnresolvedFieldDefinition $field, array $fields): FieldDefinition|UnresolvedFieldDefinition|null
    {
        if (isset($fields[$field->getName()])) {
            return $fields[$field->getName()];
        }

        foreach ($fields as $otherField) {
            if (($field instanceof self || $otherField instanceof self) && self::getDeclaredName($field) === self::getDeclaredName($otherField)) {
                return $otherField;
            }
        }

        return null;
    }

    /**
     * Returns the fields without those that are hidden by a replacement, and the hidden ones without those that have one
     *
     * @param array<string, T> $fields By name
     * @param array<string, FieldDefinition|UnresolvedFieldDefinition> $replacements By name
     *
     * @return array<string, T>
     *
     * @template T of FieldDefinition|UnresolvedFieldDefinition
     */
    public static function withoutReplaced(array $fields, array $replacements): array
    {
        return array_filter($fields, static function (FieldDefinition|UnresolvedFieldDefinition $field) use ($replacements): bool {
            $replacement = self::findCounterpart($field, $replacements);

            return $replacement === null || (! $replacement instanceof self && ! $field instanceof self);
        });
    }

    private static function getDeclaredName(FieldDefinition|UnresolvedFieldDefinition $field): string
    {
        return $field instanceof self || $field instanceof QueryField ? $field->declaredName : $field->getName();
    }
}
