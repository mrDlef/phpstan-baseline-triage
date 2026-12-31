<?php

declare(strict_types=1);

namespace MrDlef\BaselineTriage\Scoring;

final class Score
{
    public function __construct(
        public readonly int $severity,
        public readonly int $effort,
        public readonly bool $known = true,
    ) {
    }
}
