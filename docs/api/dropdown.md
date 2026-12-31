# LayuiDropdown API

命名空间：`Initearth\ThinkLayuiHelper\Layui\LayuiDropdown`

全部方法为静态方法，每次调用从应用配置 `layui_helper.layui_dropdown` 读取 `DropdownOptions`，并通过 `$options` 局部覆盖。

## 方法

| 方法 | 说明 |
| --- | --- |
| `options(array $options = []): DropdownOptions` | 返回只读下拉菜单选项对象 |
| `config(array $options = []): array` | 生成 `dropdown.render` 配置数组；JS 表达式以 `__LAYUI_DROPDOWN_JS__...__` 占位 |
| `configJson(array $options = []): string` | 生成可嵌入 HTML 的纯配置 JSON（移除 JS 表达式占位符） |
| `html(array $options = [], array $htmlOptions = []): string` | 生成带官方 `lay-options` 属性 JSON 的触发元素 HTML；`$htmlOptions` 支持 `tag` / `class` / `title` / `icon` / `filter` / `style` |
| `script(array $options = []): string` | 生成完整的 `layui.use(function () { dropdown.render(...) })` 脚本，还原 JS 表达式 |
| `items(array $items = [], array $disabledIds = []): array` | 规范化官方 `data` 菜单项（支持无限层级 `child` 与禁用 id） |
| `data(iterable $rows = [], array $options = [], array $disabledIds = []): array` | 将扁平 `id` / `pid` / `title` 行数据转换为 dropdown 的 `data` 结构 |

## 选项对象

`Initearth\ThinkLayuiHelper\Dropdown\DropdownOptions`（`readonly`）：

```php
DropdownOptions::fromArray(['elem' => 'demo', 'data' => [['title' => '编辑', 'id' => 'edit']]]);
DropdownOptions::fromApp(['trigger' => 'hover']); // 读取 layui_helper.layui_dropdown 并覆盖 trigger
```

完整选项见 [下拉菜单组件选项一览](/guide/dropdown#选项一览)。

## 数据结构与渲染

| 类 | 说明 |
| --- | --- |
| `Initearth\ThinkLayuiHelper\Dropdown\DropdownItems` | 使用显式栈迭代规范化 `data` 项；`fromRows()` 复用 `TreeSource` 的 `TreeIndex` 将扁平数据转换为嵌套菜单 |
| `Initearth\ThinkLayuiHelper\Dropdown\DropdownRenderer` | `config()` 组装配置数组，`script()` 将 JS 占位符还原为未加引号的函数/DOM 表达式并序列化输出 |

`DropdownRenderer::jsPlaceholder(string $expression): string` 可将原始 JS 表达式编码为配置占位符；`script()` 还原时会对 `</script` 做转义，防止破坏内联脚本。所有非法类型、未知键与选项冲突均抛出 `InvalidArgumentException`。
