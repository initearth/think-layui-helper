# 表格组件

`LayuiTable` 封装 Layui 2 table 的服务端响应、请求参数解析、列配置与 `table.render` 脚本生成，并可通过 `initearth/think-response` 返回统一 `JsonResponse`。

## 服务端响应

```php
use Initearth\ThinkLayuiHelper\LayuiTable;

$paginator = \app\model\Article::order('id', 'desc')->paginate(10);

return LayuiTable::jsonResponse($paginator);
```

`jsonResponse()` 通过 `initearth/think-response` 返回统一的 `Initearth\ThinkResponse\http\JsonResponse`（支持 `$headers` / `$httpOptions`），响应体仍保持 Layui table 所需的数据协议；如需数组结果可调用 `LayuiTable::response($paginator)`。

默认返回：

```json
{"code":0,"msg":"","count":100,"data":[...]}
```

支持数组、`think\Collection`、`think\Paginator`、`Traversable` 以及含 `toArray()` 的对象/行；不支持的类型会抛出 `InvalidArgumentException`。自定义字段：

```php
LayuiTable::response($list, count: $total, options: [
    'statusName' => 'status',
    'msgName'    => 'message',
    'countName'  => 'total',
    'dataName'   => 'rows',
]);
```

错误响应：

```php
return LayuiTable::jsonError('参数错误'); // 统一 JsonResponse
// 或仅获取数组：LayuiTable::error('参数错误')
```

### 自定义响应结构与 parseData

[Layui 2 table 的数据格式转换示例](https://layui.dev/docs/2/table/) 使用如下数据源（`demo3.json`）：

```json
{"status":200,"message":"","total":8,"rows":{"item":[...]}}
```

Layui 的 `response.dataName` 只支持顶层字段名，无法直接读取 `rows.item`，因此需要配合 `parseData` 把嵌套结构归一化。本包通过**点路径响应字段**同时解决后端输出与前端配置：

```php
// config/layui_helper.php
'table' => [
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

- `statusName` / `msgName` / `countName` / `dataName` 支持点路径（仅允许标识符段，如 `meta.total`、`rows.item`），非法路径会抛出 `InvalidArgumentException`。
- `statusCode` 与 `pageName` / `limitName` 会自动同步到 `render()` / `script()` 的 `response` / `request` 选项，用户传入的同名选项优先。
- 手写 JS 时可通过 `LayuiTable::parseDataJs()` 获取归一化函数表达式；默认字段结构下返回空字符串。

## 分页、排序与搜索

```php
$page  = LayuiTable::page();                      // ['page'=>1,'limit'=>10,'offset'=>0]
$sort  = LayuiTable::sort(['id', 'created_at']);  // ['field'=>'id','order'=>'desc']
$where = LayuiTable::where();                     // 排除分页、排序参数后的搜索参数
```

- 三个方法的第一个参数均为 `$options`，第二个可选参数 `$query` 用于显式传入请求参数；`$query` 为 `null` 时读取当前 `Request::param()`，传 `[]` 表示显式空参数；无请求上下文且未传 `$query` 时抛出 `RuntimeException`。
- `page()` 默认读取配置的 `page` / `limit`，并限制 `limit` 最大值（默认 1000）。
- `sort()` 默认读取配置的 `field` / `order`，`order` 只接受 `asc` / `desc`，字段不在白名单时返回空。
- `where()` 按实际生效的参数名排除分页、排序字段，以及额外传入的 `$except`，剩余字段可直接用于查询条件；自定义参数名时不会误排除默认名称。
- 参数按严格类型校验：分页参数必须为非负整数（数字字符串允许，`'0'` 归一为 `1`），排序字段与方式必须为字符串，`defaultOrder` 只允许 `''` / `asc` / `desc`，非法值或非法列/行数据均抛出 `InvalidArgumentException`。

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

也可以单列构建或多行表头：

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

::: warning
`script()` 除自动生成的 `parseData` 外只适用于可 JSON 序列化的配置，不能包含 `done` / `toolbar` 等自定义 JS 回调函数；序列化失败会抛出 `JsonException`。
:::

完整方法列表见 [LayuiTable API](/api/table)。
