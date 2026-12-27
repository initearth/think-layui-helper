# LayuiTable API

命名空间：`Initearth\ThinkLayuiHelper\LayuiTable`

全部方法为静态方法，配置读取发生在每次调用时。

## 响应

| 方法 | 说明 |
| --- | --- |
| `response($data = [], ?int $count = null, array $options = []): array` | table 异步数据响应，支持数组、`think\Collection`、分页对象；`$options` 可覆盖 `statusName` / `statusCode` / `msgName` / `countName` / `dataName` / `msg` |
| `error(string $msg = '操作失败', int $code = 1, array $options = []): array` | table 错误响应，返回状态码与消息字段 |

## 请求参数解析

| 方法 | 说明 |
| --- | --- |
| `page(array $query = [], array $options = []): array` | 解析 `page` / `limit` / `offset`，支持 `pageName` / `limitName` / `page` / `limit` / `maxLimit` |
| `sort(array $allowed = [], array $options = []): array` | 解析 `field` / `order`，支持白名单与 `query` / `fieldName` / `orderName` / `defaultField` / `defaultOrder` |
| `where(array $query = [], array $except = ['page', 'limit', 'field', 'order'], array $options = []): array` | 排除分页、排序参数后提取搜索条件，支持自定义参数名 |

传入空 `$query` 时自动读取当前请求：ThinkPHP 应用内使用 `Request::param()`，否则回退到 `$_GET` / `$_POST`。

## 列配置与渲染

| 方法 | 说明 |
| --- | --- |
| `columns(array $columns, array $defaults = []): array` | 生成 `cols` 二维列配置，支持字符串简写、列数组与多级表头 `children` |
| `column(string $field, string $title = '', array $options = []): array` | 生成单个列配置，未传标题时默认使用字段名 |
| `render(array $options = []): array` | 生成 `table.render` 配置数组，默认包含 `page` / `limit` / `limits` / `cellMinWidth` |
| `script(array $options = []): string` | 生成 `table.render` 的 JS 调用片段，仅支持可 JSON 序列化的配置 |

## 常量

`LayuiTable::DEFAULT_RESPONSE` 定义默认响应字段映射：

```php
[
    'statusName' => 'code',
    'statusCode' => 0,
    'msgName'    => 'msg',
    'countName'  => 'count',
    'dataName'   => 'data',
]
```
