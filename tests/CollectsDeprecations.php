<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests;

use TheCodingMachine\GraphQLite\Utils\Deprecation;

use function restore_error_handler;
use function set_error_handler;
use function str_contains;

use const DIRECTORY_SEPARATOR;
use const E_USER_DEPRECATED;

trait CollectsDeprecations
{
    /**
     * Returns the notices GraphQLite raises while $run runs, including those already raised in this process.
     *
     * @return list<string>
     */
    private function collectDeprecations(callable $run): array
    {
        $messages = [];
        set_error_handler(
            static function (int $level, string $message, string $file) use (&$messages): bool {
                // What a dependency raises depends on its installed version.
                if (! str_contains($file, DIRECTORY_SEPARATOR . 'vendor' . DIRECTORY_SEPARATOR)) {
                    $messages[] = $message;
                }

                return true;
            },
            E_USER_DEPRECATED,
        );
        Deprecation::forget();

        try {
            $run();
        } finally {
            Deprecation::forget();
            restore_error_handler();
        }

        return $messages;
    }
}
