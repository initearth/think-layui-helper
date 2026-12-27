# 树形组件

`LayuiTree` 将扁平数据转换为 Layui `tree` / `treeTable` / `menu` / `nav` 所需格式，并保留传统的树形数组方法。

四个输出方法以配置的 `id` / `pid` / `title` 为输入，返回结构始终以 `id` / `title` 为前端默认字段。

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

选项：`root`（根节点 pid，默认把父级不存在的节点视为根）、`children`（子级字段名，默认取配置的 `children`）。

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

如需保留 `pid` 字段，传入 `['pid' => 'pid']`，并在前端同步配置：

```php
$data = $tree->toTreeTable(['pid' => 'pid']);
```

```js
tree: { customName: { pid: 'pid' }, data: { rootPid: 0 } }
```

选项：`root`、`pid`（输出父级字段名，默认 `parentId`）、`isParent`（默认 `isParent`，传 `false` 不输出）。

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

选项：`id`、`filter`、`class`、`href`、`selected`、`expanded`、`escape`。

## nav

`toNav()` 输出 `ul.layui-nav` 的完整 HTML；`tree` 开启垂直导航，`side` 开启侧边模式：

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

选项：`id`、`filter`、`class`、`href`、`selected`、`expanded`、`escape`、`tree`、`side`、`accordion`。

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
- HTML 输出默认做转义，传 `'escape' => false` 可关闭。

## 传统树形方法

```php
// 带前缀的树形数组
$data = $tree->getTreeArray(0);

// 拍平为二维数组（默认使用配置的 title 字段）
$rows = $tree->getTreeList($data);

// 组装嵌套 children
$nested = $tree->multipleChild();
```

此外还提供 `getChild`、`getChildren`、`getChildrenIds`、`getParent`、`getParents`、`getParentsIds` 等节点查询方法，详见 [LayuiTree API](/api/tree)。

## 注意事项

- `instance()` 为进程内单例，多次调用 `init()` 会复用同一实例；需要独立实例时直接 `new LayuiTree()`。
- `LayuiTree::instance()` 的基类与子类分别持有各自的单例。
- `getParents()` 返回顺序为「顶层 → 直接父级」。
- `getTreeArray()` / `toTree()` / `toTreeTable()` / `multipleChild()` 均对循环引用做了防护。
- `multipleChild()` 会为有子级的节点写入子级字段，没有子级的节点不写入该字段（读取时建议用 `?? []`）。
- `toTree()` / `toTreeTable()` 默认把「父级 id 不存在」的节点视为根节点；传 `root` 可指定严格的根 pid（例如 `0`）。
- `toTreeTable()` 只输出可被树覆盖到的节点，存在循环引用的节点不会输出。
