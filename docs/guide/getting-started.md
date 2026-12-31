# 快速开始

`initearth/think-layui-helper` 是面向 ThinkPHP 8（PHP 8.3+）的树形结构与 Layui 组件扩展，可把扁平数据（默认 `id` / `pid` / `title`）转换为 Layui `tree`、`treeTable`、`table`、`menu`、`nav` 所需的数据、配置或 HTML。

## 安装

```bash
composer require initearth/think-layui-helper
```

ThinkPHP 8 项目在执行 Composer 脚本时会自动运行 `php think service:discover` 和 `php think vendor:publish`，从而注册服务并发布配置文件。

如果没有自动执行，手动运行：

```bash
php think service:discover
php think vendor:publish
```

## 准备数据

```php
$list = [
    ['id' => 1, 'pid' => 0, 'title' => '一级栏目一'],
    ['id' => 2, 'pid' => 0, 'title' => '一级栏目二'],
    ['id' => 3, 'pid' => 1, 'title' => '二级栏目一'],
    ['id' => 4, 'pid' => 1, 'title' => '二级栏目二'],
    ['id' => 5, 'pid' => 2, 'title' => '二级栏目三'],
    ['id' => 6, 'pid' => 3, 'title' => '三级栏目一'],
];
```

## 转换为 Layui 数据

```php
use Initearth\ThinkLayuiHelper\LayuiTree;

$tree = new LayuiTree($list);

$treeData  = $tree->toTree();                  // tree.render 的 data
$tableData = $tree->toTreeTable();             // treeTable.render 的 data
$menuHtml  = $tree->toMenu();                  // <ul class="layui-menu">…
$navHtml   = $tree->toNav(['tree' => true]);   // 垂直导航 HTML
```

`LayuiTree` 是不可变对象：构造时建立索引，`withRows()` / `withConfig()` 返回新实例，不会修改已有实例。

## 在控制器中返回 JSON

```php
namespace app\controller;

use Initearth\ThinkLayuiHelper\LayuiTree;

class Menu
{
    public function index()
    {
        $list = \app\model\Menu::select()->toArray();

        return json((new LayuiTree($list))->toTree());
    }
}
```

## 表格数据响应

```php
use Initearth\ThinkLayuiHelper\LayuiTable;

$paginator = \app\model\Article::order('id', 'desc')->paginate(10);

return json(LayuiTable::response($paginator));
```

默认输出：

```json
{"code":0,"msg":"","count":100,"data":[...]}
```

接下来可阅读 [配置](/guide/configuration)、[树形组件](/guide/tree) 和 [表格组件](/guide/table)。
