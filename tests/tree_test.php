<?php

declare(strict_types=1);

/**
 * LayuiTree 自测：php tests/tree_test.php
 */

require __DIR__ . '/bootstrap.php';
require __DIR__ . '/TestCase.php';

use Initearth\ThinkLayuiHelper\Config\TreeConfig;
use Initearth\ThinkLayuiHelper\LayuiTree;
use Initearth\ThinkLayuiHelper\Tree\RenderOptions;

$rows = [
    ['id' => 1, 'pid' => 0, 'name' => '一级栏目一', 'title' => '一级栏目一'],
    ['id' => 2, 'pid' => 0, 'name' => '一级栏目二', 'title' => '一级栏目二'],
    ['id' => 3, 'pid' => 1, 'name' => '二级栏目一', 'title' => '二级栏目一'],
    ['id' => 4, 'pid' => 1, 'name' => '二级栏目二', 'title' => '二级栏目二'],
    ['id' => 5, 'pid' => 2, 'name' => '二级栏目三', 'title' => '二级栏目三'],
    ['id' => 6, 'pid' => 3, 'name' => '三级栏目一', 'title' => '三级栏目一'],
];

$tree = new LayuiTree($rows);

TestCase::same('childrenOf(1) count', count($tree->childrenOf(1)), 2);
TestCase::same('childrenOf(1) ids', array_column($tree->childrenOf(1), 'id'), [3, 4]);
TestCase::same('descendantIdsOf(1)', $tree->descendantIdsOf(1), [3, 6, 4]);
TestCase::same('descendantIdsOf(1, true)', $tree->descendantIdsOf(1, true), [1, 3, 6, 4]);
TestCase::same('ancestorIdsOf(6)', $tree->ancestorIdsOf(6), [1, 3]);
TestCase::same('ancestorIdsOf(6, true)', $tree->ancestorIdsOf(6, true), [1, 3, 6]);
TestCase::same('parentOf(6) id', $tree->parentOf(6)['id'], 3);
TestCase::same('parentOf(1)', $tree->parentOf(1), null);
TestCase::same('parentOf(999)', $tree->parentOf(999), null);

// toTree
$treeData = $tree->toTree();
TestCase::same('toTree root count', count($treeData), 2);
TestCase::same('toTree first title', $treeData[0]['title'], '一级栏目一');
TestCase::same('toTree nested count', count($treeData[0]['children']), 2);
TestCase::same('toTree leaf no children', array_key_exists('children', $treeData[0]['children'][1]), false);
TestCase::same('toTree custom children key', array_key_exists('nodes', $tree->toTree(childrenKey: 'nodes')[0]), true);
TestCase::same('toTree strict root', array_column($tree->toTree(0), 'id'), [1, 2]);
TestCase::same('toTree sub root', array_column($tree->toTree(1), 'id'), [3, 4]);

// toTreeTable
$flat = $tree->toTreeTable();
TestCase::same('toTreeTable order', array_column($flat, 'id'), [1, 3, 6, 4, 2, 5]);
TestCase::same('toTreeTable parentId', $flat[1]['parentId'], 1);
TestCase::same('toTreeTable root parentId', $flat[0]['parentId'], 0);
TestCase::same('toTreeTable removes pid', array_key_exists('pid', $flat[1]), false);
TestCase::same('toTreeTable isParent', $flat[0]['isParent'], true);
TestCase::same('toTreeTable leaf isParent', $flat[2]['isParent'], false);
TestCase::same('toTreeTable custom keys', array_keys($tree->toTreeTable(pidKey: 'pid', isParentKey: null)[1]),
    ['id', 'pid', 'name', 'title']);

// 根节点策略：null pid、孤儿节点与显式 root
$roots = new LayuiTree([
    ['id' => 1, 'pid' => null, 'title' => '根一'],
    ['id' => 2, 'pid' => 99, 'title' => '孤儿根'],
    ['id' => 3, 'pid' => 1, 'title' => '子'],
]);
TestCase::same('orphan and null pid as roots', array_column($roots->toTree(), 'id'), [1, 2]);
TestCase::same('explicit root 0 excludes orphans', array_column($roots->toTree(0), 'id'), []);
TestCase::same('explicit root 99', array_column($roots->toTree(99), 'id'), [2]);

// 自定义字段与 Layui 默认字段补充
$config = new TreeConfig(id: 'cid', pid: 'parent_id', title: 'label', children: 'items');
$mapped = new LayuiTree([
    ['cid' => 1, 'parent_id' => 0, 'label' => '节点A'],
    ['cid' => 2, 'parent_id' => 1, 'label' => '节点B'],
], $config);
TestCase::same('mapped config', $mapped->config()->toArray(), $config->toArray());
TestCase::same('mapped toTree label', $mapped->toTree()[0]['label'], '节点A');
TestCase::same('mapped toTree normalized id', $mapped->toTree()[0]['id'], 1);
TestCase::same('mapped toTree normalized title', $mapped->toTree()[0]['title'], '节点A');
TestCase::same('mapped toTree children key', array_key_exists('items', $mapped->toTree()[0]), true);
TestCase::same('mapped toTreeTable parentId', $mapped->toTreeTable()[1]['parentId'], 1);
TestCase::same('mapped toTreeTable removes original pid', array_key_exists('parent_id', $mapped->toTreeTable()[1]), false);
TestCase::contains('mapped menu title', $mapped->toMenu(), '节点A');
TestCase::contains('mapped nav title', $mapped->toNav(), '节点A');

// 配置读取与不可变性
$fromApp = new LayuiTree($rows);
TestCase::same('reads app tree config', $fromApp->config()->toArray(), [
    'id' => 'id', 'pid' => 'pid', 'title' => 'title', 'children' => 'children',
]);
$reconfigured = $fromApp->withConfig((new TreeConfig())->with(['children' => 'items']));
TestCase::same('withConfig returns new instance', $reconfigured === $fromApp, false);
TestCase::same('original config unchanged', $fromApp->config()->children, 'children');
TestCase::same('withConfig applied', array_key_exists('items', $reconfigured->toTree()[0]), true);
TestCase::same('withRows', $tree->withRows([])->toTree(), []);
TestCase::same('of factory', LayuiTree::of($rows)->toTreeTable() === $flat, true);

// menu HTML
$menu = $tree->toMenu(['filter' => 'menu-demo', 'selected' => 3, 'expanded' => [1]]);
TestCase::contains('menu container', $menu, 'class="layui-menu"');
TestCase::contains('menu filter', $menu, 'lay-filter="menu-demo"');
TestCase::contains('menu group', $menu, 'layui-menu-item-group');
TestCase::contains('menu options', $menu, "lay-options='{\"id\":1,\"type\":\"group\"}'");
TestCase::contains('menu selected', $menu, 'layui-menu-item-checked');
TestCase::contains('menu expanded', $menu, 'layui-menu-item-down');
TestCase::same('menu nested ul count', substr_count($menu, '<ul>'), 3);

// nav HTML
$nav = $tree->toNav([
    'tree' => true,
    'side' => true,
    'accordion' => true,
    'filter' => 'nav-demo',
    'selected' => 6,
    'expanded' => [1],
]);
TestCase::contains('nav tree class', $nav, 'layui-nav layui-nav-tree layui-nav-side');
TestCase::contains('nav filter', $nav, 'lay-filter="nav-demo"');
TestCase::contains('nav accordion', $nav, 'lay-accordion');
TestCase::contains('nav child', $nav, 'layui-nav-child');
TestCase::contains('nav selected dd', $nav, '<dd class="layui-this">');
TestCase::contains('nav expanded item', $nav, 'layui-nav-itemed');

// 转义与 href
$xss = (new LayuiTree([
    ['id' => 1, 'pid' => 0, 'title' => '<script>alert(1)</script>'],
    ['id' => 2, 'pid' => 1, 'title' => 'A"B\'C'],
]))->toMenu();
TestCase::notContains('menu escapes tag', $xss, '<script>');
TestCase::notContains('menu escapes quote', $xss, 'A"B\'C');
TestCase::contains('menu escaped entity', $xss, '&lt;script&gt;');

$href = $tree->toNav(['href' => static fn (array $node): string => '/node/' . $node['id']]);
TestCase::contains('nav href callback', $href, 'href="/node/1"');
TestCase::contains('nav default escaped href', $xss, 'href="javascript:;"');

$nodeHref = (new LayuiTree([['id' => 1, 'pid' => 0, 'title' => '首页', 'href' => '/home']]))->toNav(['href' => '/fallback']);
TestCase::contains('node href takes precedence', $nodeHref, 'href="/home"');

// 渲染选项对象与非法选项
TestCase::same('RenderOptions fromArray', RenderOptions::fromArray(['filter' => 'x'])->filter, 'x');
TestCase::throws('unknown render option', InvalidArgumentException::class,
    static fn () => $tree->toNav(['unknown' => 1]));

// 循环引用防护
$cycle = new LayuiTree([
    ['id' => 1, 'pid' => 2, 'title' => 'A'],
    ['id' => 2, 'pid' => 1, 'title' => 'B'],
]);
TestCase::same('cycle descendants stop', $cycle->descendantIdsOf(1), [2]);
TestCase::same('cycle descendants withself', $cycle->descendantIdsOf(1, true), [1, 2]);
TestCase::same('cycle ancestors stop', $cycle->ancestorIdsOf(1), [2]);
TestCase::same('cycle ancestors withself', $cycle->ancestorIdsOf(1, true), [2, 1]);
TestCase::same('cycle toTree', $cycle->toTree(), []);
TestCase::same('cycle toTreeTable', $cycle->toTreeTable(), []);

// 对象行与异常输入
$objects = array_map(static fn (array $row): object => new class($row) {
    public function __construct(private array $row) {}
    public function toArray(): array { return $this->row; }
}, $rows);
TestCase::same('object rows', (new LayuiTree($objects))->toTreeTable() === $flat, true);

TestCase::throws('missing fields rejected', InvalidArgumentException::class,
    static fn () => new LayuiTree([['id' => 1]]));
TestCase::throws('duplicate id rejected', InvalidArgumentException::class,
    static fn () => new LayuiTree([['id' => 1, 'pid' => 0], ['id' => 1, 'pid' => 0]]));
TestCase::throws('invalid id rejected', InvalidArgumentException::class,
    static fn () => new LayuiTree([['id' => [], 'pid' => 0]]));
TestCase::throws('unknown tree config key rejected', InvalidArgumentException::class,
    static fn () => TreeConfig::fromArray(['pk' => 'cid']));

TestCase::finish();
