# initearth/think-layui-helper

ThinkPHP 8 树形结构与 Layui 组件扩展：把扁平数据（默认 `id` / `pid` / `title`）转换为 `tree`、`treeTable`、`table`、`menu`、`nav` 所需的数据、配置或 HTML，也可用于无限极分类。

**文档站点：<https://initearth.github.io/think-layui-helper/>** · [GitHub](https://github.com/initearth/think-layui-helper) · MIT License

## 特性

- 面向 ThinkPHP 8，自动注册服务并发布 `config/layui_helper.php`
- 字段名与分页、排序参数可统一配置，兼容旧版扁平配置
- 输出 Layui `tree` 嵌套数据、`treeTable` 平铺数据、`menu` / `nav` HTML
- 封装 `table` 服务端响应、分页/排序/搜索参数解析与列配置
- 提供直接子级、后代、父级、祖先 ID 查询
- 模块化实现，树数据线性建索引，循环引用安全

## 安装

```bash
composer require initearth/think-layui-helper
```

ThinkPHP 8 项目在执行 Composer 脚本时会自动注册服务并发布配置文件。若未自动执行，手动运行：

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

$tree = LayuiTree::instance()->init($list);

$treeData  = $tree->toTree();                  // tree.render 的 data
$tableData = $tree->toTreeTable();             // treeTable.render 的 data
$menuHtml  = $tree->toMenu();                  // ul.layui-menu
$navHtml   = $tree->toNav(['tree' => true]);   // 垂直导航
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
| [配置](https://initearth.github.io/think-layui-helper/guide/configuration.html) | `tree` / `table` 分组配置、自定义字段与运行时覆盖 |
| [树形组件](https://initearth.github.io/think-layui-helper/guide/tree.html) | `toTree` / `toTreeTable` / `toMenu` / `toNav` 与前端用法 |
| [表格组件](https://initearth.github.io/think-layui-helper/guide/table.html) | 服务端响应、分页/排序/搜索、列配置与渲染 |
| [项目结构](https://initearth.github.io/think-layui-helper/guide/structure.html) | 模块分层、设计要点与测试方式 |
| [LayuiTree API](https://initearth.github.io/think-layui-helper/api/tree.html) | 构造、单例、输出、节点查询与传统方法 |
| [LayuiTable API](https://initearth.github.io/think-layui-helper/api/table.html) | 响应、请求解析、列配置与渲染方法 |

文档站点源码位于本仓库的 `gh-pages` 分支 `docs/` 目录，可通过 VitePress 本地预览：

```bash
cd docs && npm install && npm run dev
```

## 目录结构

```
config/layui_helper.php      # 默认配置（发布到应用 config/）
src/
  Service.php                # ThinkPHP 服务入口
  LayuiTree.php              # LayuiTree 门面
  LayuiTable.php             # LayuiTable 门面
  Config/ConfigManager.php   # 配置读取与合并
  Support/Html.php           # HTML / JSON 转义
  Tree/                      # 字段映射、索引、树数据构建与 HTML 渲染
  Table/                     # 响应、请求解析、列配置与渲染
tests/                       # 自测脚本与 PSR-4 引导
docs/                        # VitePress 文档站点源码
```

## 测试

```bash
composer test
```

也可以单独运行 `php tests/layui_tree_test.php`、`php tests/layui_table_test.php` 或 `php tests/thinkphp_config_test.php`。

## License

[MIT](LICENSE)
