<?php

declare(strict_types=1);

namespace Initearth\ThinkLayuiHelper\Table;

use Initearth\ThinkLayuiHelper\Config\TableConfig;
use JsonException;

/**
 * Layui table.render 配置与脚本渲染器
 */
final class Renderer
{
    public static function render(array $options = []): array
    {
        $config = array_replace([
            'page'         => true,
            'limit'        => TableConfig::fromApp()->limit,
            'limits'       => [10, 20, 30, 40, 50],
            'cellMinWidth' => 80,
        ], $options);

        $config['cols'] = ColumnBuilder::cols($config['cols'] ?? []);

        return $config;
    }

    /**
     * 生成 table.render 的 JS 调用片段（仅支持可 JSON 序列化的配置）
     *
     * @throws JsonException
     */
    public static function script(array $options = []): string
    {
        $json = json_encode(
            self::render($options),
            JSON_THROW_ON_ERROR
                | JSON_UNESCAPED_UNICODE
                | JSON_UNESCAPED_SLASHES
                | JSON_HEX_TAG
                | JSON_HEX_AMP
                | JSON_HEX_APOS
                | JSON_HEX_QUOT
        );

        return "layui.use('table', function () {\n"
            . "  var table = layui.table;\n"
            . "  table.render({$json});\n"
            . '});';
    }
}
