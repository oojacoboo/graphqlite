<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Types;

use GraphQL\Type\Definition\FieldDefinition;
use RuntimeException;
use Throwable;

use function assert;

trait MutableTrait
{
    use DropsFailedExtension;

    private string|null $status = null;

    /** @var array<int,callable> */
    private array $fieldsCallables = [];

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

    public function addFields(callable $fields): void
    {
        if ($this->status !== MutableInterface::STATUS_PENDING) {
            throw new RuntimeException('Tried to add fields to a frozen MutableObjectType.');
        }
        $this->fieldsCallables[] = $fields;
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

    /** Joins the added fields to those of the config, whose place they take when they have the same name */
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

            $added = [];
            foreach ($this->fieldsCallables as $fieldsCallable) {
                $added += FieldDefinition::defineFieldMap($this, $fieldsCallable());
            }
            foreach ($added as $name => $field) {
                $this->fields[$name] = $field;
            }
        } catch (Throwable $e) {
            // The next caller would take an incomplete list for the whole one, and miss the field that guards another
            unset($this->fields);

            throw $e;
        }

        if ($this->fields === []) {
            throw NoFieldsException::create($this->name);
        }
    }
}
