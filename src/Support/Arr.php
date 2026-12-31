<?php

declare(strict_types=1);

namespace Initearth\ThinkLayuiHelper\Support;

use InvalidArgumentException;

/**
 * 数组点路径与键校验工具
 */
final class Arr
{
    /** 按点路径写入嵌套数组，如 rows.item */
    public static function set(array &$array, string $path, mixed $value): void
    {
        $segments = self::segments($path);
        $cursor   = &$array;
        $last     = array_pop($segments);

        foreach ($segments as $segment) {
            if (!isset($cursor[$segment]) || !is_array($cursor[$segment])) {
                $cursor[$segment] = [];
            }
            $cursor = &$cursor[$segment];
        }

        $cursor[$last] = $value;
    }

    /** @return list<string> */
    public static function segments(string $path): array
    {
        if ($path === '' || str_starts_with($path, '.') || str_ends_with($path, '.')) {
            throw new InvalidArgumentException("Invalid path: {$path}");
        }

        $segments = explode('.', $path);
        foreach ($segments as $segment) {
            if (preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/', $segment) !== 1) {
                throw new InvalidArgumentException("Invalid path segment in: {$path}");
            }
        }

        return $segments;
    }

    public static function assertKnownKeys(array $config, array $allowed, string $label): void
    {
        $unknown = array_diff(array_keys($config), $allowed);
        if ($unknown !== []) {
            throw new InvalidArgumentException("Unknown {$label} key(s): " . implode(', ', $unknown));
        }
    }

    /** @param list<?string> $keys */
    public static function assertDistinctKeys(array $keys, string $label): void
    {
        $active = array_filter($keys, static fn (?string $key): bool => $key !== null && $key !== '');
        $unique = array_unique($active);
        if (count($active) !== count($unique)) {
            $duplicates = array_values(array_diff_assoc($active, $unique));
            throw new InvalidArgumentException("Duplicate {$label} key(s): " . implode(', ', $duplicates));
        }
    }
}
