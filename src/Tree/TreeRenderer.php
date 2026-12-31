<?php

declare(strict_types=1);

namespace Initearth\ThinkLayuiHelper\Tree;

use Initearth\ThinkLayuiHelper\Support\Html;

/**
 * Layui 2 tree 组件 HTML 容器、render 配置 JSON 与脚本渲染
 */
final class TreeRenderer
{
    public const JS_PREFIX = '__LAYUI_TREE_JS__';

    public static function html(TreeRenderOptions $options): string
    {
        $class = 'layui-tree' . ($options->class !== '' ? ' ' . $options->class : '');
        $html  = '<div id="' . Html::escape($options->elem) . '" class="' . Html::escape($class) . '"';
        if ($options->style !== null) {
            $html .= ' style="' . Html::escape($options->style) . '"';
        }

        return $html . "></div>\n";
    }

    /** @param list<array<string, mixed>> $data @return array<string, mixed> */
    public static function config(TreeRenderOptions $options, array $data): array
    {
        $config = [
            'elem'            => '#' . $options->elem,
            'data'            => $data,
            'showCheckbox'    => $options->showCheckbox,
            'edit'            => $options->edit,
            'accordion'       => $options->accordion,
            'onlyIconControl' => $options->onlyIconControl,
            'isJump'          => $options->isJump,
            'showLine'        => $options->showLine,
        ];

        foreach (['id' => $options->id, 'customName' => $options->customName,
            'text' => $options->text] as $key => $value) {
            if ($value !== null && $value !== []) {
                $config[$key] = $value;
            }
        }

        foreach (['click' => $options->click, 'oncheck' => $options->oncheck,
            'operate' => $options->operate] as $key => $expression) {
            if ($expression !== null) {
                $config[$key] = Html::jsPlaceholder($expression, self::JS_PREFIX);
            }
        }

        return $config;
    }

    /** 输出可直接嵌入 HTML 的纯 JSON（不含 JS 回调占位符） */
    public static function json(TreeRenderOptions $options, array $data): string
    {
        return Html::json(self::jsonSafe(self::config($options, $data)));
    }

    public static function script(TreeRenderOptions $options, array $data): string
    {
        $json = Html::restoreJs(Html::json(self::config($options, $data)), self::JS_PREFIX);

        return "layui.use('tree', function () {\n"
            . "  var tree = layui.tree;\n"
            . "  tree.render({$json});\n"
            . '});';
    }

    /** @param array<string, mixed> $config @return array<string, mixed> */
    private static function jsonSafe(array $config): array
    {
        foreach ($config as $key => $value) {
            if (Html::isJsPlaceholder($value, self::JS_PREFIX)) {
                unset($config[$key]);
            }
        }

        return $config;
    }
}
