<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Integration;

use GraphQL\Error\DebugFlag;
use GraphQL\Executor\ExecutionResult;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Cache\Adapter\ArrayAdapter;
use Symfony\Component\Cache\Psr16Cache;
use TheCodingMachine\GraphQLite\Schema;
use TheCodingMachine\GraphQLite\SchemaFactory;
use TheCodingMachine\GraphQLite\Security\AuthenticationServiceInterface;
use TheCodingMachine\GraphQLite\Security\AuthorizationServiceInterface;
use TheCodingMachine\GraphQLite\Security\VoidAuthenticationService;
use TheCodingMachine\GraphQLite\Security\VoidAuthorizationService;
use TheCodingMachine\GraphQLite\Tests\AutowiringContainer;
use TheCodingMachine\GraphQLite\Tests\Loggers\ExceptionLogger;
use TheCodingMachine\GraphQLite\Types\InputTypeValidatorInterface;

use function json_encode;

use const JSON_PRETTY_PRINT;

abstract class IntegrationTestCase extends TestCase
{
    /** Builds the schema of Fixtures\Integration, for a caller who is logged out unless told otherwise. */
    protected function createSchema(
        AuthenticationServiceInterface|null $authenticationService = null,
        AuthorizationServiceInterface|null $authorizationService = null,
        InputTypeValidatorInterface|null $inputTypeValidator = null,
    ): Schema {
        $arrayAdapter = new ArrayAdapter();
        $arrayAdapter->setLogger(new ExceptionLogger());

        return (new SchemaFactory(new Psr16Cache($arrayAdapter), new AutowiringContainer(['testService' => 'foo'])))
            ->prodMode()
            ->addNamespace('TheCodingMachine\\GraphQLite\\Tests\\Fixtures\\Integration')
            ->setAuthenticationService($authenticationService ?? new VoidAuthenticationService())
            ->setAuthorizationService($authorizationService ?? new VoidAuthorizationService())
            ->setInputTypeValidator($inputTypeValidator)
            ->createSchema();
    }

    protected function getSuccessResult(ExecutionResult $result, int $debugFlag = DebugFlag::RETHROW_INTERNAL_EXCEPTIONS): mixed
    {
        $array = $result->toArray($debugFlag);
        if (isset($array['errors']) || ! isset($array['data'])) {
            $this->fail('Expected a successful answer. Got ' . json_encode($array, JSON_PRETTY_PRINT));
        }

        return $array['data'];
    }
}
