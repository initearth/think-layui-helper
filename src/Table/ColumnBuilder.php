<?php

declare(strict_types=1);

namespace Initearth\ThinkLayuiHelper\Table;

use InvalidArgumentException;

/**
 * Layui table 列配置构建器
 */
final class ColumnBuilder
{
    public static function column(string $field, string $title = '', array $options = []): array
    {
        return array_replace(
            ['field' => $field, 'title' => $title !== '' ? $title : $field],
            $options
        );
    }

    /** 将一列或多列规范化为单行 cols：[[...]] */
    public static function columns(array $columns, array $defaults = []): array
    {
        if ($columns === []) {
            return [];
        }
        if (!array_is_list($columns)) {
            $columns = [$columns];
        }

        return [self::normalizeRow($columns, $defaults)];
    }

    /** 规范化多行表头 cols */
    public static function rows(array $rows, array $defaults = []): array
    {
        return array_map(
            fn (array $row): array => self::normalizeRow(array_is_list($row) ? $row : [$row], $defaults),
            $rows
        );
    }

    /** 规范化 cols：支持单列、单行、多行表头 */
    public static function cols(array $cols, array $defaults = []): array
    {
        if ($cols === []) {
            return [];
        }
        if (!array_is_list($cols)) {
            return [[self::normalizeColumn($cols, $defaults)]];
        }
        $first = $cols[0];
        if (is_array($first) && array_is_list($first)) {
            return self::rows($cols, $defaults);
        }

        return [self::normalizeRow($cols, $defaults)];
    }

    public static function normalizeRow(array $columns, array $defaults = []): array
    {
        $row = [];
        foreach ($columns as $column) {
            if (is_string($column)) {
                $column = ['field' => $column];
            }
            if (!is_array($column)) {
                throw new InvalidArgumentException('Table column must be a string or an array.');
            }
            $row[] = self::normalizeColumn($column, $defaults);
        }

        return $row;
    }

    public static function normalizeColumn(array $column, array $defaults = []): array
    {
        $column = array_replace($defaults, $column);

        if (!empty($column['children']) && is_array($column['children'])) {
            $column['children'] = self::normalizeRow($column['children'], $defaults);

            return $column;
        }

        if (in_array($column['type'] ?? '', ['checkbox', 'radio', 'numbers', 'space'], true)) {
            return $column;
        }

        $column['title'] ??= $column['field'] ?? '';

        return $column;
    }
}
