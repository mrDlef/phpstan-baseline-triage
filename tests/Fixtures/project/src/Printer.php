<?php

namespace Fixture;

final class Printer
{
    public function print(Shape $shape, array $options): MissingDocument
    {
        if (is_string($shape->name())) {
            echo $undefined;
        }
        strlen(12);

        return new MissingDocument($shape->name());
    }
}
