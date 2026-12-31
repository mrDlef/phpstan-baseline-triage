<?php

declare(strict_types=1);

namespace MrDlef\BaselineTriage\Output;

use MrDlef\BaselineTriage\Analysis\Report;
use MrDlef\BaselineTriage\Analysis\Row;

final class JsonRenderer
{
    /**
     * @param list<Row> $rows
     */
    public function render(Report $report, array $rows): string
    {
        return json_encode([
            'summary' => [
                'occurrences' => $report->occurrences,
                'files' => $report->files,
                'rows' => count($report->rows),
                'excluded' => $report->excluded,
                'skipped' => $report->skipped,
                'unscored' => (object) $report->unscored,
            ],
            'rows' => array_map(static fn (Row $row): array => [
                'label' => $row->label,
                'identifiers' => $row->identifiers,
                'fix' => $row->scope?->value,
                'occurrences' => $row->occurrences,
                'severity' => round($row->severity, 2),
                'effort' => round($row->effort, 2),
                'priority' => round($row->priority, 2),
                'files' => (object) $row->files,
            ], $rows),
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR);
    }
}
