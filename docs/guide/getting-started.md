# 快速开始

`initearth/think-layui-helper` 面向 PHP `^8.4` 与 ThinkPHP `^8.1`，把扁平 `id` / `pid` / `title` 数据转换为 Layui 2 的 `tree`、`treeTable`、`menu`、`nav`、`form select`、`dropdown`、`laypage` 与 `table` 所需的数据、HTML 与前端配置，并通过 `initearth/think-response` 提供统一 `JsonResponse`。

## 环境要求

| 依赖 | 版本 |
| --- | --- |
| PHP | `^8.4` |
| ThinkPHP | `^8.1` |
| `initearth/think-response` | `^9.0`（Composer 自动安装） |
| `ext-json` | 必需 |
| Layui | `2.14+`（前端） |

## 安装

```bash
composer require initearth/think-layui-helper
php think service:discover
php think vendor:publish
```

`Service::register()` 会按配置段递归补齐 `config/layui_helper.php` 中缺失的键，应用配置优先。发布后的配置包含共享 `tree` 与八个组件独立配置段，详见 [配置](/guide/configuration)。

## 准备数据

```php
$list = [
    ['id' => 1, 'pid' => 0, 'title' => '一级栏目一'],
    ['id' => 2, 'pid' => 0, 'title' => '一级栏目二'],
    ['id' => 3, 'pid' => 1, 'title' => '二级栏目一'],
    ['id' => 4, 'pid' => 1, 'title' => '二级栏目二'],
    ['id' => 5, 'pid' => 2, 'title' => '二级栏目三'],
];
```

每行必须包含配置的 `id` 与 `pid` 字段（支持 `null` 作为根），`title` 用于标题输出。字段名不同只需覆盖 `tree` 配置段。

## 树形组件

`src/Layui/` 为每种 Layui 组件提供一个独立入口类。五个树形组件可共享同一个不可变 `TreeSource`，避免重复建立索引：

```php
use Initearth\ThinkLayuiHelper\Layui\LayuiMenu;
use Initearth\ThinkLayuiHelper\Layui\LayuiNav;
use Initearth\ThinkLayuiHelper\Layui\LayuiSelect;
use Initearth\ThinkLayuiHelper\Layui\LayuiTree;
use Initearth\ThinkLayuiHelper\Layui\LayuiTreeTable;
use Initearth\ThinkLayuiHelper\Tree\TreeSource;

$source = TreeSource::from($list);

$treeData   = (new LayuiTree($source))->toTree();                                  // tree.render 的 data
$tableData  = (new LayuiTreeTable($source))->toTreeTable();                        // treeTable.render 的 data
$menuHtml   = (new LayuiMenu($source))->toMenu();                                  // <ul class="layui-menu">…
$navHtml    = (new LayuiNav($source))->toNav(['tree' => true]);                    // 垂直导航 HTML
$selectHtml = (new LayuiSelect($source))->toSelect(['search' => true, 'placeholder' => '请选择栏目']);
```

也可以直接传入原始数据或自定义 `TreeConfig`：`new LayuiTree($list)`、`LayuiTree::of($list, $config)`。五个输出方法采用统一签名：

```php
toTree(array $options = [], array $selectedIds = [], array $disabledIds = []): array
toTreeTable(array $options = [], array $selectedIds = [], array $disabledIds = []): array
toMenu(array $options = [], array $selectedIds = [], array $disabledIds = []): string
toNav(array $options = [], array $selectedIds = [], array $disabledIds = []): string
toSelect(array $options = [], array $selectedIds = [], array $disabledIds = []): string
```

`selectedIds` / `disabledIds` 是默认选中与默认禁止选中的节点 id 数组，与源数据 `checked` / `disabled` 字段取并集；`toTree()` / `toTreeTable()` 还会按实际输出的子级重新判定并输出 `is_last` 布尔字段，业务层可据此限制仅最终栏目写入内容：

```php
$data = (new LayuiTree($source))->toTree(selectedIds: [3], disabledIds: [2]);
$flat = (new LayuiTreeTable($source))->toTreeTable(['rootPid' => 0], selectedIds: [3], disabledIds: [2]);
echo (new LayuiMenu($source))->toMenu(selectedIds: [3], disabledIds: [2, 4]);
echo (new LayuiSelect($source))->toSelect(['search' => true], selectedIds: [3], disabledIds: [2]);
```

`LayuiTree` 与 `LayuiTreeTable` 同时提供 `toHtml()`、`toRenderConfig()`、`toRenderJson()`、`toRenderScript()` 输出容器与 `render` 配置，详见 [输出形式与能力矩阵](/guide/output-formats) 与 [树形组件](/guide/tree)。

### 在控制器中返回树数据

```php
namespace app\controller;

use Initearth\ThinkLayuiHelper\Layui\LayuiTree;

class Menu
{
    public function index()
    {
        $list = \app\model\Menu::select()->toArray();

        return json((new LayuiTree($list))->toTree());
    }
}
```

## 表格响应

```php
use Initearth\ThinkLayuiHelper\Layui\LayuiTable;

$paginator = \app\model\Article::order('id', 'desc')->paginate(10);

return LayuiTable::jsonResponse($paginator);
```

`jsonResponse()` 返回 `initearth/think-response` 的统一 `Initearth\ThinkResponse\http\JsonResponse`，默认响应体：

```json
{"code":0,"msg":"","count":100,"data":[...]}
```

如需纯数组可调用 `LayuiTable::response($paginator)`；错误响应用 `jsonError()` / `error()`。响应字段支持 `rows.item` 点路径并自动同步前端 `response` / `request` / `parseData`，详见 [表格组件](/guide/table)。

## 分页组件

```php
use Initearth\ThinkLayuiHelper\Layui\LayuiPage;

echo LayuiPage::script([
    'elem'  => 'pager',
    'count' => 100,
    'url'   => '/articles?page={page}&limit={limit}',
]);

// 或输出不依赖 JS 的静态分页链接
echo LayuiPage::links([
    'count' => 100,
    'url'   => '/articles?page={page}&limit={limit}',
]);
```

`url` 支持 `{page}` / `{curr}` / `{limit}` / `{offset}` 占位符，`query` 可附加筛选参数，详见 [分页组件](/guide/page)。

## 下拉菜单

```php
use Initearth\ThinkLayuiHelper\Layui\LayuiDropdown;

echo LayuiDropdown::script([
    'elem'  => 'action-menu',
    'data'  => [
        ['title' => '编辑', 'id' => 'edit'],
        ['type' => '-'],
        ['title' => '更多', 'id' => 'more', 'type' => 'group', 'child' => [
            ['title' => '删除', 'id' => 'del'],
        ]],
    ],
    'click' => 'function(data){console.log(data.id);}',
]);
```

`LayuiDropdown::data($list)` 可直接把扁平 `id` / `pid` 行数据转换为下拉菜单 `data`，详见 [下拉菜单组件](/guide/dropdown)。

## 下一步

- [配置](/guide/configuration)：共享字段映射、八个组件独立配置段与运行时覆盖
- [输出形式与能力矩阵](/guide/output-formats)：HTML、render/属性 JSON 与 JSON 接口数据
- [树形组件](/guide/tree) · [选择框](/guide/select) · [表格组件](/guide/table) · [分页组件](/guide/page) · [下拉菜单](/guide/dropdown)
- [完整示例](/guide/examples) · [常见问题](/guide/faq) · [项目结构](/guide/structure) · [API 参考](/api/tree)
