# initearth/think-layui-helper

面向 ThinkPHP 8 与 Layui 的树形结构与表格助手：把扁平数据（默认 `id` / `pid` / `title`）转换为 `tree`、`treeTable`、`table`、`menu`、`nav` 与 `form select` 所需的数据、配置或 HTML。

**文档站点：<https://initearth.github.io/think-layui-helper/>** · [GitHub](https://github.com/initearth/think-layui-helper) · MIT License

## 特性

- PHP 8.3+ 全量严格类型、只读配置对象、不可变树实例，无全局可变单例
- 一次线性扫描建立主键/父级索引，后代、祖先与构建遍历均对循环引用安全
- 输出 Layui `tree` 嵌套数据、`treeTable` 平铺数据、`menu` / `nav` HTML 与 `form select` 选择框（搜索、分组、可创建选项）
- 封装 `table` 服务端响应、分页/排序/搜索参数解析与列配置，支持点路径响应字段并自动同步前端 `response` / `request` / `parseData`
- 配置键与渲染选项未知时立即抛错，HTML 输出始终转义

## 安装

```bash
composer require initearth/think-layui-helper
```

ThinkPHP 8 项目执行 Composer 脚本时会自动注册服务并发布配置文件。若未自动执行，手动运行：

```bash
php think service:discover
php think vendor:publish
```

## 快速开始

### 树形组件

```php
use Initearth\ThinkLayuiHelper\LayuiTree;

$list = [
    ['id' => 1, 'pid' => 0, 'title' => '一级栏目一'],
    ['id' => 2, 'pid' => 0, 'title' => '一级栏目二'],
    ['id' => 3, 'pid' => 1, 'title' => '二级栏目一'],
];

$tree = new LayuiTree($list);

$treeData  = $tree->toTree();                  // tree.render 的 data
$tableData = $tree->toTreeTable();             // treeTable.render 的 data
$menuHtml  = $tree->toMenu();                  // ul.layui-menu
$navHtml   = $tree->toNav(['tree' => true]);   // 垂直导航
$selectHtml = $tree->toSelect([                // Layui 2 form select
    'placeholder' => '请选择栏目',
    'search'      => true,
]);
```

### 表格组件

```php
use Initearth\ThinkLayuiHelper\LayuiTable;

$paginator = \app\model\Article::order('id', 'desc')->paginate(10);

return json(LayuiTable::response($paginator)); // {"code":0,"msg":"","count":100,"data":[...]}
```

详细配置、前端渲染示例与完整方法说明请见下方文档导航。

## 文档导航

| 文档 | 说明 |
| --- | --- |
| [快速开始](https://initearth.github.io/think-layui-helper/guide/getting-started.html) | 安装、准备数据与第一个示例 |
| [配置](https://initearth.github.io/think-layui-helper/guide/configuration.html) | `tree` / `table` 分组配置与运行时覆盖 |
| [树形组件](https://initearth.github.io/think-layui-helper/guide/tree.html) | `toTree` / `toTreeTable` / `toMenu` / `toNav` 与前端用法 |
| [选择框](https://initearth.github.io/think-layui-helper/guide/select.html) | `toSelect` 与 Layui 2 `lay-search` / `lay-creatable` / `optgroup` |
| [表格组件](https://initearth.github.io/think-layui-helper/guide/table.html) | 服务端响应、分页/排序/搜索、列配置与渲染 |
| [项目结构](https://initearth.github.io/think-layui-helper/guide/structure.html) | 模块分层、设计要点与测试方式 |
| [LayuiTree API](https://initearth.github.io/think-layui-helper/api/tree.html) | 构造、不可变更新、输出与节点查询 |
| [LayuiTable API](https://initearth.github.io/think-layui-helper/api/table.html) | 响应、请求解析、列配置与渲染 |

文档站点源码位于本仓库的 `gh-pages` 分支 `docs/` 目录，可通过 VitePress 本地预览：

```bash
cd docs && npm install && npm run dev
```

## 目录结构

```
config/layui_helper.php      # 默认配置（发布到应用 config/）
src/
  Service.php                # ThinkPHP 服务入口
  LayuiTree.php              # 不可变树形工具
  LayuiTable.php             # 表格工具门面
  Config/                    # 只读 TreeConfig / TableConfig
  Support/Html.php           # HTML / JSON 属性转义
  Tree/                      # 节点、索引、数据构建与 HTML 渲染
  Table/                     # 响应、请求解析、列配置与渲染
tests/                       # 自测脚本与断言工具
docs/                        # VitePress 文档站点源码
```

## 测试

```bash
composer test
```

也可以单独运行 `php tests/tree_test.php`、`php tests/select_test.php`、`php tests/table_test.php` 或 `php tests/config_test.php`。

## License

[MIT](LICENSE)
