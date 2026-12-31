<?php

declare(strict_types=1);

namespace MrDlef\BaselineTriage\Tests\Baseline;

use MrDlef\BaselineTriage\Baseline\Baseline;
use MrDlef\BaselineTriage\Baseline\BaselineReader;
use MrDlef\BaselineTriage\TriageException;
use PHPUnit\Framework\TestCase;

final class BaselineReaderTest extends TestCase
{
    private const FIXTURES = __DIR__ . '/../Fixtures';

    private string $directory;

    protected function setUp(): void
    {
        $this->directory = sys_get_temp_dir() . '/baseline-triage-' . bin2hex(random_bytes(6));
        mkdir($this->directory . '/split', 0777, true);
    }

    protected function tearDown(): void
    {
        foreach ([...(array) glob($this->directory . '/split/*'), ...(array) glob($this->directory . '/*.neon')] as $file) {
            unlink((string) $file);
        }
        rmdir($this->directory . '/split');
        rmdir($this->directory);
    }

    public function testNeonAndPhpBaselinesReadTheSame(): void
    {
        $neon = $this->read(self::FIXTURES . '/project/phpstan-baseline.neon');
        $php = $this->read(self::FIXTURES . '/project/phpstan-baseline.php');

        self::assertCount(14, $neon->entries);
        self::assertEquals($neon, $php);
    }

    public function testMessageIsUnquoted(): void
    {
        $entry = $this->read(self::FIXTURES . '/project/phpstan-baseline.neon')->entries[5];

        self::assertSame('Parameter #1 $string of function strlen expects string, int given.', $entry->message);
        self::assertSame('argument.type', $entry->identifier);
        self::assertSame(1, $entry->count);
        self::assertSame('src/Printer.php', $entry->path);
    }

    public function testRawMessageIsKeptVerbatim(): void
    {
        $baseline = $this->readNeon("- {rawMessage: '#^a\\.b$#', count: 1, path: a.php}");

        self::assertSame('#^a\\.b$#', $baseline->entries[0]->message);
        self::assertNull($baseline->entries[0]->identifier);
    }

    public function testIncludesAreFollowedAndPathsStayRelativeToTheRoot(): void
    {
        file_put_contents($this->directory . '/split/_loader.neon', "includes:\n\t- a.neon\n\t- a.neon\n\t- _loader.neon\n");
        file_put_contents($this->directory . '/split/a.neon', "parameters:\n\tignoreErrors:\n\t\t- {message: '#^A$#', count: 1, path: ../src/A.php}\n");
        file_put_contents($this->directory . '/main.neon', "includes:\n\t- split/_loader.neon\n");

        $baseline = $this->read($this->directory . '/main.neon');

        self::assertCount(1, $baseline->entries);
        self::assertSame('src/A.php', $baseline->entries[0]->path);
        self::assertSame('../src/A.php', $this->read($this->directory . '/split/_loader.neon')->entries[0]->path);
    }

    public function testHandWrittenItemsAreCountedAsSkipped(): void
    {
        $baseline = $this->readNeon(
            "- '#anything#'",
            "- {message: '#no count#', path: a.php}",
            '- {identifier: argument.type}',
            "- {message: '#^ok$#', count: 1, path: a.php}",
        );

        self::assertCount(1, $baseline->entries);
        self::assertSame(3, $baseline->skipped);
    }

    public function testEmptyBaseline(): void
    {
        self::assertSame([], $this->readNeon()->entries);
    }

    public function testMissingFile(): void
    {
        $this->expectException(TriageException::class);
        $this->expectExceptionMessage('does not exist');

        $this->read($this->directory . '/nope.neon');
    }

    public function testInvalidNeon(): void
    {
        file_put_contents($this->directory . '/main.neon', "a: [\n");

        $this->expectException(TriageException::class);
        $this->expectExceptionMessage('is not valid NEON');

        $this->read($this->directory . '/main.neon');
    }

    private function read(string $file): Baseline
    {
        return (new BaselineReader())->read($file);
    }

    private function readNeon(string ...$items): Baseline
    {
        $lines = array_map(static fn(string $item): string => "\t\t" . $item . "\n", $items);
        file_put_contents($this->directory . '/main.neon', "parameters:\n\tignoreErrors:\n" . implode('', $lines));

        return $this->read($this->directory . '/main.neon');
    }
}
