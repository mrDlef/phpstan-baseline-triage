<?php

declare(strict_types=1);

namespace MrDlef\BaselineTriage\Baseline;

final class Entry
{
    public function __construct(
        public readonly string $message,
        public readonly ?string $identifier,
        public readonly int $count,
        public readonly string $path,
    ) {
    }
}
