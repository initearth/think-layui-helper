# 树形组件 API

组件入口位于 `Initearth\ThinkLayuiHelper\Layui`，共享数据源、输出选项与渲染基础设施位于 `Initearth\ThinkLayuiHelper\Tree`。

## 组件入口

| 类 | 方法 | 说明 |
| --- | --- | --- |
| `LayuiTree` | `toTree(array $options = [], array $selectedIds = [], array $disabledIds = []): array` | Layui tree 嵌套数据；默认状态与选项下的结果在实例内缓存 |
| `LayuiTree` | `toHtml(array $options = []): string` | tree HTML 容器 `<div>` |
| `LayuiTree` | `toRenderConfig(array $options = [], array $selectedIds = [], array $disabledIds = []): array` | `tree.render` 配置数组（含 `data`） |
| `LayuiTree` | `toRenderJson(array $options = [], array $selectedIds = [], array $disabledIds = []): string` | 可嵌入 HTML 的纯 JSON（移除 JS 回调） |
| `LayuiTree` | `toRenderScript(array $options = [], array $selectedIds = [], array $disabledIds = []): string` | 完整 `layui.use('tree', ...)` 调用片段 |
| `LayuiTreeTable` | `toTreeTable(array $options = [], array $selectedIds = [], array $disabledIds = []): array` | Layui treeTable 深度优先平铺数据 |
| `LayuiTreeTable` | `toHtml(array $options = []): string` | treeTable HTML 容器 `<table>` |
| `LayuiTreeTable` | `toRenderConfig(array $options = [], array $selectedIds = [], array $disabledIds = []): array` | `treeTable.render` 配置数组（含 `cols` 与 `tree.data`） |
| `LayuiTreeTable` | `toRenderJson(array $options = [], array $selectedIds = [], array $disabledIds = []): string` | 可嵌入 HTML 的纯 JSON（移除 JS 回调） |
| `LayuiTreeTable` | `toRenderScript(array $options = [], array $selectedIds = [], array $disabledIds = []): string` | 完整 `layui.use('treeTable', ...)` 调用片段 |
| `LayuiMenu` | `toMenu(array $options = [], array $selectedIds = [], array $disabledIds = []): string` | Layui menu 的 `ul.layui-menu` HTML |
| `LayuiNav` | `toNav(array $options = [], array $selectedIds = [], array $disabledIds = []): string` | Layui nav 的 `ul.layui-nav` HTML |
| `LayuiSelect` | `toSelect(array $options = [], array $selectedIds = [], array $disabledIds = []): string` | Layui 2 form select 的 `<select>` HTML |

`$selectedIds` / `$disabledIds` 均为节点 id 数组（`list<int|string>`），用于默认选中与默认禁止选中，按字符串匹配并与源数据中的 `checked` / `disabled` 字段取并集；非法元素抛出 `InvalidArgumentException`。渲染映射见 [按节点 id 数组设置状态](/guide/tree#按节点-id-数组设置状态)。

`toTree()` 与 `toTreeTable()` 默认包含以下布尔字段：

- `is_last`：`true` 表示无子级的最终栏目（可写入内容），`false` 表示父栏目；字段名由 `tree.is_last` 控制，依据实际输出的子级判定。
- `checked`：节点初始是否选中（需前端 `showCheckbox: true`）；源字段由 `tree.checked` 指定。
- `disabled`：节点是否禁用；源字段由 `tree.disabled` 指定。

`checked` / `disabled` 兼容 `bool`、`0/1`、`'0'/'1'`、`'true'/'false'` 与 `null`，统一输出布尔值；对应配置设为 `''` 可关闭源字段映射（传入 id 数组仍会输出状态）。

### HTML 容器与 render 配置选项

`TreeRenderOptions`（`readonly`，`fromArray(array $options = []): self`）用于 `LayuiTree::toHtml()` / `toRender*()`：

| 选项 | 类型 | 默认值 | 说明 |
| --- | --- | --- | --- |
| `elem` | `string` | `'layui-tree'` | 容器 `id`，支持 `#` 前缀自动去除 |
| `id` | `?string` | `null` | 实例唯一索引 |
| `showCheckbox` | `bool` | `false` | 显示复选框 |
| `edit` | `bool\|list<string>` | `false` | 允许的操作，数组仅允许 `add` / `update` / `del` |
| `accordion` / `onlyIconControl` / `isJump` | `bool` | `false` | 手风琴、仅点击图标展开、节点点击跳转 |
| `showLine` | `bool` | `true` | 显示连接线 |
| `customName` | `array` | `[]` | 允许 `id` / `title` / `children` |
| `text` | `array` | `[]` | 允许 `defaultNodeName` / `none` |
| `class` / `style` | `string` / `?string` | `''` / `null` | 容器附加 class 与 style |
| `click` / `oncheck` / `operate` | `?string` | `null` | JS 回调表达式，仅在 `toRenderScript()` 中输出 |

`TreeTableRenderOptions`（`readonly`，`fromArray(array $options = []): self`）用于 `LayuiTreeTable::toHtml()` / `toRender*()`：

| 选项 | 类型 | 默认值 | 说明 |
| --- | --- | --- | --- |
| `elem` | `string` | `'layui-tree-table'` | 容器 `id`，支持 `#` 前缀自动去除 |
| `id` | `?string` | `null` | 表格实例索引 |
| `cols` | `list<array>` | `[]` | 列配置，由 `ColumnBuilder::cols()` 归一化 |
| `height` | `int\|string\|null` | `null` | 表格高度 |
| `page` / `limit` / `limits` / `cellMinWidth` | `bool` / `int` / `list<int>` / `int` | `true` / `10` / `[10,20,30,40,50]` / `80` | 分页与列宽基础设置 |
| `title` / `skin` / `size` / `even` | `?string` / `?string` / `?string` / `bool` | `null` / `null` / `null` / `true` | `size` 仅允许 `sm` / `lg` / `null` |
| `mode` | `'flat'\|'nested'` | `'flat'` | 数据模式，决定 `tree.isSimpleData` 与数据来源 |
| `class` / `style` | `string` / `?string` | `''` / `null` | 容器附加 class 与 style |
| `tree` | `array` | `[]` | 允许 `isSimpleData` / `rootPid` / `cascade` / `expandAllDefault` / `showIcon` / `icon*` / `showFlexIconIfNotParent` / `dblClickExpand` / `flexIcon*` / `async` / `beforeExpand` / `onExpand` |

`tree.cascade` 允许 `all` / `parent` / `children` / `none`；`tree.async` 允许 `enable` / `url` / `type` / `contentType` / `headers` / `where` / `autoParam` / `format`；`beforeExpand` / `onExpand` / `tree.async.format` 为 JS 表达式，在 `toRenderScript()` 中还原。详见 [输出形式与能力矩阵](/guide/output-formats)。

## 共享数据源 TreeSource

`Initearth\ThinkLayuiHelper\Tree\TreeSource`（`final readonly`）：一次构建 `TreeIndex` 与 `TreeBuilder`，供多个组件共享，避免重复建索引。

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

`Initearth\ThinkLayuiHelper\Config\TreeConfig`（`final readonly`）：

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

`id` / `pid` / `title` / `children` 不能为空，所有字段名必须互不相同。

输出选项 `Initearth\ThinkLayuiHelper\Tree\TreeOutputOptions`（`final readonly`）供 `toTree()` / `toTreeTable()` 共用：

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
TreeOutputOptions::fromApp('layui_tree_table', $options);
```

渲染选项 `Initearth\ThinkLayuiHelper\Tree\RenderOptions`（`final readonly`）可通过 `RenderOptions::fromArray()` 创建，或由 `RenderOptions::fromApp('layui_menu' | 'layui_nav', $options)` 读取组件配置段；也支持直接传入 `toMenu()` / `toNav()` 的选项数组，未知键会抛出 `InvalidArgumentException`。

选择框选项 `Initearth\ThinkLayuiHelper\Tree\SelectOptions`（`final readonly`）同样支持 `fromArray()` 与 `SelectOptions::fromApp($options)`（读取 `layui_select`），完整选项见 [选择框选项一览](/guide/select#选项一览)。

以上选项对象及 `TreeConfig` / `TableConfig` 均通过 `Support\Values` 严格校验，不做字符串/布尔/整数的隐式转换；非法类型立即抛出 `InvalidArgumentException`。
