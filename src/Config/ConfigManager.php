<?php

namespace Initearth\ThinkLayuiHelper\Config;

use think\Container;
use think\facade\Config;

/**
 * layui_helper 配置读取与合并
 *
 * 统一处理 ThinkPHP 配置上下文、分组配置和旧版扁平配置兼容。
 */
final class ConfigManager
{
    public const KEY = 'layui_helper';

    /** 旧版扁平 tree 配置字段 */
    private const LEGACY_TREE_KEYS = ['id', 'pid', 'title', 'children'];

    /** 旧版扁平 table 配置字段 */
    private const LEGACY_TABLE_KEYS = [
        'statusName', 'statusCode', 'msgName', 'msg', 'countName', 'dataName',
        'pageName', 'limitName', 'page', 'limit', 'maxLimit',
        'fieldName', 'orderName', 'defaultField', 'defaultOrder',
    ];

    /**
     * 包默认配置
     */
    public static function defaults(): array
    {
        return require dirname(__DIR__, 2) . '/config/layui_helper.php';
    }

    /**
     * 读取应用中的原始配置；无 ThinkPHP 容器时返回空数组
     */
    public static function raw(): array
    {
        if (!class_exists(Config::class) || !Container::getInstance()->has('config')) {
            return [];
        }

        return (array) Config::get(self::KEY, []);
    }

    /**
     * 读取指定组件分组，兼容旧版扁平写法
     */
    public static function group(string $group): array
    {
        $raw = self::raw();

        if (isset($raw[$group]) && is_array($raw[$group])) {
            return $raw[$group];
        }

        $keys = $group === 'tree' ? self::LEGACY_TREE_KEYS : self::LEGACY_TABLE_KEYS;

        return array_intersect_key($raw, array_flip($keys));
    }

    /**
     * 将应用配置与包默认配置合并，供 Service 注册使用
     */
    public static function merge(array $current): array
    {
        $default = self::defaults();
        $config  = array_merge($default, $current);

        foreach (['tree', 'table'] as $group) {
            $config[$group] = array_merge(
                $default[$group],
                isset($current[$group]) && is_array($current[$group]) ? $current[$group] : []
            );
        }

        // 兼容旧版扁平 tree 配置
        $legacy = array_intersect_key($current, array_flip(self::LEGACY_TREE_KEYS));
        if ($legacy && !isset($current['tree'])) {
            $config['tree'] = array_merge($config['tree'], $legacy);
        }

        return $config;
    }
}
