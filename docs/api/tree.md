# LayuiTree API

命名空间：`Initearth\ThinkLayuiHelper\LayuiTree`

不可变树形工具：构造时读取 `TreeConfig`（默认来自应用配置 `layui_helper.tree`）并建立 `TreeIndex`。

## 构造与不可变更新

| 方法 | 说明 |
| --- | --- |
| `__construct(iterable $rows = [], ?TreeConfig $config = null)` | 注入扁平数据（数组、`Collection` 或含 `toArray()` 的对象），可显式传入字段配置；未传时从 ThinkPHP 配置读取 |
| `static of(iterable $rows = [], ?TreeConfig $config = null): self` | 静态工厂，等价于构造函数 |
| `config(): TreeConfig` | 返回当前只读字段配置 |
| `withRows(iterable $rows): self` | 返回持有新数据的新实例 |
| `withConfig(TreeConfig $config): self` | 返回持有新字段配置的新实例（用当前数据重新建索引） |

## Layui 输出

五个输出方法采用统一签名 `(array $options = [], array $selectedIds = [], array $disabledIds = [])`：

| 方法 | `$options` 支持键 | 说明 |
| --- | --- | --- |
| `toTree(...): array` | `rootPid`, `childrenKey`, `isLastKey` | Layui tree 嵌套数据 |
| `toTreeTable(...): array` | `rootPid`, `pidKey`, `isParentKey`, `isLastKey` | Layui treeTable 平铺数据（深度优先） |
| `toMenu(...): string` | `id`, `filter`, `class`, `href`, `selected`, `expanded` | Layui menu 的 HTML 结构 |
| `toNav(...): string` | 上述选项及 `tree`, `side`, `accordion` | Layui nav 的 HTML 结构 |
| `toSelect(...): string` | 见 [选择框选项一览](/guide/select#选项一览) | Layui 2 form select 的 HTML 结构 |

`$selectedIds` / `$disabledIds` 均为节点 id 数组（`list<int\|string>`），用于默认选中与默认禁止选中，按字符串匹配并与源数据中的 `checked` / `disabled` 字段取并集；非法元素抛出 `InvalidArgumentException`。渲染映射见 [按节点 id 数组设置状态](/guide/tree#按节点-id-数组设置状态)。

`toTree()` 与 `toTreeTable()` 默认包含以下布尔字段：

- `is_last`：`true` 表示无子级的最终栏目（可写入内容），`false` 表示父栏目；字段名由 `tree.is_last` 控制，依据实际输出的子级判定。
- `checked`：节点初始是否选中（需前端 `showCheckbox: true`）；源字段由 `tree.checked` 指定。
- `disabled`：节点是否禁用；源字段由 `tree.disabled` 指定。

`checked` / `disabled` 兼容 `bool`、`0/1`、`'0'/'1'`、`'true'/'false'` 与 `null`，统一输出布尔值；对应配置设为 `''` 可关闭源字段映射（传入 id 数组仍会输出状态）。

## 节点查询

| 方法 | 说明 |
| --- | --- |
| `childrenOf(int\|string\|null $pid): array` | 直接子级（list） |
| `descendantsOf(int\|string $id, bool $includeSelf = false): array` | 全部后代（深度优先） |
| `descendantIdsOf(int\|string $id, bool $includeSelf = false): array` | 全部后代 ID |
| `parentOf(int\|string $id): ?array` | 直接父节点，无父级时返回 `null` |
| `ancestorsOf(int\|string $id, bool $includeSelf = false): array` | 全部祖先（顶层 → 直接父级） |
| `ancestorIdsOf(int\|string $id, bool $includeSelf = false): array` | 全部祖先 ID |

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
```

渲染选项 `Initearth\ThinkLayuiHelper\Tree\RenderOptions`（`readonly`）可通过 `RenderOptions::fromArray()` 创建，也支持直接传入 `toMenu()` / `toNav()` 的选项数组；未知键会抛出 `InvalidArgumentException`。

选择框选项 `Initearth\ThinkLayuiHelper\Tree\SelectOptions`（`readonly`）同样支持 `fromArray()`，完整选项见 [选择框选项一览](/guide/select#选项一览)。
