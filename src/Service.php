<?php

declare(strict_types=1);

namespace Initearth\ThinkLayuiHelper;

use think\Service as ThinkService;

/**
 * ThinkPHP 服务：用包默认配置补齐应用配置中缺失的键
 */
final class Service extends ThinkService
{
    public function register(): void
    {
        $defaults = require dirname(__DIR__) . '/config/layui_helper.php';
        $current  = (array) $this->app->config->get('layui_helper', []);

        $this->app->config->set(array_replace_recursive($defaults, $current), 'layui_helper');
    }
}
