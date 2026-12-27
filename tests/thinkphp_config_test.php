<?php

if (!is_file(__DIR__ . '/../vendor/autoload.php')) {
    echo "SKIP: run composer install first\n";
    exit(0);
}

require __DIR__ . '/bootstrap.php';

use think\facade\Config;
use Initearth\ThinkLayuiHelper\LayuiTable;
use Initearth\ThinkLayuiHelper\LayuiTree;
use Initearth\ThinkLayuiHelper\Service;

$failed = 0;

function check(string $name, $actual, $expected): void
{
    global $failed;
    if ($actual === $expected) {
        echo "PASS {$name}\n";
        return;
    }
    $failed++;
    echo "FAIL {$name}\n  expected: " . var_export($expected, true) . "\n  actual:   " . var_export($actual, true) . "\n";
}

$app = new \think\App(dirname(__DIR__));
$config = new \think\Config($app->getConfigPath());
$config->load('layui_helper', 'layui_helper');
$app->instance('config', $config);

check('package config loaded', Config::get('layui_helper'), require __DIR__ . '/../config/layui_helper.php');

$tree = new LayuiTree();
check('tree reads config', [$tree->pk, $tree->pidname, $tree->title], ['id', 'pid', 'title']);

Config::set(['tree' => ['id' => 'cid', 'pid' => 'parent_id', 'title' => 'name']], 'layui_helper');
$custom = new LayuiTree();
check('tree reads customized config', [$custom->pk, $custom->pidname, $custom->title], ['cid', 'parent_id', 'name']);

Config::set(['id' => 'cid', 'pid' => 'parent_id', 'title' => 'name'], 'layui_helper');
$legacy = new LayuiTree();
check('tree reads legacy flat config', [$legacy->pk, $legacy->pidname, $legacy->title], ['cid', 'parent_id', 'name']);

$fresh = new \think\Config($app->getConfigPath());
$app->instance('config', $fresh);
(new Service($app))->register();
check('service fills defaults', Config::get('layui_helper'), require __DIR__ . '/../config/layui_helper.php');

Config::set(['tree' => ['title' => 'label'], 'table' => ['statusName' => 'status']], 'layui_helper');
(new Service($app))->register();
$config = Config::get('layui_helper');
check('service keeps user tree config', $config['tree']['title'], 'label');
check('service fills missing tree keys', [$config['tree']['id'], $config['tree']['pid']], ['id', 'pid']);
check('service keeps user table config', $config['table']['statusName'], 'status');
check('service fills missing table keys', [$config['table']['countName'], $config['table']['maxLimit']], ['count', 1000]);

Config::set(['table' => [
    'statusName'   => 'status',
    'statusCode'   => 200,
    'msgName'      => 'message',
    'countName'    => 'total',
    'dataName'     => 'rows',
    'msg'          => 'ok',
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

$response = LayuiTable::response([['id' => 1]]);
check('table reads response config', [$response['status'], $response['message'], $response['total'], $response['rows']],
    [200, 'ok', 1, [['id' => 1]]]);
check('table reads page config', LayuiTable::page(['p' => '3', 'size' => '20']), ['page' => 3, 'limit' => 20, 'offset' => 40]);
check('table page defaults from config', LayuiTable::page(['skip' => 1]), ['page' => 2, 'limit' => 15, 'offset' => 15]);
check('table reads sort config', LayuiTable::sort([], ['query' => ['sortBy' => 'title', 'sortOrder' => 'DESC']]),
    ['field' => 'title', 'order' => 'desc']);
check('table sort defaults from config', LayuiTable::sort([], ['query' => ['skip' => 1]]), ['field' => 'id', 'order' => 'asc']);
check('table reads where config', LayuiTable::where([
    'p' => 2, 'size' => 10, 'sortBy' => 'id', 'sortOrder' => 'asc', 'keyword' => 'abc',
]), ['keyword' => 'abc']);

echo $failed === 0 ? "\nALL PASSED\n" : "\n{$failed} FAILED\n";
exit($failed === 0 ? 0 : 1);