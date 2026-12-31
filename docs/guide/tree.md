# 树形组件

`src/Layui/` 为每一种 Layui 树形相关组件提供独立入口类：`LayuiTree`、`LayuiTreeTable`、`LayuiMenu`、`LayuiNav` 与 `LayuiSelect`。它们共享 [TreeSource](/api/tree#共享数据源-treesource) 中的索引与数据构建器，并统一以配置的 `id` / `pid` / `title` 为输入，输出 Layui 默认的 `id` / `title` 字段及 `is_last`、`checked`、`disabled` 状态。

构造时一次线性扫描建立主键、父级与根节点索引，所有遍历均对循环引用安全。选择框 `LayuiSelect` 详见 [选择框](/guide/select)。

`LayuiTree` / `LayuiTreeTable` 除 JSON 接口数据（`toTree()` / `toTreeTable()`）外，还提供 `toHtml()` 容器与 `toRenderConfig()` / `toRenderJson()` / `toRenderScript()` 的 `render` 配置，详见 [输出形式与能力矩阵](/guide/output-formats)。

## 组件入口与统一签名

五个输出方法采用相同签名：

```php
LayuiTree::toTree(array $options = [], array $selectedIds = [], array $disabledIds = []): array
LayuiTreeTable::toTreeTable(array $options = [], array $selectedIds = [], array $disabledIds = []): array
LayuiMenu::toMenu(array $options = [], array $selectedIds = [], array $disabledIds = []): string
LayuiNav::toNav(array $options = [], array $selectedIds = [], array $disabledIds = []): string
LayuiSelect::toSelect(array $options = [], array $selectedIds = [], array $disabledIds = []): string
```

```php
use Initearth\ThinkLayuiHelper\Layui\LayuiMenu;
use Initearth\ThinkLayuiHelper\Layui\LayuiNav;
use Initearth\ThinkLayuiHelper\Layui\LayuiSelect;
use Initearth\ThinkLayuiHelper\Layui\LayuiTree;
use Initearth\ThinkLayuiHelper\Layui\LayuiTreeTable;
use Initearth\ThinkLayuiHelper\Tree\TreeSource;

$source = TreeSource::from($list);

$data = (new LayuiTree($source))->toTree();
echo (new LayuiMenu($source))->toMenu();
```

每个组件均可直接传入原始数据或共享数据源：

```php
$tree = new LayuiTree($list);                      // 独立构建索引
$tree = LayuiTree::of($list, $config);             // 静态工厂 + 字段配置
$tree = new LayuiTree(TreeSource::from($list));    // 与其他组件共享索引
```

| 组件类 | `$options` 支持键 | 输出 |
| --- | --- | --- |
| `LayuiTree::toTree()` | `rootPid`, `childrenKey`, `isLastKey` | Layui tree 嵌套数据 |
| `LayuiTreeTable::toTreeTable()` | `rootPid`, `pidKey`, `isParentKey`, `isLastKey` | Layui treeTable 平铺数据 |
| `LayuiMenu::toMenu()` | `id`, `filter`, `class`, `href`, `selected`, `expanded` | `ul.layui-menu` HTML |
| `LayuiNav::toNav()` | 上述选项及 `tree`, `side`, `accordion` | `ul.layui-nav` HTML |
| `LayuiSelect::toSelect()` | 见 [选择框选项一览](/guide/select#选项一览) | `<select>` HTML |

`$options` 由只读的 `TreeOutputOptions` / `RenderOptions` / `SelectOptions` 校验，未知键或非法类型抛出 `InvalidArgumentException`。未传的选项默认来自 `config/layui_helper.php` 中对应组件的配置段（`layui_tree` / `layui_tree_table` / `layui_menu` / `layui_nav` / `layui_select`），详见 [各组件独立配置](/guide/configuration#各组件独立配置)。

### toTree() / toTreeTable() 选项

| 选项 | 类型 | 说明 |
| --- | --- | --- |
| `rootPid` | `int\|string\|null` | 严格的根 pid；`null` 时 `pid` 为 `null` 或父级不存在的节点视为根 |
| `childrenKey` | `?string`（仅 `toTree`） | 子级字段名，默认取 `tree.children` |
| `pidKey` | `string`（仅 `toTreeTable`） | 父级字段名，默认 `parentId` |
| `isParentKey` | `?string`（仅 `toTreeTable`） | 父节点标识字段，默认 `isParent`，传 `null` 关闭 |
| `isLastKey` | `?string` | 最终栏目字段名，默认取 `tree.is_last`，传 `''` 关闭 |

```php
$data = (new LayuiTree($source))->toTree(['rootPid' => 0, 'childrenKey' => 'nodes', 'isLastKey' => '']);
$flat = (new LayuiTreeTable($source))->toTreeTable(['rootPid' => 0, 'pidKey' => 'pid', 'isParentKey' => null]);
```

## is_last：最终栏目判定

`LayuiTree::toTree()` 与 `LayuiTreeTable::toTreeTable()` 为每个节点输出 `is_last` 布尔字段：

- `is_last: true`：无子级的最终栏目，可写入文章/内容；
- `is_last: false`：存在子级的父栏目，仅用于分组导航。

```php
// tree：通过 children 与 is_last 判断
$data = (new LayuiTree($source))->toTree();

// treeTable：平铺数据中直接读取
$rows = (new LayuiTreeTable($source))->toTreeTable();
$leafIds = array_column(array_filter($rows, static fn (array $row): bool => $row['is_last']), 'id');
```

`is_last` 依据实际渲染出的子级判定（循环引用被截断时也保持一致），并覆盖源数据中同名旧值。字段名由 `config/layui_helper.php` 的 `tree.is_last` 控制（默认 `is_last`），设为 `''` 可全局关闭；输出字段名与已有字段冲突时抛出 `InvalidArgumentException`：

```php
// 全局配置
'tree' => ['is_last' => 'is_leaf', /* ... */],

// 实例或单次调用覆盖；传空字符串关闭
$config = (new TreeConfig())->with(['is_last' => 'is_leaf']);
(new LayuiTree($list, $config))->toTree(['isLastKey' => 'is_last']);
(new LayuiTreeTable($list, $config))->toTreeTable(['isLastKey' => '']); // 不输出该字段
```

## checked / disabled 状态

`toTree()` 与 `toTreeTable()` 为每个节点输出 Layui 标准的布尔状态字段：

- `checked`：节点是否初始为选中状态，需前端 `showCheckbox: true` 才生效；
- `disabled`：节点是否为禁用状态。

源字段可为 `bool`、`0/1`、`'0'/'1'`、`'true'/'false'` 或 `null`，输出统一转换为布尔值，缺失时输出 `false`；非法值抛出 `InvalidArgumentException`。字段名由 `tree.checked` / `tree.disabled` 控制（默认同名），设为 `''` 可关闭补充与规范化。

```php
$list = [
    ['id' => 1, 'pid' => 0, 'title' => '栏目一', 'checked' => 1, 'disabled' => 0],
    ['id' => 2, 'pid' => 1, 'title' => '栏目二', 'checked' => 'false', 'disabled' => true],
];

$data = (new LayuiTree($list))->toTree();
// [0] => ['id' => 1, ..., 'checked' => true,  'disabled' => false, 'is_last' => false, 'children' => [...]]
// children[0] => ['id' => 2, ..., 'checked' => false, 'disabled' => true, 'is_last' => true]
```

### 按节点 id 数组设置状态

`selectedIds` 与 `disabledIds` 分别用于默认选中与默认禁止选中，与源数据中的 `checked` / `disabled` 字段取并集（不传则只依据源字段）：

```php
$data = (new LayuiTree($source))->toTree(selectedIds: [1, '4'], disabledIds: [2, 6]);
$flat = (new LayuiTreeTable($source))->toTreeTable(['pidKey' => 'pid'], selectedIds: [3], disabledIds: [2, 5]);
echo (new LayuiMenu($source))->toMenu(selectedIds: [3], disabledIds: [4, 2]);
echo (new LayuiNav($source))->toNav(['tree' => true], selectedIds: [6], disabledIds: [2, 3]);
echo (new LayuiSelect($source))->toSelect(['search' => true], selectedIds: [4, 5], disabledIds: [6]);
```

id 数组支持 `int` / 非空 `string`，按字符串比较（`'3'` 可匹配 id `3`），非法元素会抛出 `InvalidArgumentException`。各输出方法的呈现方式：

| 方法 | `selectedIds` | `disabledIds` |
| --- | --- | --- |
| `toTree()` / `toTreeTable()` | 节点 `checked: true` | 节点 `disabled: true` |
| `toMenu()` | `layui-menu-item-checked` | `layui-disabled`、`lay-options.disabled: true`，并禁用链接 |
| `toNav()` | `layui-this` | `layui-disabled`，并禁用链接 |
| `toSelect()` | `<option selected>` | `<option disabled>`；禁用父节点时整组 `<optgroup disabled>` |

对于 `toSelect()`，仅输出为 `<option>` 的节点生效（有子级的父节点默认渲染为 `<optgroup>`，可开启 `groupSelectable` 使其也可选）。原有的 `selected` / `expanded` / `disabledOptions` 选项仍可继续使用。

## tree

`LayuiTree::toTree()` 输出嵌套的 `children` 结构，可直接作为 `tree.render` 的 `data`；`toRenderConfig()` / `toRenderJson()` / `toRenderScript()` 会自动填充该 `data` 并合并官方组件级选项：

```php
$tree = new LayuiTree($source);

echo $tree->toHtml(['elem' => 'tree-demo']);
echo $tree->toRenderScript([
    'elem'         => 'tree-demo',
    'showCheckbox' => true,
    'accordion'    => true,
    'click'        => 'function(obj){console.log(obj.data);}',
], selectedIds: [3], disabledIds: [2]);
```

```js
// 生成的脚本等价于：
layui.use('tree', function () {
  var tree = layui.tree;
  tree.render({
    elem: '#tree-demo',
    data: [/* toTree() 结果 */],
    showCheckbox: true,
    accordion: true,
    click: function(obj){console.log(obj.data);}
  });
});
```

`TreeRenderOptions` 支持：`elem`（默认 `layui-tree`）、`id`、`showCheckbox`、`edit`（`false` 或 `['add','update','del']` 子集）、`accordion`、`onlyIconControl`、`isJump`、`showLine`、`customName`（`id` / `title` / `children`）、`text`（`defaultNodeName` / `none`）、`class`、`style`，以及 JS 回调表达式 `click` / `oncheck` / `operate`。`toRenderJson()` 会移除回调键，输出可嵌入 HTML 的纯 JSON。

## treeTable

`LayuiTreeTable::toTreeTable()` 输出平铺数据，默认把 `pid` 改写为 treeTable 默认的 `parentId`，并按层级深度优先排序，父节点始终在子节点之前，同时输出 `isParent` 与 `is_last`：

```php
$tableTree = new LayuiTreeTable($source);

echo $tableTree->toHtml(['elem' => 'tree-table-demo']);
echo $tableTree->toRenderScript([
    'elem' => 'tree-table-demo',
    'cols' => [['field' => 'title', 'title' => '栏目名称', 'width' => 200]],
    'tree' => ['rootPid' => 0, 'expandAllDefault' => true, 'cascade' => 'parent'],
]);
```

生成的配置把 `toTreeTable()` 结果放在 `tree.data`，并按 `mode` 设置 `tree.isSimpleData`（`flat` 默认 `true`，`nested` 为 `false`）：

```js
treeTable.render({
  elem: '#tree-table-demo',
  cols: [[{ field: 'title', title: '栏目名称', width: 200 }]],
  tree: {
    data: [/* toTreeTable() 结果 */],
    isSimpleData: true,
    rootPid: 0,
    expandAllDefault: true,
    cascade: 'parent'
  }
});
```

如需保留 `pid` 字段，可传 `['pidKey' => 'pid']`；`mode => 'nested'` 时数据改为 `toTree()` 嵌套结构，并关闭 `tree.isSimpleData`。`TreeTableRenderOptions` 另支持 `id`、`height`、`page`、`limit`、`limits`、`cellMinWidth`、`title`、`skin`、`size`（`sm` / `lg`）、`even`、`class`、`style`，以及 `tree` 子项 `isSimpleData` / `rootPid` / `cascade` / `expandAllDefault` / `showIcon` / `icon*` / `dblClickExpand` / `async` 与 `beforeExpand` / `onExpand` 回调。

## menu

`LayuiMenu::toMenu()` 输出 `ul.layui-menu` 的完整 HTML：父节点使用 `layui-menu-item-group`，子级嵌套 `<ul>`，并写入 `lay-options` 供 `dropdown` 事件使用：

```php
echo (new LayuiMenu($source))->toMenu([
    'filter'   => 'menu-demo', // dropdown.on('click(menu-demo)')
    'selected' => 3,           // 选中节点 id
    'expanded' => [1],         // 默认展开的节点 id
]);
```

```js
layui.use(function () {
  var dropdown = layui.dropdown;
  dropdown.on('click(menu-demo)', function (options) {
    console.log(options); // { id: 3 }
  });
});
```

`$options` 支持 `id`、`filter`、`class`、`href`、`selected`、`expanded`。

## nav

`LayuiNav::toNav()` 输出 `ul.layui-nav` 的完整 HTML；`tree` 开启垂直导航，`side` 开启侧边模式，`accordion` 开启手风琴：

```php
echo (new LayuiNav($source))->toNav([
    'tree'     => true,        // layui-nav-tree
    'side'     => true,        // layui-nav-side
    'filter'   => 'nav-demo',  // element.on('nav(nav-demo)')
    'selected' => 6,
    'expanded' => [1],
]);
```

```js
layui.use(function () {
  var element = layui.element;
  element.render('nav', 'nav-demo'); // 动态插入后需要重新渲染
  element.on('nav(nav-demo)', function (elem) {
    console.log(elem);
  });
});
```

Layui nav 只支持两级菜单，第三级及更深的节点会平铺到第二级。

`$options` 支持 `id`、`filter`、`class`、`href`、`selected`、`expanded`、`tree`、`side`、`accordion`。

## href 与选中状态

- menu / nav 默认 `href="javascript:;"`；可传字符串统一链接，或传回调按节点生成：

```php
(new LayuiNav($source))->toNav(['href' => function (array $node) {
    return '/article/' . $node['id'];
}]);
```

- 节点数据自身包含 `href` 字段时会优先使用该字段。
- `selected` 接受单个 id 或 id 数组。
- `expanded` 接受 `true`（全部展开）、单个 id 或 id 数组。
- HTML 输出始终转义，`href` 回调必须返回字符串，未知渲染选项会抛出 `InvalidArgumentException`。

## 节点查询

节点查询由 `TreeSource` 与 `AbstractTreeComponent` 提供，所有树形组件均可调用：

```php
$tree->childrenOf(1);              // 直接子级（list<array>）
$tree->descendantsOf(1);           // 全部后代（深度优先）
$tree->descendantIdsOf(1, true);   // 后代 ID，含自身
$tree->parentOf(6);                // 直接父级，?array
$tree->ancestorsOf(6);             // 全部祖先，顶层 → 直接父级
$tree->ancestorIdsOf(6, true);     // 祖先 ID，含自身
```

## 注意事项

- `TreeSource` 与各组件不可变：`withRows()` / `withConfig()` 返回新实例，原实例不变；`LayuiTree` 默认参数下的树数据会按输出选项缓存复用。
- 每行数据必须包含配置的 `id` 与 `pid` 字段（支持 `null` 作为根），重复 id 或非法类型会抛出 `InvalidArgumentException`。
- `toTree()` / `toTreeTable()` 默认把「父级 id 不存在」的节点视为根节点；在 `$options` 中传 `'rootPid' => 0` 可指定严格的根 pid。
- `toTreeTable()` 只输出可被树覆盖到的节点，存在循环引用的节点不会输出。
