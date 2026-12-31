# LayuiTable API

命名空间：`Initearth\ThinkLayuiHelper\LayuiTable`

全部方法为静态方法，每次调用时从应用配置 `layui_helper.table` 读取 `TableConfig`，并通过 `$options` 局部覆盖。

## 响应

| 方法 | 说明 |
| --- | --- |
| `response(mixed $data = [], ?int $count = null, array $options = []): array` | table 异步数据响应，支持数组、`think\Collection`、`think\Paginator`、`Traversable` 与含 `toArray()` 的对象；`$options` 可覆盖 `statusName` / `statusCode` / `msgName` / `msg` / `countName` / `dataName` |
| `error(string $message = '操作失败', int $code = 1, array $options = []): array` | table 错误响应，返回状态码与消息字段 |
| `jsonResponse(mixed $data = [], ?int $count = null, array $options = [], array $headers = [], array $httpOptions = []): JsonResponse` | 基于 `initearth/think-response` 的统一 `JsonResponse`，响应体与 `response()` 一致 |
| `jsonError(string $message = '操作失败', int $code = 1, array $options = [], array $headers = [], array $httpOptions = []): JsonResponse` | 基于 `initearth/think-response` 的统一 `JsonResponse` 错误响应 |

## 请求参数解析

| 方法 | 说明 |
| --- | --- |
| `page(array $options = [], ?array $query = null): array` | 解析 `page` / `limit` / `offset`，支持 `pageName` / `limitName` / `page` / `limit` / `maxLimit` |
| `sort(array $allowed = [], array $options = [], ?array $query = null): array` | 解析 `field` / `order`，支持字段白名单与 `fieldName` / `orderName` / `defaultField` / `defaultOrder` |
| `where(array $except = [], array $options = [], ?array $query = null): array` | 按生效参数名排除分页、排序与 `$except` 字段后返回搜索条件，支持 `pageName` / `limitName` / `fieldName` / `orderName` |

`$query` 为 `null` 时自动读取 `Request::param()`，传 `[]` 表示显式空参数；无请求上下文且未传 `$query` 时抛出 `RuntimeException`。

## 列配置与渲染

| 方法 | 说明 |
| --- | --- |
| `column(string $field, string $title = '', array $options = []): array` | 生成单个列配置，未传标题时默认使用字段名 |
| `columns(array $columns, array $defaults = []): array` | 生成单行 `cols`：支持单列关联数组、字符串简写与列数组 |
| `rows(array $rows, array $defaults = []): array` | 生成多行表头 `cols` |
| `render(array $options = []): array` | 生成 `table.render` 配置数组，默认包含 `page` / `limit` / `limits` / `cellMinWidth`，并规范化 `cols`、同步 `response` / `request` |
| `script(array $options = []): string` | 生成 `table.render` 的 JS 调用片段；自动同步 `response` / `request` 并在需要时生成 `parseData` 函数，其余配置需可 JSON 序列化 |
| `parseDataJs(array $options = []): string` | 生成将当前响应结构归一化为 Layui 标准格式的 `parseData` JS 表达式；使用默认结构时返回 `''` |

## 配置对象

`Initearth\ThinkLayuiHelper\Config\TableConfig`（`readonly`）：

```php
TableConfig::fromArray(['statusName' => 'status', 'statusCode' => 200]);
TableConfig::fromApp();              // 读取 layui_helper.table
$config->with(['pageName' => 'p']);  // 局部覆盖，返回新实例
$config->toArray();
```

`statusName` / `msgName` / `countName` / `dataName` 支持点路径（如 `rows.item`），`clientResponse()` / `clientRequest()` 返回前端需覆盖的 `response` / `request` 选项，`parseDataJs()` 返回归一化函数表达式；未知配置键、非法路径或非法数值会抛出 `InvalidArgumentException`。
