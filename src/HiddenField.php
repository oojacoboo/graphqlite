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
    /**
     * As in {@see QueryField::$origin}
     *
     * @var array{class: class-string, member: string, isForType: bool}|null
     */
    public array|null $origin = null;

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
     * Returns what {@see findCounterpart()} finds for each of the fields that has one, by the key of that field
     *
     * @param array<string, FieldDefinition|UnresolvedFieldDefinition> $fields
     * @param array<string, T> $otherFields By name
     *
     * @return array<string, T>
     *
     * @template T of FieldDefinition|UnresolvedFieldDefinition
     */
    public static function findCounterparts(array $fields, array $otherFields): array
    {
        // Only a hidden field has one under another name, which takes a comparison of every pair to find
        $isAnyHidden = self::isAnyHidden($fields) || self::isAnyHidden($otherFields);
        $counterparts = [];
        foreach ($fields as $key => $field) {
            $counterpart = $isAnyHidden ? self::findCounterpart($field, $otherFields) : $otherFields[$field->getName()] ?? null;
            if ($counterpart === null) {
                continue;
            }

            $counterparts[$key] = $counterpart;
        }

        return $counterparts;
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
        if (! self::isAnyHidden($fields) && ! self::isAnyHidden($replacements)) {
            return $fields;
        }

        return array_filter($fields, static function (FieldDefinition|UnresolvedFieldDefinition $field) use ($replacements): bool {
            $replacement = self::findCounterpart($field, $replacements);

            return $replacement === null || (! $replacement instanceof self && ! $field instanceof self);
        });
    }

    /**
     * Returns the fields with each of the added ones after the other, in the place of the ones it replaces
     *
     * @param array<string, T> $fields By name
     * @param array<array-key, T> $added In this order; the last one of a name wins
     *
     * @return array<string, T>
     *
     * @template T of FieldDefinition|UnresolvedFieldDefinition
     */
    public static function withAdded(array $fields, array $added): array
    {
        $isAnyHidden = self::isAnyHidden($fields) || self::isAnyHidden($added);
        foreach ($added as $field) {
            $name = $field->getName();
            if ($isAnyHidden) {
                $fields = self::withoutReplaced($fields, [$name => $field]);
            }

            $fields[$name] = $field;
        }

        return $fields;
    }

    /** @param array<array-key, FieldDefinition|UnresolvedFieldDefinition> $fields */
    private static function isAnyHidden(array $fields): bool
    {
        foreach ($fields as $field) {
            if ($field instanceof self) {
                return true;
            }
        }

        return false;
    }

    private static function getDeclaredName(FieldDefinition|UnresolvedFieldDefinition $field): string
    {
        return $field instanceof self || $field instanceof QueryField ? $field->declaredName : $field->getName();
    }
}
