# 表格组件

`LayuiTable` 封装 [Layui 2 table](https://layui.dev/docs/2/table/) 的服务端响应、请求参数解析、列配置与 `table.render` 脚本生成，并可通过 `initearth/think-response` 返回统一 `JsonResponse`。HTML 结构可用 `html()` 生成（含官方 `lay-options` 模板配置渲染与 `<script type="text/html">` 模板），HTML 用配置 JSON 可用 `renderJson()` 输出，详见 [输出形式与能力矩阵](/guide/output-formats)。

## 服务端响应

```php
use Initearth\ThinkLayuiHelper\Layui\LayuiTable;

$paginator = \app\model\Article::order('id', 'desc')->paginate(10);

return LayuiTable::jsonResponse($paginator);
```

`jsonResponse()` 通过 `initearth/think-response` 返回 `Initearth\ThinkResponse\http\JsonResponse`，响应体仍保持 Layui table 所需的数据协议；`$headers` 与 `$httpOptions` 可透传给统一响应工厂。如需纯数组结果可调用 `LayuiTable::response($paginator)`。

默认响应：

```json
{"code":0,"msg":"","count":100,"data":[...]}
```

支持数组、`think\Collection`、`think\Paginator`、`Traversable` 以及含 `toArray()` 的对象/行；传入其他类型或非数组行会抛出 `InvalidArgumentException`。单次覆盖响应字段：

```php
LayuiTable::response($list, count: $total, options: [
    'statusName' => 'status',
    'statusCode' => 200,
    'msgName'    => 'message',
    'countName'  => 'total',
    'dataName'   => 'rows.item',
]);
```

错误响应：

```php
return LayuiTable::jsonError('参数错误'); // 统一 JsonResponse
// 或仅获取数组：LayuiTable::error('参数错误')
```

## 自定义响应结构与 parseData

[Layui 2 table 的数据格式转换示例](https://layui.dev/docs/2/table/) 使用如下数据源（`demo3.json`）：

```json
{"status":200,"message":"","total":8,"rows":{"item":[...]}}
```

Layui 的 `response.dataName` 只支持顶层字段名，无法直接读取 `rows.item`，因此需要配合 `parseData` 把嵌套结构归一化。本包通过**点路径响应字段**同时解决后端输出与前端配置：

```php
// config/layui_helper.php
'layui_table' => [
    'statusName' => 'status',
    'statusCode' => 200,
    'msgName'    => 'message',
    'countName'  => 'total',
    'dataName'   => 'rows.item',
],
```

```php
// 控制器：返回统一 JsonResponse
return LayuiTable::jsonResponse($list, count: $total);
// 或单次覆盖：LayuiTable::jsonResponse($list, $total, options: ['dataName' => 'rows.item', ...]);
```

```php
// 视图：自动输出 response.statusCode、request 与 parseData
echo LayuiTable::script([
    'elem'   => '#ID-table-demo-parse',
    'url'    => '/api/users',
    'page'   => true,
    'height' => 315,
    'cols'   => [[
        ['field' => 'id', 'title' => 'ID', 'width' => 80, 'fixed' => 'left', 'sort' => true],
        ['field' => 'username', 'title' => '用户名', 'width' => 120],
    ]],
]);
```

生成的脚本等价于官方文档的写法：

```js
table.render({
  elem: '#ID-table-demo-parse',
  url: '/api/users',
  page: true,
  response: { statusCode: 200 },
  parseData: function(res){return {code:res.status,msg:res.message,count:res.total,data:res.rows?.item};},
  cols: [[/* ... */]],
  height: 315
});
```

- `statusName` / `msgName` / `countName` / `dataName` 支持点路径（仅允许标识符段，如 `meta.total`、`rows.item`），非法路径抛出 `InvalidArgumentException`。
- `statusCode` 与 `pageName` / `limitName` 会自动同步到 `render()` / `script()` 的 `response` / `request` 选项，用户传入的同名选项优先。
- `render()` 返回配置数组（含同步后的 `response` / `request`）；`script()` 在需要时额外注入 `parseData` 函数表达式。手写 JS 时可通过 `LayuiTable::parseDataJs()` 获取该表达式；默认字段结构下返回空字符串。
- 请求参数名（`pageName` / `limitName` / `fieldName` / `orderName`）必须是单个标识符，不允许包含点号。

## 分页、排序与搜索

```php
$page  = LayuiTable::page();                      // ['page' => 1, 'limit' => 10, 'offset' => 0]
$sort  = LayuiTable::sort(['id', 'created_at']);  // ['field' => 'id', 'order' => 'desc']
$where = LayuiTable::where();                     // 排除分页、排序参数后的搜索参数
```

- 三个方法的第一个参数为 `$options`，第二个可选参数 `$query` 用于显式传入请求参数；`$query` 为 `null` 时读取当前 `Request::param()`，传 `[]` 表示显式空参数；无请求上下文且未传 `$query` 时抛出 `RuntimeException`。
- `page()` 默认读取配置的 `page` / `limit`，并把 `limit` 限制在 `maxLimit`（默认 1000）以内。
- `sort()` 默认读取配置的 `field` / `order`，`order` 只接受 `asc` / `desc`，字段不在 `$allowed` 白名单时返回 `['field' => '', 'order' => '']`。
- `where()` 按实际生效的参数名排除分页、排序字段以及额外传入的 `$except`，自定义参数名时不会误排除默认名称。
- 参数按严格类型校验：分页参数必须为非负整数（允许数字字符串，`'0'` 归一为 `1`），排序字段与方式必须为字符串，`defaultOrder` 只允许 `''` / `asc` / `desc`（不区分大小写），非法值抛出 `InvalidArgumentException`。

```php
LayuiTable::page(
    options: ['pageName' => 'p', 'limitName' => 'size'],
    query: ['p' => 2, 'size' => 20],
);
```

## 列配置与渲染

```php
$cols = LayuiTable::columns([
    ['type' => 'checkbox', 'fixed' => 'left'],
    ['field' => 'id', 'title' => 'ID', 'width' => 80, 'sort' => true],
    ['field' => 'title', 'title' => '标题'],
    ['fixed' => 'right', 'title' => '操作', 'toolbar' => '#toolbar-tpl'],
]);
```

也可以单列构建或多行表头；`column()` 未传标题时默认使用字段名，`children` 子列会递归归一化：

```php
$col  = LayuiTable::column('status', '状态', ['sort' => true]);
$rows = LayuiTable::rows([$cols[0], $cols[1]]);
```

生成 `table.render` 配置：

```php
$config = LayuiTable::render([
    'elem' => '#table-demo',
    'url'  => '/api/articles',
    'cols' => $cols,
]);
```

```js
table.render(<?php echo json_encode($config, JSON_UNESCAPED_UNICODE); ?>);
```

或直接输出调用脚本：

```php
echo LayuiTable::script([
    'elem' => '#table-demo',
    'url'  => '/api/articles',
    'cols' => $cols,
]);
```

`script()` 输出完整的 `layui.use('table', ...)` 调用片段。

## HTML 结构与模板配置渲染

`LayuiTable::html()` 支持 `elem`、`filter`、`class`、`style`、`columns`、`url`、`templates`：

- 仅传 `elem` 等容器属性时输出 `<table id="..." lay-filter="..."></table>`，用于方法配置渲染；
- 同时传 `columns` 与 `url` 时，输出 `<table lay-options='{"url":"..."}'>` 与带 `lay-options` 的 `<th>`，对应官方模板配置渲染；
- `templates` 以模板 `id` 为键、HTML 字符串为值，输出 `<script type="text/html" id="...">...</script>`。

::: warning
`script()` 除自动生成的 `parseData` 外只适用于可 JSON 序列化的配置，不能包含 `done` / `toolbar` 等自定义 JS 回调函数；序列化失败会抛出 `JsonException`。
:::

完整方法列表见 [LayuiTable API](/api/table)。
