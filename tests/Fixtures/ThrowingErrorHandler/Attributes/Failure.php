<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\ThrowingErrorHandler\Attributes;

use ErrorException;

/** An argument that makes its attribute fail when it is built, once: #[Right([new Failure('Right'), 'EDIT'][1])] */
final class Failure
{
    private static bool $armed = false;

    public static function arm(): void
    {
        self::$armed = true;
    }

    public static function disarm(): void
    {
        self::$armed = false;
    }

    public function __construct(string $attribute)
    {
        if (! self::$armed) {
            return;
        }

        self::$armed = false;

        throw new ErrorException('building #[' . $attribute . ']');
    }
}
