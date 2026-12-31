<?php

declare(strict_types=1);

namespace MrDlef\BaselineTriage\Output;

use MrDlef\BaselineTriage\Analysis\GroupBy;
use MrDlef\BaselineTriage\Analysis\Report;
use MrDlef\BaselineTriage\Analysis\Row;
use Symfony\Component\Console\Formatter\OutputFormatter;
use Symfony\Component\Console\Helper\Table;
use Symfony\Component\Console\Output\OutputInterface;

final class TableRenderer
{
    private const LABEL_WIDTH = 90;

    /**
     * @param list<Row> $rows
     */
    public function render(Report $report, array $rows, GroupBy $groupBy, OutputInterface $output): void
    {
        $output->writeln(sprintf(
            '<info>%d</info> errors in <info>%d</info> files, <info>%d</info> %s',
            $report->occurrences,
            $report->files,
            count($report->rows),
            $groupBy === GroupBy::Cause ? 'causes' : 'rows',
        ));
        $output->writeln('');

        if ($rows !== []) {
            $table = (new Table($output))->setStyle('compact');
            $right = (clone $table->getStyle())->setPadType(STR_PAD_LEFT);
            foreach (range(0, 5) as $column) {
                $table->setColumnStyle($column, $right);
            }
            $headers = ['#', 'Priority', 'Errors', 'Files', 'Severity', 'Effort'];
            $table->setHeaders($groupBy === GroupBy::Cause ? [...$headers, 'Fix', 'Identifier', 'Cause'] : [...$headers, ucfirst($groupBy->value)]);
            foreach ($rows as $index => $row) {
                $cells = [
                    $index + 1,
                    number_format($row->priority, 1, '.', ''),
                    $row->occurrences,
                    count($row->files),
                    number_format($row->severity, 1, '.', ''),
                    number_format($row->effort, 1, '.', ''),
                ];
                $label = OutputFormatter::escape(self::shorten($row->label));
                $table->addRow($groupBy === GroupBy::Cause ? [...$cells, $row->scope === null ? '' : $row->scope->value, $row->identifiers[0] ?? '', $label] : [...$cells, $label]);
            }
            $table->render();
            $output->writeln('');
        }

        if (count($rows) < count($report->rows)) {
            $covered = array_sum(array_map(static fn (Row $row): int => $row->occurrences, $rows));
            $output->writeln(sprintf(
                'Showing %d of %d rows, covering %d errors (%d%%). Use --limit=0 to see them all.',
                count($rows),
                count($report->rows),
                $covered,
                (int) round(100 * $covered / $report->occurrences),
            ));
        }
        if ($report->excluded > 0) {
            $output->writeln(sprintf('%d errors excluded by the configuration.', $report->excluded));
        }
        if ($report->skipped > 0) {
            $output->writeln(sprintf('%d ignoreErrors items skipped: no message, count or path.', $report->skipped));
        }
        if ($report->unscored !== []) {
            $output->writeln(sprintf(
                '<comment>%d identifiers have no score and use the default one: %s</comment>',
                count($report->unscored),
                OutputFormatter::escape(implode(', ', array_slice(array_keys($report->unscored), 0, 10)) . (count($report->unscored) > 10 ? ', ...' : '')),
            ));
        }
    }

    /**
     * Cuts the middle: both the namespace root and the member name identify a symbol.
     */
    private static function shorten(string $label): string
    {
        $characters = preg_split('//u', $label, -1, PREG_SPLIT_NO_EMPTY);
        if ($characters === false || count($characters) <= self::LABEL_WIDTH) {
            return $label;
        }

        return implode('', array_slice($characters, 0, 30)) . '...' . implode('', array_slice($characters, 33 - self::LABEL_WIDTH));
    }
}
