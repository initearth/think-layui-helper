<?php

declare(strict_types=1);

namespace Initearth\ThinkLayuiHelper\Tree;

use Initearth\ThinkLayuiHelper\Table\ColumnBuilder;
use Initearth\ThinkLayuiHelper\Support\Html;

/**
 * Layui 2 treeTable 组件 HTML 容器、render 配置 JSON 与脚本渲染
 */
final class TreeTableRenderer
{
    public const JS_PREFIX = '__LAYUI_TREE_TABLE_JS__';

    public static function html(TreeTableRenderOptions $options): string
    {
        $class = 'layui-table' . ($options->class !== '' ? ' ' . $options->class : '');
        $html  = '<table id="' . Html::escape($options->elem) . '" class="' . Html::escape($class) . '"';
        if ($options->style !== null) {
            $html .= ' style="' . Html::escape($options->style) . '"';
        }

        return $html . "></table>\n";
    }

    /** @param list<array<string, mixed>> $data @return array<string, mixed> */
    public static function config(TreeTableRenderOptions $options, array $data): array
    {
        $config = [
            'elem'         => '#' . $options->elem,
            'cols'         => ColumnBuilder::cols($options->cols),
            'page'         => $options->page,
            'limit'        => $options->limit,
            'limits'       => $options->limits,
            'cellMinWidth' => $options->cellMinWidth,
            'even'         => $options->even,
            'tree'         => array_replace([
                'data'         => $data,
                'isSimpleData' => $options->mode === 'flat',
            ], $options->tree),
        ];

        foreach (['id' => $options->id, 'height' => $options->height,
            'title' => $options->title, 'skin' => $options->skin, 'size' => $options->size] as $key => $value) {
            if ($value !== null) {
                $config[$key] = $value;
            }
        }

        return $config;
    }

    public static function json(TreeTableRenderOptions $options, array $data): string
    {
        return Html::json(self::jsonSafe(self::config($options, $data)));
    }

    public static function script(TreeTableRenderOptions $options, array $data): string
    {
        $json = Html::restoreJs(Html::json(self::config($options, $data)), self::JS_PREFIX);

        return "layui.use('treeTable', function () {\n"
            . "  var treeTable = layui.treeTable;\n"
            . "  treeTable.render({$json});\n"
            . '});';
    }

    /** @param array<string, mixed> $config @return array<string, mixed> */
    private static function jsonSafe(array $config): array
    {
        $config['tree'] = self::stripPlaceholders($config['tree']);

        return $config;
    }

    /** @param array<string, mixed> $data @return array<string, mixed> */
    private static function stripPlaceholders(array $data): array
    {
        foreach ($data as $key => $value) {
            if (Html::isJsPlaceholder($value, self::JS_PREFIX)) {
                unset($data[$key]);
            } elseif (is_array($value)) {
                $data[$key] = self::stripPlaceholders($value);
            }
        }

        return $data;
    }
}
