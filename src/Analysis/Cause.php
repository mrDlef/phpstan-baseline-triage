<?php

declare(strict_types=1);

namespace MrDlef\BaselineTriage\Analysis;

use MrDlef\BaselineTriage\Cause\CauseKey;
use MrDlef\BaselineTriage\Cause\FixScope;
use MrDlef\BaselineTriage\Scoring\Score;

final class Cause
{
    /**
     * @param non-empty-array<string, int> $files    occurrences by path
     * @param float                        $weighted occurrences multiplied by the weight of their path
     */
    public function __construct(
        public readonly CauseKey $key,
        public readonly Score $score,
        public readonly array $files,
        public readonly float $weighted,
    ) {}

    public function occurrences(): int
    {
        return array_sum($this->files);
    }

    /**
     * Per-occurrence fixes grow with the square root: the tenth identical fix is cheaper than the first.
     * A single fix only grows with the number of files to check afterwards.
     */
    public function effort(): float
    {
        $factor = $this->key->scope === FixScope::Single
            ? 1 + log(count($this->files), 2) / 2
            : sqrt($this->occurrences());

        return $this->score->effort * $factor;
    }

    public function value(): float
    {
        return $this->score->severity * $this->weighted;
    }
}
