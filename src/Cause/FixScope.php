<?php

declare(strict_types=1);

namespace MrDlef\BaselineTriage\Cause;

enum FixScope: string
{
    /** One change, usually where the symbol is declared, clears every occurrence. */
    case Single = 'single';

    /** Every occurrence needs its own change. */
    case PerOccurrence = 'per-occurrence';
}
