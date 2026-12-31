<?php

declare(strict_types=1);

namespace MrDlef\BaselineTriage\Cause;

final class CauseKey
{
    public function __construct(
        public readonly string $identifier,
        public readonly string $label,
        public readonly FixScope $scope,
    ) {
    }

    public function id(): string
    {
        return $this->identifier . "\0" . $this->label;
    }
}
