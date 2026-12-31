<?php

declare(strict_types=1);

/**
 * ThinkPHP 配置与服务集成测试：php tests/config_test.php
 */

require __DIR__ . '/bootstrap.php';
require __DIR__ . '/TestCase.php';

use Initearth\ThinkLayuiHelper\Config\TableConfig;
use Initearth\ThinkLayuiHelper\Config\TreeConfig;
use Initearth\ThinkLayuiHelper\Layui\LayuiDropdown;
use Initearth\ThinkLayuiHelper\Layui\LayuiMenu;
use Initearth\ThinkLayuiHelper\Layui\LayuiNav;
use Initearth\ThinkLayuiHelper\Layui\LayuiPage;
use Initearth\ThinkLayuiHelper\Layui\LayuiSelect;
use Initearth\ThinkLayuiHelper\Layui\LayuiTable;
use Initearth\ThinkLayuiHelper\Layui\LayuiTree;
use Initearth\ThinkLayuiHelper\Layui\LayuiTreeTable;
use Initearth\ThinkLayuiHelper\Service;
use Initearth\ThinkLayuiHelper\Tree\RenderOptions;
use Initearth\ThinkLayuiHelper\Tree\SelectOptions;
use Initearth\ThinkLayuiHelper\Tree\TreeOutputOptions;
use think\App;
use think\Config as ThinkConfig;
use think\facade\Config;

$defaults = require dirname(__DIR__) . '/config/layui_helper.php';

TestCase::same('package config matches service defaults', Config::get('layui_helper'), $defaults);
TestCase::same('TreeConfig from app', TreeConfig::fromApp()->toArray(), $defaults['tree']);
TestCase::same('TableConfig from app', TableConfig::fromApp()->toArray(), $defaults['layui_table']);
TestCase::same('LayuiTree reads app config', (new LayuiTree())->config()->toArray(), $defaults['tree']);
TestCase::same('all component sections exist', array_keys($defaults),
    ['tree', 'layui_tree', 'layui_tree_table', 'layui_menu', 'layui_nav', 'layui_select',
        'layui_table', 'layui_page', 'layui_dropdown']);

// 选项对象从各自配置段读取默认值
TestCase::same('TreeOutputOptions fromApp layui_tree',
    TreeOutputOptions::fromApp('layui_tree')->rootPid, null);
TestCase::same('TreeOutputOptions fromApp layui_tree_table',
    [TreeOutputOptions::fromApp('layui_tree_table')->pidKey, TreeOutputOptions::fromApp('layui_tree_table')->isParentKey],
    ['parentId', 'isParent']);
TestCase::same('RenderOptions fromApp layui_menu',
    RenderOptions::fromApp('layui_menu')->href, 'javascript:;');
TestCase::same('RenderOptions fromApp layui_nav',
    RenderOptions::fromApp('layui_nav')->tree, false);
TestCase::same('SelectOptions fromApp layui_select',
    [SelectOptions::fromApp()->placeholder, SelectOptions::fromApp()->search], ['', false]);

Config::set(['tree' => ['id' => 'cid', 'pid' => 'parent_id', 'title' => 'name']], 'layui_helper');
TestCase::same('custom tree config', (new LayuiTree())->config()->toArray(), [
    'id' => 'cid', 'pid' => 'parent_id', 'title' => 'name', 'children' => 'children', 'is_last' => 'is_last',
    'checked' => 'checked', 'disabled' => 'disabled',
]);

// Service 补齐缺失键
$app   = new App(dirname(__DIR__));
$fresh = new ThinkConfig($app->getConfigPath());
$app->instance('config', $fresh);
(new Service($app))->register();
TestCase::same('service fills defaults', Config::get('layui_helper'), $defaults);

Config::set([
    'tree'          => ['title' => 'label'],
    'layui_menu'    => ['filter' => 'my-menu'],
    'layui_table'   => ['statusName' => 'status'],
], 'layui_helper');
(new Service($app))->register();
$merged = Config::get('layui_helper');
TestCase::same('service keeps user tree config', $merged['tree']['title'], 'label');
TestCase::same('service fills missing tree keys',
    [$merged['tree']['id'], $merged['tree']['pid'], $merged['tree']['checked'], $merged['tree']['disabled']],
    ['id', 'pid', 'checked', 'disabled']);
TestCase::same('service keeps user menu config', $merged['layui_menu']['filter'], 'my-menu');
TestCase::same('service fills missing menu keys', $merged['layui_menu']['class'], '');
TestCase::same('service keeps user table config', $merged['layui_table']['statusName'], 'status');
TestCase::same('service fills missing table keys',
    [$merged['layui_table']['countName'], $merged['layui_table']['maxLimit']], ['count', 1000]);
TestCase::same('service fills all component sections',
    array_keys($merged), array_keys($defaults));

// 应用配置中的 checked / disabled 源字段映射生效
Config::set(['tree' => ['checked' => 'is_checked', 'disabled' => 'is_disabled']], 'layui_helper');
$stateNode = (new LayuiTree([['id' => 1, 'pid' => 0, 'title' => 'A', 'is_checked' => 1, 'is_disabled' => '0']]))
    ->toTree()[0];
TestCase::same('app state field mapping', [$stateNode['checked'], $stateNode['disabled']], [true, false]);

// 各组件独立配置段生效，方法 $options 优先于配置
$rows = [
    ['id' => 1, 'pid' => 0, 'title' => 'A'],
    ['id' => 2, 'pid' => 1, 'title' => 'B'],
];
Config::set([
    'layui_tree'       => ['rootPid' => 0, 'childrenKey' => 'nodes', 'isLastKey' => 'is_leaf'],
    'layui_tree_table' => ['rootPid' => 0, 'pidKey' => 'pid', 'isParentKey' => null, 'isLastKey' => 'leaf'],
    'layui_menu'       => ['filter' => 'menu-from-config', 'selected' => 2],
    'layui_nav'        => ['tree' => true, 'side' => true, 'filter' => 'nav-from-config'],
    'layui_select'     => ['placeholder' => '配置提示', 'search' => true, 'creatable' => true],
], 'layui_helper');

$treeData = (new LayuiTree($rows))->toTree();
TestCase::same('layui_tree config childrenKey', array_key_exists('nodes', $treeData[0]), true);
TestCase::same('layui_tree config isLastKey', $treeData[0]['is_leaf'], false);
TestCase::same('layui_tree option overrides config', [
    array_key_exists('is_leaf', (new LayuiTree($rows))->toTree(['isLastKey' => 'last'])[0]),
    array_key_exists('last', (new LayuiTree($rows))->toTree(['isLastKey' => 'last'])[0]),
], [false, true]);
TestCase::same('layui_tree config rootPid excludes orphans',
    array_column((new LayuiTree([['id' => 3, 'pid' => 99, 'title' => 'O']]))->toTree(), 'id'), []);

// 同一实例在配置变化后不返回过期的默认树缓存
$cachedTree = new LayuiTree($rows);
TestCase::same('cached tree uses initial config',
    array_key_exists('nodes', $cachedTree->toTree()[0]), true);
Config::set(['layui_tree' => ['childrenKey' => 'sub']], 'layui_helper');
TestCase::same('cached tree refreshes on config change',
    [array_key_exists('nodes', $cachedTree->toTree()[0]), array_key_exists('sub', $cachedTree->toTree()[0])],
    [false, true]);

$tableData = (new LayuiTreeTable($rows))->toTreeTable();
TestCase::same('layui_tree_table config keys', array_keys($tableData[0]),
    ['id', 'pid', 'title', 'checked', 'disabled', 'leaf']);
TestCase::same('layui_tree_table option overrides config',
    array_key_exists('parentId', (new LayuiTreeTable($rows))->toTreeTable(['pidKey' => 'parentId'])[0]), true);
TestCase::same('layui_tree_table config rootPid',
    array_column((new LayuiTreeTable([['id' => 3, 'pid' => 99, 'title' => 'O']]))->toTreeTable(), 'id'), []);

$menuHtml = (new LayuiMenu($rows))->toMenu();
TestCase::contains('layui_menu config filter', $menuHtml, 'lay-filter="menu-from-config"');
TestCase::contains('layui_menu config selected', $menuHtml, 'layui-menu-item-checked');
TestCase::contains('layui_menu option overrides config',
    (new LayuiMenu($rows))->toMenu(['filter' => 'override']), 'lay-filter="override"');

$navHtml = (new LayuiNav($rows))->toNav();
TestCase::contains('layui_nav config classes', $navHtml, 'layui-nav layui-nav-tree layui-nav-side');
TestCase::contains('layui_nav config filter', $navHtml, 'lay-filter="nav-from-config"');
TestCase::notContains('layui_nav option overrides config',
    (new LayuiNav($rows))->toNav(['tree' => false, 'side' => false]), 'layui-nav-tree');

$selectHtml = (new LayuiSelect($rows))->toSelect();
TestCase::contains('layui_select config placeholder', $selectHtml, '<option value="">配置提示</option>');
TestCase::contains('layui_select config search', $selectHtml, 'lay-search=""');
TestCase::contains('layui_select config creatable', $selectHtml, 'lay-creatable=""');
TestCase::notContains('layui_select option overrides config',
    (new LayuiSelect($rows))->toSelect(['creatable' => false]), 'lay-creatable');

// 表格配置生效
Config::set(['layui_table' => [
    'statusName'   => 'status',
    'statusCode'   => 200,
    'msgName'      => 'message',
    'msg'          => 'ok',
    'countName'    => 'total',
    'dataName'     => 'rows',
    'pageName'     => 'p',
    'limitName'    => 'size',
    'page'         => 2,
    'limit'        => 15,
    'maxLimit'     => 50,
    'fieldName'    => 'sortBy',
    'orderName'    => 'sortOrder',
    'defaultField' => 'id',
    'defaultOrder' => 'asc',
]], 'layui_helper');

TestCase::same('table reads response config',
    LayuiTable::response([['id' => 1]]),
    ['status' => 200, 'message' => 'ok', 'total' => 1, 'rows' => [['id' => 1]]]);
TestCase::same('table reads page config', LayuiTable::page([], ['p' => '3', 'size' => '20']),
    ['page' => 3, 'limit' => 20, 'offset' => 40]);
TestCase::same('table page defaults from config', LayuiTable::page([], ['skip' => 1]),
    ['page' => 2, 'limit' => 15, 'offset' => 15]);
TestCase::same('table reads sort config', LayuiTable::sort([], [], ['sortBy' => 'title', 'sortOrder' => 'DESC']),
    ['field' => 'title', 'order' => 'desc']);
TestCase::same('table sort defaults from config', LayuiTable::sort([], [], ['skip' => 1]),
    ['field' => 'id', 'order' => 'asc']);
TestCase::same('table reads where config', LayuiTable::where([], [], [
    'p' => 2, 'size' => 10, 'sortBy' => 'id', 'sortOrder' => 'asc', 'keyword' => 'abc',
]), ['keyword' => 'abc']);
TestCase::same('render limit follows config', LayuiTable::render([])['limit'], 15);

// 应用配置中的嵌套响应路径同时驱动后端响应与前端脚本
Config::set(['layui_table' => [
    'statusName' => 'status', 'statusCode' => 200, 'msgName' => 'message',
    'countName'  => 'total', 'dataName' => 'rows.item',
]], 'layui_helper');
TestCase::same('nested config response', LayuiTable::response([['id' => 1]], 8), [
    'status' => 200, 'message' => '', 'total' => 8, 'rows' => ['item' => [['id' => 1]]],
]);
TestCase::contains('nested config script parseData', LayuiTable::script([]), 'data:res.rows?.item');
TestCase::same('nested config response option', LayuiTable::render([])['response'], ['statusCode' => 200]);

// LayuiPage 配置段生效，方法 $options 优先
Config::set(['layui_page' => [
    'count'    => 100,
    'curr'     => 2,
    'limit'    => 20,
    'layout'   => ['prev', 'page', 'next'],
    'url'      => '/articles?page={page}&limit={limit}',
    'pageName' => 'p',
]], 'layui_helper');
TestCase::same('layui_page config applied', [
    LayuiPage::config()['count'], LayuiPage::config()['curr'], LayuiPage::config()['limit'],
], [100, 2, 20]);
TestCase::same('layui_page url from config', LayuiPage::url(4), '/articles?page=4&limit=20');
TestCase::contains('layui_page script jump from config', LayuiPage::script(),
    'location.href="/articles?page=" + obj.curr + "&limit=" + obj.limit;');
TestCase::contains('layui_page option overrides config', LayuiPage::url(4, ['url' => '/other/{page}']),
    '/other/4');
(new Service($app))->register();
TestCase::same('service fills layui_page defaults', Config::get('layui_helper.layui_page.groups'), 5);

// LayuiDropdown 配置段生效，方法 $options 优先
Config::set(['layui_dropdown' => [
    'elem'    => 'action-menu',
    'trigger' => 'hover',
    'align'   => 'right',
    'data'    => [['title' => '编辑', 'id' => 'edit']],
]], 'layui_helper');
TestCase::same('layui_dropdown config applied', [
    LayuiDropdown::config()['elem'], LayuiDropdown::config()['trigger'], LayuiDropdown::config()['align'],
    LayuiDropdown::config()['data'],
], ['action-menu', 'hover', 'right', [['title' => '编辑', 'id' => 'edit']]]);
TestCase::same('layui_dropdown option overrides config', LayuiDropdown::config(['trigger' => 'contextmenu'])['trigger'],
    'contextmenu');
(new Service($app))->register();
TestCase::same('service fills layui_dropdown defaults', Config::get('layui_helper.layui_dropdown.closeOnClick'), true);

// 扁平旧配置不再生效
Config::set(['id' => 'cid', 'pid' => 'parent_id'], 'layui_helper');
TestCase::same('flat legacy keys ignored', TreeConfig::fromApp()->id, 'id');

TestCase::finish();
