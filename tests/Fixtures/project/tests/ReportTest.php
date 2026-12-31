<?php

namespace Fixture\Tests;

use Fixture\Report;

final class ReportTest
{
    public function testTotal(Report $report): void
    {
        if ($report instanceof Report) {
            strlen(3);
        }
        echo $undefined;
    }
}
