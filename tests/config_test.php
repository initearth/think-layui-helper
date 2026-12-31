<?php

declare(strict_types=1);

/**
 * ThinkPHP 配置与服务集成测试：php tests/config_test.php
 */

require __DIR__ . '/bootstrap.php';
require __DIR__ . '/TestCase.php';

use Initearth\ThinkLayuiHelper\Config\TableConfig;
use Initearth\ThinkLayuiHelper\Config\TreeConfig;
use Initearth\ThinkLayuiHelper\Layui\LayuiTable;
use Initearth\ThinkLayuiHelper\Layui\LayuiTree;
use Initearth\ThinkLayuiHelper\Service;
use think\App;
use think\Config as ThinkConfig;
use think\facade\Config;

$defaults = require dirname(__DIR__) . '/config/layui_helper.php';

TestCase::same('package config matches service defaults', Config::get('layui_helper'), $defaults);
TestCase::same('TreeConfig from app', TreeConfig::fromApp()->toArray(), $defaults['tree']);
TestCase::same('TableConfig from app', TableConfig::fromApp()->toArray(), $defaults['table']);
TestCase::same('LayuiTree reads app config', (new LayuiTree())->config()->toArray(), $defaults['tree']);

Config::set(['tree' => ['id' => 'cid', 'pid' => 'parent_id', 'title' => 'name']], 'layui_helper');
TestCase::same('custom tree config', (new LayuiTree())->config()->toArray(), [
    'id' => 'cid', 'pid' => 'parent_id', 'title' => 'name', 'children' => 'children', 'is_last' => 'is_last',
    'checked' => 'checked', 'disabled' => 'disabled',
]);

// Service 补齐缺失键
$app    = new App(dirname(__DIR__));
$fresh  = new ThinkConfig($app->getConfigPath());
$app->instance('config', $fresh);
(new Service($app))->register();
TestCase::same('service fills defaults', Config::get('layui_helper'), $defaults);

Config::set(['tree' => ['title' => 'label'], 'table' => ['statusName' => 'status']], 'layui_helper');
(new Service($app))->register();
$merged = Config::get('layui_helper');
TestCase::same('service keeps user tree config', $merged['tree']['title'], 'label');
TestCase::same('service fills missing tree keys',
    [$merged['tree']['id'], $merged['tree']['pid'], $merged['tree']['checked'], $merged['tree']['disabled']],
    ['id', 'pid', 'checked', 'disabled']);
TestCase::same('service keeps user table config', $merged['table']['statusName'], 'status');
TestCase::same('service fills missing table keys', [$merged['table']['countName'], $merged['table']['maxLimit']],
    ['count', 1000]);

// 应用配置中的 checked / disabled 源字段映射生效
Config::set(['tree' => ['checked' => 'is_checked', 'disabled' => 'is_disabled']], 'layui_helper');
$stateNode = (new LayuiTree([['id' => 1, 'pid' => 0, 'title' => 'A', 'is_checked' => 1, 'is_disabled' => '0']]))
    ->toTree()[0];
TestCase::same('app state field mapping', [$stateNode['checked'], $stateNode['disabled']], [true, false]);

// 表格配置生效
Config::set(['table' => [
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
Config::set(['table' => [
    'statusName' => 'status', 'statusCode' => 200, 'msgName' => 'message',
    'countName' => 'total', 'dataName' => 'rows.item',
]], 'layui_helper');
TestCase::same('nested config response', LayuiTable::response([['id' => 1]], 8), [
    'status' => 200, 'message' => '', 'total' => 8, 'rows' => ['item' => [['id' => 1]]],
]);
TestCase::contains('nested config script parseData', LayuiTable::script([]), 'data:res.rows?.item');
TestCase::same('nested config response option', LayuiTable::render([])['response'], ['statusCode' => 200]);

// 扁平旧配置不再生效
Config::set(['id' => 'cid', 'pid' => 'parent_id'], 'layui_helper');
TestCase::same('flat legacy keys ignored', TreeConfig::fromApp()->id, 'id');

TestCase::finish();
