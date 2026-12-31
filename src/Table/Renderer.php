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
    private const PARSE_DATA_PLACEHOLDER = '__LAYUI_PARSE_DATA_FN__';

    public static function render(array $options = []): array
    {
        $tableConfig = TableConfig::fromApp();
        $config      = array_replace([
            'page'         => true,
            'limit'        => $tableConfig->limit,
            'limits'       => [10, 20, 30, 40, 50],
            'cellMinWidth' => 80,
        ], $options);

        // 自动同步后端的响应状态码与分页参数名
        $response = $tableConfig->clientResponse();
        if ($response !== []) {
            $config['response'] = array_replace($response, (array) ($config['response'] ?? []));
        }
        $request = $tableConfig->clientRequest();
        if ($request !== []) {
            $config['request'] = array_replace($request, (array) ($config['request'] ?? []));
        }

        $config['cols'] = ColumnBuilder::cols($config['cols'] ?? []);

        return $config;
    }

    /**
     * 生成 table.render 的 JS 调用片段
     *
     * 当后端配置了自定义或嵌套响应字段时，会自动生成对应的 parseData 函数；
     * 其余配置仍需可 JSON 序列化（不支持手动传入 JS 回调）。
     *
     * @throws JsonException
     */
    public static function script(array $options = []): string
    {
        $config      = self::render($options);
        $parseDataJs = TableConfig::fromApp()->parseDataJs();
        if ($parseDataJs !== '') {
            $config['parseData'] = self::PARSE_DATA_PLACEHOLDER;
        }

        $json = json_encode(
            $config,
            JSON_THROW_ON_ERROR
                | JSON_UNESCAPED_UNICODE
                | JSON_UNESCAPED_SLASHES
                | JSON_HEX_TAG
                | JSON_HEX_AMP
                | JSON_HEX_APOS
                | JSON_HEX_QUOT
        );
        if ($parseDataJs !== '') {
            $json = str_replace('"' . self::PARSE_DATA_PLACEHOLDER . '"', $parseDataJs, $json);
        }

        return "layui.use('table', function () {\n"
            . "  var table = layui.table;\n"
            . "  table.render({$json});\n"
            . '});';
    }
}
