<?php

// Creates the context of an application, run by SubclassedContextTest: php request.php
//
// The finders of other tests load every class below tests/, and AppContext would end them. They skip this folder,
// because its hyphen is in no class name; hence the require.

declare(strict_types=1);

use TheCodingMachine\GraphQLite\Tests\Fixtures\SubclassedContext\AppContext;

require __DIR__ . '/../../../vendor/autoload.php';
require __DIR__ . '/AppContext.php';

echo (new AppContext())->user('Ada');
