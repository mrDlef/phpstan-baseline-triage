<?php

declare(strict_types=1);

namespace MrDlef\BaselineTriage\Tests\Command;

use MrDlef\BaselineTriage\Command\TriageCommand;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Tester\CommandTester;

final class TriageCommandTest extends TestCase
{
    private const BASELINE = __DIR__ . '/../Fixtures/project/phpstan-baseline.neon';

    public function testTable(): void
    {
        $tester = $this->triage(['--limit' => '1']);

        self::assertSame(0, $tester->getStatusCode());
        self::assertStringContainsString('16 errors in 3 files, 11 causes', $tester->getDisplay());
        self::assertStringContainsString('Fixture\Shape::name()', $tester->getDisplay());
        self::assertStringContainsString('Showing 1 of 11 rows, covering 4 errors (25%)', $tester->getDisplay());
    }

    public function testJson(): void
    {
        $data = json_decode($this->triage(['--format' => 'json', '--limit' => '0'])->getDisplay(), true, 512, JSON_THROW_ON_ERROR);

        self::assertIsArray($data);
        self::assertIsArray($data['rows']);
        self::assertCount(11, $data['rows']);
        self::assertSame([
            'label' => 'Fixture\Shape::name()',
            'identifiers' => ['method.notFound'],
            'fix' => 'single',
            'occurrences' => 4,
            'severity' => 4,
            'effort' => 4.5,
            'priority' => 3.56,
            'files' => ['src/Printer.php' => 2, 'src/Report.php' => 2],
        ], $data['rows'][0]);
    }

    public function testNothingMatches(): void
    {
        $tester = $this->triage(['--identifier' => 'nope']);

        self::assertSame(0, $tester->getStatusCode());
        self::assertStringContainsString('0 errors in 0 files', $tester->getDisplay());
    }

    /**
     * @return iterable<string, array{array<string, string>, string}>
     */
    public static function invalidInputs(): iterable
    {
        yield 'baseline' => [['baseline' => 'nope.neon'], 'does not exist'];
        yield 'config' => [['--config' => 'nope.neon'], 'Cannot read configuration'];
        yield 'group-by' => [['--group-by' => 'x'], 'Invalid --group-by, expected: cause, identifier, file.'];
        yield 'sort' => [['--sort' => 'x'], 'Invalid --sort'];
        yield 'format' => [['--format' => 'xml'], 'Invalid --format'];
        yield 'limit' => [['--limit' => '-1'], 'Invalid --limit'];
    }

    /**
     * @param array<string, string> $input
     */
    #[DataProvider('invalidInputs')]
    public function testInvalidInput(array $input, string $message): void
    {
        $tester = $this->triage($input);

        self::assertSame(1, $tester->getStatusCode());
        self::assertStringContainsString($message, $tester->getDisplay());
    }

    /**
     * @param array<string, string> $input
     */
    private function triage(array $input): CommandTester
    {
        $tester = new CommandTester(new TriageCommand());
        $tester->execute($input + ['baseline' => self::BASELINE]);

        return $tester;
    }
}
