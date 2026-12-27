<?php

namespace Initearth\ThinkLayuiHelper\Table;

use Initearth\ThinkLayuiHelper\Config\ConfigManager;
use think\Container;
use think\facade\Request;

/**
 * Layui table 请求参数解析器
 *
 * 负责分页、排序与搜索条件解析，支持 ThinkPHP 请求上下文与 $_GET / $_POST 回退。
 */
final class QueryParser
{
    /**
     * 解析分页参数
     *
     * @param array $query   请求参数，传空数组时自动读取当前请求
     * @param array $options pageName / limitName / page / limit / maxLimit
     */
    public static function page(array $query = [], array $options = []): array
    {
        $query     = $query ?: self::query();
        $config    = ConfigManager::group('table');
        $pageName  = $options['pageName'] ?? $config['pageName'] ?? 'page';
        $limitName = $options['limitName'] ?? $config['limitName'] ?? 'limit';
        $page      = max(1, (int) ($query[$pageName] ?? $options['page'] ?? $config['page'] ?? 1));
        $limit     = (int) ($query[$limitName] ?? $options['limit'] ?? $config['limit'] ?? 10);
        $maxLimit  = max(1, (int) ($options['maxLimit'] ?? $config['maxLimit'] ?? 1000));
        $limit     = max(1, min($limit, $maxLimit));

        return [
            'page'   => $page,
            'limit'  => $limit,
            'offset' => ($page - 1) * $limit,
        ];
    }

    /**
     * 解析排序参数
     *
     * @param array $allowed 允许排序的字段白名单，为空时不限制
     * @param array $options query / fieldName / orderName / defaultField / defaultOrder
     */
    public static function sort(array $allowed = [], array $options = []): array
    {
        $query      = array_key_exists('query', $options) ? (array) $options['query'] : self::query();
        $config     = ConfigManager::group('table');
        $fieldName  = $options['fieldName'] ?? $config['fieldName'] ?? 'field';
        $orderName  = $options['orderName'] ?? $config['orderName'] ?? 'order';
        $field      = (string) ($query[$fieldName] ?? $options['defaultField'] ?? $config['defaultField'] ?? '');
        $order      = strtolower((string) ($query[$orderName] ?? $options['defaultOrder'] ?? $config['defaultOrder'] ?? ''));

        if ($field !== '' && $allowed && !in_array($field, $allowed, true)) {
            $field = '';
        }

        if (!in_array($order, ['asc', 'desc'], true) || $field === '') {
            $order = '';
        }

        return [
            'field' => $field,
            'order' => $order,
        ];
    }

    /**
     * 提取搜索参数（排除分页、排序参数）
     *
     * @param array $query   请求参数，传空数组时自动读取当前请求
     * @param array $except  需要排除的字段
     * @param array $options pageName / limitName / fieldName / orderName
     */
    public static function where(
        array $query = [],
        array $except = ['page', 'limit', 'field', 'order'],
        array $options = []
    ): array {
        $query  = $query ?: self::query();
        $config = ConfigManager::group('table');

        foreach (['pageName' => 'page', 'limitName' => 'limit', 'fieldName' => 'field', 'orderName' => 'order'] as $option => $default) {
            $name = $options[$option] ?? $config[$option] ?? $default;
            if ((string) $name !== $default) {
                $except[] = (string) $name;
            }
        }

        return array_diff_key($query, array_flip($except));
    }

    /**
     * 获取当前请求参数
     */
    public static function query(): array
    {
        if (class_exists(Request::class) && Container::getInstance()->has('request')) {
            return (array) Request::param();
        }

        return array_merge($_GET ?? [], $_POST ?? []);
    }
}
