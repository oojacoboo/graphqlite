<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Middlewares;

use TheCodingMachine\GraphQLite\Attributes\Cost;
use TheCodingMachine\GraphQLite\QueryFieldDescriptor;

use function implode;
use function intdiv;
use function is_int;
use function max;

use const PHP_INT_MAX;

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

        return $field->withComplexity(
            static fn (int $childrenComplexity, array $fieldArguments): int => self::calculateComplexity($costAttribute, $childrenComplexity, $fieldArguments),
        );
    }

    /**
     * Returns the complexity of a field with its children, at most PHP_INT_MAX
     *
     * A multiplier counts as at least 1, because its value comes from the client: zero or less would make the field and
     * everything below it free.
     *
     * @internal
     *
     * @param array<string, mixed> $fieldArguments
     */
    public static function calculateComplexity(Cost $cost, int $childrenComplexity, array $fieldArguments): int
    {
        $complexity = $cost->complexity > PHP_INT_MAX - $childrenComplexity
            ? PHP_INT_MAX
            : max(0, $cost->complexity + $childrenComplexity);

        if (! $cost->multipliers) {
            return $complexity;
        }

        $needsDefaultMultiplier = true;

        foreach ($cost->multipliers as $multiplier) {
            $value = $fieldArguments[$multiplier] ?? null;

            if (! is_int($value)) {
                continue;
            }

            $complexity = self::multiply($complexity, $value);
            $needsDefaultMultiplier = false;
        }

        if ($needsDefaultMultiplier && $cost->defaultMultiplier !== null) {
            return self::multiply($complexity, $cost->defaultMultiplier);
        }

        return $complexity;
    }

    private static function multiply(int $complexity, int $multiplier): int
    {
        $multiplier = max(1, $multiplier);

        return $complexity > intdiv(PHP_INT_MAX, $multiplier) ? PHP_INT_MAX : $complexity * $multiplier;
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
