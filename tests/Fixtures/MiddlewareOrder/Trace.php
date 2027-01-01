<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\MiddlewareOrder;

/** What ran while a request was answered, in order */
final class Trace
{
    /** @var list<string> */
    public static array $calls = [];

    /** A resolver that notes the name before it calls the wrapped one */
    public static function wrap(string $name, callable $resolver): callable
    {
        return static function (mixed ...$arguments) use ($name, $resolver): mixed {
            self::$calls[] = $name;

            return $resolver(...$arguments);
        };
    }
}
