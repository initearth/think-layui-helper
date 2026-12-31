# 选择框（form select）

`LayuiSelect::toSelect()` 将树形/扁平数据转换为 [Layui 2 选择框](https://layui.dev/docs/2/form/select.html) 所需的原生 `<select>` HTML，支持搜索、`<optgroup>` 分组、可创建新选项与独立选择框等特性，并与其他输出方法共享统一签名：

```php
toSelect(array $options = [], array $selectedIds = [], array $disabledIds = []): string
```

未传的选项默认取自配置段 `layui_select`，调用时传入的 `$options` 优先，详见 [layui_select](/guide/configuration#layui_select)。

有子级的节点渲染为 `<optgroup label="...">`，其直接子节点（及更深层后代）渲染为 `<option>`；HTML 不支持嵌套 `optgroup`，更深层节点会平铺到所属分组。若希望父节点本身也可选，开启 `groupSelectable`。`tree.is_last` 配置仅影响 `toTree()` / `toTreeTable()`，不参与选择框渲染。

## 普通选择框

```php
use Initearth\ThinkLayuiHelper\Layui\LayuiSelect;

$list = [
    ['id' => 1, 'pid' => 0, 'title' => '选项 A'],
    ['id' => 2, 'pid' => 0, 'title' => '选项 B'],
    ['id' => 3, 'pid' => 0, 'title' => '选项 C', 'disabled' => true],
];

echo (new LayuiSelect($list))->toSelect([
    'name'        => 'modules',
    'placeholder' => '请选择',
    'selected'    => 2,
]);
```

```html
<select name="modules">
  <option value="">请选择</option>
  <option value="1">选项 A</option>
  <option value="2" selected>选项 B</option>
  <option value="3" disabled>选项 C</option>
</select>
```

- 首项为空 `value` 的 `<option>` 作为提示引导，不参与提交值。
- `selected` / `disabledOptions` 按 option value 生效，接受单个值或值数组；行数据含 `selected` / `disabled` 字段时也会生效。
- `disabled => true` 禁用整个选择框，`valueField` 可指定 option 的 value 字段（默认取 `TreeConfig::$id`）。

也可通过 `selectedIds` / `disabledIds` 按节点 id 设置默认选中与默认禁止选中（与源字段取并集）：

```php
echo (new LayuiSelect($list))->toSelect(
    ['placeholder' => '请选择'],
    selectedIds: [2],  // 输出 selected
    disabledIds: [3],  // 输出 disabled
);
```

## 搜索选择框

对应官方 `lay-search` 示例：`search => true` 输出 `lay-search=""`；传入数组则输出 JSON 配置（`caseSensitive` 与 `fuzzy` 默认均为 `false`）。

```php
// 默认不区分大小写
echo (new LayuiSelect($list))->toSelect([
    'placeholder' => '请选择或搜索（默认不区分大小写）',
    'search'      => true,
]);

// 区分大小写：lay-search="{&quot;caseSensitive&quot;:true}"
echo (new LayuiSelect($list))->toSelect([
    'placeholder' => '请选择或搜索（设置区分大小写）',
    'search'      => ['caseSensitive' => true],
]);

// 开启模糊匹配：忽略匹配字符在字符串中的位置
echo (new LayuiSelect($list))->toSelect([
    'search' => ['caseSensitive' => false, 'fuzzy' => true],
]);
```

`search` 数组仅允许 `caseSensitive` / `fuzzy` 且值必须为布尔值，未知键会抛出 `InvalidArgumentException`。

## 分组选择框

树形数据中，有子级的节点渲染为 `<optgroup>`，子级渲染为 `<option>`：

```php
$groups = [
    ['id' => 'a', 'pid' => 0, 'title' => '分组a'],
    ['id' => 'b', 'pid' => 0, 'title' => '分组b'],
    ['id' => 'a1', 'pid' => 'a', 'title' => 'a1'],
    ['id' => 'a2', 'pid' => 'a', 'title' => 'a2'],
    ['id' => 'b1', 'pid' => 'b', 'title' => 'b1'],
];

echo (new LayuiSelect($groups))->toSelect([
    'placeholder' => '请搜索',
    'search'      => true,
]);
```

```html
<select lay-search="">
  <option value="">请搜索</option>
  <optgroup label="分组a">
    <option value="a1">a1</option>
    <option value="a2">a2</option>
  </optgroup>
  <optgroup label="分组b">
    <option value="b1">b1</option>
  </optgroup>
</select>
```

如需父节点本身也能被选中，传 `'groupSelectable' => true`，父节点会额外输出一个 `<option>`。若父节点被禁用（`disabledIds` 或源字段 `disabled`），整个分组输出 `<optgroup label="..." disabled>`，组内选项均不可选。

## 可创建新的 option

`lay-creatable` 需配合 `lay-search` 使用（未开启搜索会抛出 `InvalidArgumentException`）：

```php
echo (new LayuiSelect($list))->toSelect([
    'placeholder' => '可创建新的 option',
    'search'      => true,
    'creatable'   => true,
]);
```

## 独立选择框（table / layer 中使用）

```php
echo (new LayuiSelect($list))->toSelect([
    'placeholder'    => '请选择',
    'appendTo'       => 'body',
    'appendPosition' => 'fixed',
]);
```

输出 `lay-append-to="body" lay-append-position="fixed"`，可将下拉面板挂载到 `body` 根节点，避免被表格或弹层裁剪。

## 事件监听

通过 `filter` 设置 `lay-filter` 后即可使用 Layui 的 `form.on('select(filter)')` 事件；验证规则通过 `verify` / `reqtext` 设置。

```php
echo (new LayuiSelect($list))->toSelect([
    'name'    => 'category_id',
    'filter'  => 'category-select',
    'verify'  => 'required',
    'reqtext' => '请选择分类',
]);
```

```js
layui.use(function () {
  var form = layui.form;
  form.on('select(category-select)', function (data) {
    console.log(data.value, this.innerHTML);
  });
});
```

## 选项一览

| 选项 | 类型 | 说明 |
| --- | --- | --- |
| `name` / `id` / `class` | `?string` / `?string` / `string` | 原生 select 属性 |
| `filter` | `?string` | `lay-filter` |
| `placeholder` | `string` | 首项空值提示文案 |
| `search` | `bool\|array` | `true` 输出 `lay-search=""`；数组输出 `caseSensitive` / `fuzzy` JSON 配置 |
| `creatable` | `bool` | `lay-creatable=""`，需同时开启 `search` |
| `disabled` | `bool` | 禁用整个选择框 |
| `selected` | `int\|string\|array\|null` | 默认选中的 value |
| `disabledOptions` | `int\|string\|array\|null` | 禁用的 option value |
| `verify` / `reqtext` | `?string` | `lay-verify` / `lay-reqtext` |
| `appendTo` / `appendPosition` | `?string` | `lay-append-to` / `lay-append-position` |
| `groupSelectable` | `bool` | 父节点是否也输出可选项，默认 `false` |
| `valueField` | `?string` | option 的 value 字段，默认取 `TreeConfig::$id` |

所有输出均做 HTML 转义；未知的渲染选项会抛出 `InvalidArgumentException`。
