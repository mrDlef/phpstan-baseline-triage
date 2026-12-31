<?php

declare(strict_types=1);

namespace MrDlef\BaselineTriage\Scoring;

/**
 * `*` matches any run of characters, including `/`.
 */
final class Pattern
{
    public static function matches(string $pattern, string $value): bool
    {
        return $pattern === $value
            || preg_match('~^' . str_replace('\*', '.*', preg_quote($pattern, '~')) . '$~s', $value) === 1;
    }
}
