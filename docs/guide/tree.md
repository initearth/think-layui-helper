# 树形组件

`LayuiTree` 将扁平数据转换为 Layui `tree` / `treeTable` / `menu` / `nav` / `form select` 所需格式，并提供节点查询方法。构造时一次线性扫描建立主键与父级索引，所有遍历均对循环引用安全。

各输出方法以配置的 `id` / `pid` / `title` 为输入，返回结构始终以 `id` / `title` 为前端默认字段。选择框 `toSelect()` 详见 [选择框](/guide/select)。

## tree

`toTree()` 输出嵌套的 `children` 结构，可直接作为 `tree.render` 的 `data`：

```php
$data = $tree->toTree();
```

```js
layui.use(function () {
  var tree = layui.tree;
  tree.render({
    elem: '#tree-demo',
    data: <?php echo json_encode($tree->toTree(), JSON_UNESCAPED_UNICODE); ?>
  });
});
```

选项：`rootPid`（指定严格的根 pid，如 `0`；默认把 `pid` 为 `null` 或父级不存在的节点视为根）、`childrenKey`（子级字段名，默认取配置的 `children`）。

## treeTable

`toTreeTable()` 输出平铺数据，默认把 `pid` 改写为 treeTable 默认的 `parentId`，并按层级深度优先排序，父节点始终在子节点之前：

```php
$data = $tree->toTreeTable();
```

```js
treeTable.render({
  elem: '#tree-table-demo',
  data: <?php echo json_encode($tree->toTreeTable(), JSON_UNESCAPED_UNICODE); ?>,
  tree: {
    data: { rootPid: 0 },
    view: { expandAllDefault: true }
  },
  cols: [[
    { field: 'title', title: '名称' }
  ]]
});
```

如需保留 `pid` 字段，传入 `pidKey: 'pid'`，并在前端同步配置：

```php
$data = $tree->toTreeTable(pidKey: 'pid');
```

```js
tree: { customName: { pid: 'pid' }, data: { rootPid: 0 } }
```

选项：`rootPid`、`pidKey`（默认 `parentId`）、`isParentKey`（默认 `isParent`，传 `null` 不输出）。

## menu

`toMenu()` 输出 `ul.layui-menu` 的完整 HTML：父节点使用 `layui-menu-item-group`，子级嵌套 `<ul>`，并写入 `lay-options` 供 `dropdown` 事件使用：

```php
echo $tree->toMenu([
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

选项：`id`、`filter`、`class`、`href`、`selected`、`expanded`。

## nav

`toNav()` 输出 `ul.layui-nav` 的完整 HTML；`tree` 开启垂直导航，`side` 开启侧边模式，`accordion` 开启手风琴：

```php
echo $tree->toNav([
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

nav 只支持两级菜单，第三级及更深的节点会平铺到第二级。

选项：`id`、`filter`、`class`、`href`、`selected`、`expanded`、`tree`、`side`、`accordion`。

## href 与选中状态

- menu / nav 默认 `href="javascript:;"`；可传字符串统一链接，或传回调按节点生成：

```php
$tree->toNav(['href' => function (array $node) {
    return '/article/' . $node['id'];
}]);
```

- 节点数据自身包含 `href` 字段时会优先使用该字段。
- `selected` 接受单个 id 或 id 数组。
- `expanded` 接受 `true`（全部展开）、单个 id 或 id 数组。
- HTML 输出始终转义，未知渲染选项会抛出 `InvalidArgumentException`。

## 节点查询

```php
$tree->childrenOf(1);              // 直接子级（list<array>）
$tree->descendantsOf(1);           // 全部后代（深度优先）
$tree->descendantIdsOf(1, true);   // 后代 ID，含自身
$tree->parentOf(6);                // 直接父级，?array
$tree->ancestorsOf(6);             // 全部祖先，顶层 → 直接父级
$tree->ancestorIdsOf(6, true);     // 祖先 ID，含自身
```

## 注意事项

- `LayuiTree` 不可变：`withRows()` / `withConfig()` 返回新实例，原实例不变。
- 每行数据必须包含配置的 `id` 与 `pid` 字段（支持 `null` 作为根），重复 id 或非法类型会抛出 `InvalidArgumentException`。
- `toTree()` / `toTreeTable()` 默认把「父级 id 不存在」的节点视为根节点；传 `rootPid` 可指定严格的根 pid（例如 `0`）。
- `toTreeTable()` 只输出可被树覆盖到的节点，存在循环引用的节点不会输出。
