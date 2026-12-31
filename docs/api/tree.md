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

| 方法 | 说明 |
| --- | --- |
| `toTree(int\|string\|null $rootPid = null, ?string $childrenKey = null): array` | Layui tree 嵌套数据，支持 `rootPid`、`childrenKey` |
| `toTreeTable(int\|string\|null $rootPid = null, string $pidKey = 'parentId', ?string $isParentKey = 'isParent'): array` | Layui treeTable 平铺数据（深度优先），支持 `rootPid`、`pidKey`、`isParentKey`（传 `null` 不输出） |
| `toMenu(array $options = []): string` | Layui menu 的 HTML 结构，支持 `id`、`filter`、`class`、`href`、`selected`、`expanded` |
| `toNav(array $options = []): string` | Layui nav 的 HTML 结构，支持上述选项及 `tree`、`side`、`accordion` |
| `toSelect(array $options = []): string` | Layui 2 form select 的 HTML 结构，支持 `lay-search`、`lay-creatable`、`optgroup` 与表单公共属性，详见 [选择框](/guide/select) |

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
);

TreeConfig::fromArray(['id' => 'cid', 'pid' => 'parent_id']);
TreeConfig::fromApp();       // 读取 layui_helper.tree
$config->with(['title' => 'name']); // 局部覆盖，返回新实例
$config->toArray();
```

渲染选项 `Initearth\ThinkLayuiHelper\Tree\RenderOptions`（`readonly`）可通过 `RenderOptions::fromArray()` 创建，也支持直接传入 `toMenu()` / `toNav()` 的选项数组；未知键会抛出 `InvalidArgumentException`。

选择框选项 `Initearth\ThinkLayuiHelper\Tree\SelectOptions`（`readonly`）同样支持 `fromArray()`，完整选项见 [选择框选项一览](/guide/select#选项一览)。
