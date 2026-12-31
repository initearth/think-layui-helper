<?php

declare(strict_types=1);

namespace Initearth\ThinkLayuiHelper\Config;

use think\Container;

/**
 * 读取 layui_helper 中指定组件的配置段，并支持调用时选项覆盖
 */
final class ComponentConfig
{
    public static function section(string $name, array $overrides = []): array
    {
        $container = Container::getInstance();
        $config    = $container->has('config')
            ? (array) $container->make('config')->get('layui_helper.' . $name, [])
            : [];

        return array_replace($config, $overrides);
    }
}
