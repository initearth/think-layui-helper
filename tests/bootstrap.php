<?php

/**
 * 测试引导：优先使用 Composer 自动加载，否则注册本包 PSR-4 自动加载器
 */

$autoload = dirname(__DIR__) . '/vendor/autoload.php';
if (is_file($autoload)) {
    require_once $autoload;
    return;
}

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
