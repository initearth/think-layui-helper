<?php

declare(strict_types=1);

namespace Initearth\ThinkLayuiHelper\Layui;

use Initearth\ThinkLayuiHelper\Page\PageOptions;
use Initearth\ThinkLayuiHelper\Page\PageRenderer;
use Initearth\ThinkLayuiHelper\Page\PageUrl;
use Initearth\ThinkLayuiHelper\Support\Html;
use JsonException;

/**
 * Layui 2 laypage 分页组件工具门面（全部方法为静态方法，配置来自 layui_helper.layui_page）
 */
final class LayuiPage
{
    public static function options(array $options = []): PageOptions
    {
        return PageOptions::fromApp($options);
    }

    /** 生成 laypage.render 配置数组 */
    public static function config(array $options = []): array
    {
        return PageRenderer::config(self::options($options));
    }

    /** 输出可直接嵌入 HTML 的 laypage.render 配置 JSON（动态跳转需使用 script()） */
    public static function configJson(array $options = []): string
    {
        $config = self::config($options);
        unset($config['jump']);

        return Html::json($config);
    }

    /** 生成完整的 layui.use('laypage', ...) 调用片段 */
    public static function script(array $options = []): string
    {
        return PageRenderer::script(self::options($options));
    }

    /** 生成不依赖 JS 的静态分页 HTML（使用自定义分页地址） */
    public static function links(array $options = []): string
    {
        return PageRenderer::links(self::options($options));
    }

    /** 按自定义地址模板解析指定页码的 URL */
    public static function url(int $page, array $options = []): string
    {
        return PageUrl::resolve(self::options($options), $page);
    }
}
