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

支持数组、`think\Collection`、ThinkPHP 分页对象。自定义字段：

```php
LayuiTable::response($list, $total, [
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
$where = LayuiTable::where();                     // 排除 page/limit/field/order 后的搜索参数
```

- `page()` 默认读取请求的 `page` / `limit`，并限制 `limit` 最大值（默认 1000）。
- `sort()` 默认读取请求的 `field` / `order`，`order` 只接受 `asc` / `desc`，字段不在白名单时返回空。
- `where()` 自动排除分页、排序参数，剩余字段可直接用于查询条件；自定义参数名时传入第三参数 `['pageName' => 'p', 'limitName' => 'size', 'fieldName' => 'sortBy', 'orderName' => 'sortOrder']` 一并排除。

`LayuiTable` 在 ThinkPHP 应用内自动读取当前请求的 `page` / `limit` / `field` / `order`；无请求上下文时回退到 `$_GET` / `$_POST`。

## 列配置与渲染

```php
$cols = LayuiTable::columns([
    ['type' => 'checkbox', 'fixed' => 'left'],
    ['field' => 'id', 'title' => 'ID', 'width' => 80, 'sort' => true],
    ['field' => 'title', 'title' => '标题'],
    ['fixed' => 'right', 'title' => '操作', 'toolbar' => '#toolbar-tpl'],
]);
```

也可以单列构建：

```php
$col = LayuiTable::column('status', '状态', ['sort' => true]);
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
`script()` 只适用于可 JSON 序列化的配置，不能包含 `done` / `toolbar` 等 JS 回调函数。
:::

完整方法列表见 [LayuiTable API](/api/table)。
