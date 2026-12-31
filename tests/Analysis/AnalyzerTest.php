<?php

declare(strict_types=1);

namespace MrDlef\BaselineTriage\Tests\Analysis;

use MrDlef\BaselineTriage\Analysis\Analyzer;
use MrDlef\BaselineTriage\Analysis\GroupBy;
use MrDlef\BaselineTriage\Analysis\Row;
use MrDlef\BaselineTriage\Analysis\SortBy;
use MrDlef\BaselineTriage\Baseline\Baseline;
use MrDlef\BaselineTriage\Baseline\Entry;
use MrDlef\BaselineTriage\Scoring\Profile;
use MrDlef\BaselineTriage\Scoring\Score;
use PHPUnit\Framework\TestCase;

final class AnalyzerTest extends TestCase
{
    public function testOccurrencesOfASymbolAreGroupedAcrossFiles(): void
    {
        $rows = $this->analyzer()->analyze($this->baseline())->rows;

        self::assertSame('A::b()', $rows[0]->label);
        self::assertSame(8, $rows[0]->occurrences);
        self::assertSame(['src/Y.php' => 5, 'src/X.php' => 3], $rows[0]->files);
        // effort 2 * (1 + log2(2 files) / 2), priority 4 * 8 / effort
        self::assertEqualsWithDelta(3.0, $rows[0]->effort, 0.001);
        self::assertEqualsWithDelta(32 / 3, $rows[0]->priority, 0.001);
    }

    public function testEqualMessagesWithoutSymbolStaySeparatePerFile(): void
    {
        $rows = $this->analyzer()->analyze($this->baseline(), identifier: 'if.*')->rows;

        self::assertSame(['src/X.php', 'tests/X.php'], array_column($rows, 'label'));
        // effort 1 * sqrt(4 occurrences), priority 2 * 4 / effort, weighted by 0.5 in tests/
        self::assertEqualsWithDelta(2.0, $rows[0]->effort, 0.001);
        self::assertEqualsWithDelta(4.0, $rows[0]->priority, 0.001);
        self::assertEqualsWithDelta(2.0, $rows[1]->priority, 0.001);
    }

    public function testGroupByIdentifier(): void
    {
        $rows = $this->analyzer()->analyze($this->baseline(), GroupBy::Identifier)->rows;

        self::assertSame(['method.notFound', 'if.alwaysTrue', 'acme.rule'], array_column($rows, 'label'));
        self::assertSame(8, $rows[1]->occurrences);
        self::assertEqualsWithDelta(3.0, $rows[1]->priority, 0.001);
    }

    public function testGroupByFileOnlyCountsTheOccurrencesOfThatFile(): void
    {
        $rows = $this->analyzer()->analyze($this->baseline(), GroupBy::File, SortBy::Occurrences)->rows;

        self::assertSame(
            ['src/X.php' => 7, 'src/Y.php' => 6, 'tests/X.php' => 4],
            array_column(array_map(static fn (Row $row): array => ['l' => $row->label, 'o' => $row->occurrences], $rows), 'o', 'l'),
        );
        self::assertSame(['method.notFound', 'if.alwaysTrue'], $rows[0]->identifiers);
        self::assertEqualsWithDelta((3 * 4 + 4 * 2) / 7, $rows[0]->severity, 0.001);
    }

    public function testSort(): void
    {
        $labels = fn (SortBy $sort): array => array_column($this->analyzer()->analyze($this->baseline(), GroupBy::Identifier, $sort)->rows, 'label');

        self::assertSame(['method.notFound', 'acme.rule', 'if.alwaysTrue'], $labels(SortBy::Severity));
        self::assertSame(['method.notFound', 'if.alwaysTrue', 'acme.rule'], $labels(SortBy::Occurrences));
        self::assertSame(['method.notFound', 'acme.rule', 'if.alwaysTrue'], $labels(SortBy::Effort));
    }

    public function testSummary(): void
    {
        $report = $this->analyzer()->analyze($this->baseline());

        self::assertSame(17, $report->occurrences);
        self::assertSame(3, $report->files);
        self::assertSame(9, $report->excluded);
        self::assertSame(2, $report->skipped);
        self::assertSame(['acme.rule' => 1], $report->unscored);
    }

    public function testPathFilter(): void
    {
        self::assertSame(4, $this->analyzer()->analyze($this->baseline(), path: 'tests/*')->occurrences);
    }

    private function analyzer(): Analyzer
    {
        return new Analyzer(new Profile(
            ['method.notFound' => new Score(4, 2), 'if.*' => new Score(2, 1)],
            ['tests/*' => 0.5],
            ['legacy/*'],
        ));
    }

    private function baseline(): Baseline
    {
        return new Baseline([
            new Entry('Call to an undefined method A::b().', 'method.notFound', 3, 'src/X.php'),
            new Entry('Call to an undefined method A::b().', 'method.notFound', 5, 'src/Y.php'),
            new Entry('If condition is always true.', 'if.alwaysTrue', 4, 'src/X.php'),
            new Entry('If condition is always true.', 'if.alwaysTrue', 4, 'tests/X.php'),
            new Entry('Custom.', 'acme.rule', 1, 'src/Y.php'),
            new Entry('Custom.', 'acme.rule', 9, 'legacy/Z.php'),
        ], 2);
    }
}
