<?php

declare(strict_types=1);

namespace Initearth\ThinkLayuiHelper\Table;

use Initearth\ThinkLayuiHelper\Config\TableConfig;
use InvalidArgumentException;
use RuntimeException;
use think\Container;

/**
 * Layui table 请求参数解析器
 */
final class QueryParser
{
    /** @return array{page: int, limit: int, offset: int} */
    public static function page(TableConfig $config, ?array $query = null): array
    {
        $query = $query ?? self::requestQuery();
        $page  = self::intParam($query[$config->pageName] ?? $config->page, 'page');
        $limit = min(self::intParam($query[$config->limitName] ?? $config->limit, 'limit'), $config->maxLimit);

        return [
            'page'   => $page,
            'limit'  => $limit,
            'offset' => ($page - 1) * $limit,
        ];
    }

    /** @return array{field: string, order: string} */
    public static function sort(TableConfig $config, array $allowed = [], ?array $query = null): array
    {
        $query = $query ?? self::requestQuery();
        $field = $query[$config->fieldName] ?? $config->defaultField;
        $order = $query[$config->orderName] ?? $config->defaultOrder;
        if (!is_string($field) || !is_string($order)) {
            throw new InvalidArgumentException('Table sort field and order must be strings.');
        }
        $order = strtolower($order);

        if (
            $field === ''
            || !in_array($order, ['asc', 'desc'], true)
            || ($allowed !== [] && !in_array($field, $allowed, true))
        ) {
            return ['field' => '', 'order' => ''];
        }

        return ['field' => $field, 'order' => $order];
    }

    /** 提取搜索参数：排除自定义参数名与额外排除字段后返回 */
    public static function where(TableConfig $config, array $except = [], ?array $query = null): array
    {
        $excluded = array_merge($except, [
            $config->pageName,
            $config->limitName,
            $config->fieldName,
            $config->orderName,
        ]);

        return array_diff_key($query ?? self::requestQuery(), array_flip($excluded));
    }

    private static function intParam(mixed $value, string $name): int
    {
        if (is_int($value)) {
            return max(1, $value);
        }
        if (is_string($value) && preg_match('/^[0-9]+$/', $value) === 1) {
            return max(1, (int) $value);
        }

        throw new InvalidArgumentException("Table {$name} must be a non-negative integer.");
    }

    private static function requestQuery(): array
    {
        $container = Container::getInstance();
        if (!$container->has('request')) {
            throw new RuntimeException('No ThinkPHP request bound; pass $query explicitly.');
        }

        return (array) $container->make('request')->param();
    }
}
