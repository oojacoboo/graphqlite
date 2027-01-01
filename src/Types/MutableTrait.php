<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Types;

use GraphQL\Type\Definition\FieldDefinition;
use GraphQL\Type\Definition\UnresolvedFieldDefinition;
use RuntimeException;
use TheCodingMachine\GraphQLite\HiddenField;
use TheCodingMachine\GraphQLite\Mappers\DuplicateMappingException;
use TheCodingMachine\GraphQLite\QueryField;
use Throwable;

use function array_diff_key;
use function array_fill_keys;
use function array_filter;
use function array_keys;
use function assert;

trait MutableTrait
{
    use DropsFailedExtension;

    private string|null $status = null;

    /** @var array<int|class-string,callable> By the extension class; by position for a callable given without one */
    private array $fieldsCallables = [];

    /** @var array<string,HiddenField> By name, as of the first reading of the fields */
    private array $hiddenFields = [];

    /** @var class-string|null */
    private string|null $className  = null;

    public function freeze(): void
    {
        $this->status = self::STATUS_FROZEN;
    }

    public function getStatus(): string
    {
        assert($this->status !== null);
        return $this->status;
    }

    /** @param class-string|null $extensionClassName The class that adds the fields, which counts once however often it is given */
    public function addFields(callable $fields, string|null $extensionClassName = null): void
    {
        if ($this->status !== MutableInterface::STATUS_PENDING) {
            throw new RuntimeException('Tried to add fields to a frozen MutableObjectType.');
        }
        if ($extensionClassName === null) {
            $this->fieldsCallables[] = $fields;
        } else {
            $this->fieldsCallables[$extensionClassName] ??= $fields;
        }
    }

    /**
     * Returns the PHP class mapping this GraphQL type (if any)
     *
     * @return class-string|null
     */
    public function getMappedClassName(): string|null
    {
        return $this->className;
    }

    /**
     * Sets the PHP class of a type that was built without one
     *
     * @internal
     *
     * @param class-string $className
     */
    public function setMappedClassName(string $className): void
    {
        $this->className ??= $className;
    }

    /**
     * Returns the fields that a middleware leaves out of this type, which take the place of the inherited ones too
     *
     * @internal
     *
     * @return array<string,HiddenField>
     */
    public function getHiddenFields(): array
    {
        $this->initializeFields();

        return $this->hiddenFields;
    }

    /**
     * Joins the added fields to those of the config, whose place they take when they have the same name
     *
     * @throws DuplicateMappingException When two definitions of a field are added, because one may have a guard that the other lacks.
     */
    protected function initializeFields(): void
    {
        if ($this->status === MutableInterface::STATUS_PENDING) {
            throw new RuntimeException(
                'You must freeze() the MutableObjectType, ' . $this->className . ', before fetching its fields.',
            );
        }

        /** @psalm-suppress RedundantPropertyInitializationCheck webonyx leaves it unset until the fields are first read */
        if (isset($this->fields)) {
            return;
        }

        try {
            parent::initializeFields();

            $this->separateHiddenFields();

            $added = [];
            $extensions = [];
            foreach ($this->fieldsCallables as $extension => $fieldsCallable) {
                $extensionFields = FieldDefinition::defineFieldMap($this, $fieldsCallable());
                foreach (HiddenField::findCounterparts($extensionFields, $added) as $name => $otherField) {
                    if (! self::isReadFromSameMember($extensionFields[$name], $otherField)) {
                        throw DuplicateMappingException::createForExtendedField($this->name, $name, $extensions[$otherField->getName()], $extension);
                    }
                }

                $extensions += array_fill_keys(array_keys($extensionFields), $extension);
                $added += $extensionFields;
            }
            $this->fields = [...HiddenField::withoutReplaced($this->fields + $this->hiddenFields, $added), ...$added];
            $this->separateHiddenFields();
        } catch (Throwable $e) {
            // The next caller would take an incomplete list for the whole one, and miss the field that guards another
            unset($this->fields);

            throw $e;
        }

        if ($this->fields === []) {
            throw NoFieldsException::create($this->name);
        }
    }

    /** Whether two extension classes have the field from a parent class of both, with the same guard */
    private static function isReadFromSameMember(FieldDefinition|UnresolvedFieldDefinition $field, FieldDefinition|UnresolvedFieldDefinition $otherField): bool
    {
        return ($field instanceof QueryField || $field instanceof HiddenField)
            && ($otherField instanceof QueryField || $otherField instanceof HiddenField)
            && $field->origin !== null
            && $otherField->origin !== null
            && $field->origin['class'] === $otherField->origin['class']
            && $field->origin['member'] === $otherField->origin['member'];
    }

    /** Takes the fields that a middleware leaves out from those of the type */
    private function separateHiddenFields(): void
    {
        $this->hiddenFields = array_filter($this->fields, static fn (FieldDefinition|UnresolvedFieldDefinition $field): bool => $field instanceof HiddenField);
        $this->fields = array_diff_key($this->fields, $this->hiddenFields);
    }
}
