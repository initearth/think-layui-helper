<?php

declare(strict_types=1);

/**
 * 测试引导：加载 Composer 自动加载并初始化 ThinkPHP 配置容器
 */

$autoload = dirname(__DIR__) . '/vendor/autoload.php';
if (is_file($autoload)) {
    require_once $autoload;
} else {
    spl_autoload_register(static function (string $class): void {
        $prefix = 'Initearth\\ThinkLayuiHelper\\';
        if (!str_starts_with($class, $prefix)) {
            return;
        }
        $path = dirname(__DIR__) . '/src/' . str_replace('\\', '/', substr($class, strlen($prefix))) . '.php';
        if (is_file($path)) {
            require_once $path;
        }
    });
}

$app = new \think\App(dirname(__DIR__));
$config = new \think\Config($app->getConfigPath());
$config->load('layui_helper', 'layui_helper');
$app->instance('config', $config);
