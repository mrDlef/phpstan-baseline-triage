<?php

declare(strict_types=1);

namespace MrDlef\BaselineTriage\Cause;

use MrDlef\BaselineTriage\Baseline\Entry;

/**
 * Finds what an error is about, so that errors sharing a cause can be counted together.
 *
 * An error naming no known symbol is attached to its file: "If condition is always true."
 * in two files is two unrelated problems, even though the messages are equal.
 */
final class CauseResolver
{
    public const NO_IDENTIFIER = '(none)';

    /** The first group of each pattern is the symbol. */
    private const SINGLE_FIX = [
        '/^Call to an undefined (?:static )?method (.+\(\))\.$/s',
        '/^Access to an undefined (?:static )?property (.+)\.$/s',
        '/^Access to undefined constant (.+)\.$/s',
        '/\bunknown class ([\w\\\\]+)/',
        '/\bhas invalid (?:return )?type ([\w\\\\]+)\.$/',
        '/^(?:Instantiated class|Caught class|Class|Function|Constant) ([\w\\\\]+) not found\.$/',
        '/ should be (?:compatible|covariant|contravariant) with (?:return type|parameter) .+ of method (.+\(\))$/s',
    ];

    private const PER_OCCURRENCE = [
        '/^(Parameter #\d+ \S+ of .+?) expects /s',
        '/^(?:Method|Function) (.+?\(\)) should return /s',
        '/^(?:Static property|Property) (.+?::\$\w+) \(.+\) does not accept /s',
        '/^(?:Static method|Method|Function) (.+?\(\)) invoked with \d+ parameters?, /s',
    ];

    public function resolve(Entry $entry): CauseKey
    {
        $identifier = $entry->identifier ?? self::NO_IDENTIFIER;

        foreach (self::SINGLE_FIX as $pattern) {
            if (preg_match($pattern, $entry->message, $match) === 1) {
                return new CauseKey($identifier, $match[1], FixScope::Single);
            }
        }
        foreach (self::PER_OCCURRENCE as $pattern) {
            if (preg_match($pattern, $entry->message, $match) === 1) {
                return new CauseKey($identifier, $match[1], FixScope::PerOccurrence);
            }
        }

        return new CauseKey($identifier, $entry->path, FixScope::PerOccurrence);
    }
}
