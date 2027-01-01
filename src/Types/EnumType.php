<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Types;

use BackedEnum;
use GraphQL\Error\SerializationError;
use GraphQL\Language\AST\DirectiveNode;
use GraphQL\Type\Definition\EnumType as BaseEnumType;
use GraphQL\Type\Definition\EnumValueDefinition;
use InvalidArgumentException;
use TheCodingMachine\GraphQLite\Directives\DirectiveAstBuilder;
use UnitEnum;

use function assert;
use function is_string;
use function spl_object_id;
use function sprintf;

/**
 * An extension of the EnumType to support native enums.
 *
 * @internal The constructor shape (an explicit list of exposed cases with resolved metadata) is a
 *     framework-internal contract with EnumTypeMapper, not a public API.
 */
class EnumType extends BaseEnumType
{
    /** @var array<int, EnumValueDefinition>|null By the object id of the case; null until one is asked for */
    private array|null $exposedValues = null;

    /**
     * @param list<ExposedEnumCase> $cases The enum cases that participate in the schema, each
     *     paired with its resolved metadata.
     * @param array<string, list<DirectiveNode>> $valueDirectiveNodes Directive applications per
     *     value, keyed by the PHP case name.
     */
    public function __construct(
        array $cases,
        string $typeName,
        string|null $description,
        private readonly bool $useValues = false,
        array $valueDirectiveNodes = [],
    ) {
        $typeValues = [];
        foreach ($cases as $exposed) {
            $key = $this->nameOf($exposed->case);
            $typeValues[$key] = [
                'name' => $key,
                'value' => $exposed->case,
                'description' => $exposed->description,
                'deprecationReason' => $exposed->deprecationReason,
            ];

            $directiveNodes = $valueDirectiveNodes[$exposed->case->name] ?? [];
            if ($directiveNodes === []) {
                continue;
            }

            $typeValues[$key]['astNode'] = DirectiveAstBuilder::buildEnumValueDefinitionNode($key, $directiveNodes);
        }

        parent::__construct([
            'name' => $typeName,
            'values' => $typeValues,
            'description' => $description,
        ]);
    }

    // phpcs:disable SlevomatCodingStandard.TypeHints.ParameterTypeHint.MissingNativeTypeHint

    /**
     * The name in the schema of an exposed case
     *
     * @param mixed $value
     *
     * @throws SerializationError if the case is not in the schema.
     */
    public function serialize($value): string
    {
        if (! $value instanceof UnitEnum) {
            throw new InvalidArgumentException('Expected a UnitEnum instance');
        }

        return $this->getExposedValues()[spl_object_id($value)]->name ?? throw new SerializationError(sprintf(
            'Cannot serialize %s::%s: the enum type "%s" does not expose this case. Add #[EnumValue] to it to expose it.',
            $value::class,
            $value->name,
            $this->name,
        ));
    }

    /** Whether the case is in the schema */
    public function exposes(UnitEnum $case): bool
    {
        return isset($this->getExposedValues()[spl_object_id($case)]);
    }

    /**
     * Read from the values of the type rather than in the constructor, because a directive may change them
     *
     * @return array<int, EnumValueDefinition>
     */
    private function getExposedValues(): array
    {
        if ($this->exposedValues === null) {
            $this->exposedValues = [];
            foreach ($this->getValues() as $definition) {
                if (! $definition->value instanceof UnitEnum) {
                    continue;
                }

                $this->exposedValues[spl_object_id($definition->value)] = $definition;
            }
        }

        return $this->exposedValues;
    }

    private function nameOf(UnitEnum $case): string
    {
        if (! $this->useValues) {
            return $case->name;
        }

        assert($case instanceof BackedEnum);
        assert(is_string($case->value));

        return $case->value;
    }
}
