# think-layui-helper

面向 ThinkPHP 8.1+ 与 Layui 2 的树形结构与表格助手：把扁平数据（默认 `id` / `pid` / `title`）转换为 `tree`、`treeTable`、`table`、`menu`、`nav`、`form select` 所需的数据、配置或 HTML。

[文档站点](https://initearth.github.io/think-layui-helper/) · [GitHub](https://github.com/initearth/think-layui-helper) · MIT

## 环境要求

| 依赖 | 版本 |
| --- | --- |
| PHP | `^8.4` |
| ThinkPHP | `^8.1` |
| Layui | `2.14+`（前端） |
| `initearth/think-response` | `^9.0` |

## 安装

```bash
composer require initearth/think-layui-helper
php think service:discover
php think vendor:publish
```

服务会自动注册并补齐 `config/layui_helper.php` 中缺失的配置键。

## 快速开始

### 树形数据

```php
use Initearth\ThinkLayuiHelper\LayuiTree;

$list = [
    ['id' => 1, 'pid' => 0, 'title' => '一级栏目一'],
    ['id' => 2, 'pid' => 0, 'title' => '一级栏目二'],
    ['id' => 3, 'pid' => 1, 'title' => '二级栏目一'],
];

$tree = new LayuiTree($list);

$tree->toTree();                   // tree.render 的 data（含 is_last / checked / disabled）
$tree->toTreeTable();              // treeTable.render 的 data（含 is_last / checked / disabled）
$tree->toMenu();                   // ul.layui-menu
$tree->toNav(['tree' => true]);    // 垂直导航
$tree->toSelect(['search' => true, 'placeholder' => '请选择栏目']);
```

上述五个输出方法均支持 `checked` / `disabled` 节点 id 数组，例如 `$tree->toTree(checked: [3], disabled: [2])`、`$tree->toMenu(checked: [3], disabled: [2, 4])`，与源数据中的 `checked` / `disabled` 字段取并集。`is_last: true` 表示无子级的最终栏目，可用于限制只有最终栏目才能写入内容；字段名由 `config/layui_helper.php` 的 `tree.is_last` 控制。
节点布尔状态兼容 `0/1`、`'0'/'1'`，源字段名可在 `tree.checked` / `tree.disabled` 配置。

### 表格响应

```php
use Initearth\ThinkLayuiHelper\LayuiTable;

$paginator = \app\model\Article::order('id', 'desc')->paginate(10);

return LayuiTable::jsonResponse($paginator); // 统一 JsonResponse：{"code":0,"msg":"","count":100,"data":[...]}
```

`response()` / `error()` 返回纯数组，`jsonResponse()` / `jsonError()` 通过 `initearth/think-response` 返回统一 `JsonResponse`。

## 核心能力

- **不可变树实例**：只读配置对象，无全局单例；一次线性建索引，遍历循环引用安全。
- **最终栏目标识与节点状态**：`toTree()` / `toTreeTable()` 输出 `is_last`、`checked`、`disabled`，字段名可配置或关闭。
- **Layui 2 组件适配**：`tree` / `treeTable` / `menu` / `nav` / `form select`（搜索、分组、可创建选项）。
- **表格服务端封装**：响应、分页/排序/搜索参数解析、列配置与 `table.render` 脚本生成。
- **响应协议同步**：响应字段支持 `rows.item` 等点路径，前端自动获得 `response` / `request` / `parseData`。
- **严格校验**：未知配置键、非法路径与重复主键立即抛错；HTML 输出始终转义。

## 文档

- [快速开始](docs/guide/getting-started.md) · [配置](docs/guide/configuration.md) · [项目结构](docs/guide/structure.md)
- [树形组件](docs/guide/tree.md) · [选择框](docs/guide/select.md) · [表格组件](docs/guide/table.md)
- [LayuiTree API](docs/api/tree.md) · [LayuiTable API](docs/api/table.md)

文档站点源码位于本仓库 `docs/`，本地预览：

```bash
cd docs && npm install && npm run dev
```

## 目录结构

```
config/layui_helper.php    # 默认配置
src/
  Service.php              # ThinkPHP 服务
  LayuiTree.php            # 不可变树形工具
  LayuiTable.php           # 表格工具门面
  Config/                  # 只读 TreeConfig / TableConfig
  Support/                 # Arr 点路径、Html 转义
  Tree/                    # 节点、索引、构建与 HTML 渲染
  Table/                   # 响应、请求解析、列配置与脚本渲染
tests/                     # 自测脚本
docs/                      # VitePress 文档站
```

## 测试

```bash
composer test
```

## License

[MIT](LICENSE)
