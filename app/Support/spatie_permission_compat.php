<?php

declare(strict_types=1);

namespace Spatie\Permission {
    if (! function_exists(__NAMESPACE__.'\\array_all')) {
        /**
         * Polyfill for array_all for package compatibility with environments where the helper is missing.
         *
         * @param  iterable<mixed, mixed>  $array
         * @param  callable(mixed, mixed): bool  $callback
         */
        function array_all(iterable $array, callable $callback): bool
        {
            foreach ($array as $key => $value) {
                if (! $callback($value, $key)) {
                    return false;
                }
            }

            return true;
        }
    }
}

namespace {
    if (! function_exists('array_all')) {
        /**
         * Global fallback for array_all.
         *
         * @param  iterable<mixed, mixed>  $array
         * @param  callable(mixed, mixed): bool  $callback
         */
        function array_all(iterable $array, callable $callback): bool
        {
            foreach ($array as $key => $value) {
                if (! $callback($value, $key)) {
                    return false;
                }
            }

            return true;
        }
    }
}
