# 下拉菜单组件（dropdown）

`Initearth\ThinkLayuiHelper\Layui\LayuiDropdown` 封装 [Layui 2 下拉菜单](https://layui.dev/docs/2/dropdown/)，用于生成 `dropdown.render` 配置数组、完整 JS 脚本或带官方 `lay-options` 属性 JSON 的触发元素 HTML，支持无限层级菜单、分组/父级菜单、分割线、跳转链接、禁用项、自定义模板与事件回调。全部方法为静态方法，默认选项来自 `config/layui_helper.php` 的 `layui_dropdown` 配置段，调用时 `$options` 优先。纯配置 JSON 见 `configJson()`，三类输出对比见 [输出形式与能力矩阵](/guide/output-formats)。

## 渲染下拉菜单

```php
use Initearth\ThinkLayuiHelper\Layui\LayuiDropdown;

echo LayuiDropdown::script([
    'elem' => 'demo-dropdown', // 绑定元素选择器，不带 # 也可，与官方一致
    'data' => [
        ['title' => 'menu item 1', 'id' => 100],
        ['title' => 'menu item 2', 'id' => 101],
        ['type' => '-'], // 分割线
        ['title' => 'menu group', 'id' => 103, 'type' => 'group', 'child' => [
            ['title' => 'menu item 4-1', 'id' => 1031],
            ['title' => 'menu item 4-2', 'id' => 1032, 'disabled' => true],
        ]],
    ],
    'click' => 'function(data, othis){console.log(data.id);}',
]);
```

生成的脚本：

```js
layui.use(function () {
  var dropdown = layui.dropdown;
  dropdown.render({"trigger":"click", ..., "elem":"demo-dropdown", ...});
});
```

仅需配置数组时调用 `LayuiDropdown::config($options)`。

::: tip JS 表达式选项
`ready` / `click` / `close` / `onClickOutside` / `templetJs` 与 `elemJs` 接收原始 JavaScript 函数或对象表达式（必须以 `function`、`(...) =>` 或 `name =>` 开头），在 `script()` 中输出为未加引号的 JS；在 `config()` 中以 `__LAYUI_DROPDOWN_JS__...__` 占位符表示。普通字符串模板请使用 `templet`。
:::

## 表格行内下拉菜单

官方“在表格中应用”示例通过外部事件传入 DOM 对象并设置 `show: true`，可用 `elemJs` 表达：

```php
echo LayuiDropdown::script([
    'elemJs' => 'that', // 输出 "elem":that，而非字符串
    'show'   => true,
    'align'  => 'right',
    'style'  => 'box-shadow: 1px 1px 10px rgb(0 0 0 / 12%);',
    'data'   => [
        ['title' => 'item 1', 'id' => 'aaa'],
        ['title' => '删除', 'id' => 'del', 'disabled' => true],
    ],
    'click'  => 'function(data){if(data.id === "del"){layer.confirm("真的删除行么");}}',
]);
```

右键菜单、悬停触发与延迟：

```php
echo LayuiDropdown::script([
    'elem'    => '#context-area',
    'trigger' => 'contextmenu', // click / hover / mousedown / dblclick / contextmenu 等
    'delay'   => [200, 300],    // hover 时的 [显示延迟, 隐藏延迟]
    'data'    => [['title' => '刷新', 'id' => 'refresh']],
]);
```

## data 格式

`LayuiDropdown::items()` 按官方 data 格式规范化菜单项，支持无限层级 `child`；`disabledIds` 可统一按 id 禁用菜单项（与源数据 `disabled` 取并集）：

```php
$data = LayuiDropdown::items([
    ['title' => '编辑', 'id' => 'edit', 'href' => '/articles/1/edit', 'target' => '_self'],
    ['title' => '更多', 'id' => 'more', 'type' => 'parent', 'child' => [
        ['title' => '复制', 'id' => 'copy', 'templet' => '<i class="layui-icon layui-icon-file"></i> {{= d.title }}'],
        ['title' => '删除', 'id' => 'del'],
    ]],
], ['del']);
```

| data 属性 | 类型 | 说明 |
| --- | --- | --- |
| `title` | `string` | 菜单标题（分割线以外必填） |
| `id` | `int\|string\|null` | 菜单项唯一标识 |
| `type` | `'normal'\|'group'\|'parent'\|'-'` | 普通项、纵向组合菜单、横向父级菜单、分割线；默认 `normal` |
| `href` / `target` | `?string` | 跳转地址与打开方式（`_self` / `_blank` 等） |
| `disabled` | `bool` | 禁用状态，仅 `true` 时输出 |
| `templet` | `?string` | 当前项的 laytpl 模板字符串 |
| `templetJs` | `?string` | 当前项的函数式模板 JS 表达式，输出为 `templet` 函数，与 `templet` 互斥 |
| `isSpreadItem` | `?bool` | 覆盖该项所属菜单组的初始展开状态 |
| `child` | `list<array>` | 子级菜单集合，参数与父级相同，可无限嵌套 |

分割线仅允许 `['type' => '-']`。`child` 为空数组时不输出该键。未知键、缺失 `title`、非法 `type` 或非法布尔值均抛出 `InvalidArgumentException`。

## 由树形数据生成菜单

`LayuiDropdown::data()` 复用 `TreeSource` 的扁平树索引，将 `id` / `pid` / `title` 行数据转换为 dropdown 的嵌套 `data`，使用显式栈迭代构建，无递归深度限制：

```php
$rows = [
    ['id' => 1, 'pid' => 0, 'title' => '首页', 'href' => '/home'],
    ['id' => 2, 'pid' => 0, 'title' => '系统'],
    ['id' => 3, 'pid' => 2, 'title' => '用户管理'],
];

echo LayuiDropdown::script([
    'elem' => 'admin-menu',
    'data' => LayuiDropdown::data($rows, [
        'branchType' => 'group',    // 有子级的节点类型：group（默认）或 parent
        'hrefField'  => 'href',     // 将源行的 href 字段映射为菜单 href
        'rootPid'    => 0,          // 严格根 pid；null 时按孤立父级判定根
        'config'     => null,       // 可选 TreeConfig，用于自定义 id / pid / title 字段名
    ], [3]), // 禁用 id 为 3 的菜单项
]);
```

`data()` 的 `$options` 仅接受 `config` / `rootPid` / `branchType` / `hrefField` / `targetField` / `templetField`；字段映射默认读取 `tree` 配置段。

## 触发元素 HTML

`LayuiDropdown::html()` 生成带官方 `lay-options` 属性 JSON 的触发元素，第二参数 `$htmlOptions` 支持 `tag` / `class` / `title` / `icon` / `filter` / `style`：

```php
echo LayuiDropdown::html([
    'elem'    => 'action-menu',
    'trigger' => 'hover',
    'align'   => 'right',
    'data'    => [['title' => '编辑', 'id' => 'edit']],
], ['tag' => 'button', 'class' => 'layui-btn', 'title' => '操作']);
```

## 选项一览

| 选项 | 类型 | 默认值 | 说明 |
| --- | --- | --- | --- |
| `elem` | `?string` | `null` | 绑定元素选择器或 `id` |
| `elemJs` | `?string` | `null` | 绑定 DOM 对象 JS 表达式（如 `that`），与 `elem` 互斥 |
| `data` | `list<array>` | `[]` | 下拉菜单数据源，规范化后输出 |
| `id` | `?string` | `null` | 实例唯一索引，供 `reload` / `close` / `open` 使用 |
| `trigger` | `string` | `'click'` | 触发事件名，如 `click` / `hover` / `mousedown` / `contextmenu` |
| `closeOnClick` | `bool` | `true` | 打开后再次点击目标元素是否关闭面板 |
| `show` | `bool` | `false` | 渲染即显示（常用于外部事件触发） |
| `align` | `'left'\|'center'\|'right'` | `'left'` | 面板水平对齐方式 |
| `isAllowSpread` | `bool` | `true` | 是否允许菜单组展开收缩 |
| `isSpreadItem` | `bool` | `true` | 是否初始展开子菜单 |
| `accordion` | `bool` | `false` | 是否开启手风琴效果 |
| `delay` | `int\|list<int>\|null` | `[200, 300]` | `trigger: 'hover'` 时的延迟毫秒数；`null` 表示不输出，交给 Layui 默认 |
| `className` | `?string` | `null` | 自定义主容器样式类名 |
| `style` | `?string` | `null` | 主容器额外 CSS 样式 |
| `shade` | `int\|float\|array` | `0` | 遮罩透明度 `0~1` 或 `[opacity, color]` |
| `templet` | `?string` | `null` | 全局 laytpl 列表模板字符串 |
| `templetJs` | `?string` | `null` | 全局函数式模板 JS 表达式，与 `templet` 互斥 |
| `content` | `?string` | `null` | 自定义面板内容，替代默认菜单结构 |
| `clickScope` | `''\|'all'` | `''` | `'all'` 时父子菜单均触发点击事件 |
| `customName` | `array` | `[]` | 自定义 `data` 字段名，允许 `id` / `title` / `children` / `type` / `href` / `target` / `disabled` / `templet` |
| `ready` / `click` / `close` / `onClickOutside` | `?string` | `null` | 官方回调的 JS 函数表达式 |
| `disabledIds` | `list<int\|string>` | `[]` | 按 id 禁用 `data` 中的菜单项 |

未知选项、非法类型、非法对齐/事件名、非法占位符、表达式与字符串选项冲突均抛出 `InvalidArgumentException`。所有文本输出使用 `JSON_HEX_TAG | JSON_HEX_AMP` 转义，原始 JS 表达式中的 `</script` 会被转义，避免破坏内联脚本。完整方法见 [LayuiDropdown API](/api/dropdown)。
