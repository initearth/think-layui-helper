<?php

namespace Initearth\ThinkLayuiHelper;

use Initearth\ThinkLayuiHelper\Config\ConfigManager;
use think\Service as ThinkService;

/**
 * ThinkPHP 服务：合并包默认配置，应用 config/layui_helper.php 优先
 */
class Service extends ThinkService
{
    public function register(): void
    {
        $config = ConfigManager::merge((array) $this->app->config->get(ConfigManager::KEY, []));

        $this->app->config->set($config, ConfigManager::KEY);
    }
}
