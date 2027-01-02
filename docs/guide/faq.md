# 常见问题

## 为什么传入 `'false'` 或 `'10'` 会抛 `InvalidArgumentException`

`Support\Values` 执行严格值校验，不做隐式类型转换：布尔选项必须是 `bool`，整数选项必须是 `int`，字符串选项必须是 `string` 或 `null`，id 数组元素必须是 `int` 或非空 `string`。

```php
// 错误：'false' 不会被当作 false
(new LayuiTree($list))->toRenderScript(['showCheckbox' => 'false']);

// 正确
(new LayuiTree($list))->toRenderScript(['showCheckbox' => false]);
```

只有节点源数据的 `checked` / `disabled` 字段例外，它们兼容 `bool`、`0/1`、`'0'/'1'`、`'true'/'false'` 与 `null`，统一归一化为布尔值；其他值同样抛异常。

## `is_last` 与源数据不一致怎么办

`toTree()` / `toTreeTable()` 始终按**实际输出的子级**重算 `is_last` 并覆盖源数据中的同名值，因此循环引用被截断或 `rootPid` 限定了根范围时，`is_last` 仍与前端可见结构一致。

- 修改输出字段名：`tree.is_last` 或单次 `$options['isLastKey']`；
- 关闭输出：设为 `''`；
- `toMenu()` / `toNav()` / `toSelect()` 不输出 `is_last`，它只用于 `toTree()` / `toTreeTable()`。

详见 [is_last：最终栏目判定](/guide/tree#is-last-最终栏目判定)。

## `selectedIds` / `disabledIds` 与 `selected` / `disabledOptions` 有什么区别

| 参数 | 作用范围 | 语义 |
| --- | --- | --- |
| `selectedIds` / `disabledIds` | 五个树形输出方法统一参数 | 按**节点 id** 设置默认选中与默认禁止选中，与源字段 `checked` / `disabled` 取并集 |
| `selected` / `expanded` | `toMenu()` / `toNav()` | 按节点 id 设置选中与展开；`expanded => true` 表示全部展开 |
| `selected` / `disabledOptions` | `toSelect()` | 按 **option value** 设置选中与禁用 |

`toSelect()` 的 `disabledIds` 若命中父节点，会输出 `<optgroup disabled>` 使整组不可选；若希望父节点本身也可选，可开启 `groupSelectable`。详见 [按节点 id 数组设置状态](/guide/tree#按节点-id-数组设置状态)。

## 为什么某些节点没有出现在结果中

- `rootPid` 为 `null` 时，`pid` 为 `null` 或父级 id 不存在的节点视为根；传入具体值（如 `0`）后仅保留该根下的节点，孤立节点会被排除。
- `toTreeTable()` 只输出可被树覆盖到的节点，异常循环引用路径会被截断，不进入输出。
- `toSelect()` 中 HTML 不支持嵌套 `<optgroup>`，更深层节点会平铺到所属分组。

## `toTreeTable()` 的 `pidKey` 与前端配置如何同步

默认输出 `parentId` 与 `isParent`，对应 treeTable 默认字段。若改为 `['pidKey' => 'pid']`，需同步设置前端 `tree.customName`（或在渲染配置中由 `mode` / `tree` 选项控制）。`isParentKey => null` 可关闭父节点标识输出，详见 [树形组件](/guide/tree#treetable)。

## 为什么 `*Json()` 中没有我传入的 JS 回调

`click` / `oncheck` / `operate` / `beforeExpand` / `ready` / `click` / `close` 等选项接收原始 JS 表达式：

- `config()` 中以占位符（如 `__LAYUI_TREE_JS__...__`、`__LAYUI_DROPDOWN_JS__...__`）表示，方便在 PHP 侧检查配置；
- `*Json()` 会移除占位符键，保证输出纯 JSON、可安全嵌入 HTML；
- `*Script()` 会还原为未加引号的 JS 函数，并转义 `</script`。

`LayuiTable::script()` 除自动生成的 `parseData` 外只接受可 JSON 序列化的配置；需要 `done` / `toolbar` 等回调时，用 `renderJson()` 输出配置并在模板中手写 `table.render`。

## `laypage` 的 `url` 与 `jump` 能否同时设置

不能，二者互斥。`url` 支持 `{page}` / `{curr}` / `{limit}` / `{offset}` 占位符，自动生成 `jump` 回调；需要完全自定义跳转逻辑时传 `jump` 表达式。静态 `links()` 的 `layout` 仅支持 `count` / `first` / `prev` / `page` / `next` / `last`，依赖 JS 的 `limit` / `refresh` / `skip` 只能用于 `script()`。

## `dropdown` 的 `elem` / `elemJs` 与 `templet` / `templetJs` 冲突

两组选项分别互斥：`elem` 传选择器或 `id`，`elemJs` 传 DOM 对象 JS 表达式（如表格事件中的 `that`）；`templet` 传 laytpl 模板字符串，`templetJs` 传函数式模板 JS 表达式。冲突时抛 `InvalidArgumentException`。

## 修改配置后没有生效

1. 确认已执行 `php think service:discover` 与 `php think vendor:publish`，生成 `config/layui_helper.php`。
2. 确认修改的是对应配置段：共享字段在 `tree`，组件默认项在 `layui_tree` / `layui_tree_table` / `layui_menu` / `layui_nav` / `layui_select` / `layui_table` / `layui_page` / `layui_dropdown`。
3. 调用时传入的 `$options` 优先级最高；`LayuiTree` 的默认树数据按输出选项缓存，更换配置后新建组件实例即可刷新。

详见 [配置](/guide/configuration)。

## 深层树与性能

- `TreeSource` 一次建立索引，多个树形组件共享，避免重复扫描。
- `TreeBuilder`、`DropdownItems` 与 menu / nav / select 渲染器全部采用显式栈迭代，无 PHP 递归深度限制并带循环引用防护。
- `DropdownRenderer::script()` 使用 100000 的 JSON 编码深度以支持深层嵌套 `child`。
- `LayuiTree` 在默认状态与选项下缓存树数据，配置变化后自动失效。

## 如何运行测试

```bash
composer test
```

也可以单独运行 `tests/` 下任意脚本，例如 `php tests/tree_test.php`。全部测试基于仓库自带的 `tests/bootstrap.php` 初始化 ThinkPHP 配置容器，无需额外数据库。
