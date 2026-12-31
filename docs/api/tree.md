# Layui 树形组件 API

组件入口位于 `Initearth\ThinkLayuiHelper\Layui`，共享数据源与渲染基础设施位于 `Initearth\ThinkLayuiHelper\Tree`。

## 组件入口

| 类 | 输出方法 | 说明 |
| --- | --- | --- |
| `LayuiTree` | `toTree(array $options = [], array $selectedIds = [], array $disabledIds = []): array` | Layui tree 嵌套数据；默认参数下的结果在实例内缓存 |
| `LayuiTree` | `toHtml()` / `toRenderConfig()` / `toRenderJson()` / `toRenderScript()` | tree HTML 容器与 `tree.render` 配置、`*Json()` 与脚本 |
| `LayuiTreeTable` | `toTreeTable(array $options = [], array $selectedIds = [], array $disabledIds = []): array` | Layui treeTable 平铺数据（深度优先） |
| `LayuiTreeTable` | `toHtml()` / `toRenderConfig()` / `toRenderJson()` / `toRenderScript()` | treeTable HTML 容器与 `treeTable.render` 配置、`*Json()` 与脚本 |
| `LayuiMenu` | `toMenu(array $options = [], array $selectedIds = [], array $disabledIds = []): string` | Layui menu 的 HTML 结构 |
| `LayuiNav` | `toNav(array $options = [], array $selectedIds = [], array $disabledIds = []): string` | Layui nav 的 HTML 结构 |
| `LayuiSelect` | `toSelect(array $options = [], array $selectedIds = [], array $disabledIds = []): string` | Layui 2 form select 的 HTML 结构 |

`$selectedIds` / `$disabledIds` 均为节点 id 数组（`list<int\|string>`），用于默认选中与默认禁止选中，按字符串匹配并与源数据中的 `checked` / `disabled` 字段取并集；非法元素抛出 `InvalidArgumentException`。渲染映射见 [按节点 id 数组设置状态](/guide/tree#按节点-id-数组设置状态)。

`toTree()` 与 `toTreeTable()` 默认包含以下布尔字段：

- `is_last`：`true` 表示无子级的最终栏目（可写入内容），`false` 表示父栏目；字段名由 `tree.is_last` 控制，依据实际输出的子级判定。
- `checked`：节点初始是否选中（需前端 `showCheckbox: true`）；源字段由 `tree.checked` 指定。
- `disabled`：节点是否禁用；源字段由 `tree.disabled` 指定。

`checked` / `disabled` 兼容 `bool`、`0/1`、`'0'/'1'`、`'true'/'false'` 与 `null`，统一输出布尔值；对应配置设为 `''` 可关闭源字段映射（传入 id 数组仍会输出状态）。

### HTML 容器与 render 配置

`LayuiTree::toHtml(array $options = []): string` 输出 `<div id="..." class="layui-tree"></div>`；`LayuiTreeTable::toHtml()` 输出 `<table id="..." class="layui-table"></table>`。二者均支持 `elem` / `class` / `style`。

`toRenderConfig(array $options = [], array $selectedIds = [], array $disabledIds = []): array` 返回官方 render 配置数组（含 `data`）：

- `TreeRenderOptions`（`tree`）：`elem`、`id`、`showCheckbox`、`edit`、`accordion`、`onlyIconControl`、`isJump`、`showLine`、`customName`、`text`，以及 JS 回调 `click` / `oncheck` / `operate`。
- `TreeTableRenderOptions`（`treeTable`）：`elem`、`id`、`cols`、`height`、`page`、`limit`、`limits`、`cellMinWidth`、`title`、`skin`、`size`、`even`、`mode`（`flat` / `nested`）、`tree`（官方 `tree` 子选项与 `async`），支持 `beforeExpand` / `onExpand` / `tree.async.format` JS 回调。

`toRenderJson()` 输出可嵌入 HTML 的纯 JSON（移除 JS 回调键）；`toRenderScript()` 输出完整 `layui.use` 调用并还原 JS 函数表达式。详见 [输出形式与能力矩阵](/guide/output-formats)。

## 共享数据源 TreeSource

`Initearth\ThinkLayuiHelper\Tree\TreeSource`（`readonly`）：一次构建 `TreeIndex` 与 `TreeBuilder`，供多个组件共享，避免重复建索引。

| 方法 | 说明 |
| --- | --- |
| `__construct(array $rows = [], ?TreeConfig $config = null)` | 创建只读数据源并建立索引；未传配置时从 `layui_helper.tree` 读取 |
| `static from(iterable $rows = [], ?TreeConfig $config = null): self` | 静态工厂，接受数组、`Collection` 或 `Traversable` |
| `index(): TreeIndex` / `builder(): TreeBuilder` | 获取共享索引与数据构建器 |
| `withRows(iterable $rows): self` / `withConfig(TreeConfig $config): self` | 不可变更新，返回新数据源 |
| `childrenOf(int\|string\|null $pid): array` | 直接子级（list） |
| `descendantsOf(int\|string $id, bool $includeSelf = false): array` | 全部后代（深度优先） |
| `descendantIdsOf(int\|string $id, bool $includeSelf = false): array` | 全部后代 ID |
| `parentOf(int\|string $id): ?array` | 直接父节点，无父级时返回 `null` |
| `ancestorsOf(int\|string $id, bool $includeSelf = false): array` | 全部祖先（顶层 → 直接父级） |
| `ancestorIdsOf(int\|string $id, bool $includeSelf = false): array` | 全部祖先 ID |

## 组件公共基类 AbstractTreeComponent

`Initearth\ThinkLayuiHelper\Tree\AbstractTreeComponent` 为五个树形组件提供统一构造、不可变更新与节点查询：

| 方法 | 说明 |
| --- | --- |
| `__construct(iterable\|TreeSource $rows = [], ?TreeConfig $config = null)` | 直接传数据建索引，或传入共享的 `TreeSource` |
| `static of(iterable $rows = [], ?TreeConfig $config = null): static` | 静态工厂 |
| `static fromSource(TreeSource $source): static` | 由共享数据源创建组件 |
| `source(): TreeSource` / `config(): TreeConfig` | 获取共享数据源与只读字段配置 |
| `withRows(iterable $rows): static` / `withConfig(TreeConfig $config): static` | 不可变更新，返回新组件实例 |
| `childrenOf()` / `descendantsOf()` / `descendantIdsOf()` / `parentOf()` / `ancestorsOf()` / `ancestorIdsOf()` | 转发至 `TreeSource` 的节点查询 |

## 配置对象

`Initearth\ThinkLayuiHelper\Config\TreeConfig`（`readonly`）：

```php
new TreeConfig(
    id: 'id',
    pid: 'pid',
    title: 'title',
    children: 'children',
    isLast: 'is_last',   // 空字符串表示不输出该字段
    checked: 'checked',  // 选中状态源字段；空字符串关闭
    disabled: 'disabled',// 禁用状态源字段；空字符串关闭
);

TreeConfig::fromArray(['id' => 'cid', 'pid' => 'parent_id']);
TreeConfig::fromApp();              // 读取 layui_helper.tree
$config->with(['title' => 'name']); // 局部覆盖，返回新实例
$config->toArray();
```

输出选项 `Initearth\ThinkLayuiHelper\Tree\TreeOutputOptions`（`readonly`）供 `toTree()` / `toTreeTable()` 共用：

| 参数 | 类型 | 默认值 | 说明 |
| --- | --- | --- | --- |
| `rootPid` | `int\|string\|null` | `null` | 严格的根 pid；`null` 时按孤立父级判定根 |
| `childrenKey` | `?string` | `null` | 覆盖 `toTree()` 子级字段名，默认取 `tree.children` |
| `isLastKey` | `?string` | `null` | 覆盖最终栏目字段名，默认取 `tree.is_last`；`''` 关闭 |
| `pidKey` | `string` | `'parentId'` | `toTreeTable()` 输出的父级字段名 |
| `isParentKey` | `?string` | `'isParent'` | `toTreeTable()` 父节点标识字段名；`null` 关闭 |

```php
TreeOutputOptions::fromArray(['rootPid' => 0, 'childrenKey' => 'nodes', 'isLastKey' => '']);
TreeOutputOptions::fromApp('layui_tree');        // 读取配置段并支持 $options 覆盖
TreeOutputOptions::fromApp('layui_tree_table');
```

渲染选项 `Initearth\ThinkLayuiHelper\Tree\RenderOptions`（`readonly`）可通过 `RenderOptions::fromArray()` 创建，或由 `RenderOptions::fromApp('layui_menu' | 'layui_nav', $options)` 读取组件配置段；也支持直接传入 `toMenu()` / `toNav()` 的选项数组，未知键会抛出 `InvalidArgumentException`。

选择框选项 `Initearth\ThinkLayuiHelper\Tree\SelectOptions`（`readonly`）同样支持 `fromArray()` 与 `SelectOptions::fromApp($options)`（读取 `layui_select`），完整选项见 [选择框选项一览](/guide/select#选项一览)。

以上选项对象及 `TreeConfig` / `TableConfig` 均通过 `Support\Values` 严格校验，不做字符串/布尔/整数的隐式转换；非法类型立即抛出 `InvalidArgumentException`。
