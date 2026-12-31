<?php

declare(strict_types=1);

namespace MrDlef\BaselineTriage\Analysis;

enum SortBy: string
{
    case Priority = 'priority';
    case Severity = 'severity';
    case Occurrences = 'occurrences';
    case Effort = 'effort';
}
