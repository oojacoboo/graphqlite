<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\ChangedInV9\NamedTypeExtensionReplaced;

use TheCodingMachine\GraphQLite\Annotations\Query;

class ContactController
{
    #[Query]
    public function contact(): Contact
    {
        return new Contact();
    }

    #[Query(outputType: 'ContactSummary')]
    public function contactSummary(): Contact
    {
        return new Contact();
    }
}
