# 分页组件（laypage）

`Initearth\ThinkLayuiHelper\Layui\LayuiPage` 封装 [Layui 2 分页组件](https://layui.dev/docs/2/laypage/)，支持输出 `laypage.render` 配置/脚本、可嵌入 HTML 的纯配置 JSON（`configJson()`）或静态分页 HTML，并可自定义分页地址网址。全部方法为静态方法，默认选项来自 `config/layui_helper.php` 的 `layui_page` 配置段，调用时 `$options` 优先。三类输出对比见 [输出形式与能力矩阵](/guide/output-formats)。

## 渲染分页脚本

```php
use Initearth\ThinkLayuiHelper\Layui\LayuiPage;

echo LayuiPage::script([
    'elem'  => 'demo-laypage',
    'count' => 100,
    'theme' => '#1E9FFF',
]);
```

生成：

```js
layui.use('laypage', function () {
  var laypage = layui.laypage;
  laypage.render({"count":100,"curr":1,"limit":10,"limits":[10,20,30,40,50],"groups":5,"layout":["prev","page","next"],"prev":"上一页","next":"下一页","elem":"demo-laypage","theme":"#1E9FFF"});
});
```

页面容器中放入 `<div id="demo-laypage"></div>`。注意官方 `elem` 为容器 `id`，**不需要 `#`**。

仅需配置数组时调用 `LayuiPage::config($options)`；需要嵌入 HTML 的纯 JSON 时调用 `LayuiPage::configJson($options)`（自动移除动态 `jump` 回调）。

## 自定义分页地址网址

Layui `laypage` 本身通过 `jump` 回调处理翻页。`LayuiPage` 提供 `url` 模板，自动生成跳转回调，支持以下占位符：

| 占位符 | 含义 |
| --- | --- |
| `{page}` / `{curr}` | 当前页码（JS 中取 `obj.curr`） |
| `{limit}` | 每页条数（JS 中取 `obj.limit`） |
| `{offset}` | 数据库偏移量 `(obj.curr - 1) * obj.limit` |

```php
echo LayuiPage::script([
    'elem'  => 'pager',
    'count' => 100,
    'url'   => '/articles?page={page}&limit={limit}',
]);
```

生成的 `jump` 回调：

```js
"jump":function(obj, first){if(!first){location.href="/articles?page=" + obj.curr + "&limit=" + obj.limit;}}
```

也可以把页码放在路径中，或用 `query` 保留筛选条件：

```php
echo LayuiPage::script([
    'count' => 100,
    'url'   => '/articles/category/{page}',
    'query' => ['keyword' => 'layui', 'size' => '{limit}'],
]);
// /articles/category/3?keyword=layui&size=10
```

- `url` 中若没有页码占位符，会自动追加 `pageName={page}`（默认 `pageName => 'page'`）；`query` 值含 `{limit}` 时不会重复追加 `limitName`。
- `query` 的值同样支持占位符，并按 RFC 3986 编码；已有查询参数会与 `query` 合并。
- 在控制器/模板中可用 `LayuiPage::url(3, $options)` 直接解析指定页码的地址。
- 需要完全自定义跳转逻辑时，传 `jump` 原始 JS 函数表达式（不能与 `url` 同时使用）。

## 静态分页链接

`LayuiPage::links()` 输出不依赖 JavaScript 的 `<div class="layui-laypage">` HTML，每个页码都是真实的 `<a href="...">`，适合服务端渲染与 SEO：

```php
echo LayuiPage::links([
    'count'  => 100,
    'curr'   => 3,
    'groups' => 3,
    'theme'  => '#1E9FFF',
    'url'    => '/articles?page={page}&limit={limit}',
    'layout' => ['count', 'first', 'prev', 'page', 'next', 'last'],
]);
```

```html
<div class="layui-laypage">
  <span class="layui-laypage-count">共 100 条</span>
  <a class="layui-laypage-first" href="/articles?page=1&limit=10">首页</a>
  <a class="layui-laypage-prev" href="/articles?page=2&limit=10">上一页</a>
  <a href="/articles?page=1&limit=10">1</a>
  <a href="/articles?page=2&limit=10">2</a>
  <span class="layui-laypage-curr"><em class="layui-laypage-em" style="background-color:#1E9FFF;"></em><em>3</em></span>
  ...
  <a class="layui-laypage-next" href="/articles?page=4&limit=10">下一页</a>
  <a class="layui-laypage-last" href="/articles?page=10&limit=10">10</a>
</div>
```

未设置 `url` 与 `query` 时，生成相对地址 `?page={page}`；可通过 `query` 携带当前筛选条件。

::: warning
静态链接的 `layout` 仅支持 `count` / `first` / `prev` / `page` / `next` / `last`；`limit` / `refresh` / `skip` 依赖前端 JS，仅适用于 `script()`。所有文本与 URL 均做 HTML 转义。
:::

## 选项一览

| 选项 | 类型 | 默认值 | 说明 |
| --- | --- | --- | --- |
| `elem` | `?string` | `null` | 容器 `id`（不带 `#`）；静态链接中作为 `id` 属性 |
| `count` | `int` | `0` | 数据总数，必须 `>= 0` |
| `curr` | `int` | `1` | 当前页码，必须 `>= 1`；渲染时自动收敛到总页数内 |
| `limit` | `int` | `10` | 每页条数，必须 `>= 1`；不在 `limits` 中时自动补入 |
| `limits` | `list<int>` | `[10,20,30,40,50]` | 每页条数选择项 |
| `groups` | `int` | `5` | 连续显示的页码数量 |
| `layout` | `list<string>` | `['prev','page','next']` | 排版，可选 `count` / `first` / `prev` / `page` / `next` / `last` / `limit` / `refresh` / `skip` |
| `first` / `last` | `string\|false\|null` | `null` | 首页/尾页文案；`false` 隐藏，`null` 沿用 Layui 默认 |
| `prev` / `next` | `string\|false` | `'上一页'` / `'下一页'` | 上/下一页文案；`false` 隐藏 |
| `theme` | `?string` | `null` | 颜色值（如 `#1E9FFF`）或自定义主题类名 |
| `hash` | `?string` | `null` | 开启 hash 分页并记录当前页 |
| `url` | `string` | `''` | 自定义分页地址模板，支持 `{page}` / `{curr}` / `{limit}` / `{offset}` |
| `query` | `array<string, int\|string>` | `[]` | 附加查询参数，值支持占位符 |
| `pageName` / `limitName` | `string` | `page` / `limit` | 自动追加页码/每页条数时使用的参数名 |
| `jump` | `?string` | `null` | 自定义 JS 回调表达式，不能与 `url` 同时使用 |

未知选项、非法占位符、非法类型或 `url` 与 `jump` 同时设置均抛出 `InvalidArgumentException`。完整方法见 [LayuiPage API](/api/page)。
