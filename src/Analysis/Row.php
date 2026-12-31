<?php

declare(strict_types=1);

namespace MrDlef\BaselineTriage\Analysis;

use MrDlef\BaselineTriage\Cause\FixScope;

/**
 * One line of the report: a cause, or several causes rolled up by identifier or file.
 */
final class Row
{
    /**
     * @param list<string>       $identifiers
     * @param array<string, int> $files       occurrences by path, highest first
     * @param float              $severity    average over the occurrences, from 1 to 5
     */
    public function __construct(
        public readonly string $label,
        public readonly array $identifiers,
        public readonly array $files,
        public readonly int $occurrences,
        public readonly float $severity,
        public readonly float $effort,
        public readonly float $priority,
        public readonly ?FixScope $scope,
    ) {}
}
