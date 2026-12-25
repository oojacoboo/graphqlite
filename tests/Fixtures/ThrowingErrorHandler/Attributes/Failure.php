<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\ThrowingErrorHandler\Attributes;

use ErrorException;

/** Makes the next attribute of this namespace fail when it is built, once */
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

    public static function raise(string $attribute): void
    {
        if (! self::$armed) {
            return;
        }

        self::$armed = false;

        throw new ErrorException('building #[' . $attribute . ']');
    }
}
