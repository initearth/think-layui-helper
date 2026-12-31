<?php

declare(strict_types=1);

/**
 * 轻量断言工具，无需第三方测试框架
 */
final class TestCase
{
    private static int $passed = 0;

    /** @var list<string> */
    private static array $failures = [];

    public static function same(string $name, mixed $actual, mixed $expected): void
    {
        if ($actual === $expected) {
            self::pass($name);
            return;
        }
        self::fail($name, 'expected ' . var_export($expected, true) . ', got ' . var_export($actual, true));
    }

    public static function true(string $name, mixed $actual): void
    {
        self::same($name, $actual === true, true);
    }

    public static function contains(string $name, string $haystack, string $needle): void
    {
        self::true($name, str_contains($haystack, $needle));
    }

    public static function notContains(string $name, string $haystack, string $needle): void
    {
        self::same($name, str_contains($haystack, $needle), false);
    }

    public static function throws(string $name, string $exception, callable $callback): void
    {
        try {
            $callback();
        } catch (Throwable $e) {
            self::same($name, $e instanceof $exception, true);
            return;
        }
        self::fail($name, "expected {$exception}, no exception thrown");
    }

    private static function pass(string $name): void
    {
        self::$passed++;
        echo "PASS {$name}\n";
    }

    private static function fail(string $name, string $detail): void
    {
        self::$failures[] = $name;
        echo "FAIL {$name}\n  {$detail}\n";
    }

    public static function finish(): never
    {
        $count = count(self::$failures);
        echo $count === 0
            ? "\nALL PASSED (" . self::$passed . " assertions)\n"
            : "\n{$count} FAILED / " . self::$passed . " passed\n";

        exit($count === 0 ? 0 : 1);
    }
}
