<?php

declare(strict_types=1);

namespace MrDlef\BaselineTriage\Command;

use MrDlef\BaselineTriage\Analysis\Analyzer;
use MrDlef\BaselineTriage\Analysis\GroupBy;
use MrDlef\BaselineTriage\Analysis\SortBy;
use MrDlef\BaselineTriage\Baseline\BaselineReader;
use MrDlef\BaselineTriage\Output\JsonRenderer;
use MrDlef\BaselineTriage\Output\TableRenderer;
use MrDlef\BaselineTriage\Scoring\ProfileLoader;
use MrDlef\BaselineTriage\TriageException;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Formatter\OutputFormatter;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\ConsoleOutputInterface;
use Symfony\Component\Console\Output\OutputInterface;

final class TriageCommand extends Command
{
    public const NAME = 'triage';

    public const DEFAULT_CONFIG = 'phpstan-baseline-triage.neon';

    private const FORMATS = ['table', 'json'];

    public function __construct()
    {
        parent::__construct(self::NAME);
    }

    protected function configure(): void
    {
        $this
            ->setDescription('Ranks the errors of a PHPStan baseline by what to fix first')
            ->addArgument('baseline', InputArgument::OPTIONAL, 'NEON or PHP baseline (a PHP one is executed)', 'phpstan-baseline.neon')
            ->addOption('config', 'c', InputOption::VALUE_REQUIRED, sprintf('Scoring configuration, defaults to %s when it exists', self::DEFAULT_CONFIG))
            ->addOption('group-by', 'g', InputOption::VALUE_REQUIRED, self::values(GroupBy::cases()), GroupBy::Cause->value)
            ->addOption('sort', 's', InputOption::VALUE_REQUIRED, self::values(SortBy::cases()), SortBy::Priority->value)
            ->addOption('identifier', 'i', InputOption::VALUE_REQUIRED, 'Only these identifiers, e.g. "missingType.*"')
            ->addOption('path', 'p', InputOption::VALUE_REQUIRED, 'Only these files, e.g. "src/Billing/*"')
            ->addOption('limit', 'l', InputOption::VALUE_REQUIRED, 'Number of rows, 0 for all', '20')
            ->addOption('format', 'f', InputOption::VALUE_REQUIRED, implode(', ', self::FORMATS), 'table');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        try {
            $groupBy = GroupBy::tryFrom(self::option($input, 'group-by') ?? '')
                ?? throw self::invalid('group-by', self::values(GroupBy::cases()));
            $sortBy = SortBy::tryFrom(self::option($input, 'sort') ?? '')
                ?? throw self::invalid('sort', self::values(SortBy::cases()));
            $format = self::option($input, 'format');
            if (!in_array($format, self::FORMATS, true)) {
                throw self::invalid('format', implode(', ', self::FORMATS));
            }
            $limit = self::option($input, 'limit') ?? '';
            if (!ctype_digit($limit)) {
                throw self::invalid('limit', 'a positive integer or 0');
            }
            $config = self::option($input, 'config') ?? (is_file(self::DEFAULT_CONFIG) ? self::DEFAULT_CONFIG : null);
            $file = $input->getArgument('baseline');

            $report = (new Analyzer((new ProfileLoader())->load($config)))->analyze(
                (new BaselineReader())->read(is_string($file) ? $file : ''),
                $groupBy,
                $sortBy,
                self::option($input, 'identifier'),
                self::option($input, 'path'),
            );
        } catch (TriageException $e) {
            $errors = $output instanceof ConsoleOutputInterface ? $output->getErrorOutput() : $output;
            $errors->writeln('<error>' . OutputFormatter::escape($e->getMessage()) . '</error>');

            return self::FAILURE;
        }

        $rows = $limit === '0' ? $report->rows : array_slice($report->rows, 0, (int) $limit);
        if ($format === 'json') {
            $output->writeln((new JsonRenderer())->render($report, $rows), OutputInterface::OUTPUT_RAW);
        } else {
            (new TableRenderer())->render($report, $rows, $groupBy, $output);
        }

        return self::SUCCESS;
    }

    private static function option(InputInterface $input, string $name): ?string
    {
        $value = $input->getOption($name);

        return is_string($value) ? $value : null;
    }

    private static function invalid(string $option, string $expected): TriageException
    {
        return new TriageException(sprintf('Invalid --%s, expected: %s.', $option, $expected));
    }

    /**
     * @param array<\BackedEnum> $cases
     */
    private static function values(array $cases): string
    {
        return implode(', ', array_map(static fn (\BackedEnum $case): string => (string) $case->value, $cases));
    }
}
