# 快速开始

`initearth/think-layui-helper` 面向 ThinkPHP 8.1+ 与 PHP 8.4+，把扁平数据（默认 `id` / `pid` / `title`）转换为 Layui 2 的 `tree`、`treeTable`、`table`、`menu`、`nav`、`form select` 所需的数据、配置或 HTML，并通过 `initearth/think-response` 提供统一 JSON 响应。

## 环境要求

| 依赖 | 版本 |
| --- | --- |
| PHP | `^8.4` |
| ThinkPHP | `^8.1` |
| `initearth/think-response` | `^9.0`（由 Composer 自动安装） |
| Layui | `2.14+`（前端） |

## 安装

```bash
composer require initearth/think-layui-helper
php think service:discover
php think vendor:publish
```

ThinkPHP 8 项目在 Composer 脚本中通常会自动执行后两条命令；若未自动执行，手动运行以注册服务并发布 `config/layui_helper.php`。服务自动补齐应用配置中缺失的键，用户配置优先。

## 准备数据

```php
$list = [
    ['id' => 1, 'pid' => 0, 'title' => '一级栏目一', 'is_last' => false],
    ['id' => 2, 'pid' => 0, 'title' => '一级栏目二', 'is_last' => false],
    ['id' => 3, 'pid' => 1, 'title' => '二级栏目一', 'is_last' => false],
    ['id' => 4, 'pid' => 1, 'title' => '二级栏目二', 'is_last' => true],
    ['id' => 5, 'pid' => 2, 'title' => '二级栏目三', 'is_last' => true],
    ['id' => 6, 'pid' => 3, 'title' => '三级栏目一', 'is_last' => true],
];
```

## 树形输出

`src/Layui/` 为每种 Layui 组件提供独立入口类，可共享同一个 `TreeSource`：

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

也可以直接传入原始数据或字段配置：`new LayuiTree($list)`、`LayuiTreeTable::of($list, $config)`。五个输出方法采用统一签名 `(array $options = [], array $selectedIds = [], array $disabledIds = [])`，可指定输出选项、默认选中与默认禁止选中的节点 id：

```php
echo (new LayuiMenu($source))->toMenu(selectedIds: [3], disabledIds: [2, 4]);
echo (new LayuiSelect($source))->toSelect(['search' => true], selectedIds: [4, 5], disabledIds: [6]);
$data = (new LayuiTree($source))->toTree(['rootPid' => 0], selectedIds: [3]);
```

`is_last: true` 表示无子级的最终栏目，业务层可据此限制仅最终栏目写入内容；字段名由 `tree.is_last` 控制，`toTree()` / `toTreeTable()` 会按实际输出的子级重新判定并覆盖源数据中的 `is_last`。

`TreeSource` 与各组件均不可变：`withRows()` / `withConfig()` 返回新实例，不会修改已有实例。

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

`jsonResponse()` 返回 `initearth/think-response` 的统一 `JsonResponse`，默认响应体：

```json
{"code":0,"msg":"","count":100,"data":[...]}
```

如需纯数组，可使用 `LayuiTable::response($paginator)`；错误响应使用 `jsonError()` / `error()`。

## 下一步

- [配置](/guide/configuration)：字段映射、点路径响应与运行时覆盖
- [树形组件](/guide/tree)：各组件输出选项、`is_last`、`checked` / `disabled`、menu 与 nav
- [选择框](/guide/select)：搜索、分组、可创建选项
- [表格组件](/guide/table)：响应、参数解析、列配置与 `parseData`
