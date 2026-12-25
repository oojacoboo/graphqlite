<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\DescriptionItems;

use TheCodingMachine\GraphQLite\InputFieldDescriptor;
use TheCodingMachine\GraphQLite\Middlewares\InputFieldMiddlewareInterface;

class AudienceInputFieldMiddleware implements InputFieldMiddlewareInterface
{
    public function processInputField(InputFieldDescriptor $field): InputFieldDescriptor
    {
        foreach ($field->getMiddlewareAnnotations()->getAnnotationsByType(Audience::class) as $audience) {
            $field = $field->withAddedDescriptionItem('Audience: ' . $audience->name);
        }

        return $field;
    }
}
