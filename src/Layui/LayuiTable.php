<?php

declare(strict_types=1);

namespace Initearth\ThinkLayuiHelper\Layui;

use Initearth\ThinkLayuiHelper\Config\TableConfig;
use Initearth\ThinkLayuiHelper\Support\Html;
use Initearth\ThinkLayuiHelper\Table\ColumnBuilder;
use Initearth\ThinkLayuiHelper\Table\HtmlBuilder;
use Initearth\ThinkLayuiHelper\Table\JsonResponseFactory;
use Initearth\ThinkLayuiHelper\Table\QueryParser;
use Initearth\ThinkLayuiHelper\Table\Renderer;
use Initearth\ThinkLayuiHelper\Table\ResponseBuilder;
use Initearth\ThinkResponse\http\JsonResponse;
use JsonException;

/**
 * Layui table 组件工具门面（全部方法为静态方法，配置读取发生在每次调用时）
 */
final class LayuiTable
{
    public static function response(mixed $data = [], ?int $count = null, array $options = []): array
    {
        return ResponseBuilder::response($data, TableConfig::fromApp()->with($options), $count);
    }

    public static function error(string $message = '操作失败', int $code = 1, array $options = []): array
    {
        return ResponseBuilder::error(TableConfig::fromApp()->with($options), $message, $code);
    }

    /** 返回 initearth/think-response 的统一 JsonResponse（Layui 数据协议不变） */
    public static function jsonResponse(
        mixed $data = [],
        ?int $count = null,
        array $options = [],
        array $headers = [],
        array $httpOptions = [],
    ): JsonResponse {
        return JsonResponseFactory::create(
            self::response($data, $count, $options),
            200,
            $headers,
            $httpOptions
        );
    }

    /** 返回 initearth/think-response 的统一 JsonResponse 错误响应 */
    public static function jsonError(
        string $message = '操作失败',
        int $code = 1,
        array $options = [],
        array $headers = [],
        array $httpOptions = [],
    ): JsonResponse {
        return JsonResponseFactory::create(
            self::error($message, $code, $options),
            200,
            $headers,
            $httpOptions
        );
    }

    /** 解析分页参数；$query 为 null 时读取当前 ThinkPHP 请求 */
    public static function page(array $options = [], ?array $query = null): array
    {
        return QueryParser::page(TableConfig::fromApp()->with($options), $query);
    }

    /** 解析排序参数；$allowed 为允许排序的字段白名单（空表示不限制） */
    public static function sort(array $allowed = [], array $options = [], ?array $query = null): array
    {
        return QueryParser::sort(TableConfig::fromApp()->with($options), $allowed, $query);
    }

    /** 提取搜索参数，自动排除分页与排序参数 */
    public static function where(array $except = [], array $options = [], ?array $query = null): array
    {
        return QueryParser::where(TableConfig::fromApp()->with($options), $except, $query);
    }

    public static function column(string $field, string $title = '', array $options = []): array
    {
        return ColumnBuilder::column($field, $title, $options);
    }

    /** 生成单行 cols：[[...]] */
    public static function columns(array $columns, array $defaults = []): array
    {
        return ColumnBuilder::columns($columns, $defaults);
    }

    /** 生成多行表头 cols */
    public static function rows(array $rows, array $defaults = []): array
    {
        return ColumnBuilder::rows($rows, $defaults);
    }

    /** 生成 table 的 HTML 结构（方法配置容器或 lay-options 模板配置渲染，并可附带 text/html 模板） */
    public static function html(array $options = []): string
    {
        return HtmlBuilder::html($options);
    }

    /** 生成 table.render 配置数组 */
    public static function render(array $options = []): array
    {
        return Renderer::render($options);
    }

    /** 生成可安全嵌入 HTML 的 table.render 配置 JSON */
    public static function renderJson(array $options = []): string
    {
        return Html::json(self::render($options));
    }

    /** @throws JsonException */
    public static function script(array $options = []): string
    {
        return Renderer::script($options);
    }

    /** 生成归一化当前响应结构的 parseData JS 函数表达式（无需转换时返回空字符串） */
    public static function parseDataJs(array $options = []): string
    {
        return TableConfig::fromApp()->with($options)->parseDataJs();
    }
}
