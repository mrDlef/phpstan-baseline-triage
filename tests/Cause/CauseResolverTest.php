<?php

declare(strict_types=1);

namespace MrDlef\BaselineTriage\Tests\Cause;

use MrDlef\BaselineTriage\Baseline\Entry;
use MrDlef\BaselineTriage\Cause\CauseResolver;
use MrDlef\BaselineTriage\Cause\FixScope;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class CauseResolverTest extends TestCase
{
    /**
     * @return iterable<string, array{string, string, FixScope}>
     */
    public static function messages(): iterable
    {
        $single = FixScope::Single;
        $each = FixScope::PerOccurrence;

        yield 'method' => ['Call to an undefined method A\B::c().', 'A\B::c()', $single];
        yield 'static method' => ['Call to an undefined static method A::c().', 'A::c()', $single];
        yield 'property' => ['Access to an undefined property A|B::$c.', 'A|B::$c', $single];
        yield 'constant' => ['Access to undefined constant A::C.', 'A::C', $single];
        yield 'instantiation' => ['Instantiated class A\B not found.', 'A\B', $single];
        yield 'call on unknown class' => ['Call to method c() on an unknown class A\B.', 'A\B', $single];
        yield 'property type' => ['Property C::$d has unknown class A\B as its type.', 'A\B', $single];
        yield 'parameter type' => ['Parameter $c of method D::e() has invalid type A\B.', 'A\B', $single];
        yield 'return type' => ['Method D::e() has invalid return type A\B.', 'A\B', $single];
        yield 'function' => ['Function dd not found.', 'dd', $single];
        yield 'signature' => [
            'Return type (string) of method B::c() should be compatible with return type (int) of method A::c()',
            'A::c()',
            $single,
        ];
        yield 'argument' => ['Parameter #1 $a of method B::c() expects int, string given.', 'Parameter #1 $a of method B::c()', $each];
        yield 'returned value' => ['Method A::b() should return int but returns string.', 'A::b()', $each];
        yield 'assignment' => ['Property A::$b (int) does not accept string.', 'A::$b', $each];
        yield 'argument count' => ['Method A::b() invoked with 1 parameter, 2 required.', 'A::b()', $each];
        yield 'no symbol' => ['If condition is always true.', 'src/File.php', $each];
    }

    #[DataProvider('messages')]
    public function testResolve(string $message, string $label, FixScope $scope): void
    {
        $key = (new CauseResolver())->resolve(new Entry($message, 'some.identifier', 1, 'src/File.php'));

        self::assertSame($label, $key->label);
        self::assertSame($scope, $key->scope);
        self::assertSame('some.identifier', $key->identifier);
    }

    public function testEntryWithoutIdentifier(): void
    {
        $key = (new CauseResolver())->resolve(new Entry('Anything.', null, 1, 'a.php'));

        self::assertSame(CauseResolver::NO_IDENTIFIER, $key->identifier);
    }
}
