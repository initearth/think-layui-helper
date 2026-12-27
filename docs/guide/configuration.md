# 配置

配置文件发布到应用的 `config/layui_helper.php`，配置键为 `layui_helper`，按组件分为 `tree` 和 `table` 两组。

```php
<?php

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

`LayuiTree` 读取 `tree` 分组，`LayuiTable` 读取 `table` 分组；旧版扁平写法（直接写在 `layui_helper` 根下的 `id` / `pid` / `title` / `children` 及 table 参数）仍可兼容。

配置的字段名用于读取源数据；`toTree()` / `toTreeTable()` 会自动补充 Layui 默认的 `id` / `title` 字段（原字段仍保留），因此前端不需要额外配置 `customName`。

## 运行时覆盖

实例化时覆盖：

```php
$tree = new LayuiTree([
    'id'       => 'cid',
    'pid'      => 'parent_id',
    'title'    => 'name',
    'children' => 'children',
]);
```

或使用单例首次实例化时覆盖：

```php
LayuiTree::instance([
    'id'       => 'cid',
    'pid'      => 'parent_id',
    'title'    => 'name',
    'children' => 'children',
]);
```

也可以在 `init()` 中按顺序传入字段名：

```php
$tree->init($list, 'parent_id', null, 'cid', null, 'name');
```

## 配置生效时机

配置读取发生在 `LayuiTree` 实例化时、`LayuiTable` 每次调用时；修改 `config/layui_helper.php` 后重建树实例或重新调用表格方法即可生效。

`Service::register()` 会将应用配置与包默认配置做分组合并，用户配置优先，缺失键由默认值补齐。
