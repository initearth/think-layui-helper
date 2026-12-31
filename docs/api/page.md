# LayuiPage API

命名空间：`Initearth\ThinkLayuiHelper\Layui\LayuiPage`

全部方法为静态方法，每次调用时从应用配置 `layui_helper.layui_page` 读取 `PageOptions`，并通过 `$options` 局部覆盖。

## 方法

| 方法 | 说明 |
| --- | --- |
| `options(array $options = []): PageOptions` | 返回只读分页选项对象 |
| `config(array $options = []): array` | 生成 `laypage.render` 配置数组；设置 `url` / `query` / `jump` 时 `jump` 为占位标记，由 `script()` 替换为 JS 函数 |
| `configJson(array $options = []): string` | 生成可嵌入 HTML 的纯配置 JSON（移除动态 `jump`；需要跳转回调时使用 `script()`） |
| `script(array $options = []): string` | 生成完整的 `layui.use('laypage', ...)` 调用片段，必要时自动注入 `jump` 跳转函数 |
| `links(array $options = []): string` | 生成不依赖 JS 的静态分页 HTML，页码链接使用自定义地址模板 |
| `url(int $page, array $options = []): string` | 按地址模板解析指定页码的 URL |

## 选项对象

`Initearth\ThinkLayuiHelper\Page\PageOptions`（`final readonly`）：

```php
PageOptions::fromArray(['count' => 100, 'url' => '/articles?page={page}']);
PageOptions::fromApp(['count' => 100]);  // 读取 layui_helper.layui_page 并覆盖 count
```

常量：`LAYOUT_TOKENS = ['count', 'first', 'prev', 'page', 'next', 'last', 'limit', 'refresh', 'skip']`、`STATIC_LAYOUT_TOKENS = ['count', 'first', 'prev', 'page', 'next', 'last']`。完整选项见 [分页组件选项一览](/guide/page#选项一览)。

## 地址解析

`Initearth\ThinkLayuiHelper\Page\PageUrl` 提供 URL 模板的统一解析：

| 方法 | 说明 |
| --- | --- |
| `assertTemplate(string $template): void` | 校验占位符仅包含 `{page}` / `{curr}` / `{limit}` / `{offset}` |
| `normalize(PageOptions $options): string` | 合并 `query` 并按需补齐页码/条数参数，保留占位符 |
| `resolve(PageOptions $options, int $page): string` | 解析指定页码的实际地址 |
| `jumpExpression(PageOptions $options): string` | 生成 `jump` 回调中的动态地址 JS 函数表达式 |

`Initearth\ThinkLayuiHelper\Page\PageRenderer` 负责输出配置数组、脚本与静态 HTML；`config()` 中的 `jump` 使用 `__LAYUI_PAGE_JUMP_FN__` 占位，`script()` 还原为真实函数表达式。`links()` 的 `layout` 仅允许静态布局令牌，所有文本与 URL 输出均做 HTML/JSON 转义，非法类型、未知键或非法 layout 会抛出 `InvalidArgumentException`。
