<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Types;

use GraphQL\Type\Definition\InputObjectType;
use RuntimeException;
use Throwable;

/**
 * An input object type built from the #[Factory] attribute.
 * It can be later extended with the #[Decorate] attribute
 *
 * @phpstan-import-type InputObjectConfig from InputObjectType
 */
class MutableInputObjectType extends InputObjectType implements MutableInputInterface
{
    use DropsFailedExtension;

    // In pending state, we can still add fields.
    public const string STATUS_PENDING = 'pending';
    public const string STATUS_FROZEN = 'frozen';

    protected string $status;

    /** @var array<callable> */
    protected array $fieldsCallables = [];

    /** @param InputObjectConfig $config */
    public function __construct(array $config)
    {
        $this->status = self::STATUS_PENDING;

        parent::__construct($config);
    }

    public function freeze(): void
    {
        $this->status = self::STATUS_FROZEN;
    }

    public function getStatus(): string
    {
        return $this->status;
    }

    public function addFields(callable $fields): void
    {
        if ($this->status !== self::STATUS_PENDING) {
            throw new RuntimeException('Tried to add fields to a frozen MutableInputObjectType.');
        }
        $this->fieldsCallables[] = $fields;
    }

    protected function initializeFields(): void
    {
        if ($this->status === self::STATUS_PENDING) {
            throw new RuntimeException('You must freeze() a MutableInputObjectType before fetching its fields.');
        }

        try {
            parent::initializeFields();

            foreach ($this->fieldsCallables as $fieldsCallable) {
                foreach ($fieldsCallable() as $name => $field) {
                    $this->initializeField($name, $field);
                }
            }
        } catch (Throwable $e) {
            // The next caller would take an incomplete list for the whole one
            unset($this->fields);

            throw $e;
        }

        if ($this->fields === []) {
            throw NoFieldsException::create($this->name);
        }

        if (! $this->isOneOf) {
            return;
        }

        foreach ($this->fields as $field) {
            unset($field->config['defaultValue']);
            $field->defaultValue = null;
        }
    }
}
