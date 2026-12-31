# 输出形式与组件能力矩阵

Layui 2 各组件的官方渲染机制并不相同：有的通过 JS `render()` 渲染（`tree`、`treeTable`、`table`、`laypage`、`dropdown`），有的直接输出静态 HTML（`menu`、`nav`、`form select`）。因此本项目按官方能力**按需**提供三类输出，不给不适用的组件强加空实现：

1. **HTML 结构**：可直接 `echo` 到模板中的容器、触发元素、菜单或 `<script type="text/html">` 模板。
2. **HTML 用的 render / 属性 JSON**：可直接嵌入 HTML 的属性 JSON（`lay-options`、`lay-search`）或 `xxx.render` 配置（配置数组、HTML 安全 JSON 字符串与完整脚本）。
3. **返回 JSON 格式的数据接口**：供控制器直接返回的纯数据数组 / `JsonResponse`。

## 能力矩阵

| 组件 | HTML 结构 | HTML 用的 render / 属性 JSON | JSON 接口数据 |
| --- | --- | --- | --- |
| `LayuiTree` | `toHtml()` 容器 `<div>` | `toRenderConfig()` / `toRenderJson()` / `toRenderScript()` | `toTree()`（嵌套树数组） |
| `LayuiTreeTable` | `toHtml()` 容器 `<table>` | `toRenderConfig()` / `toRenderJson()` / `toRenderScript()` | `toTreeTable()`（平铺行数组） |
| `LayuiTable` | `html()` 容器 `<table>`、`lay-options` 模板渲染与 `<script type="text/html">` | `render()` / `renderJson()` / `script()` | `response()` / `error()` / `jsonResponse()` / `jsonError()` |
| `LayuiPage` | `links()` 静态分页 HTML | `config()` / `configJson()` / `script()` | 不适用（官方无 laypage 专用响应协议） |
| `LayuiDropdown` | `html()` 带 `lay-options` 的触发元素 | `config()` / `configJson()` / `script()` | `items()` / `data()`（菜单 data 数组） |
| `LayuiMenu` | `toMenu()` `ul.layui-menu` | 已内嵌 `lay-options` 属性 JSON | 不适用（官方为静态 HTML 组件；JSON 数据可用 `LayuiTree::toTree()`） |
| `LayuiNav` | `toNav()` `ul.layui-nav` | 不适用（官方 nav 无 `lay-options` 自动渲染） | 不适用 |
| `LayuiSelect` | `toSelect()` `<select>` / `<optgroup>` / `<option>` | 已内嵌 `lay-search` 等属性 JSON | 不适用（官方 select 无异步接口协议） |

> HTML 安全：`Support\Html::json()` 使用 `JSON_HEX_TAG | JSON_HEX_AMP` 转义 `<`、`>`、`&`，适合嵌入内联 `<script>`；`Html::jsonAttribute()` 额外转义 `'` 与 `"`，适合单引号包裹的 HTML 属性。JS 函数表达式在 `config()` 中以占位符表示（`__LAYUI_TREE_JS__`、`__LAYUI_TREE_TABLE_JS__`、`__LAYUI_DROPDOWN_JS__`），`*Json()` 始终输出纯 JSON（移除占位符键），`*Script()` 负责还原函数表达式并转义 `</script`。

## tree / treeTable

`tree.render` / `treeTable.render` 通过 `elem` 选择器绑定容器，官方不支持 `lay-options` 自动渲染，因此 `toHtml()` 只输出与 `elem` 对应的容器：

```php
use Initearth\ThinkLayuiHelper\Layui\LayuiTree;

$tree = new LayuiTree($rows);

echo $tree->toHtml(['elem' => 'category-tree', 'class' => 'my-tree']);
echo $tree->toRenderScript([
    'elem'         => 'category-tree',
    'showCheckbox' => true,
    'accordion'    => true,
    'click'        => 'function(obj){console.log(obj.data);}',
]);
```

`toRenderConfig()` 返回 `tree.render` 配置数组（含 `data` 与官方组件级选项），`toRenderJson()` 返回可嵌入 HTML 的纯 JSON（自动移除 JS 回调键），`toRenderScript()` 输出完整 `layui.use('tree', ...)` 调用。`toRenderConfig()` / `toRenderJson()` / `toRenderScript()` 与 `toTree()` 同样接受 `$selectedIds` / `$disabledIds`。

`treeTable.render` 需同时提供 `cols` 与 `tree.data`；`mode => 'flat'`（默认）使用 `toTreeTable()` 平铺数据并设 `tree.isSimpleData = true`，`mode => 'nested'` 使用 `toTree()` 嵌套数据：

```php
use Initearth\ThinkLayuiHelper\Layui\LayuiTreeTable;

$tableTree = new LayuiTreeTable($rows);

echo $tableTree->toHtml(['elem' => 'category-table']);
echo $tableTree->toRenderScript([
    'elem' => 'category-table',
    'cols' => [['field' => 'title', 'title' => '栏目名称']],
    'tree' => ['expandAllDefault' => true, 'cascade' => 'parent'],
]);
```

`toTree()` / `toTreeTable()` 返回的纯数组可直接由控制器 `return json(...)` 作为接口数据；需要统一 `JsonResponse` 时可使用 `initearth/think-response` 或 `LayuiTable::jsonResponse()`。

## table

官方 table 支持方法配置渲染、模板配置渲染（`lay-options`）与静态表格初始化。`LayuiTable::html()` 覆盖前两种 HTML 结构：

```php
use Initearth\ThinkLayuiHelper\Layui\LayuiTable;

// 方法配置渲染：仅容器，后续用 table.render 配置数组
echo LayuiTable::html(['elem' => 'user-table', 'filter' => 'user']);
echo LayuiTable::script([
    'elem' => '#user-table',
    'url'  => '/api/users',
    'cols' => LayuiTable::columns(['id', 'username']),
]);

// 模板配置渲染：同时提供 columns 与 url 时输出 <table lay-options='{"url":"..."}'> 与 <th lay-options='{...}'>
echo LayuiTable::html([
    'elem'      => 'user-template-table',
    'url'       => '/api/users',
    'columns'   => ['id', ['field' => 'username', 'title' => '用户名']],
    'templates' => ['userToolbar' => '<button class="layui-btn">新增</button>'],
]);
```

`render()` 生成 `table.render` 配置数组，`renderJson()` 输出 HTML 安全 JSON，`response()` / `jsonResponse()` 返回与前端 `response` / `request` / `parseData` 同步的接口数据。

## dropdown / laypage

官方 dropdown 允许把除 `elem` 外的基础属性写在触发元素的 `lay-options` 中：

```php
use Initearth\ThinkLayuiHelper\Layui\LayuiDropdown;

echo LayuiDropdown::html([
    'elem'    => 'action-menu',
    'trigger' => 'hover',
    'align'   => 'right',
], ['title' => '操作']);

echo LayuiDropdown::script([
    'elem' => 'action-menu',
    'data' => [['title' => '编辑', 'id' => 'edit']],
]);
```

`html()` 的 `$htmlOptions` 支持 `tag` / `class` / `title` / `icon` / `filter` / `style`；`configJson()` 输出移除 JS 占位符后的纯 JSON，`items()` / `data()` 输出可作为接口返回的菜单 `data`。

laypage 已有 `links()` 静态 HTML 与 `config()` render 配置；`configJson()` 进一步输出移除动态 `jump` 的纯 JSON（自定义地址跳转回调需使用 `script()`）。laypage 官方没有专用异步响应结构，因此不新增 JSON 接口方法。

## menu / nav / form select

- `LayuiMenu::toMenu()` 与 `LayuiNav::toNav()` 直接输出 `ul.layui-menu` / `ul.layui-nav`；menu 官方支持 `lay-options` 设置菜单列表与菜单项属性，当前渲染器已生成对应属性 JSON，nav 无此机制。
- `LayuiSelect::toSelect()` 直接输出 `<select>`（含 `lay-search` 属性 JSON、`optgroup` 与 `option`），官方无异步数据接口协议，因此三者均不新增 JSON 接口方法。
