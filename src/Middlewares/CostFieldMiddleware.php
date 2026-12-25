<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Middlewares;

use TheCodingMachine\GraphQLite\Annotations\Cost;
use TheCodingMachine\GraphQLite\QueryFieldDescriptor;

use function implode;
use function is_int;

/**
 * Reference implementation: https://github.com/ChilliCream/graphql-platform/blob/388f5c988bbb806e46e2315f1844ea5bb63096f2/src/HotChocolate/Core/src/Execution/Options/ComplexityAnalyzerSettings.cs#L58
 */
class CostFieldMiddleware implements FieldMiddlewareInterface
{
    public function processField(QueryFieldDescriptor $field): QueryFieldDescriptor
    {
        $costAttribute = $field->getAttributes()->get(Cost::class);
        if ($costAttribute === null) {
            return $field;
        }

        $field = $field->withAddedDescriptionItem($this->buildCostDescription($costAttribute));
        if ($field->getComplexity() !== null) {
            return $field;
        }

        return $field->withComplexity(static function (int $childrenComplexity, array $fieldArguments) use ($costAttribute): int {
            if (! $costAttribute->multipliers) {
                return $costAttribute->complexity + $childrenComplexity;
            }

            $cost = $costAttribute->complexity + $childrenComplexity;
            $needsDefaultMultiplier = true;

            foreach ($costAttribute->multipliers as $multiplier) {
                $value = $fieldArguments[$multiplier] ?? null;

                if (! is_int($value)) {
                    continue;
                }

                $cost *= $value;
                $needsDefaultMultiplier = false;
            }

            if ($needsDefaultMultiplier && $costAttribute->defaultMultiplier !== null) {
                $cost *= $costAttribute->defaultMultiplier;
            }

            return $cost;
        });
    }

    private function buildCostDescription(Cost $costAttribute): string
    {
        return 'Cost: ' .
            implode(', ', [
                'complexity = ' . $costAttribute->complexity,
                'multipliers = [' . implode(', ', $costAttribute->multipliers) . ']',
                'defaultMultiplier = ' . ($costAttribute->defaultMultiplier ?? 'null'),
            ]);
    }
}
