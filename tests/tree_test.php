<?php

declare(strict_types=1);

/**
 * Layui 树形组件自测：php tests/tree_test.php
 */

require __DIR__ . '/bootstrap.php';
require __DIR__ . '/TestCase.php';

use Initearth\ThinkLayuiHelper\Config\TreeConfig;
use Initearth\ThinkLayuiHelper\Layui\LayuiMenu;
use Initearth\ThinkLayuiHelper\Layui\LayuiNav;
use Initearth\ThinkLayuiHelper\Layui\LayuiSelect;
use Initearth\ThinkLayuiHelper\Layui\LayuiTree;
use Initearth\ThinkLayuiHelper\Layui\LayuiTreeTable;
use Initearth\ThinkLayuiHelper\Tree\RenderOptions;
use Initearth\ThinkLayuiHelper\Tree\TreeOutputOptions;
use Initearth\ThinkLayuiHelper\Tree\TreeSource;

$rows = [
    ['id' => 1, 'pid' => 0, 'name' => '一级栏目一', 'title' => '一级栏目一'],
    ['id' => 2, 'pid' => 0, 'name' => '一级栏目二', 'title' => '一级栏目二'],
    ['id' => 3, 'pid' => 1, 'name' => '二级栏目一', 'title' => '二级栏目一'],
    ['id' => 4, 'pid' => 1, 'name' => '二级栏目二', 'title' => '二级栏目二'],
    ['id' => 5, 'pid' => 2, 'name' => '二级栏目三', 'title' => '二级栏目三'],
    ['id' => 6, 'pid' => 3, 'name' => '三级栏目一', 'title' => '三级栏目一'],
];

// 多个组件共享同一 TreeSource（索引与配置一次构建）
$source     = TreeSource::from($rows);
$tree       = LayuiTree::fromSource($source);
$treeTable  = LayuiTreeTable::fromSource($source);
$menuComp   = LayuiMenu::fromSource($source);
$navComp    = LayuiNav::fromSource($source);
$selectComp = LayuiSelect::fromSource($source);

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
TestCase::same('toTree custom children key', array_key_exists('nodes', $tree->toTree(['childrenKey' => 'nodes'])[0]), true);
TestCase::same('toTree strict root', array_column($tree->toTree(['rootPid' => 0]), 'id'), [1, 2]);
TestCase::same('toTree sub root', array_column($tree->toTree(['rootPid' => 1]), 'id'), [3, 4]);

// toTreeTable
$flat = $treeTable->toTreeTable();
TestCase::same('toTreeTable order', array_column($flat, 'id'), [1, 3, 6, 4, 2, 5]);
TestCase::same('toTreeTable parentId', $flat[1]['parentId'], 1);
TestCase::same('toTreeTable root parentId', $flat[0]['parentId'], 0);
TestCase::same('toTreeTable removes pid', array_key_exists('pid', $flat[1]), false);
TestCase::same('toTreeTable isParent', $flat[0]['isParent'], true);
TestCase::same('toTreeTable leaf isParent', $flat[2]['isParent'], false);
TestCase::same('toTreeTable custom keys', array_keys($treeTable->toTreeTable(['pidKey' => 'pid', 'isParentKey' => null])[1]),
    ['id', 'pid', 'name', 'title', 'checked', 'disabled', 'is_last']);

// is_last：最终栏目（无子级）标记为 true，父栏目为 false
TestCase::same('toTree parent is_last', $treeData[0]['is_last'], false);
TestCase::same('toTree child branch is_last', $treeData[0]['children'][0]['is_last'], false);
TestCase::same('toTree leaf is_last', $treeData[0]['children'][1]['is_last'], true);
TestCase::same('toTree deep leaf is_last', $treeData[0]['children'][0]['children'][0]['is_last'], true);
TestCase::same('toTreeTable is_last flags', array_column($flat, 'is_last'),
    [false, false, true, true, false, true]);
TestCase::same('toTree custom isLastKey', $tree->toTree(['isLastKey' => 'is_leaf'])[0]['is_leaf'], false);
TestCase::same('toTree disable is_last', array_key_exists('is_last', $tree->toTree(['isLastKey' => ''])[0]), false);
TestCase::same('toTreeTable disable is_last', array_key_exists('is_last', $treeTable->toTreeTable(['isLastKey' => ''])[0]), false);

// checked / disabled：Layui tree 节点状态，统一输出布尔值
$stateRows = [
    ['id' => 1, 'pid' => 0, 'title' => 'A', 'checked' => 1, 'disabled' => '0'],
    ['id' => 2, 'pid' => 1, 'title' => 'B', 'checked' => 'true', 'disabled' => true],
    ['id' => 3, 'pid' => 1, 'title' => 'C', 'checked' => null, 'disabled' => 1],
    ['id' => 4, 'pid' => 0, 'title' => 'D'],
];
$stateTree  = new LayuiTree($stateRows);
$stateTable = new LayuiTreeTable($stateRows);
$stateData  = $stateTree->toTree();
TestCase::same('toTree checked flags', array_column($stateData, 'checked'), [true, false]);
TestCase::same('toTree disabled flags', array_column($stateData, 'disabled'), [false, false]);
TestCase::same('toTree child checked flags', array_column($stateData[0]['children'], 'checked'), [true, false]);
TestCase::same('toTree child disabled flags', array_column($stateData[0]['children'], 'disabled'), [true, true]);
TestCase::same('toTreeTable checked flags', array_column($stateTable->toTreeTable(), 'checked'),
    [true, true, false, false]);
TestCase::same('toTreeTable disabled flags', array_column($stateTable->toTreeTable(), 'disabled'),
    [false, true, true, false]);

// 自定义状态源字段映射，输出仍为 Layui 标准 checked / disabled
$mappedState = new LayuiTree([
    ['id' => 1, 'pid' => 0, 'title' => 'A', 'is_checked' => '1', 'is_disabled' => 0],
], (new TreeConfig())->with(['checked' => 'is_checked', 'disabled' => 'is_disabled']));
TestCase::same('mapped state fields',
    [$mappedState->toTree()[0]['checked'], $mappedState->toTree()[0]['disabled']], [true, false]);
TestCase::same('mapped state keeps source fields',
    [$mappedState->toTree()[0]['is_checked'], $mappedState->toTree()[0]['is_disabled']], ['1', 0]);

// 关闭 checked / disabled 规范化（不补充、不转换，原样保留源数据）
$noState = new LayuiTree($stateRows, (new TreeConfig())->with(['checked' => '', 'disabled' => '']));
$noStateTable = new LayuiTreeTable($stateRows, (new TreeConfig())->with(['checked' => '', 'disabled' => '']));
TestCase::same('disable checked normalization', $noState->toTree()[0]['checked'], 1);
TestCase::same('disable disabled normalization', $noStateTable->toTreeTable()[0]['disabled'], '0');
$plainTree = new LayuiTree($rows, (new TreeConfig())->with(['checked' => '', 'disabled' => '']));
TestCase::same('no state keys when disabled and absent',
    [array_key_exists('checked', $plainTree->toTree()[0]), array_key_exists('disabled', $plainTree->toTree()[0])],
    [false, false]);

// checked / disabled id 数组：toTree / toTreeTable 按 id 标记状态并与行字段取并集
$byIds = $tree->toTree(selectedIds: [1, '4'], disabledIds: [2, '6']);
TestCase::same('toTree checked by ids', array_column($byIds, 'checked'), [true, false]);
TestCase::same('toTree disabled by ids', array_column($byIds, 'disabled'), [false, true]);
TestCase::same('toTree nested checked by ids', array_column($byIds[0]['children'], 'checked'), [false, true]);
TestCase::same('toTree deep disabled by ids', $byIds[0]['children'][0]['children'][0]['disabled'], true);
TestCase::same('toTreeTable checked by ids', array_column($treeTable->toTreeTable(selectedIds: [3, '6']), 'checked'),
    [false, true, true, false, false, false]);
TestCase::same('toTreeTable disabled by ids', array_column($treeTable->toTreeTable(disabledIds: [2, '5']), 'disabled'),
    [false, false, false, false, true, true]);
TestCase::same('state array merges with row fields',
    [array_column($stateTable->toTreeTable(selectedIds: [4], disabledIds: [1]), 'checked'),
     array_column($stateTable->toTreeTable(selectedIds: [4], disabledIds: [1]), 'disabled')],
    [[true, true, false, true], [true, true, true, false]]);
$closedConfig = (new TreeConfig())->with(['checked' => '', 'disabled' => '']);
$closedState = new LayuiTree($rows, $closedConfig);
$closedByIds = $closedState->toTree(selectedIds: [1], disabledIds: [2]);
TestCase::same('state arrays work when config disabled',
    [$closedByIds[0]['checked'], $closedByIds[0]['disabled'], $closedByIds[1]['checked'], $closedByIds[1]['disabled']],
    [true, false, false, true]);

// 根节点策略：null pid、孤儿节点与显式 root
$roots = new LayuiTree([
    ['id' => 1, 'pid' => null, 'title' => '根一'],
    ['id' => 2, 'pid' => 99, 'title' => '孤儿根'],
    ['id' => 3, 'pid' => 1, 'title' => '子'],
]);
TestCase::same('orphan and null pid as roots', array_column($roots->toTree(), 'id'), [1, 2]);
TestCase::same('explicit root 0 excludes orphans', array_column($roots->toTree(['rootPid' => 0]), 'id'), []);
TestCase::same('explicit root 99', array_column($roots->toTree(['rootPid' => 99]), 'id'), [2]);

// 自定义字段与 Layui 默认字段补充
$config = new TreeConfig(id: 'cid', pid: 'parent_id', title: 'label', children: 'items');
$mapped = new LayuiTree([
    ['cid' => 1, 'parent_id' => 0, 'label' => '节点A'],
    ['cid' => 2, 'parent_id' => 1, 'label' => '节点B'],
], $config);
$mappedTable = new LayuiTreeTable([
    ['cid' => 1, 'parent_id' => 0, 'label' => '节点A'],
    ['cid' => 2, 'parent_id' => 1, 'label' => '节点B'],
], $config);
TestCase::same('mapped config', $mapped->config()->toArray(), $config->toArray());
TestCase::same('mapped toTree label', $mapped->toTree()[0]['label'], '节点A');
TestCase::same('mapped toTree normalized id', $mapped->toTree()[0]['id'], 1);
TestCase::same('mapped toTree normalized title', $mapped->toTree()[0]['title'], '节点A');
TestCase::same('mapped toTree children key', array_key_exists('items', $mapped->toTree()[0]), true);
TestCase::same('mapped toTree is_last',
    [$mapped->toTree()[0]['is_last'], $mapped->toTree()[0]['items'][0]['is_last']], [false, true]);
TestCase::same('mapped toTreeTable parentId', $mappedTable->toTreeTable()[1]['parentId'], 1);
TestCase::same('mapped toTreeTable removes original pid', array_key_exists('parent_id', $mappedTable->toTreeTable()[1]), false);
TestCase::contains('mapped menu title', (new LayuiMenu([
    ['cid' => 1, 'parent_id' => 0, 'label' => '节点A'],
], $config))->toMenu(), '节点A');
TestCase::contains('mapped nav title', (new LayuiNav([
    ['cid' => 1, 'parent_id' => 0, 'label' => '节点A'],
], $config))->toNav(), '节点A');

// 配置读取与不可变性
$fromApp = new LayuiTree($rows);
TestCase::same('reads app tree config', $fromApp->config()->toArray(), [
    'id' => 'id', 'pid' => 'pid', 'title' => 'title', 'children' => 'children', 'is_last' => 'is_last',
    'checked' => 'checked', 'disabled' => 'disabled',
]);

// 配置文件中的 is_last 字段生效，且可在实例或调用时覆盖/关闭
$customIsLast = (new TreeConfig())->with(['is_last' => 'is_leaf']);
$leafTree = new LayuiTree($rows, $customIsLast);
$leafTable = new LayuiTreeTable($rows, $customIsLast);
TestCase::same('config is_last key in toTree', array_key_exists('is_leaf', $leafTree->toTree()[0]), true);
TestCase::same('config is_last key in toTreeTable', array_key_exists('is_leaf', $leafTable->toTreeTable()[0]), true);
TestCase::same('config is_last value', array_column($leafTable->toTreeTable(), 'is_leaf'),
    [false, false, true, true, false, true]);
TestCase::same('call overrides config is_last',
    array_key_exists('is_last', $leafTree->toTree(['isLastKey' => 'is_last'])[0]), true);
$disabledConfig = (new TreeConfig())->with(['is_last' => '']);
$disabledTree = new LayuiTree($rows, $disabledConfig);
$disabledTable = new LayuiTreeTable($rows, $disabledConfig);
TestCase::same('config disables is_last', array_key_exists('is_last', $disabledTree->toTree()[0]), false);
TestCase::same('config disables is_last in treeTable',
    array_key_exists('is_last', $disabledTable->toTreeTable()[0]), false);
$reconfigured = $fromApp->withConfig((new TreeConfig())->with(['children' => 'items']));
TestCase::same('withConfig returns new instance', $reconfigured === $fromApp, false);
TestCase::same('original config unchanged', $fromApp->config()->children, 'children');
TestCase::same('withConfig applied', array_key_exists('items', $reconfigured->toTree()[0]), true);
TestCase::same('withRows', $tree->withRows([])->toTree(), []);
TestCase::same('of factory', LayuiTreeTable::of($rows)->toTreeTable() === $flat, true);

// menu HTML
$menu = $menuComp->toMenu(['filter' => 'menu-demo', 'selected' => 3, 'expanded' => [1]]);
TestCase::contains('menu container', $menu, 'class="layui-menu"');
TestCase::contains('menu filter', $menu, 'lay-filter="menu-demo"');
TestCase::contains('menu group', $menu, 'layui-menu-item-group');
TestCase::contains('menu options', $menu, "lay-options='{\"id\":1,\"type\":\"group\"}'");
TestCase::contains('menu selected', $menu, 'layui-menu-item-checked');
TestCase::contains('menu expanded', $menu, 'layui-menu-item-down');
TestCase::same('menu nested ul count', substr_count($menu, '<ul>'), 3);

// nav HTML
$nav = $navComp->toNav([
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

// checked / disabled id 数组驱动 menu / nav / select HTML
$menuState = $menuComp->toMenu(selectedIds: [3], disabledIds: [4, 2]);
TestCase::contains('menu checked by ids', $menuState,
    "<li class=\"layui-menu-item-group layui-menu-item-checked\" lay-options='{\"id\":3,\"type\":\"group\"}'>");
TestCase::contains('menu disabled group by ids', $menuState,
    "<li class=\"layui-menu-item-group layui-disabled\" lay-options='{\"id\":2,\"type\":\"group\",\"disabled\":true}'>");
TestCase::contains('menu disabled leaf by ids', $menuState,
    "<li class=\"layui-disabled\" lay-options='{\"id\":4,\"disabled\":true}'>");
TestCase::contains('menu disabled leaf blocks href', $menuState,
    '<a href="javascript:;">二级栏目二</a>');

$navState = $navComp->toNav(selectedIds: [6], disabledIds: [2, 3]);
TestCase::contains('nav checked by ids', $navState,
    '<dd class="layui-this"><a href="javascript:;">三级栏目一</a></dd>');
TestCase::contains('nav disabled root by ids', $navState, '<li class="layui-nav-item layui-disabled">');
TestCase::contains('nav disabled child by ids', $navState,
    '<dd class="layui-disabled"><a href="javascript:;">二级栏目一</a></dd>');

$selectState = $selectComp->toSelect(selectedIds: [4, '5'], disabledIds: [6]);
TestCase::contains('select checked by ids', $selectState, '<option value="4" selected>二级栏目二</option>');
TestCase::contains('select disabled by ids', $selectState, '<option value="6" disabled>三级栏目一</option>');
TestCase::contains('select checked string id', $selectState, '<option value="5" selected>二级栏目三</option>');

// 转义与 href
$xss = (new LayuiMenu([
    ['id' => 1, 'pid' => 0, 'title' => '<script>alert(1)</script>'],
    ['id' => 2, 'pid' => 1, 'title' => 'A"B\'C'],
]))->toMenu();
TestCase::notContains('menu escapes tag', $xss, '<script>');
TestCase::notContains('menu escapes quote', $xss, 'A"B\'C');
TestCase::contains('menu escaped entity', $xss, '&lt;script&gt;');

$href = $navComp->toNav(['href' => static fn (array $node): string => '/node/' . $node['id']]);
TestCase::contains('nav href callback', $href, 'href="/node/1"');
TestCase::contains('nav default escaped href', $xss, 'href="javascript:;"');

$nodeHref = (new LayuiNav([['id' => 1, 'pid' => 0, 'title' => '首页', 'href' => '/home']]))->toNav(['href' => '/fallback']);
TestCase::contains('node href takes precedence', $nodeHref, 'href="/home"');
TestCase::throws('href callback must return string', InvalidArgumentException::class,
    static fn () => $navComp->toNav(['href' => static fn () => ['bad']]));

// 迭代式后代遍历保持深度优先顺序
$chain = new LayuiTree([
    ['id' => 1, 'pid' => null, 'title' => 'A'],
    ['id' => 2, 'pid' => 1, 'title' => 'B'],
    ['id' => 3, 'pid' => 1, 'title' => 'C'],
    ['id' => 4, 'pid' => 2, 'title' => 'D'],
    ['id' => 5, 'pid' => 4, 'title' => 'E'],
]);
TestCase::same('descendantIdsOf iterative depth-first', $chain->descendantIdsOf(1), [2, 4, 5, 3]);
TestCase::same('descendantIdsOf includeSelf', $chain->descendantIdsOf(1, true), [1, 2, 4, 5, 3]);

// 渲染选项对象与非法选项
TestCase::same('RenderOptions fromArray', RenderOptions::fromArray(['filter' => 'x'])->filter, 'x');
TestCase::throws('unknown render option', InvalidArgumentException::class,
    static fn () => $navComp->toNav(['unknown' => 1]));

// 循环引用防护
$cycle = new LayuiTree([
    ['id' => 1, 'pid' => 2, 'title' => 'A'],
    ['id' => 2, 'pid' => 1, 'title' => 'B'],
]);
$cycleTable = new LayuiTreeTable([
    ['id' => 1, 'pid' => 2, 'title' => 'A'],
    ['id' => 2, 'pid' => 1, 'title' => 'B'],
]);
TestCase::same('cycle descendants stop', $cycle->descendantIdsOf(1), [2]);
TestCase::same('cycle descendants withself', $cycle->descendantIdsOf(1, true), [1, 2]);
TestCase::same('cycle ancestors stop', $cycle->ancestorIdsOf(1), [2]);
TestCase::same('cycle ancestors withself', $cycle->ancestorIdsOf(1, true), [2, 1]);
TestCase::same('cycle toTree', $cycle->toTree(), []);
TestCase::same('cycle toTreeTable', $cycleTable->toTreeTable(), []);
$cycleSub = $cycle->toTree(['rootPid' => 1]);
TestCase::same('cycle toTree root is_last', $cycleSub[0]['is_last'], false);
TestCase::same('cycle toTree collapsed leaf is_last', $cycleSub[0]['children'][0]['is_last'], true);
TestCase::same('cycle toTreeTable is_last', array_column($cycleTable->toTreeTable(['rootPid' => 1]), 'is_last'), [false, true]);

// 对象行与异常输入
$objects = array_map(static fn (array $row): object => new class($row) {
    public function __construct(private array $row) {}
    public function toArray(): array { return $this->row; }
}, $rows);
TestCase::same('object rows', (new LayuiTreeTable($objects))->toTreeTable() === $flat, true);

TestCase::throws('missing fields rejected', InvalidArgumentException::class,
    static fn () => new LayuiTree([['id' => 1]]));
TestCase::throws('duplicate id rejected', InvalidArgumentException::class,
    static fn () => new LayuiTree([['id' => 1, 'pid' => 0], ['id' => 1, 'pid' => 0]]));
TestCase::throws('invalid id rejected', InvalidArgumentException::class,
    static fn () => new LayuiTree([['id' => [], 'pid' => 0]]));
TestCase::throws('unknown tree config key rejected', InvalidArgumentException::class,
    static fn () => TreeConfig::fromArray(['pk' => 'cid']));
TestCase::throws('toTree key collision rejected', InvalidArgumentException::class,
    static fn () => $tree->toTree(['childrenKey' => 'is_last']));
TestCase::throws('toTreeTable key collision rejected', InvalidArgumentException::class,
    static fn () => $treeTable->toTreeTable(['pidKey' => 'is_last']));
TestCase::throws('invalid checked value rejected', InvalidArgumentException::class,
    static fn () => (new LayuiTree([['id' => 1, 'pid' => 0, 'checked' => 'yes']]))->toTree());
TestCase::throws('invalid disabled value rejected', InvalidArgumentException::class,
    static fn () => (new LayuiTree([['id' => 1, 'pid' => 0, 'disabled' => []]]))->toTree());
TestCase::throws('duplicate tree config field rejected', InvalidArgumentException::class,
    static fn () => (new TreeConfig())->with(['checked' => 'id']));
TestCase::throws('checked output key collision rejected', InvalidArgumentException::class,
    static fn () => $tree->toTree(['childrenKey' => 'checked']));
TestCase::throws('disabled output key collision rejected', InvalidArgumentException::class,
    static fn () => $treeTable->toTreeTable(['pidKey' => 'disabled']));
TestCase::throws('invalid checked id array rejected', InvalidArgumentException::class,
    static fn () => $tree->toTree(selectedIds: [[]]));
TestCase::throws('invalid disabled id array rejected', InvalidArgumentException::class,
    static fn () => $menuComp->toMenu(disabledIds: [null]));
TestCase::throws('invalid checked id in select rejected', InvalidArgumentException::class,
    static fn () => $selectComp->toSelect(selectedIds: [[]]));

// TreeOutputOptions：统一输出选项校验与组合使用
$parsed = TreeOutputOptions::fromArray(['rootPid' => 1, 'pidKey' => 'pid', 'isLastKey' => '']);
TestCase::same('TreeOutputOptions parsed', [$parsed->rootPid, $parsed->pidKey, $parsed->isParentKey, $parsed->isLastKey],
    [1, 'pid', 'isParent', '']);
TestCase::throws('unknown tree output option rejected', InvalidArgumentException::class,
    static fn () => $tree->toTree(['unknown' => 1]));
TestCase::throws('invalid rootPid rejected', InvalidArgumentException::class,
    static fn () => $tree->toTree(['rootPid' => []]));
TestCase::throws('invalid pidKey rejected', InvalidArgumentException::class,
    static fn () => $treeTable->toTreeTable(['pidKey' => []]));
TestCase::throws('empty childrenKey rejected', InvalidArgumentException::class,
    static fn () => $tree->toTree(['childrenKey' => '']));
$combined = $treeTable->toTreeTable(
    ['rootPid' => 1, 'pidKey' => 'pid', 'isParentKey' => null, 'isLastKey' => ''],
    selectedIds: [3],
    disabledIds: [4]
);
TestCase::same('combined output options and states', array_keys($combined[0]), ['id', 'pid', 'name', 'title', 'checked', 'disabled']);
TestCase::same('combined selected/disabled values',
    [array_column($combined, 'checked'), array_column($combined, 'disabled')],
    [[true, false, false], [false, false, true]]);

// 严格选项类型校验（拒绝 'false' / 嵌套数组等隐式转换）
TestCase::throws('render tree must be boolean', InvalidArgumentException::class,
    static fn () => RenderOptions::fromArray(['tree' => 'false']));
TestCase::throws('render selected rejects nested arrays', InvalidArgumentException::class,
    static fn () => RenderOptions::fromArray(['selected' => [[]]]));
TestCase::throws('render href rejects scalar', InvalidArgumentException::class,
    static fn () => RenderOptions::fromArray(['href' => 123]));
TestCase::throws('tree output childrenKey rejects int', InvalidArgumentException::class,
    static fn () => TreeOutputOptions::fromArray(['childrenKey' => 123]));
TestCase::throws('tree config id rejects int', InvalidArgumentException::class,
    static fn () => TreeConfig::fromArray(['id' => 123]));

// 深链（3000 层）：构建与 HTML 渲染均为迭代式，不依赖 PHP 调用栈深度
$depth    = 3000;
$deepRows = [['id' => 1, 'pid' => 0, 'title' => 'N1']];
for ($i = 2; $i <= $depth; $i++) {
    $deepRows[] = ['id' => $i, 'pid' => $i - 1, 'title' => "N{$i}"];
}
$deepSource = TreeSource::from($deepRows);
$cursor     = (new LayuiTree($deepSource))->toTree()[0];
for ($i = 2; $i <= $depth; $i++) {
    $cursor = $cursor['children'][0];
}
TestCase::same('deep chain nested leaf', [$cursor['id'], $cursor['is_last']], [$depth, true]);
$deepFlat = (new LayuiTreeTable($deepSource))->toTreeTable();
TestCase::same('deep chain flat rows', [count($deepFlat), $deepFlat[$depth - 1]['id'], $deepFlat[$depth - 1]['is_last']],
    [$depth, $depth, true]);
$htmlDepth = array_slice($deepRows, 0, 800);
$htmlSource = TreeSource::from($htmlDepth);
TestCase::contains('deep chain menu html', (new LayuiMenu($htmlSource))->toMenu(), 'N800');
TestCase::contains('deep chain nav html', (new LayuiNav($htmlSource))->toNav(), 'N800');
TestCase::contains('deep chain select html', (new LayuiSelect($htmlSource))->toSelect(), 'N800');

TestCase::finish();
