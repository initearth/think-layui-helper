<?php

namespace Initearth\ThinkLayuiHelper\Table;

/**
 * Layui table.render 配置与脚本渲染器
 */
final class Renderer
{
    /** table.render 默认配置 */
    private const DEFAULTS = [
        'page'         => true,
        'limit'        => 10,
        'limits'       => [10, 20, 30, 40, 50],
        'cellMinWidth' => 80,
    ];

    /**
     * 生成 table.render 配置数组
     */
    public static function render(array $options = []): array
    {
        $config = array_merge(self::DEFAULTS, $options);

        if (isset($config['cols']) && is_array($config['cols']) && $config['cols']) {
            if (!ColumnBuilder::isList($config['cols'])) {
                $config['cols'] = ColumnBuilder::columns([$config['cols']]);
            } else {
                $first = reset($config['cols']);
                if (is_array($first) && isset($first[0]) && is_array($first[0])) {
                    $rows = [];
                    foreach ($config['cols'] as $row) {
                        $rows[] = ColumnBuilder::normalizeRow((array) $row);
                    }
                    $config['cols'] = $rows;
                } else {
                    $config['cols'] = ColumnBuilder::columns($config['cols']);
                }
            }
        }

        return $config;
    }

    /**
     * 生成 table.render 的 JS 调用片段
     *
     * 仅支持可 JSON 序列化的配置，不支持 JS 回调函数
     */
    public static function script(array $options = []): string
    {
        $json = json_encode(
            self::render($options),
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
        );
        if ($json === false) {
            $json = '{}';
        }

        return "layui.use('table', function () {\n"
            . "  var table = layui.table;\n"
            . "  table.render({$json});\n"
            . '});';
    }
}
