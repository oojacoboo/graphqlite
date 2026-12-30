<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite;

/** The operation type a root field belongs to */
enum Operation: string
{
    case Query = 'Query';
    case Mutation = 'Mutation';
    case Subscription = 'Subscription';
}
