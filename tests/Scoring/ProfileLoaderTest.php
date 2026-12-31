<?php

declare(strict_types=1);

namespace MrDlef\BaselineTriage\Tests\Scoring;

use MrDlef\BaselineTriage\Scoring\ProfileLoader;
use MrDlef\BaselineTriage\TriageException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class ProfileLoaderTest extends TestCase
{
    private string $file;

    protected function setUp(): void
    {
        $this->file = (string) tempnam(sys_get_temp_dir(), 'triage');
    }

    protected function tearDown(): void
    {
        unlink($this->file);
    }

    public function testDefaults(): void
    {
        $profile = (new ProfileLoader())->load();

        self::assertSame(5, $profile->score('class.notFound')->severity);
        self::assertSame(1, $profile->score('missingType.return')->severity);
        self::assertFalse($profile->score('acme.customRule')->known);
        self::assertSame(1.0, $profile->weight('src/A.php'));
        self::assertSame(0.3, $profile->weight('tests/ATest.php'));
        self::assertSame(1.0, $profile->weight('src/latests/A.php'));
        self::assertFalse($profile->excludes('vendor/a.php'));
    }

    public function testCustomConfigurationWinsOverDefaults(): void
    {
        file_put_contents($this->file, <<<'NEON'
            identifiers:
                'method.*': {severity: 1, effort: 5}
                acme.customRule: {severity: 5, effort: 1}
            paths:
                'tests/Critical/*': 2
            exclude:
                - 'library/Zend/*'
            NEON);
        $profile = (new ProfileLoader())->load($this->file);

        self::assertSame(1, $profile->score('method.notFound')->severity, 'a custom pattern beats an exact default');
        self::assertSame(5, $profile->score('class.notFound')->severity);
        self::assertTrue($profile->score('acme.customRule')->known);
        self::assertSame(2.0, $profile->weight('tests/Critical/ATest.php'));
        self::assertSame(0.3, $profile->weight('tests/ATest.php'));
        self::assertTrue($profile->excludes('library/Zend/Pdf/Page.php'));
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function invalidConfigurations(): iterable
    {
        yield 'unknown key' => ['excludes: []', 'Unknown key "excludes"'];
        yield 'out of range' => ['identifiers: {a.b: {severity: 6, effort: 1}}', 'integers from 1 to 5'];
        yield 'missing effort' => ['identifiers: {a.b: {severity: 1}}', 'integers from 1 to 5'];
        yield 'negative weight' => ['paths: {src: -1}', 'must be a positive number'];
        yield 'syntax' => ['a: [', 'is not valid NEON'];
    }

    #[DataProvider('invalidConfigurations')]
    public function testInvalidConfiguration(string $neon, string $message): void
    {
        file_put_contents($this->file, $neon);

        $this->expectException(TriageException::class);
        $this->expectExceptionMessage($message);

        (new ProfileLoader())->load($this->file);
    }
}
