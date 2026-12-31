<?php

declare(strict_types=1);

/**
 * 三种输出格式（HTML 结构 / HTML 用 render 与属性 JSON / JSON 接口数据）自测
 * php tests/formats_test.php
 */

require __DIR__ . '/bootstrap.php';
require __DIR__ . '/TestCase.php';

use Initearth\ThinkLayuiHelper\Layui\LayuiDropdown;
use Initearth\ThinkLayuiHelper\Layui\LayuiMenu;
use Initearth\ThinkLayuiHelper\Layui\LayuiNav;
use Initearth\ThinkLayuiHelper\Layui\LayuiPage;
use Initearth\ThinkLayuiHelper\Layui\LayuiSelect;
use Initearth\ThinkLayuiHelper\Layui\LayuiTable;
use Initearth\ThinkLayuiHelper\Layui\LayuiTree;
use Initearth\ThinkLayuiHelper\Layui\LayuiTreeTable;
use Initearth\ThinkLayuiHelper\Support\Html;

// 共享 HTML/JSON 辅助
TestCase::contains('Html::json escapes closing tag', Html::json(['x' => '</script>']), '\u003C/script\u003E');
TestCase::same('Html::json keeps unicode', Html::json(['title' => '中文']), '{"title":"中文"}');
$placeholder = Html::jsPlaceholder('function(){}', '__TEST_JS__');
TestCase::true('Html::isJsPlaceholder', Html::isJsPlaceholder($placeholder, '__TEST_JS__'));
TestCase::same('Html::isJsPlaceholder different prefix', Html::isJsPlaceholder($placeholder), false);
TestCase::same('Html::restoreJs', Html::restoreJs('{"click":"' . $placeholder . '"}', '__TEST_JS__'),
    '{"click":function(){}}');
TestCase::contains('Html::restoreJs escapes closing tag',
    Html::restoreJs('{"click":"' . Html::jsPlaceholder('function(){var a="</script>";}', '__TEST_JS__') . '"}', '__TEST_JS__'),
    '<\/script>');

$rows = [
    ['id' => 1, 'pid' => 0, 'title' => '栏目一'],
    ['id' => 2, 'pid' => 1, 'title' => '栏目二'],
    ['id' => 3, 'pid' => 0, 'title' => '栏目三'],
];

// LayuiTree：HTML 容器 + render 配置 JSON + 数据接口数组
$tree = new LayuiTree($rows);
TestCase::same('tree default html', $tree->toHtml(), "<div id=\"layui-tree\" class=\"layui-tree\"></div>\n");
TestCase::same('tree custom html', $tree->toHtml([
    'elem' => '#menu-tree', 'class' => 'my-tree', 'style' => 'height: 300px;',
]), "<div id=\"menu-tree\" class=\"layui-tree my-tree\" style=\"height: 300px;\"></div>\n");
TestCase::contains('tree html escapes style', $tree->toHtml(['style' => '" onmouseover="x']), '&quot; onmouseover=&quot;x');

$treeConfig = $tree->toRenderConfig([
    'elem' => 'menu-tree', 'id' => 'demoTree', 'showCheckbox' => true,
    'edit' => ['add', 'update', 'del'], 'accordion' => true, 'onlyIconControl' => true,
    'isJump' => true, 'showLine' => false, 'customName' => ['id' => 'key'],
    'text' => ['none' => '暂无数据'], 'click' => 'function(obj){console.log(obj.data);}',
], [2], [3]);
TestCase::same('tree render elem and options', [
    $treeConfig['elem'], $treeConfig['id'], $treeConfig['showCheckbox'], $treeConfig['edit'],
    $treeConfig['accordion'], $treeConfig['onlyIconControl'], $treeConfig['isJump'],
    $treeConfig['showLine'], $treeConfig['customName'], $treeConfig['text'],
], [
    '#menu-tree', 'demoTree', true, ['add', 'update', 'del'],
    true, true, true, false, ['id' => 'key'], ['none' => '暂无数据'],
]);
TestCase::same('tree render data states', [
    $treeConfig['data'][0]['checked'], $treeConfig['data'][0]['children'][0]['checked'],
    $treeConfig['data'][1]['disabled'],
], [false, true, true]);
TestCase::true('tree callback placeholder', str_starts_with($treeConfig['click'], '__LAYUI_TREE_JS__'));
TestCase::notContains('tree render json omits callback', $tree->toRenderJson(['click' => 'function(){}']), '"click"');
TestCase::contains('tree render json escapes closing tag',
    $tree->toRenderJson(['text' => ['none' => '</script>']]), '\u003C/script\u003E');
TestCase::contains('tree render script restores callback',
    $tree->toRenderScript(['click' => 'function(obj){console.log(obj.data);}']),
    '"click":function(obj){console.log(obj.data);}');
TestCase::contains('tree render script uses tree.render',
    $tree->toRenderScript(['oncheck' => 'function(obj){}', 'operate' => 'function(obj){}']),
    '"oncheck":function(obj){}');

// LayuiTreeTable：HTML 容器 + tree.render 配置（平铺/嵌套） + 数据接口数组
$tableTree = new LayuiTreeTable($rows);
TestCase::same('treeTable default html', $tableTree->toHtml(),
    "<table id=\"layui-tree-table\" class=\"layui-table\"></table>\n");
TestCase::same('treeTable custom html', $tableTree->toHtml(['elem' => '#tt', 'class' => 'layui-hide']),
    "<table id=\"tt\" class=\"layui-table layui-hide\"></table>\n");

$flat = $tableTree->toRenderConfig([
    'elem' => 'tt', 'cols' => ['id', ['field' => 'title', 'title' => '名称']],
    'height' => 300, 'page' => false, 'title' => '栏目标',
    'tree' => ['expandAllDefault' => true, 'cascade' => 'parent', 'beforeExpand' => 'function(id){return true;}'],
], [], [3]);
TestCase::same('treeTable flat config', [
    $flat['elem'], $flat['height'], $flat['page'], $flat['title'],
    $flat['tree']['isSimpleData'], $flat['tree']['expandAllDefault'], $flat['tree']['cascade'],
], ['#tt', 300, false, '栏目标', true, true, 'parent']);
TestCase::same('treeTable cols normalized', $flat['cols'],
    [[['field' => 'id', 'title' => 'id'], ['field' => 'title', 'title' => '名称']]]);
TestCase::same('treeTable flat data disabled', $flat['tree']['data'][2]['disabled'], true);
TestCase::true('treeTable callback placeholder', str_starts_with($flat['tree']['beforeExpand'], '__LAYUI_TREE_TABLE_JS__'));
TestCase::notContains('treeTable render json omits nested callbacks',
    $tableTree->toRenderJson(['tree' => ['beforeExpand' => 'function(){}', 'onExpand' => 'function(){}']]),
    'beforeExpand');
TestCase::contains('treeTable render script restores callback',
    $tableTree->toRenderScript(['tree' => ['beforeExpand' => 'function(id){return true;}']]),
    '"beforeExpand":function(id){return true;}');

$nested = $tableTree->toRenderConfig(['mode' => 'nested', 'tree' => ['isSimpleData' => false]]);
TestCase::same('treeTable nested data', $nested['tree']['data'][0]['children'][0]['title'], '栏目二');
TestCase::same('treeTable nested mode flag', $nested['tree']['isSimpleData'], false);

// LayuiTable：方法配置容器 / lay-options 模板渲染 / render JSON / 响应 JSON
TestCase::same('table method mode html', LayuiTable::html(['elem' => '#list', 'filter' => 'user']),
    "<table id=\"list\" lay-filter=\"user\"></table>\n");
$template = LayuiTable::html([
    'elem' => 'demo', 'url' => '/api/users',
    'columns' => ['id', ['field' => 'title', 'title' => '标题']],
    'templates' => ['toolbar' => '<button>新增</button>'],
]);
TestCase::contains('table template mode lay-options', $template,
    "<table id=\"demo\" class=\"layui-table\" lay-options='{\"url\":\"/api/users\"}'>");
TestCase::contains('table template th lay-options', $template,
    "<th lay-options='{\"field\":\"title\",\"title\":\"标题\"}'>标题</th>");
TestCase::contains('table text/html template', $template,
    '<script type="text/html" id="toolbar"><button>新增</button></script>');
TestCase::contains('table html escapes title',
    LayuiTable::html(['columns' => [['field' => 'a', 'title' => '<script>']]]), '&lt;script&gt;');
TestCase::contains('table renderJson syncs response',
    LayuiTable::renderJson(['cols' => ['title'], 'response' => ['statusCode' => 200]]),
    '"statusCode":200');
TestCase::contains('table renderJson escapes closing tag',
    LayuiTable::renderJson(['title' => '</script>']), '\u003C/script\u003E');
TestCase::same('table response remains json interface', LayuiTable::response([['id' => 1]]),
    ['code' => 0, 'msg' => '', 'count' => 1, 'data' => [['id' => 1]]]);

// LayuiDropdown：lay-options 属性 JSON + 纯配置 JSON + data 接口数组
$dropdownHtml = LayuiDropdown::html([
    'elem' => 'action-menu', 'trigger' => 'hover', 'align' => 'right',
    'click' => 'function(data){}',
], ['title' => '操作', 'icon' => 'layui-icon layui-icon-down', 'filter' => 'row']);
TestCase::contains('dropdown html tag and id', $dropdownHtml,
    '<button id="action-menu" class="layui-btn" lay-filter="row"');
TestCase::contains('dropdown html lay-options', $dropdownHtml,
    "lay-options='{\"trigger\":\"hover\",\"closeOnClick\":true,\"align\":\"right\"");
TestCase::contains('dropdown html title and icon', $dropdownHtml,
    '操作 <i class="layui-icon layui-icon-down layui-font-12"></i></button>');
TestCase::notContains('dropdown html omits js callbacks', $dropdownHtml, 'click');
TestCase::contains('dropdown html escapes title',
    LayuiDropdown::html([], ['title' => '<script>', 'tag' => 'a']), '&lt;script&gt;');
TestCase::same('dropdown custom tag', str_starts_with(LayuiDropdown::html([], ['tag' => 'span']), '<span '), true);
TestCase::notContains('dropdown configJson omits callbacks',
    LayuiDropdown::configJson(['click' => 'function(){}', 'data' => [
        ['title' => '删除', 'id' => 'del', 'templetJs' => 'function(d){return d.title;}'],
    ]]), 'function');
TestCase::same('dropdown data remains json interface',
    LayuiDropdown::items([['title' => '编辑', 'id' => 'edit']]), [['title' => '编辑', 'id' => 'edit']]);

// LayuiPage：静态 HTML + 纯 render JSON
$pageJson = LayuiPage::configJson(['count' => 20, 'url' => '/list?page={page}']);
TestCase::notContains('page configJson omits dynamic jump', $pageJson, '"jump"');
TestCase::contains('page configJson count', $pageJson, '"count":20');
TestCase::contains('page links remain html', LayuiPage::links(['count' => 20]), 'class="layui-laypage"');

// 纯 HTML 组件回归：属性 JSON 与结构保持可用
TestCase::contains('menu keeps lay-options json',
    (new LayuiMenu($rows))->toMenu(), "lay-options='{\"id\":1,\"type\":\"group\"}'");
TestCase::contains('nav keeps layui-nav', (new LayuiNav($rows))->toNav(), 'class="layui-nav"');
TestCase::contains('select keeps lay-search json',
    (new LayuiSelect($rows))->toSelect(['search' => ['caseSensitive' => true]]),
    'lay-search="{&quot;caseSensitive&quot;:true}"');

// 严格校验
TestCase::throws('tree unknown render option rejected', InvalidArgumentException::class,
    static fn () => (new LayuiTree($rows))->toHtml(['bad' => 1]));
TestCase::throws('tree invalid edit action rejected', InvalidArgumentException::class,
    static fn () => (new LayuiTree($rows))->toRenderConfig(['edit' => ['rename']]));
TestCase::throws('tree invalid callback rejected', InvalidArgumentException::class,
    static fn () => (new LayuiTree($rows))->toRenderScript(['click' => 'alert(1)']));
TestCase::throws('treeTable invalid mode rejected', InvalidArgumentException::class,
    static fn () => (new LayuiTreeTable($rows))->toRenderConfig(['mode' => 'tree']));
TestCase::throws('treeTable invalid cascade rejected', InvalidArgumentException::class,
    static fn () => (new LayuiTreeTable($rows))->toRenderConfig(['tree' => ['cascade' => 'all2']]));
TestCase::throws('treeTable invalid async key rejected', InvalidArgumentException::class,
    static fn () => (new LayuiTreeTable($rows))->toRenderConfig(['tree' => ['async' => ['foo' => 1]]]));
TestCase::throws('table html unknown option rejected', InvalidArgumentException::class,
    static fn () => LayuiTable::html(['bad' => 1]));
TestCase::throws('table html invalid templates rejected', InvalidArgumentException::class,
    static fn () => LayuiTable::html(['templates' => ['tpl' => 123]]));
TestCase::throws('dropdown html invalid tag rejected', InvalidArgumentException::class,
    static fn () => LayuiDropdown::html([], ['tag' => 'script']));

TestCase::finish();
