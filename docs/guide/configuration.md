# 配置

配置文件发布到应用的 `config/layui_helper.php`，配置键为 `layui_helper`，按组件分为 `tree` 和 `table` 两组。

```php
<?php

declare(strict_types=1);

return [
    // 树形组件：LayuiTree
    'tree' => [
        'id'       => 'id',       // 主键字段名
        'pid'      => 'pid',      // 父级字段名
        'title'    => 'title',    // 名称字段名
        'children' => 'children', // toTree() 输出的子级字段名
    ],

    // 表格组件：LayuiTable
    'table' => [
        'statusName'   => 'code', // 状态码字段名
        'statusCode'   => 0,      // 成功状态码
        'msgName'      => 'msg',  // 消息字段名
        'msg'          => '',     // 默认消息
        'countName'    => 'count',// 总数字段名
        'dataName'     => 'data', // 数据字段名
        'pageName'     => 'page', // 页码参数名
        'limitName'    => 'limit',// 每页条数参数名
        'page'         => 1,
        'limit'        => 10,
        'maxLimit'     => 1000,
        'fieldName'    => 'field',// 排序字段参数名
        'orderName'    => 'order',// 排序方式参数名
        'defaultField' => '',
        'defaultOrder' => '',
    ],
];
```

`TreeConfig` / `TableConfig` 均为只读值对象，未知配置键会抛出 `InvalidArgumentException`，字段名不允许为空。

## 自定义字段名

如果数据表字段不同，例如 `cid` / `parent_id` / `name`，只覆盖 `tree` 分组即可：

```php
return [
    'tree' => [
        'id'       => 'cid',
        'pid'      => 'parent_id',
        'title'    => 'name',
        'children' => 'children',
    ],
];
```

`LayuiTree` 读取 `tree` 分组，`LayuiTable` 读取 `table` 分组。

配置的字段名用于读取源数据；`toTree()` / `toTreeTable()` / `toMenu()` / `toNav()` / `toSelect()` 会自动补充 Layui 默认的 `id` / `title` 字段（原字段仍保留），因此前端不需要额外配置 `customName`。

`table` 分组的 `statusName` / `msgName` / `countName` / `dataName` 支持点路径（如 `rows.item`），并与 `statusCode` / `pageName` / `limitName` 一起自动同步到 `LayuiTable::render()` / `script()` 的 `response`、`request` 与 `parseData`，详见 [表格组件](/guide/table#自定义响应结构与 parsedata)。

## 运行时覆盖

构造时传入只读配置对象：

```php
use Initearth\ThinkLayuiHelper\Config\TreeConfig;
use Initearth\ThinkLayuiHelper\LayuiTree;

$config = new TreeConfig(id: 'cid', pid: 'parent_id', title: 'name');
$tree   = new LayuiTree($list, $config);

// 或在已有配置上局部覆盖
$other  = $tree->withConfig($config->with(['children' => 'items']));
```

表格方法通过第三参数（或请求解析方法的 `$options`）局部覆盖：

```php
LayuiTable::response($rows, count: 100, options: ['statusName' => 'status', 'statusCode' => 200]);
LayuiTable::page(options: ['pageName' => 'p', 'limitName' => 'size']);
```

## 配置生效时机

`LayuiTree` 在构造时读取 `tree` 分组，`LayuiTable` 在每次静态方法调用时读取 `table` 分组。修改 `config/layui_helper.php` 后新建树实例或重新调用表格方法即可生效。

`Service::register()` 用包默认配置补齐应用配置中缺失的键，用户配置优先。
