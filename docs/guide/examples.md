# 完整示例

本页给出三组可直接复用的前后端组合示例，覆盖栏目树、异步表格、自定义分页与行内下拉菜单。

## 栏目管理：tree、treeTable、select 与 dropdown

假设数据表 `category` 含 `id`、`pid`、`title`、`href`、`is_last`、`checked`、`disabled` 字段。

### 控制器

```php
namespace app\controller;

use Initearth\ThinkLayuiHelper\Layui\LayuiDropdown;
use Initearth\ThinkLayuiHelper\Layui\LayuiSelect;
use Initearth\ThinkLayuiHelper\Layui\LayuiTree;
use Initearth\ThinkLayuiHelper\Layui\LayuiTreeTable;
use Initearth\ThinkLayuiHelper\Tree\TreeSource;
use think\Response;

class Category extends \think\Controller
{
    public function index(): string
    {
        $source = TreeSource::from(\app\model\Category::select()->toArray());

        // 只输出最终栏目供写入内容，并禁用 id=2 的栏目
        $tree         = (new LayuiTree($source))->toTree(disabledIds: [2]);
        $treeTable    = (new LayuiTreeTable($source))->toTreeTable(disabledIds: [2]);
        $categoryHtml = (new LayuiSelect($source))->toSelect([
            'name'        => 'category_id',
            'placeholder' => '请选择最终栏目',
            'search'      => ['caseSensitive' => false],
        ]);
        $dropdownData = LayuiDropdown::data($source->rows, [
            'branchType' => 'group',
            'hrefField'  => 'href',
        ]);

        return view('category/index', [
            'treeScript'      => (new LayuiTree($source))->toRenderScript([
                'elem'         => 'category-tree',
                'showCheckbox' => true,
                'accordion'    => true,
            ], disabledIds: [2]),
            'tableScript'     => (new LayuiTreeTable($source))->toRenderScript([
                'elem' => 'category-table',
                'cols' => [
                    ['field' => 'title', 'title' => '栏目名称'],
                    ['field' => 'is_last', 'title' => '最终栏目', 'width' => 100],
                ],
                'tree' => ['rootPid' => 0, 'expandAllDefault' => true],
            ], disabledIds: [2]),
            'categoryHtml'    => $categoryHtml,
            'dropdownScript'  => LayuiDropdown::script([
                'elem' => 'category-actions',
                'data' => $dropdownData,
            ]),
            'treeData'        => $tree,
            'treeTableData'   => $treeTable,
        ]);
    }

    public function data(): Response
    {
        $source = TreeSource::from(\app\model\Category::select()->toArray());

        return json((new LayuiTree($source))->toTree());
    }
}
```

### 模板

```html
<div id="category-tree" class="layui-tree"></div>
<table id="category-table" class="layui-table"></table>

<div class="layui-form">
  <?= $categoryHtml ?>
</div>

<button id="category-actions" class="layui-btn">栏目操作</button>

<script src="/static/layui/dist/layui.js"></script>
<script>
<?= $treeScript ?>
<?= $tableScript ?>
<?= $dropdownScript ?>
</script>
```

前端写入前判定最终栏目：

```js
layui.use('tree', function () {
  layui.tree.on('click', function (obj) {
    if (!obj.data.is_last) {
      layer.msg('请选择最终栏目后再写入内容');
      return;
    }
    location.href = '/article/create?category_id=' + obj.data.id;
  });
});
```

`is_last` 由 `toTree()` / `toTreeTable()` 按实际输出的子级重算并覆盖源字段，见 [is_last：最终栏目判定](/guide/tree#is-last-最终栏目判定)。

## 异步表格：demo3.json 与 parseData

后端使用官方 `demo3.json` 的响应结构，并自动同步前端 `response` / `request` / `parseData`。

### 配置

```php
// config/layui_helper.php
'layui_table' => [
    'statusName' => 'status',
    'statusCode' => 200,
    'msgName'    => 'message',
    'countName'  => 'total',
    'dataName'   => 'rows.item',
],
```

### 控制器

```php
namespace app\controller;

use Initearth\ThinkLayuiHelper\Layui\LayuiTable;

class Article extends \think\Controller
{
    public function index(): string
    {
        return view('article/index', [
            'tableHtml'   => LayuiTable::html([
                'elem' => 'article-table',
            ]),
            'tableScript' => LayuiTable::script([
                'elem'   => '#article-table',
                'url'    => '/api/articles',
                'page'   => true,
                'height' => 315,
                'cols'   => [[
                    ['field' => 'id', 'title' => 'ID', 'width' => 80, 'fixed' => 'left', 'sort' => true],
                    ['field' => 'username', 'title' => '用户名', 'width' => 120],
                    ['field' => 'email', 'title' => '邮箱', 'width' => 150],
                ]],
            ]),
        ]);
    }

    public function api(): \Initearth\ThinkResponse\http\JsonResponse
    {
        $page  = LayuiTable::page();
        $sort  = LayuiTable::sort(['id', 'username']);
        $where = LayuiTable::where();

        $query = \app\model\Article::where($where);
        if ($sort['field'] !== '') {
            $query->order($sort['field'], $sort['order']);
        }

        return LayuiTable::jsonResponse($query->paginate([
            'list_rows' => $page['limit'],
            'page'      => $page['page'],
        ]));
    }
}
```

生成的响应体：

```json
{"status":200,"message":"","total":8,"rows":{"item":[...]}}
```

若需在 `table.render` 中补充 `done` / `toolbar` 等 JS 回调，改用 `renderJson()` 输出配置，再在模板中手写脚本并附加 `LayuiTable::parseDataJs()`，见 [自定义响应结构与 parseData](/guide/table#自定义响应结构与-parsedata)。

## 分页与行内下拉菜单

```php
use Initearth\ThinkLayuiHelper\Layui\LayuiDropdown;
use Initearth\ThinkLayuiHelper\Layui\LayuiPage;

echo LayuiPage::links([
    'count'  => $total,
    'curr'   => $currentPage,
    'limit'  => $limit,
    'url'    => '/articles?page={page}&limit={limit}&keyword={keyword}',
    'query'  => ['keyword' => $keyword],
    'layout' => ['count', 'first', 'prev', 'page', 'next', 'last'],
]);

echo LayuiDropdown::script([
    'elemJs' => 'that',
    'show'   => true,
    'align'  => 'right',
    'data'   => [
        ['title' => '编辑', 'id' => 'edit'],
        ['type'  => '-'],
        ['title' => '删除', 'id' => 'delete', 'disabled' => true],
    ],
    'click'  => 'function(data){console.log(data.id);}',
]);
```

`LayuiPage::links()` 输出真实 `<a href>`，适合服务端渲染；`LayuiPage::script()` 则使用 `jump` 回调跳转，见 [分页组件](/guide/page)。

## 更多参考

- [输出形式与组件能力矩阵](/guide/output-formats)
- [配置](/guide/configuration)
- [常见问题](/guide/faq)
