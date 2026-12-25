<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite;

use TheCodingMachine\GraphQLite\Annotations\AbstractGraphQLElement;
use TheCodingMachine\GraphQLite\Annotations\Mutation;
use TheCodingMachine\GraphQLite\Annotations\Query;
use TheCodingMachine\GraphQLite\Annotations\Subscription;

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
