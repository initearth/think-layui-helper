<?php

declare(strict_types=1);

namespace Initearth\ThinkLayuiHelper\Layui;

use Initearth\ThinkLayuiHelper\Dropdown\DropdownItems;
use Initearth\ThinkLayuiHelper\Dropdown\DropdownOptions;
use Initearth\ThinkLayuiHelper\Dropdown\DropdownRenderer;

/**
 * Layui 2 dropdown 下拉菜单组件工具门面（配置来自 layui_helper.layui_dropdown）
 */
final class LayuiDropdown
{
    public static function options(array $options = []): DropdownOptions
    {
        return DropdownOptions::fromApp($options);
    }

    /** 生成 dropdown.render 配置数组；JS 表达式以占位字符串表示，由 script() 还原 */
    public static function config(array $options = []): array
    {
        return DropdownRenderer::config(self::options($options));
    }

    /** 生成完整的 layui.use(function () { dropdown.render(...) }) 调用片段 */
    public static function script(array $options = []): string
    {
        return DropdownRenderer::script(self::options($options));
    }

    /** 输出可直接嵌入 HTML 的 dropdown.render 配置 JSON（不含 JS 表达式） */
    public static function configJson(array $options = []): string
    {
        return DropdownRenderer::json(self::options($options));
    }

    /** 输出带 lay-options 属性 JSON 的触发元素 HTML（可配合 script() 绑定 elem） */
    public static function html(array $options = [], array $htmlOptions = []): string
    {
        return DropdownRenderer::html(self::options($options), $htmlOptions);
    }

    /** 规范化下拉菜单 data 项（支持无限层级 child 与 disabledIds） */
    public static function items(array $items = [], array $disabledIds = []): array
    {
        return DropdownItems::normalize($items, $disabledIds);
    }

    /** 将扁平 id/pid 行数据转换为 dropdown 的 data 结构 */
    public static function data(iterable $rows = [], array $options = [], array $disabledIds = []): array
    {
        return DropdownItems::fromRows($rows, $options, $disabledIds);
    }
}
