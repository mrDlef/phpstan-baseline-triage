<?php

declare(strict_types=1);

namespace MrDlef\BaselineTriage\Scoring;

/**
 * Severity and effort per error identifier, weights and exclusions per path.
 */
final class Profile
{
    /**
     * @param array<string, Score> $identifiers by identifier or pattern, the first match wins
     * @param array<string, float> $paths       by pattern, the first match wins
     * @param list<string>         $exclude
     */
    public function __construct(
        private readonly array $identifiers,
        private readonly array $paths,
        private readonly array $exclude,
        private readonly Score $fallback = new Score(3, 3, false),
    ) {}

    public function score(string $identifier): Score
    {
        if (isset($this->identifiers[$identifier])) {
            return $this->identifiers[$identifier];
        }
        foreach ($this->identifiers as $pattern => $score) {
            if (Pattern::matches($pattern, $identifier)) {
                return $score;
            }
        }

        return $this->fallback;
    }

    public function weight(string $path): float
    {
        foreach ($this->paths as $pattern => $weight) {
            if (Pattern::matches($pattern, $path)) {
                return $weight;
            }
        }

        return 1.0;
    }

    public function excludes(string $path): bool
    {
        foreach ($this->exclude as $pattern) {
            if (Pattern::matches($pattern, $path)) {
                return true;
            }
        }

        return false;
    }
}
