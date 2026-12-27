<?php

namespace Initearth\ThinkLayuiHelper;

use Initearth\ThinkLayuiHelper\Table\ColumnBuilder;
use Initearth\ThinkLayuiHelper\Table\QueryParser;
use Initearth\ThinkLayuiHelper\Table\Renderer;
use Initearth\ThinkLayuiHelper\Table\ResponseBuilder;

/**
 * Layui table 工具门面
 *
 * 响应、请求解析、列配置与渲染分别由 Table 子模块承担。
 */
class LayuiTable
{
    /** Layui table 默认异步数据字段 */
    public const DEFAULT_RESPONSE = ResponseBuilder::DEFAULT_RESPONSE;

    /**
     * 生成 table 异步数据响应
     *
     * @param mixed    $data    数组、Collection、ThinkPHP 分页对象
     * @param int|null $count   总条数，不传时自动计算
     * @param array    $options 自定义响应字段：statusName / statusCode / msgName / countName / dataName / msg
     */
    public static function response($data = [], ?int $count = null, array $options = []): array
    {
        return ResponseBuilder::response($data, $count, $options);
    }

    /**
     * 生成 table 错误响应
     */
    public static function error(string $msg = '操作失败', int $code = 1, array $options = []): array
    {
        return ResponseBuilder::error($msg, $code, $options);
    }

    /**
     * 解析 table 分页参数
     *
     * @param array $query   请求参数，传空数组时自动读取当前请求
     * @param array $options pageName / limitName / page / limit / maxLimit
     */
    public static function page(array $query = [], array $options = []): array
    {
        return QueryParser::page($query, $options);
    }

    /**
     * 解析 table 排序参数
     *
     * @param array $allowed 允许排序的字段白名单，为空时不限制
     * @param array $options query / fieldName / orderName / defaultField / defaultOrder
     */
    public static function sort(array $allowed = [], array $options = []): array
    {
        return QueryParser::sort($allowed, $options);
    }

    /**
     * 提取 table 搜索参数（排除分页、排序参数）
     *
     * @param array $query   请求参数，传空数组时自动读取当前请求
     * @param array $except  需要排除的字段
     * @param array $options 自定义参数名：pageName / limitName / fieldName / orderName
     */
    public static function where(array $query = [], array $except = ['page', 'limit', 'field', 'order'], array $options = []): array
    {
        return QueryParser::where($query, $except, $options);
    }

    /**
     * 生成 cols 二维列配置
     *
     * @param array $columns  支持字符串简写、列数组、多级表头 children
     * @param array $defaults 列默认属性
     */
    public static function columns(array $columns, array $defaults = []): array
    {
        return ColumnBuilder::columns($columns, $defaults);
    }

    /**
     * 生成单个列配置
     */
    public static function column(string $field, string $title = '', array $options = []): array
    {
        return ColumnBuilder::column($field, $title, $options);
    }

    /**
     * 生成 table.render 配置数组
     */
    public static function render(array $options = []): array
    {
        return Renderer::render($options);
    }

    /**
     * 生成 table.render 的 JS 调用片段
     *
     * @param array $options 仅支持可 JSON 序列化的配置，不支持 JS 回调函数
     */
    public static function script(array $options = []): string
    {
        return Renderer::script($options);
    }
}
