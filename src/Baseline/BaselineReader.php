<?php

declare(strict_types=1);

namespace MrDlef\BaselineTriage\Baseline;

use MrDlef\BaselineTriage\TriageException;
use Nette\Neon\Exception as NeonException;
use Nette\Neon\Neon;

/**
 * Reads NEON and PHP baselines, following their `includes`.
 */
final class BaselineReader
{
    public function read(string $file): Baseline
    {
        $real = realpath($file);
        if ($real === false || !is_file($real)) {
            throw new TriageException(sprintf('Baseline "%s" does not exist.', $file));
        }

        $entries = [];
        $skipped = 0;
        $seen = [];
        $this->readFile($real, dirname($real), $entries, $skipped, $seen);

        return new Baseline($entries, $skipped);
    }

    /**
     * @param list<Entry>         $entries
     * @param array<string, true> $seen
     */
    private function readFile(string $file, string $root, array &$entries, int &$skipped, array &$seen): void
    {
        if (isset($seen[$file])) {
            return;
        }
        $seen[$file] = true;

        $data = $this->load($file);

        $includes = $data['includes'] ?? [];
        foreach (is_array($includes) ? $includes : [] as $include) {
            if (!is_string($include)) {
                continue;
            }
            $target = realpath(self::isAbsolute($include) ? $include : dirname($file) . '/' . $include);
            if ($target === false) {
                throw new TriageException(sprintf('"%s" includes "%s", which does not exist.', $file, $include));
            }
            $this->readFile($target, $root, $entries, $skipped, $seen);
        }

        $parameters = $data['parameters'] ?? null;
        $items = is_array($parameters) ? ($parameters['ignoreErrors'] ?? []) : [];
        foreach (is_array($items) ? $items : [] as $item) {
            $entry = is_array($item) ? $this->entry($item, dirname($file), $root) : null;
            if (!$entry instanceof Entry) {
                ++$skipped;
            } else {
                $entries[] = $entry;
            }
        }
    }

    /**
     * @return array<mixed>
     */
    private function load(string $file): array
    {
        if (strtolower(pathinfo($file, PATHINFO_EXTENSION)) === 'php') {
            $data = (static fn(): mixed => require $file)();
        } else {
            $contents = file_get_contents($file);
            if ($contents === false) {
                throw new TriageException(sprintf('Cannot read "%s".', $file));
            }

            try {
                $data = Neon::decode($contents) ?? [];
            } catch (NeonException $e) {
                throw new TriageException(sprintf('"%s" is not valid NEON: %s', $file, $e->getMessage()), 0, $e);
            }
        }

        if (!is_array($data)) {
            throw new TriageException(sprintf('"%s" is not a PHPStan baseline.', $file));
        }

        return $data;
    }

    /**
     * @param array<mixed> $item
     */
    private function entry(array $item, string $directory, string $root): ?Entry
    {
        $message = $item['rawMessage'] ?? null;
        if (!is_string($message)) {
            $pattern = $item['message'] ?? null;
            $message = is_string($pattern) ? self::unquote($pattern) : null;
        }
        $count = $item['count'] ?? null;
        $path = $item['path'] ?? null;
        $identifier = $item['identifier'] ?? null;

        if ($message === null || !is_int($count) || $count < 1 || !is_string($path)) {
            return null;
        }

        return new Entry(
            $message,
            is_string($identifier) ? $identifier : null,
            $count,
            self::relativePath(self::isAbsolute($path) ? $path : $directory . '/' . $path, $root),
        );
    }

    /**
     * Reverts the `#^preg_quote(message)$#` that PHPStan writes in a baseline.
     */
    private static function unquote(string $pattern): string
    {
        if (preg_match('/^#\^(.*)\$#$/s', $pattern, $match) !== 1) {
            return $pattern;
        }

        return preg_replace('/\\\\(.)/s', '$1', $match[1]) ?? $pattern;
    }

    private static function isAbsolute(string $path): bool
    {
        return preg_match('~^(?:[/\\\\]|[a-z]:)~i', $path) === 1;
    }

    private static function relativePath(string $path, string $root): string
    {
        $from = self::segments($root);
        $to = self::segments($path);
        while ($from !== [] && $to !== [] && $from[0] === $to[0]) {
            array_shift($from);
            array_shift($to);
        }

        return implode('/', [...array_fill(0, count($from), '..'), ...$to]);
    }

    /**
     * @return list<string>
     */
    private static function segments(string $path): array
    {
        $segments = [];
        foreach (explode('/', str_replace('\\', '/', $path)) as $segment) {
            if ($segment === '..') {
                array_pop($segments);
            } elseif ($segment !== '' && $segment !== '.') {
                $segments[] = $segment;
            }
        }

        return $segments;
    }
}
