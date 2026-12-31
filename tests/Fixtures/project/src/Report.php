<?php

namespace Fixture;

final class Report
{
    private string $title = '';

    public function render(Shape $shape): string
    {
        $this->title = 12;

        return $shape->name() . $shape->name() . $this->title;
    }

    public function total(): int
    {
        return 'none';
    }
}
