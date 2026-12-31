<?php

declare(strict_types=1);

namespace Initearth\ThinkLayuiHelper\Support;

use InvalidArgumentException;

/**
 * 配置与选项的严格值校验（拒绝隐式类型转换，避免 'false' 被当作 true 等问题）
 */
final class Values
{
    public static function string(mixed $value, string $label, bool $nullable = false): ?string
    {
        if ($value === null && $nullable) {
            return null;
        }
        if (!is_string($value)) {
            throw new InvalidArgumentException("{$label} must be a string" . ($nullable ? ' or null.' : '.'));
        }

        return $value;
    }

    public static function bool(mixed $value, string $label): bool
    {
        if (!is_bool($value)) {
            throw new InvalidArgumentException("{$label} must be a boolean.");
        }

        return $value;
    }

    public static function int(mixed $value, string $label): int
    {
        if (!is_int($value)) {
            throw new InvalidArgumentException("{$label} must be an integer.");
        }

        return $value;
    }

    /** @return list<string> */
    public static function idList(mixed $value, string $label): array
    {
        $ids = [];
        foreach (self::idArray($value, $label) as $id) {
            $ids[] = (string) $id;
        }

        return $ids;
    }

    /** @return int|string|array<int|string>|null */
    public static function idOrList(mixed $value, string $label): int|string|array|null
    {
        if ($value === null) {
            return null;
        }
        if (is_int($value) || (is_string($value) && $value !== '')) {
            return $value;
        }

        return self::idArray($value, $label);
    }

    /** @return list<int|string> */
    private static function idArray(mixed $value, string $label): array
    {
        if (!is_array($value) || !array_is_list($value)) {
            throw new InvalidArgumentException("{$label} must be a list of non-empty int or string ids.");
        }

        foreach ($value as $id) {
            if (!(is_int($id) || (is_string($id) && $id !== ''))) {
                throw new InvalidArgumentException("{$label} must contain only non-empty int or string ids.");
            }
        }

        return $value;
    }
}
