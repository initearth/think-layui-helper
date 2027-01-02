# 配置

配置文件发布到应用的 `config/layui_helper.php`，配置键为 `layui_helper`。除共享 `tree` 字段映射外，`src/Layui/` 下八个组件各有独立配置段，配置段名与组件一一对应：

| 配置段 | 对应组件 | 作用 |
| --- | --- | --- |
| `tree` | 五个树形组件共享 | 源字段映射与 `is_last` / `checked` / `disabled` 源字段 |
| `layui_tree` | `LayuiTree` | `toTree()` 默认输出选项 |
| `layui_tree_table` | `LayuiTreeTable` | `toTreeTable()` 默认输出选项 |
| `layui_menu` | `LayuiMenu` | `toMenu()` 默认渲染选项 |
| `layui_nav` | `LayuiNav` | `toNav()` 默认渲染选项 |
| `layui_select` | `LayuiSelect` | `toSelect()` 默认渲染选项 |
| `layui_table` | `LayuiTable` | 响应字段与请求参数 |
| `layui_page` | `LayuiPage` | 分页样式、布局与自定义分页地址 |
| `layui_dropdown` | `LayuiDropdown` | 下拉菜单触发、对齐、数据源与回调 |

完整默认配置：

```php
<?php

declare(strict_types=1);

return [
    // 树形组件共享的源字段映射
    'tree' => [
        'id'       => 'id',
        'pid'      => 'pid',
        'title'    => 'title',
        'children' => 'children',

        // 标识无子级的最终栏目（可写入内容）；设为空字符串可关闭输出
        'is_last'  => 'is_last',

        // 树节点状态源字段，统一输出为 Layui 标准布尔 checked / disabled；设为空字符串可关闭
        'checked'  => 'checked',
        'disabled' => 'disabled',
    ],

    // LayuiTree::toTree() 的默认输出选项
    'layui_tree' => [
        'rootPid'     => null,
        'childrenKey' => null,
        'isLastKey'   => null,
    ],

    // LayuiTreeTable::toTreeTable() 的默认输出选项
    'layui_tree_table' => [
        'rootPid'     => null,
        'pidKey'      => 'parentId',
        'isParentKey' => 'isParent',
        'isLastKey'   => null,
    ],

    // LayuiMenu::toMenu() 的默认渲染选项
    'layui_menu' => [
        'id'       => null,
        'filter'   => null,
        'class'    => '',
        'href'     => 'javascript:;',
        'selected' => null,
        'expanded' => false,
    ],

    // LayuiNav::toNav() 的默认渲染选项
    'layui_nav' => [
        'id'        => null,
        'filter'    => null,
        'class'     => '',
        'href'      => 'javascript:;',
        'selected'  => null,
        'expanded'  => false,
        'tree'      => false,
        'side'      => false,
        'accordion' => false,
    ],

    // LayuiSelect::toSelect() 的默认渲染选项
    'layui_select' => [
        'name'            => null,
        'id'              => null,
        'class'           => '',
        'filter'          => null,
        'placeholder'     => '',
        'search'          => false,
        'creatable'       => false,
        'disabled'        => false,
        'selected'        => null,
        'disabledOptions' => null,
        'verify'          => null,
        'reqtext'         => null,
        'appendTo'        => null,
        'appendPosition'  => null,
        'groupSelectable' => false,
        'valueField'      => null,
    ],

    // LayuiTable 响应字段与请求参数
    'layui_table' => [
        'statusName'   => 'code',
        'statusCode'   => 0,
        'msgName'      => 'msg',
        'msg'          => '',
        'countName'    => 'count',
        'dataName'     => 'data',
        'pageName'     => 'page',
        'limitName'    => 'limit',
        'page'         => 1,
        'limit'        => 10,
        'maxLimit'     => 1000,
        'fieldName'    => 'field',
        'orderName'    => 'order',
        'defaultField' => '',
        'defaultOrder' => '',
    ],

    // LayuiPage 分页样式与自定义分页地址
    // url 支持 {page} / {curr} / {limit} / {offset} 占位符
    'layui_page' => [
        'elem'      => null,
        'count'     => 0,
        'curr'      => 1,
        'limit'     => 10,
        'limits'    => [10, 20, 30, 40, 50],
        'groups'    => 5,
        'layout'    => ['prev', 'page', 'next'],
        'first'     => null,
        'last'      => null,
        'prev'      => '上一页',
        'next'      => '下一页',
        'theme'     => null,
        'hash'      => null,
        'url'       => '',
        'query'     => [],
        'pageName'  => 'page',
        'limitName' => 'limit',
        'jump'      => null,
    ],

    // LayuiDropdown 下拉菜单默认选项
    // elemJs / templetJs / ready / click / close / onClickOutside 为原始 JS 表达式
    'layui_dropdown' => [
        'elem'           => null,
        'elemJs'         => null,
        'data'           => [],
        'id'             => null,
        'trigger'        => 'click',
        'closeOnClick'   => true,
        'show'           => false,
        'align'          => 'left',
        'isAllowSpread'  => true,
        'isSpreadItem'   => true,
        'accordion'      => false,
        'delay'          => [200, 300],
        'className'      => null,
        'style'          => null,
        'shade'          => 0,
        'templet'        => null,
        'templetJs'      => null,
        'content'        => null,
        'clickScope'     => '',
        'customName'     => [],
        'ready'          => null,
        'click'          => null,
        'close'          => null,
        'onClickOutside' => null,
        'disabledIds'    => [],
    ],
];
```

`TreeConfig` / `TableConfig` 及各类选项对象均为只读值对象，通过 `Support\Values` 严格校验类型（布尔项必须为 `bool`、数值项必须为 `int`、字符串项必须为 `string` 或 `null`，不做隐式转换）；未知配置键、空字段名、重复字段名、非法路径或非法数值均抛出 `InvalidArgumentException`。`Service::register()` 使用 `array_replace_recursive()` 按默认配置补齐应用配置中缺失的键，用户配置优先。

调用方法时传入的 `$options` 始终优先于对应配置段；`Config\ComponentConfig::section()` 负责读取配置段并合并覆盖值。

## 树字段映射（tree）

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

配置的字段名用于读取源数据；五个输出方法会自动补充 Layui 默认的 `id` / `title` 字段（原字段仍保留），前端无需配置 `customName`。`id` / `pid` / `title` / `children` / `is_last` / `checked` / `disabled` 之间必须互不相同。

### is_last：最终栏目判定

`tree.is_last` 默认 `is_last`，控制 `toTree()` / `toTreeTable()` 输出的最终栏目字段名：

- 改为其他字段名（如 `is_leaf`）可适配已有前端字段；
- 设为空字符串 `''` 可全局关闭该字段输出；
- 单次调用可通过 `$options['isLastKey']` 覆盖（传 `''` 关闭），组件默认可通过 `layui_tree.isLastKey` / `layui_tree_table.isLastKey` 设置（`null` 沿用 `tree.is_last`），详见 [树形组件](/guide/tree#is-last-最终栏目判定)。

### checked / disabled 节点状态

`tree.checked` 与 `tree.disabled` 指定源数据中表示节点状态的字段名，默认同名。`toTree()` / `toTreeTable()` 会将其规范化为 Layui 标准的布尔 `checked` / `disabled` 字段（缺失时输出 `false`），兼容 `bool`、`0/1`、`'0'/'1'`、`'true'/'false'` 与 `null`，其他值抛出 `InvalidArgumentException`：

```php
'tree' => [
    'checked'  => 'is_checked',  // 数据库字段映射到 Layui 的 checked
    'disabled' => 'is_disabled', // 数据库字段映射到 Layui 的 disabled
],
```

设为空字符串 `''` 表示关闭源字段的补充与规范化（未传 id 数组时源数据原样保留；传入 `selectedIds` / `disabledIds` 仍会输出状态）。各输出方法的状态呈现见 [按节点 id 数组设置状态](/guide/tree#按节点-id-数组设置状态)。

## 各组件独立配置

### layui_tree / layui_tree_table

| 键 | 默认值 | 说明 |
| --- | --- | --- |
| `rootPid` | `null` | 严格的根 pid；`null` 时按孤立父级判定根 |
| `childrenKey` | `null`（仅 `layui_tree`） | 子级字段名；`null` 沿用 `tree.children` |
| `pidKey` | `'parentId'`（仅 `layui_tree_table`） | 平铺输出的父级字段名 |
| `isParentKey` | `'isParent'`（仅 `layui_tree_table`） | 父节点标识字段名，`null` 关闭 |
| `isLastKey` | `null` | 最终栏目字段名；`null` 沿用 `tree.is_last`，`''` 关闭 |

### layui_menu / layui_nav

| 键 | 默认值 | 说明 |
| --- | --- | --- |
| `id` / `filter` / `class` | `null` / `null` / `''` | 容器 `id`、`lay-filter`、附加 class |
| `href` | `'javascript:;'` | 默认链接字符串；按节点生成链接需在调用时传闭包回调 |
| `selected` | `null` | 默认选中节点 id |
| `expanded` | `false` | 默认展开节点 id，`true` 表示全部展开 |
| `tree` / `side` / `accordion` | `false`（仅 `layui_nav`） | 垂直导航、侧边模式、手风琴 |

### layui_select

支持 [选择框选项一览](/guide/select#选项一览) 中的全部键，默认 `search` / `creatable` / `disabled` / `groupSelectable` 均为 `false`，`placeholder` / `class` 为空字符串，其余为 `null`。配置中开启 `creatable` 时必须同时开启 `search`，否则抛出 `InvalidArgumentException`。

### layui_table

`statusName` / `msgName` / `countName` / `dataName` 支持点路径，例如 Layui 官方 `demo3.json` 的结构：

```php
'layui_table' => [
    'statusName' => 'status',
    'statusCode' => 200,
    'msgName'    => 'message',
    'countName'  => 'total',
    'dataName'   => 'rows.item',
],
```

后端输出 `{"status":200,"message":"","total":8,"rows":{"item":[...]}}`，`LayuiTable::render()` / `script()` 会自动同步 `response` / `request` 并生成 `parseData`。请求参数名（`pageName` / `limitName` / `fieldName` / `orderName`）不允许包含点号；`defaultOrder` 只允许 `''` / `asc` / `desc`（不区分大小写）。完整示例见 [自定义响应结构与 parseData](/guide/table#自定义响应结构与-parsedata)。

### layui_page

设置默认分页地址与样式后，所有 `LayuiPage` 调用自动继承：

```php
'layui_page' => [
    'count'    => 100,
    'theme'    => '#1E9FFF',
    'url'      => '/articles?page={page}&limit={limit}',
    'query'    => ['keyword' => 'layui'],
],
```

`url` 支持 `{page}` / `{curr}` / `{limit}` / `{offset}` 占位符；`jump` 自定义 JS 回调与 `url` 互斥。完整选项见 [分页组件选项一览](/guide/page#选项一览)。

### layui_dropdown

设置默认触发方式、对齐与菜单数据后，所有 `LayuiDropdown` 调用自动继承：

```php
'layui_dropdown' => [
    'elem'    => 'action-menu',
    'trigger' => 'hover',
    'align'   => 'right',
    'delay'   => [200, 300],
    'click'   => 'function(data){console.log(data.id);}',
],
```

`elemJs` 与 `elem`、`templetJs` 与 `templet` 均互斥；`disabledIds` 按 id 禁用 `data` 中的菜单项。完整选项见 [下拉菜单组件选项一览](/guide/dropdown#选项一览)。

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

组件方法通过 `$options` 局部覆盖对应配置段：

```php
use Initearth\ThinkLayuiHelper\Layui\LayuiMenu;
use Initearth\ThinkLayuiHelper\Layui\LayuiTable;

LayuiTable::response($rows, count: 100, options: ['statusName' => 'status', 'statusCode' => 200]);
LayuiTable::page(options: ['pageName' => 'p', 'limitName' => 'size']);
echo (new LayuiMenu($list))->toMenu(['filter' => 'menu-demo']);
```

## 配置生效时机

`TreeConfig` 在构造 `TreeSource` / 组件时读取 `tree` 分组；各输出方法在调用时读取自己的组件配置段；`LayuiTable` / `LayuiPage` / `LayuiDropdown` 在每次静态方法调用时读取对应配置段。修改 `config/layui_helper.php` 后新建组件实例或重新调用方法即可生效。
