<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite;

use TheCodingMachine\GraphQLite\Attributes\AbstractGraphQLElement;
use TheCodingMachine\GraphQLite\Attributes\Mutation;
use TheCodingMachine\GraphQLite\Attributes\Query;
use TheCodingMachine\GraphQLite\Attributes\Subscription;

/** The operation type a root field belongs to */
enum Operation: string
{
    case Query = 'Query';
    case Mutation = 'Mutation';
    case Subscription = 'Subscription';

    /**
     * The attribute that declares a root field of this operation type
     *
     * @internal
     *
     * @return class-string<AbstractGraphQLElement>
     */
    public function attributeClass(): string
    {
        return match ($this) {
            self::Query => Query::class,
            self::Mutation => Mutation::class,
            self::Subscription => Subscription::class,
        };
    }
}
