<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\DescriptionItems;

use TheCodingMachine\GraphQLite\Middlewares\FieldMiddlewareInterface;
use TheCodingMachine\GraphQLite\QueryFieldDescriptor;

class AudienceFieldMiddleware implements FieldMiddlewareInterface
{
    public function processField(QueryFieldDescriptor $field): QueryFieldDescriptor
    {
        foreach ($field->getMiddlewareAnnotations()->getAnnotationsByType(Audience::class) as $audience) {
            $field = $field->withAddedDescriptionItem('Audience: ' . $audience->name);
        }

        return $field;
    }
}
