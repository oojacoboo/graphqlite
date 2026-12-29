<?php

// One request, run by SubclassedGuardTest: php request.php <query>
//
// The finders of other tests load every class below tests/, and AdminOnly would end them. They skip this folder, because
// its hyphen is in no class name; hence the autoloader.

declare(strict_types=1);

use GraphQL\GraphQL;
use Symfony\Component\Cache\Adapter\ArrayAdapter;
use Symfony\Component\Cache\Psr16Cache;
use TheCodingMachine\GraphQLite\Discovery\StaticClassFinder;
use TheCodingMachine\GraphQLite\SchemaFactory;
use TheCodingMachine\GraphQLite\Tests\AutowiringContainer;
use TheCodingMachine\GraphQLite\Tests\Fixtures\SubclassedGuard\Contractor;
use TheCodingMachine\GraphQLite\Tests\Fixtures\SubclassedGuard\Employee;

require __DIR__ . '/../../../vendor/autoload.php';

spl_autoload_register(static function (string $class): void {
    $file = __DIR__ . '/' . basename(strtr($class, '\\', '/')) . '.php';
    if (is_file($file)) {
        require $file;
    }
});

$schema = (new SchemaFactory(new Psr16Cache(new ArrayAdapter()), new AutowiringContainer()))
    ->prodMode()
    ->addNamespace('TheCodingMachine\GraphQLite\Tests\Fixtures\SubclassedGuard')
    ->setFinder(new StaticClassFinder([Employee::class, Contractor::class]))
    ->createSchema();

echo json_encode(GraphQL::executeQuery($schema, $argv[1])->toArray());
