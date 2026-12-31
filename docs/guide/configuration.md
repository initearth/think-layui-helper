# 配置

配置文件发布到应用的 `config/layui_helper.php`，配置键为 `layui_helper`，分为 `tree` 与 `table` 两组。

```php
<?php

declare(strict_types=1);

return [
    // LayuiTree 字段映射
    'tree' => [
        'id'       => 'id',       // 主键字段名
        'pid'      => 'pid',      // 父级字段名
        'title'    => 'title',    // 名称字段名
        'children' => 'children', // toTree() 输出的子级字段名
        'is_last'  => 'is_last',  // 最终栏目标识字段名，设为空字符串可关闭输出
        'checked'  => 'checked',  // 节点选中状态源字段，输出为布尔 checked；设为空字符串关闭
        'disabled' => 'disabled', // 节点禁用状态源字段，输出为布尔 disabled；设为空字符串关闭
    ],

    // LayuiTable 响应字段与请求参数
    'table' => [
        'statusName'   => 'code', // 状态码字段名，支持点路径
        'statusCode'   => 0,      // 成功状态码
        'msgName'      => 'msg',  // 消息字段名，支持点路径
        'msg'          => '',     // 默认消息
        'countName'    => 'count',// 总数字段名，支持点路径
        'dataName'     => 'data', // 数据字段名，支持点路径
        'pageName'     => 'page', // 页码参数名
        'limitName'    => 'limit',// 每页条数参数名
        'page'         => 1,      // 默认页码
        'limit'        => 10,     // 默认每页条数
        'maxLimit'     => 1000,   // 每页条数上限
        'fieldName'    => 'field',// 排序字段参数名
        'orderName'    => 'order',// 排序方式参数名
        'defaultField' => '',     // 默认排序字段
        'defaultOrder' => '',     // 默认排序方式
    ],
];
```

`TreeConfig` / `TableConfig` 均为只读值对象，未知配置键、空字段名、重复字段名、非法路径或非法数值会抛出 `InvalidArgumentException`。`Service::register()` 使用包默认配置补齐应用配置中缺失的键，用户配置优先。

## 树字段映射

数据表字段与默认不同（例如 `cid` / `parent_id` / `name`）时，仅覆盖 `tree` 分组即可：

```php
return [
    'tree' => [
        'id'       => 'cid',
        'pid'      => 'parent_id',
        'title'    => 'name',
        'children' => 'children',
        'is_last'  => 'is_last',
    ],
];
```

配置的字段名用于读取源数据；五个输出方法会自动补充 Layui 默认的 `id` / `title` 字段（原字段仍保留），前端无需配置 `customName`。

### 最终栏目标识 `is_last`

`tree.is_last` 默认 `is_last`，控制 `toTree()` / `toTreeTable()` 输出的最终栏目字段名：

- 改为其他字段名（如 `is_leaf`）可适配已有前端字段；
- 设为空字符串 `''` 可全局关闭该字段输出；
- 单次调用可通过 `$options['isLastKey']` 覆盖（传 `''` 关闭），详见 [树形组件](/guide/tree#is_last-最终栏目判定)。

### 节点状态 checked / disabled

`tree.checked` 与 `tree.disabled` 指定源数据中表示节点状态的字段名，默认同名。`toTree()` / `toTreeTable()` 会将其规范化为 Layui 标准的布尔 `checked` / `disabled` 字段（缺失时输出 `false`），兼容 `bool`、`0/1`、`'0'/'1'`、`'true'/'false'` 与 `null`，其他值抛出 `InvalidArgumentException`：

```php
'tree' => [
    'checked'  => 'is_checked',  // 数据库字段映射到 Layui 的 checked
    'disabled' => 'is_disabled', // 数据库字段映射到 Layui 的 disabled
],
```

设为空字符串 `''` 表示关闭源字段的补充与规范化（未传 id 数组时源数据原样保留；传入 `selectedIds` / `disabledIds` 仍会输出状态）。所有字段映射名必须互不相同。

## 表格响应与点路径

`statusName` / `msgName` / `countName` / `dataName` 支持点路径，例如 Layui 官方 `demo3.json` 的结构：

```php
'table' => [
    'statusName' => 'status',
    'statusCode' => 200,
    'msgName'    => 'message',
    'countName'  => 'total',
    'dataName'   => 'rows.item',
],
```

后端输出 `{"status":200,"message":"","total":8,"rows":{"item":[...]}}`，`LayuiTable::render()` / `script()` 会自动同步 `response` / `request` 并生成 `parseData`。请求参数名（`pageName` / `limitName` / `fieldName` / `orderName`）不允许包含点号；`defaultOrder` 只允许 `''` / `asc` / `desc`。完整示例见 [表格组件](/guide/table#自定义响应结构与-parsedata)。

## 运行时覆盖

构造时传入只读配置对象：

```php
use Initearth\ThinkLayuiHelper\Config\TreeConfig;
use Initearth\ThinkLayuiHelper\Layui\LayuiTree;

$config = new TreeConfig(id: 'cid', pid: 'parent_id', title: 'name');
$tree   = new LayuiTree($list, $config);

// 在已有配置上局部覆盖，返回新实例
$other  = $tree->withConfig($config->with(['children' => 'items']));
```

表格方法通过 `$options` 局部覆盖：

```php
use Initearth\ThinkLayuiHelper\Layui\LayuiTable;

LayuiTable::response($rows, count: 100, options: ['statusName' => 'status', 'statusCode' => 200]);
LayuiTable::page(options: ['pageName' => 'p', 'limitName' => 'size']);
```

## 配置生效时机

`LayuiTree` 在构造时读取 `tree` 分组，`LayuiTable` 在每次静态方法调用时读取 `table` 分组。修改 `config/layui_helper.php` 后新建树实例或重新调用表格方法即可生效。
