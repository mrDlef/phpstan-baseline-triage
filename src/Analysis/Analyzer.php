<?php

declare(strict_types=1);

namespace MrDlef\BaselineTriage\Analysis;

use MrDlef\BaselineTriage\Baseline\Baseline;
use MrDlef\BaselineTriage\Baseline\Entry;
use MrDlef\BaselineTriage\Cause\CauseKey;
use MrDlef\BaselineTriage\Cause\CauseResolver;
use MrDlef\BaselineTriage\Scoring\Pattern;
use MrDlef\BaselineTriage\Scoring\Profile;

final class Analyzer
{
    public function __construct(
        private readonly Profile $profile,
        private readonly CauseResolver $resolver = new CauseResolver(),
    ) {
    }

    public function analyze(
        Baseline $baseline,
        GroupBy $groupBy = GroupBy::Cause,
        SortBy $sortBy = SortBy::Priority,
        ?string $identifier = null,
        ?string $path = null,
    ): Report {
        $excluded = 0;
        $kept = [];
        $files = [];
        $unscored = [];
        foreach ($baseline->entries as $entry) {
            $name = $entry->identifier ?? CauseResolver::NO_IDENTIFIER;
            if ($this->profile->excludes($entry->path)) {
                $excluded += $entry->count;
                continue;
            }
            if (($identifier !== null && !Pattern::matches($identifier, $name))
                || ($path !== null && !Pattern::matches($path, $entry->path))) {
                continue;
            }
            $kept[] = $entry;
            $files[$entry->path] = true;
            if (!$this->profile->score($name)->known) {
                $unscored[$name] = ($unscored[$name] ?? 0) + $entry->count;
            }
        }
        arsort($unscored);

        $rows = $this->rows($kept, $groupBy);
        usort($rows, static fn (Row $a, Row $b): int => self::compare($a, $b, $sortBy));

        return new Report(
            $rows,
            array_sum(array_map(static fn (Entry $entry): int => $entry->count, $kept)),
            count($files),
            $excluded,
            $baseline->skipped,
            $unscored,
        );
    }

    /**
     * @param list<Entry> $entries
     *
     * @return list<Row>
     */
    private function rows(array $entries, GroupBy $groupBy): array
    {
        $groups = [];
        if ($groupBy === GroupBy::File) {
            // A cause spanning several files is split: each file only carries its own occurrences.
            $byFile = [];
            foreach ($entries as $entry) {
                $byFile[$entry->path][] = $entry;
            }
            foreach ($byFile as $path => $fileEntries) {
                foreach ($this->causes($fileEntries) as $cause) {
                    $groups[$path][] = $cause;
                }
            }
        } else {
            foreach ($this->causes($entries) as $cause) {
                $groups[$groupBy === GroupBy::Cause ? $cause->key->id() : $cause->key->identifier][] = $cause;
            }
        }

        $rows = [];
        foreach ($groups as $label => $causes) {
            $rows[] = $this->row($groupBy === GroupBy::Cause ? $causes[0]->key->label : $label, $causes);
        }

        return $rows;
    }

    /**
     * @param list<Entry> $entries
     *
     * @return list<Cause>
     */
    private function causes(array $entries): array
    {
        /** @var array<string, CauseKey> $keys */
        $keys = [];
        $files = [];
        $weighted = [];
        foreach ($entries as $entry) {
            $key = $this->resolver->resolve($entry);
            $id = $key->id();
            $keys[$id] = $key;
            $files[$id][$entry->path] = ($files[$id][$entry->path] ?? 0) + $entry->count;
            $weighted[$id] = ($weighted[$id] ?? 0.0) + $entry->count * $this->profile->weight($entry->path);
        }

        $causes = [];
        foreach ($keys as $id => $key) {
            $causes[] = new Cause($key, $this->profile->score($key->identifier), $files[$id], $weighted[$id]);
        }

        return $causes;
    }

    /**
     * @param non-empty-list<Cause> $causes
     */
    private function row(string $label, array $causes): Row
    {
        $identifiers = [];
        $files = [];
        $occurrences = 0;
        $severity = 0;
        $effort = 0.0;
        $value = 0.0;
        foreach ($causes as $cause) {
            $identifiers[$cause->key->identifier] = true;
            foreach ($cause->files as $path => $count) {
                $files[$path] = ($files[$path] ?? 0) + $count;
            }
            $occurrences += $cause->occurrences();
            $severity += $cause->score->severity * $cause->occurrences();
            $effort += $cause->effort();
            $value += $cause->value();
        }
        arsort($files);

        return new Row(
            $label,
            array_keys($identifiers),
            $files,
            $occurrences,
            $severity / $occurrences,
            $effort,
            $value / $effort,
            count($causes) === 1 ? $causes[0]->key->scope : null,
        );
    }

    private static function compare(Row $a, Row $b, SortBy $sortBy): int
    {
        $order = match ($sortBy) {
            SortBy::Priority => $b->priority <=> $a->priority,
            SortBy::Severity => $b->severity <=> $a->severity,
            SortBy::Occurrences => $b->occurrences <=> $a->occurrences,
            SortBy::Effort => $a->effort <=> $b->effort,
        };

        return $order !== 0
            ? $order
            : [$b->priority, $b->occurrences, $a->label, $a->identifiers] <=> [$a->priority, $a->occurrences, $b->label, $b->identifiers];
    }
}
