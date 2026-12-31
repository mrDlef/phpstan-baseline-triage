<?php

declare(strict_types=1);

namespace MrDlef\BaselineTriage\Scoring;

use MrDlef\BaselineTriage\TriageException;
use Nette\Neon\Exception as NeonException;
use Nette\Neon\Neon;

final class ProfileLoader
{
    public const DEFAULTS = __DIR__ . '/../../resources/defaults.neon';

    private const KEYS = ['identifiers', 'paths', 'exclude'];

    /**
     * Entries of the given file take precedence over the defaults.
     */
    public function load(?string $file = null): Profile
    {
        $defaults = $this->parse(self::DEFAULTS);
        $custom = $file === null ? ['identifiers' => [], 'paths' => [], 'exclude' => []] : $this->parse($file);

        // `+` keeps the left-hand order and values, so custom patterns are tried first.
        // An exact default would still beat a custom pattern, hence the filter.
        $identifiers = $defaults['identifiers'];
        foreach (array_keys($identifiers) as $identifier) {
            foreach (array_keys($custom['identifiers']) as $pattern) {
                if (Pattern::matches($pattern, $identifier)) {
                    unset($identifiers[$identifier]);
                }
            }
        }

        return new Profile(
            $custom['identifiers'] + $identifiers,
            $custom['paths'] + $defaults['paths'],
            [...$custom['exclude'], ...$defaults['exclude']],
        );
    }

    /**
     * @return array{identifiers: array<string, Score>, paths: array<string, float>, exclude: list<string>}
     */
    private function parse(string $file): array
    {
        $contents = is_file($file) ? file_get_contents($file) : false;
        if ($contents === false) {
            throw new TriageException(sprintf('Cannot read configuration "%s".', $file));
        }

        try {
            $data = Neon::decode($contents) ?? [];
        } catch (NeonException $e) {
            throw new TriageException(sprintf('"%s" is not valid NEON: %s', $file, $e->getMessage()), 0, $e);
        }
        if (!is_array($data)) {
            throw new TriageException(sprintf('"%s" must contain a map.', $file));
        }
        $unknown = array_diff(array_map(strval(...), array_keys($data)), self::KEYS);
        if ($unknown !== []) {
            throw new TriageException(sprintf('Unknown key "%s" in "%s", expected: %s.', reset($unknown), $file, implode(', ', self::KEYS)));
        }

        $identifiers = [];
        foreach ($this->section($data, 'identifiers', $file) as $pattern => $value) {
            $severity = is_array($value) ? ($value['severity'] ?? null) : null;
            $effort = is_array($value) ? ($value['effort'] ?? null) : null;
            if (!is_int($severity) || !is_int($effort) || $severity < 1 || $severity > 5 || $effort < 1 || $effort > 5) {
                throw new TriageException(sprintf('"%s" in "%s" needs a severity and an effort, integers from 1 to 5.', $pattern, $file));
            }
            $identifiers[(string) $pattern] = new Score($severity, $effort);
        }

        $paths = [];
        foreach ($this->section($data, 'paths', $file) as $pattern => $weight) {
            if ((!is_int($weight) && !is_float($weight)) || $weight < 0) {
                throw new TriageException(sprintf('The weight of path "%s" in "%s" must be a positive number.', $pattern, $file));
            }
            $paths[(string) $pattern] = (float) $weight;
        }

        $exclude = [];
        foreach ($this->section($data, 'exclude', $file) as $pattern) {
            if (!is_string($pattern)) {
                throw new TriageException(sprintf('"exclude" in "%s" must be a list of path patterns.', $file));
            }
            $exclude[] = $pattern;
        }

        return ['identifiers' => $identifiers, 'paths' => $paths, 'exclude' => $exclude];
    }

    /**
     * @param array<mixed> $data
     *
     * @return array<mixed>
     */
    private function section(array $data, string $key, string $file): array
    {
        $section = $data[$key] ?? [];
        if (!is_array($section)) {
            throw new TriageException(sprintf('"%s" in "%s" must be a map or a list.', $key, $file));
        }

        return $section;
    }
}
