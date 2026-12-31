# 表格组件

普通表格由 `LayuiTable` 封装：输入数据库数据或分页对象，输出 layui table 所需的数据与配置。

## 服务端响应

```php
use Initearth\ThinkLayuiHelper\LayuiTable;

$paginator = \app\model\Article::order('id', 'desc')->paginate(10);

return json(LayuiTable::response($paginator));
```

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
return json(LayuiTable::error('参数错误'));
```

## 分页、排序与搜索

```php
$page  = LayuiTable::page();                      // ['page'=>1,'limit'=>10,'offset'=>0]
$sort  = LayuiTable::sort(['id', 'created_at']);  // ['field'=>'id','order'=>'desc']
$where = LayuiTable::where();                     // 排除分页、排序参数后的搜索参数
```

- 三个方法的第一个参数均为 `$options`，第二个可选参数 `$query` 用于显式传入请求参数；`$query` 为 `null` 时读取当前 `Request::param()`，传 `[]` 表示显式空参数。
- `page()` 默认读取配置的 `page` / `limit`，并限制 `limit` 最大值（默认 1000）。
- `sort()` 默认读取配置的 `field` / `order`，`order` 只接受 `asc` / `desc`，字段不在白名单时返回空。
- `where()` 按实际生效的参数名排除分页、排序字段，以及额外传入的 `$except`，剩余字段可直接用于查询条件；自定义参数名时不会误排除默认名称。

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
`script()` 只适用于可 JSON 序列化的配置，不能包含 `done` / `toolbar` 等 JS 回调函数；序列化失败会抛出 `JsonException`。
:::

完整方法列表见 [LayuiTable API](/api/table)。
