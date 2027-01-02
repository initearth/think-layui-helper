# think-layui-helper

面向 ThinkPHP 8.1+ 与 Layui 2 的树形结构与表格助手：把扁平 `id` / `pid` / `title` 数据转换为 `tree`、`treeTable`、`table`、`menu`、`nav`、`form select`、`dropdown` 所需的数据结构、HTML 与前端配置，并提供 `laypage` 分页、统一 JSON 响应与服务端表格协议同步。

[文档站点](https://initearth.github.io/think-layui-helper/) · [GitHub](https://github.com/initearth/think-layui-helper) · MIT

## 环境要求

| 依赖 | 版本 |
| --- | --- |
| PHP | `^8.4` |
| ThinkPHP | `^8.1` |
| `initearth/think-response` | `^9.0` |
| `ext-json` | 必需 |
| Layui | `2.14+`（前端） |

## 安装

```bash
composer require initearth/think-layui-helper
php think service:discover
php think vendor:publish
```

`Service` 会按配置段递归补齐 `config/layui_helper.php` 中缺失的键，用户配置优先。

## 快速开始

### 树形组件

每个 Layui 组件对应 `Initearth\ThinkLayuiHelper\Layui` 下的独立类，五个树形组件可共享同一个 `TreeSource`：

```php
use Initearth\ThinkLayuiHelper\Layui\LayuiMenu;
use Initearth\ThinkLayuiHelper\Layui\LayuiNav;
use Initearth\ThinkLayuiHelper\Layui\LayuiSelect;
use Initearth\ThinkLayuiHelper\Layui\LayuiTree;
use Initearth\ThinkLayuiHelper\Layui\LayuiTreeTable;
use Initearth\ThinkLayuiHelper\Tree\TreeSource;

$list = [
    ['id' => 1, 'pid' => 0, 'title' => '一级栏目一', 'is_last' => false],
    ['id' => 2, 'pid' => 0, 'title' => '一级栏目二', 'is_last' => true],
    ['id' => 3, 'pid' => 1, 'title' => '二级栏目一', 'is_last' => true],
];

$source = TreeSource::from($list);

(new LayuiTree($source))->toTree();                                     // tree.render 的 data
(new LayuiTreeTable($source))->toTreeTable();                          // treeTable.render 的 data
(new LayuiMenu($source))->toMenu();                                    // ul.layui-menu
(new LayuiNav($source))->toNav(['tree' => true]);                      // 垂直导航
(new LayuiSelect($source))->toSelect(['search' => true, 'placeholder' => '请选择栏目']);
```

`is_last: true` 表示无子级的最终栏目，可用于限制只有最终栏目才能写入内容；字段名由 `tree.is_last` 控制，`toTree()` / `toTreeTable()` 会按实际输出的子级重新判定并覆盖源数据中的 `is_last`。`selectedIds` / `disabledIds` 用于默认选中和默认禁止选中：

```php
(new LayuiTree($source))->toTree(selectedIds: [3], disabledIds: [2]);
(new LayuiTreeTable($source))->toTreeTable(['rootPid' => 0], selectedIds: [3], disabledIds: [2]);
(new LayuiMenu($source))->toMenu(selectedIds: [3], disabledIds: [2, 4]);
(new LayuiSelect($source))->toSelect(['search' => true], selectedIds: [3], disabledIds: [2]);
```

### 表格响应

```php
use Initearth\ThinkLayuiHelper\Layui\LayuiTable;

$paginator = \app\model\Article::order('id', 'desc')->paginate(10);

return LayuiTable::jsonResponse($paginator); // {"code":0,"msg":"","count":100,"data":[...]}
```

`response()` / `error()` 返回纯数组，`jsonResponse()` / `jsonError()` 通过 `initearth/think-response` 返回统一 `JsonResponse`。

### 分页组件

```php
use Initearth\ThinkLayuiHelper\Layui\LayuiPage;

echo LayuiPage::script([
    'elem'  => 'pager',
    'count' => 100,
    'url'   => '/articles?page={page}&limit={limit}',
]);

// 或输出不依赖 JS 的静态分页链接
echo LayuiPage::links([
    'count' => 100,
    'url'   => '/articles?page={page}',
]);
```

`url` 支持 `{page}` / `{curr}` / `{limit}` / `{offset}` 占位符，`query` 可附加筛选参数。

### 下拉菜单

```php
use Initearth\ThinkLayuiHelper\Layui\LayuiDropdown;

echo LayuiDropdown::script([
    'elem'  => 'action-menu',
    'data'  => [
        ['title' => '编辑', 'id' => 'edit'],
        ['type' => '-'],
        ['title' => '更多', 'id' => 'more', 'type' => 'group', 'child' => [
            ['title' => '删除', 'id' => 'del'],
        ]],
    ],
    'click' => 'function(data){console.log(data.id);}',
]);
```

`LayuiDropdown::data($list)` 可直接把扁平 `id` / `pid` 行数据转换为菜单 `data`。

## 输出形式（按需）

依据 Layui 2 各组件官方渲染机制提供三类输出，不给不适用的组件强加空实现：

| 组件 | HTML 结构 | HTML 用的 render / 属性 JSON | JSON 接口数据 |
| --- | --- | --- | --- |
| `LayuiTree` | `toHtml()` | `toRenderConfig()` / `toRenderJson()` / `toRenderScript()` | `toTree()` |
| `LayuiTreeTable` | `toHtml()` | `toRenderConfig()` / `toRenderJson()` / `toRenderScript()` | `toTreeTable()` |
| `LayuiTable` | `html()`（含 `lay-options` 模板渲染） | `render()` / `renderJson()` / `script()` | `response()` / `jsonResponse()` |
| `LayuiPage` | `links()` | `config()` / `configJson()` / `script()` | 不适用 |
| `LayuiDropdown` | `html()`（带 `lay-options`） | `config()` / `configJson()` / `script()` | `items()` / `data()` |
| `LayuiMenu` / `LayuiNav` / `LayuiSelect` | `toMenu()` / `toNav()` / `toSelect()` | 已内嵌 `lay-options` / `lay-search` 属性 JSON | 不适用 |

`*Json()` 输出可安全嵌入 HTML 的纯 JSON（自动移除 JS 回调）；`*Script()` 输出完整 JS 调用并还原函数表达式。详见 [输出形式与能力矩阵](docs/guide/output-formats.md)。

## 参数说明

### 组件入口

所有组件位于 `Initearth\ThinkLayuiHelper\Layui`；五个树形组件继承 `AbstractTreeComponent`：

```php
new LayuiTree(iterable|TreeSource $rows = [], ?TreeConfig $config = null);
```

| 组件类 | 输出方法 | 输出 |
| --- | --- | --- |
| `LayuiTree` | `toTree(...)` / `toHtml()` / `toRenderConfig()` / `toRenderJson()` / `toRenderScript()` | 嵌套树数据、HTML 容器与 `tree.render` 配置 |
| `LayuiTreeTable` | `toTreeTable(...)` / `toHtml()` / `toRenderConfig()` / `toRenderJson()` / `toRenderScript()` | 深度优先平铺数据、HTML 容器与 `treeTable.render` 配置 |
| `LayuiMenu` | `toMenu(array $options = [], array $selectedIds = [], array $disabledIds = []): string` | `ul.layui-menu` HTML，选中/禁用映射为 `layui-menu-item-checked` / `layui-disabled` |
| `LayuiNav` | `toNav(array $options = [], array $selectedIds = [], array $disabledIds = []): string` | `ul.layui-nav` HTML，选中/禁用映射为 `layui-this` / `layui-disabled` |
| `LayuiSelect` | `toSelect(array $options = [], array $selectedIds = [], array $disabledIds = []): string` | `<select>` HTML，禁用父节点时整组 `<optgroup disabled>` |
| `LayuiTable` | `html()` / `render()` / `renderJson()` / `script()` / `response()` / `jsonResponse()` 等 | 表格 HTML、配置与异步接口响应 |
| `LayuiPage` | `options()` / `config()` / `configJson()` / `script()` / `links()` / `url()` | 分页脚本、静态链接与自定义地址 |
| `LayuiDropdown` | `options()` / `html()` / `config()` / `configJson()` / `script()` / `items()` / `data()` | 下拉菜单触发元素、配置与菜单数据 |

**共享方法与节点查询（`AbstractTreeComponent` / `TreeSource`）**

| 方法 | 说明 |
| --- | --- |
| `of(iterable $rows = [], ?TreeConfig $config = null): static` | 静态工厂 |
| `fromSource(TreeSource $source): static` | 由共享数据源创建组件 |
| `source(): TreeSource` / `config(): TreeConfig` | 获取数据源与只读字段配置 |
| `withRows(iterable $rows): static` / `withConfig(TreeConfig $config): static` | 不可变更新，返回新实例 |
| `childrenOf()` / `descendantsOf()` / `descendantIdsOf()` | 直接子级与深度优先后代查询 |
| `parentOf()` / `ancestorsOf()` / `ancestorIdsOf()` | 直接父级与全部祖先查询 |

**`toTree()` / `toTreeTable()` 的 `$options`（`TreeOutputOptions`）**

| 选项 | 类型 | 说明 |
| --- | --- | --- |
| `rootPid` | `int\|string\|null` | 严格的根 pid；`null` 时 `pid` 为 `null` 或父级不存在的节点视为根 |
| `childrenKey` | `?string`（仅 `toTree`） | 子级字段名，默认取 `tree.children` |
| `pidKey` | `string`（仅 `toTreeTable`） | 父级字段名，默认 `parentId` |
| `isParentKey` | `?string`（仅 `toTreeTable`） | 父节点标识字段，默认 `isParent`，传 `null` 关闭 |
| `isLastKey` | `?string` | 最终栏目字段名，默认取 `tree.is_last`，传 `''` 关闭 |

- `selectedIds` / `disabledIds` 为 `list<int\|string>`，按字符串匹配节点 id，与源字段取并集；非法元素、重复字段名、未知选项或输出键冲突抛 `InvalidArgumentException`。
- `toTree()` / `toTreeTable()` 为每个节点输出 `is_last`、`checked`、`disabled` 布尔字段；`checked` / `disabled` 兼容 `bool`、`0/1`、`'0'/'1'`、`'true'/'false'`、`null`。

**`toMenu()` / `toNav()` 的 `$options`（`RenderOptions`）**

| 选项 | 类型 | 说明 |
| --- | --- | --- |
| `id` / `filter` / `class` | `?string` / `?string` / `string` | 容器 `id`、`lay-filter`、附加 class |
| `href` | `string\|Closure(array):string` | 统一链接或按节点生成链接，默认 `javascript:;`；节点自带 `href` 优先 |
| `selected` | `int\|string\|array\|null` | 选中节点 id，与 `selectedIds` 合并 |
| `expanded` | `bool\|int\|string\|array` | 默认展开节点 id，`true` 表示全部展开 |
| `tree` / `side` / `accordion` | `bool` | 仅 `toNav()`：垂直导航、侧边模式、手风琴 |

**`toSelect()` 的 `$options`（`SelectOptions`）**

| 选项 | 类型 | 说明 |
| --- | --- | --- |
| `name` / `id` / `class` / `filter` | `?string` / `?string` / `string` / `?string` | 原生与 Layui 表单属性 |
| `placeholder` | `string` | 首项空值提示文案 |
| `search` | `bool\|array` | `true` 输出 `lay-search=""`；数组支持 `caseSensitive` / `fuzzy` |
| `creatable` | `bool` | `lay-creatable=""`，需同时开启 `search` |
| `disabled` | `bool` | 禁用整个选择框 |
| `selected` / `disabledOptions` | `int\|string\|array\|null` | 按 option value 设置选中/禁用，与 `selectedIds` / `disabledIds` 合并 |
| `verify` / `reqtext` | `?string` | `lay-verify` / `lay-reqtext` |
| `appendTo` / `appendPosition` | `?string` | `lay-append-to` / `lay-append-position` |
| `groupSelectable` | `bool` | 有子级的父节点是否额外输出可选项，默认 `false` |
| `valueField` | `?string` | option 的 value 字段，默认取 `TreeConfig::$id` |

**`toHtml()` / `toRenderConfig()` / `toRenderJson()` / `toRenderScript()` 的选项**

- `LayuiTree`：`elem`、`id`、`showCheckbox`、`edit`（`bool` 或 `['add','update','del']`）、`accordion`、`onlyIconControl`、`isJump`、`showLine`、`customName`、`text`、`class`、`style`，以及 JS 回调 `click` / `oncheck` / `operate`；另接受 `rootPid` / `childrenKey` / `isLastKey` 控制数据。
- `LayuiTreeTable`：`elem`、`id`、`cols`、`height`、`page`、`limit`、`limits`、`cellMinWidth`、`title`、`skin`、`size`（`sm`/`lg`）、`even`、`mode`（`flat` / `nested`）、`class`、`style`、`tree`（`isSimpleData` / `rootPid` / `cascade` / `expandAllDefault` / `async` 等与 `beforeExpand` / `onExpand` 回调），另接受 `rootPid` / `pidKey` / `isParentKey` / `isLastKey` 控制数据。

### 配置参数

发布到 `config/layui_helper.php`，除共享 `tree` 字段映射外，八个组件各有独立配置段，调用时 `$options` 优先：

| 配置段 | 对应组件 | 说明 |
| --- | --- | --- |
| `tree` | 全部树形组件共享 | 源字段映射 |
| `layui_tree` | `LayuiTree` | `toTree()` 输出选项：`rootPid`、`childrenKey`、`isLastKey` |
| `layui_tree_table` | `LayuiTreeTable` | `toTreeTable()` 输出选项：`rootPid`、`pidKey`、`isParentKey`、`isLastKey` |
| `layui_menu` | `LayuiMenu` | `toMenu()` 默认渲染选项 |
| `layui_nav` | `LayuiNav` | `layui_menu` 全部键及 `tree`、`side`、`accordion` |
| `layui_select` | `LayuiSelect` | 选择框全部默认选项 |
| `layui_table` | `LayuiTable` | 表格响应字段与请求参数 |
| `layui_page` | `LayuiPage` | 分页样式、布局与自定义分页地址 |
| `layui_dropdown` | `LayuiDropdown` | 下拉菜单触发、对齐、数据源与回调 |

| `tree` 键 | 默认值 | 说明 |
| --- | --- | --- |
| `id` / `pid` / `title` / `children` | `id` / `pid` / `title` / `children` | 源字段与 `toTree()` 子级字段映射，不能为空 |
| `is_last` | `is_last` | 最终栏目标识字段名，`''` 关闭输出 |
| `checked` / `disabled` | `checked` / `disabled` | 节点状态源字段名，输出为 Layui 标准布尔值；`''` 关闭源字段规范化 |

| `layui_table` 键 | 默认值 | 说明 |
| --- | --- | --- |
| `statusName` / `statusCode` | `code` / `0` | 状态码字段名（支持点路径）与成功状态码 |
| `msgName` / `msg` | `msg` / `''` | 消息字段名（支持点路径）与默认消息 |
| `countName` / `dataName` | `count` / `data` | 总数与数据字段名（支持点路径，如 `rows.item`） |
| `pageName` / `limitName` | `page` / `limit` | 分页请求参数名 |
| `page` / `limit` / `maxLimit` | `1` / `10` / `1000` | 默认页码、默认每页条数与上限 |
| `fieldName` / `orderName` | `field` / `order` | 排序请求参数名 |
| `defaultField` / `defaultOrder` | `''` / `''` | 默认排序字段与方式（`''` / `asc` / `desc`） |

完整配置见 [配置文档](docs/guide/configuration.md)。

### LayuiTable 方法

| 方法 | 参数 | 说明 |
| --- | --- | --- |
| `response()` | `mixed $data = [], ?int $count = null, array $options = []` | 返回异步数据数组，支持数组、`Collection`、`Paginator`、`Traversable` 与 `toArray()` 对象 |
| `error()` | `string $message = '操作失败', int $code = 1, array $options = []` | 返回错误响应数组 |
| `jsonResponse()` / `jsonError()` | 响应数据 + `$options` / `$headers` / `$httpOptions` | 返回统一 `JsonResponse` |
| `page()` | `array $options = [], ?array $query = null` | 解析 `page` / `limit` / `offset` |
| `sort()` | `array $allowed = [], array $options = [], ?array $query = null` | 解析 `field` / `order`，`$allowed` 为字段白名单 |
| `where()` | `array $except = [], array $options = [], ?array $query = null` | 排除分页、排序与 `$except` 后的搜索参数 |
| `column()` / `columns()` / `rows()` | 列定义、`$defaults = []` | 构建单列、单行 `cols` 与多行表头 |
| `html()` | `array $options = []` | 生成 `<table>` 容器、`lay-options` 模板渲染与 `text/html` 模板 |
| `render()` / `renderJson()` | `array $options = []` | 生成 `table.render` 配置数组 / HTML 安全 JSON |
| `script()` | `array $options = []` | 生成 `table.render` JS 调用片段，必要时注入 `parseData` |
| `parseDataJs()` | `array $options = []` | 返回响应归一化 JS 函数表达式，默认结构返回 `''` |

`$query` 为 `null` 时读取 `Request::param()`，传 `[]` 表示显式空参数。

### LayuiPage 方法

| 方法 | 参数 | 说明 |
| --- | --- | --- |
| `options()` | `array $options = []` | 返回只读 `PageOptions` |
| `config()` / `configJson()` | `array $options = []` | 生成 `laypage.render` 配置数组 / 纯 JSON |
| `script()` | `array $options = []` | 生成完整脚本，自定义地址时自动注入 `jump` |
| `links()` | `array $options = []` | 生成不依赖 JS 的静态分页 HTML |
| `url()` | `int $page, array $options = []` | 按地址模板解析指定页码 URL |

| `layui_page` 键 | 默认值 | 说明 |
| --- | --- | --- |
| `elem` / `count` / `curr` | `null` / `0` / `1` | 容器 `id`（不带 `#`）、总数、当前页 |
| `limit` / `limits` / `groups` | `10` / `[10,20,30,40,50]` / `5` | 每页条数、条数选项、连续页码数 |
| `layout` | `['prev','page','next']` | 排版，可选 `count` / `first` / `prev` / `page` / `next` / `last` / `limit` / `refresh` / `skip` |
| `first` / `last` / `prev` / `next` | `null` / `null` / `'上一页'` / `'下一页'` | 按钮文案，`false` 隐藏 |
| `theme` / `hash` | `null` / `null` | 主题颜色/类名与 hash 分页 |
| `url` / `query` | `''` / `[]` | 自定义地址模板与附加查询参数，支持 `{page}` / `{curr}` / `{limit}` / `{offset}` |
| `pageName` / `limitName` | `page` / `limit` | 自动追加页码/条数时的参数名 |
| `jump` | `null` | 自定义 JS 回调表达式，与 `url` 互斥 |

`links()` 的 `layout` 仅支持 `count` / `first` / `prev` / `page` / `next` / `last`。

### LayuiDropdown 方法

| 方法 | 参数 | 说明 |
| --- | --- | --- |
| `options()` | `array $options = []` | 返回只读 `DropdownOptions` |
| `html()` | `array $options = [], array $htmlOptions = []` | 生成带 `lay-options` 属性 JSON 的触发元素 |
| `config()` / `configJson()` | `array $options = []` | 生成 `dropdown.render` 配置数组 / 纯 JSON |
| `script()` | `array $options = []` | 生成完整 `dropdown.render` 脚本 |
| `items()` | `array $items = [], array $disabledIds = []` | 规范化官方 `data` 菜单项 |
| `data()` | `iterable $rows = [], array $options = [], array $disabledIds = []` | 将扁平行数据转换为 dropdown 的 `data` |

| `layui_dropdown` 键 | 默认值 | 说明 |
| --- | --- | --- |
| `elem` / `elemJs` | `null` / `null` | 绑定元素选择器或 DOM 对象 JS 表达式（互斥） |
| `data` / `disabledIds` | `[]` / `[]` | 菜单数据源与按 id 禁用的菜单项 |
| `id` / `trigger` / `closeOnClick` / `show` | `null` / `'click'` / `true` / `false` | 实例索引、触发事件、点击关闭与渲染即显示 |
| `align` / `className` / `style` | `'left'` / `null` / `null` | 水平对齐、类名与自定义样式 |
| `isAllowSpread` / `isSpreadItem` / `accordion` | `true` / `true` / `false` | 菜单组展开、初始展开与手风琴 |
| `delay` / `shade` | `[200, 300]` / `0` | hover 延迟、遮罩透明度或 `[opacity, color]` |
| `templet` / `templetJs` / `content` | `null` | 模板字符串、函数式模板 JS 表达式（互斥）与自定义内容 |
| `clickScope` / `customName` | `''` / `[]` | 点击事件范围与 `data` 字段名映射 |
| `ready` / `click` / `close` / `onClickOutside` | `null` | 官方回调的 JS 函数表达式 |

## 核心能力

- **组件化目录与独立配置**：`src/Layui/` 每个组件一个独立入口类，`config/layui_helper.php` 为每个组件提供独立配置段。
- **统一签名与严格校验**：五个树形输出方法统一为 `(array $options = [], array $selectedIds = [], array $disabledIds = [])`；`Support\Values` 拒绝隐式类型转换，未知键与非法类型抛 `InvalidArgumentException`。
- **不可变数据源与全链路迭代**：`TreeSource` 一次建立索引，树构建与 HTML 渲染全栈迭代、循环引用安全；默认树缓存按输出选项键控。
- **最终栏目标识与节点状态**：输出 `is_last`、`checked`、`disabled` 布尔字段，`selectedIds` / `disabledIds` 统一驱动五个输出方法。
- **Layui 2 全组件适配**：`tree`、`treeTable`、`menu`、`nav`、`form select`、`laypage` 与 `dropdown`，按需提供 HTML、render/属性 JSON 与 JSON 接口数据。
- **前后端表格协议同步**：响应字段支持 `rows.item` 点路径，前端自动获得 `response` / `request` / `parseData`。
- **统一响应对象**：`jsonResponse()` / `jsonError()` 复用 `initearth/think-response` 的 `JsonResponse`。
- **输出安全**：`Support\Html` 统一处理 HTML 转义、内联脚本 JSON 与 JS 表达式中的闭合标签。

## 文档

- [快速开始](docs/guide/getting-started.md) · [配置](docs/guide/configuration.md) · [输出形式](docs/guide/output-formats.md) · [项目结构](docs/guide/structure.md)
- [树形组件](docs/guide/tree.md) · [选择框](docs/guide/select.md) · [表格组件](docs/guide/table.md) · [分页组件](docs/guide/page.md) · [下拉菜单](docs/guide/dropdown.md)
- [完整示例](docs/guide/examples.md) · [常见问题](docs/guide/faq.md)
- [Layui 树形组件 API](docs/api/tree.md) · [LayuiTable API](docs/api/table.md) · [LayuiPage API](docs/api/page.md) · [LayuiDropdown API](docs/api/dropdown.md)

本地预览文档站：

```bash
cd docs && npm install && npm run dev
```

## 目录结构

```
config/layui_helper.php    # 默认配置
src/
  Service.php              # ThinkPHP 服务
  Layui/                   # 每个 Layui 组件一个独立入口类
    LayuiTree.php / LayuiTreeTable.php / LayuiMenu.php / LayuiNav.php
    LayuiSelect.php / LayuiTable.php / LayuiPage.php / LayuiDropdown.php
  Config/                  # ComponentConfig 与只读 TreeConfig / TableConfig
  Support/                 # Arr 点路径、Html 转义与 JSON、Values 严格值校验
  Tree/                    # TreeSource、索引、输出选项、HTML 与 render 渲染器
  Page/                    # PageOptions / PageUrl / PageRenderer
  Dropdown/                # DropdownOptions / DropdownItems / DropdownRenderer
  Table/                   # 响应、请求解析、列配置、HTML 与脚本渲染
tests/                     # 自测脚本
docs/                      # VitePress 文档站
```

## 测试

```bash
composer test
```

## License

[MIT](LICENSE)
