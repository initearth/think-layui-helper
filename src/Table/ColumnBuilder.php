<?php

namespace Initearth\ThinkLayuiHelper\Table;

/**
 * Layui table 列配置构建器
 */
final class ColumnBuilder
{
    /**
     * 生成单个列配置
     */
    public static function column(string $field, string $title = '', array $options = []): array
    {
        $column = ['field' => $field];
        if ($title !== '') {
            $column['title'] = $title;
        }

        $column = array_merge($column, $options);

        if (!isset($column['title'])) {
            $column['title'] = $field;
        }

        return $column;
    }

    /**
     * 生成 cols 二维列配置
     *
     * @param array $columns  支持字符串简写、列数组、多级表头 children
     * @param array $defaults 列默认属性
     */
    public static function columns(array $columns, array $defaults = []): array
    {
        if ($columns && !self::isList($columns)) {
            $columns = [$columns];
        }

        return [self::normalizeRow($columns, $defaults)];
    }

    /**
     * 判断数组是否为索引列表
     */
    public static function isList(array $array): bool
    {
        return $array === [] || array_keys($array) === range(0, count($array) - 1);
    }

    /**
     * 规范化一行列配置
     */
    public static function normalizeRow(array $columns, array $defaults = []): array
    {
        $row = [];

        foreach ($columns as $column) {
            if (is_string($column)) {
                $column = ['field' => $column];
            }
            $row[] = self::normalizeColumn((array) $column, $defaults);
        }

        return $row;
    }

    /**
     * 规范化单个列配置（含多级表头）
     */
    public static function normalizeColumn(array $column, array $defaults = []): array
    {
        $column = array_merge($defaults, $column);

        if (!empty($column['children'])) {
            $children = [];
            foreach ($column['children'] as $child) {
                $children[] = self::normalizeColumn((array) $child, $defaults);
            }
            $column['children'] = $children;

            return $column;
        }

        $type = $column['type'] ?? '';
        if (in_array($type, ['checkbox', 'radio', 'numbers', 'space'], true)) {
            return $column;
        }

        if (!isset($column['title']) && isset($column['field'])) {
            $column['title'] = $column['field'];
        }

        return $column;
    }
}
