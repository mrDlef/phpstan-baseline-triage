<?php

declare(strict_types=1);

namespace MrDlef\BaselineTriage\Analysis;

enum GroupBy: string
{
    case Cause = 'cause';
    case Identifier = 'identifier';
    case File = 'file';
}
