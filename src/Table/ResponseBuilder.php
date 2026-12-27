<?php

namespace Initearth\ThinkLayuiHelper\Table;

use Initearth\ThinkLayuiHelper\Config\ConfigManager;

/**
 * Layui table 异步数据响应构建器
 */
final class ResponseBuilder
{
    /** Layui table 默认异步数据字段 */
    public const DEFAULT_RESPONSE = [
        'statusName' => 'code',
        'statusCode' => 0,
        'msgName'    => 'msg',
        'countName'  => 'count',
        'dataName'   => 'data',
    ];

    /**
     * 生成 table 异步数据响应
     *
     * @param mixed    $data    数组、Collection、ThinkPHP 分页对象
     * @param int|null $count   总条数，不传时自动计算
     * @param array    $options statusName / statusCode / msgName / countName / dataName / msg
     */
    public static function response($data = [], ?int $count = null, array $options = []): array
    {
        $opt = self::options($options);
        $items = self::normalizeData($data, $count);

        return [
            $opt['statusName'] => $opt['statusCode'],
            $opt['msgName']    => $opt['msg'] ?? '',
            $opt['countName']  => (int) $count,
            $opt['dataName']   => $items,
        ];
    }

    /**
     * 生成 table 错误响应
     */
    public static function error(string $msg = '操作失败', int $code = 1, array $options = []): array
    {
        $opt = self::options($options);

        return [
            $opt['statusName'] => $code,
            $opt['msgName']    => $msg,
        ];
    }

    /**
     * 合并默认字段、应用配置与调用参数
     */
    private static function options(array $options): array
    {
        $keys = array_merge(array_keys(self::DEFAULT_RESPONSE), ['msg']);

        return array_merge(
            self::DEFAULT_RESPONSE,
            ['msg' => ''],
            array_intersect_key(ConfigManager::group('table'), array_flip($keys)),
            $options
        );
    }

    /**
     * 将分页对象、Collection、模型集合等统一转换为数组列表
     *
     * @param mixed    $data
     * @param int|null $count
     */
    private static function normalizeData($data, ?int &$count): array
    {
        if (is_object($data)) {
            if (method_exists($data, 'total') && method_exists($data, 'items')) {
                $count = $count ?? (int) $data->total();
                $data  = $data->items();
            } elseif (method_exists($data, 'toArray')) {
                $data = $data->toArray();
            }
        }

        if ($data instanceof \Traversable) {
            $data = iterator_to_array($data);
        }

        if (!is_array($data)) {
            $data = (array) $data;
        }

        if (is_null($count)) {
            $count = count($data);
        }

        $items = [];
        foreach (array_values($data) as $item) {
            $items[] = is_object($item) && method_exists($item, 'toArray') ? $item->toArray() : $item;
        }

        return $items;
    }
}
