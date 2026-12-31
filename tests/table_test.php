<?php

declare(strict_types=1);

/**
 * LayuiTable 自测：php tests/table_test.php
 */

require __DIR__ . '/bootstrap.php';
require __DIR__ . '/TestCase.php';

use Initearth\ThinkLayuiHelper\Config\TableConfig;
use Initearth\ThinkLayuiHelper\Layui\LayuiTable;
use think\Collection;
use think\Container;
use think\facade\Config;
use think\paginator\driver\Bootstrap;
use think\Request;

$rows = [
    ['id' => 1, 'title' => 'A'],
    ['id' => 2, 'title' => 'B'],
];

// 响应
TestCase::same('response default', LayuiTable::response($rows), [
    'code' => 0, 'msg' => '', 'count' => 2, 'data' => $rows,
]);
TestCase::same('response custom count', LayuiTable::response($rows, 100)['count'], 100);
TestCase::same('response Collection', LayuiTable::response(new Collection($rows)), [
    'code' => 0, 'msg' => '', 'count' => 2, 'data' => $rows,
]);
TestCase::same('response Paginator', LayuiTable::response(new Bootstrap($rows, 10, 1, 100)), [
    'code' => 0, 'msg' => '', 'count' => 100, 'data' => $rows,
]);
TestCase::same('response Paginator with count override',
    LayuiTable::response(new Bootstrap($rows, 10, 1, 100), 55)['count'], 55);

$model = new class {
    public function toArray(): array { return ['id' => 9, 'title' => 'M']; }
};
TestCase::same('response object rows', LayuiTable::response([$model])['data'], [['id' => 9, 'title' => 'M']]);
TestCase::throws('response rejects scalar', InvalidArgumentException::class,
    static fn () => LayuiTable::response('invalid'));

$custom = LayuiTable::response($rows, 100, [
    'statusName' => 'status',
    'statusCode' => 200,
    'msgName'    => 'message',
    'countName'  => 'total',
    'dataName'   => 'rows',
    'msg'        => 'ok',
]);
TestCase::same('response custom keys', array_keys($custom), ['status', 'message', 'total', 'rows']);
TestCase::same('response custom values', [$custom['status'], $custom['message'], $custom['total']], [200, 'ok', 100]);
TestCase::same('response error', LayuiTable::error('失败'), ['code' => 1, 'msg' => '失败']);
TestCase::same('response error custom', LayuiTable::error('失败', 500, ['statusName' => 'status', 'msgName' => 'message']),
    ['status' => 500, 'message' => '失败']);

// 分页
TestCase::same('page parse', LayuiTable::page([], ['page' => '3', 'limit' => '20']),
    ['page' => 3, 'limit' => 20, 'offset' => 40]);
TestCase::same('page boundary', LayuiTable::page(['maxLimit' => 100], ['page' => '0', 'limit' => '9999']),
    ['page' => 1, 'limit' => 100, 'offset' => 0]);
TestCase::same('page default limit', LayuiTable::page(['limit' => 15], ['page' => '2']),
    ['page' => 2, 'limit' => 15, 'offset' => 15]);
TestCase::same('page custom names', LayuiTable::page(['pageName' => 'p', 'limitName' => 'size'], ['p' => '2', 'size' => '5']),
    ['page' => 2, 'limit' => 5, 'offset' => 5]);

// 排序
TestCase::same('sort parse', LayuiTable::sort(['id', 'title'], [], ['field' => 'title', 'order' => 'DESC']),
    ['field' => 'title', 'order' => 'desc']);
TestCase::same('sort whitelist', LayuiTable::sort(['id'], [], ['field' => 'password', 'order' => 'asc']),
    ['field' => '', 'order' => '']);
TestCase::same('sort invalid order', LayuiTable::sort(['id'], [], ['field' => 'id', 'order' => 'drop']),
    ['field' => '', 'order' => '']);
TestCase::same('sort default', LayuiTable::sort(['id'], ['defaultField' => 'id', 'defaultOrder' => 'asc'], []),
    ['field' => 'id', 'order' => 'asc']);
TestCase::same('sort custom names', LayuiTable::sort([], ['fieldName' => 'sortBy', 'orderName' => 'sortOrder'],
    ['sortBy' => 'title', 'sortOrder' => 'desc']), ['field' => 'title', 'order' => 'desc']);

// 搜索条件
TestCase::same('where parse', LayuiTable::where([], [], [
    'page' => 2, 'limit' => 10, 'field' => 'id', 'order' => 'desc', 'keyword' => 'abc',
]), ['keyword' => 'abc']);
TestCase::same('where custom names does not exclude default names', LayuiTable::where([], [
    'pageName' => 'p', 'limitName' => 'size', 'fieldName' => 'sortBy', 'orderName' => 'sortOrder',
], ['p' => 2, 'size' => 10, 'sortBy' => 'id', 'sortOrder' => 'asc', 'page' => 9, 'keyword' => 'abc']),
    ['page' => 9, 'keyword' => 'abc']);
TestCase::same('where extra except', LayuiTable::where(['token'], [], ['keyword' => 'abc', 'token' => 'x']),
    ['keyword' => 'abc']);

// 请求上下文读取
Container::getInstance()->instance('request', (new Request())->withGet([
    'page' => 3, 'limit' => 20, 'field' => 'title', 'order' => 'desc', 'keyword' => 'abc',
]));
TestCase::same('page reads request', LayuiTable::page(), ['page' => 3, 'limit' => 20, 'offset' => 40]);
TestCase::same('sort reads request', LayuiTable::sort(['title']), ['field' => 'title', 'order' => 'desc']);
TestCase::same('where reads request', LayuiTable::where(), ['keyword' => 'abc']);
TestCase::same('explicit empty query overrides request', LayuiTable::page([], []),
    ['page' => 1, 'limit' => 10, 'offset' => 0]);

// 列配置
$cols = LayuiTable::columns([
    'id',
    ['field' => 'title', 'width' => 200],
    ['type' => 'checkbox', 'fixed' => 'left'],
], ['align' => 'center']);
TestCase::same('columns wrapper', count($cols), 1);
TestCase::same('columns string field', $cols[0][0], ['align' => 'center', 'field' => 'id', 'title' => 'id']);
TestCase::same('columns title default', $cols[0][1]['title'], 'title');
TestCase::same('columns type', $cols[0][2]['type'], 'checkbox');
TestCase::same('columns checkbox has no title', array_key_exists('title', $cols[0][2]), false);
TestCase::same('columns single column', LayuiTable::columns(['field' => 'id', 'title' => 'ID']),
    [[['field' => 'id', 'title' => 'ID']]]);
TestCase::same('column', LayuiTable::column('status', '状态', ['sort' => true]),
    ['field' => 'status', 'title' => '状态', 'sort' => true]);
TestCase::same('column title default', LayuiTable::column('name')['title'], 'name');

$group = LayuiTable::columns([
    ['title' => '地址', 'children' => [
        ['field' => 'province'],
        ['field' => 'city', 'width' => 100],
    ]],
]);
TestCase::same('columns children count', count($group[0][0]['children']), 2);
TestCase::same('columns children title', $group[0][0]['children'][0]['title'], 'province');
TestCase::same('rows multi header', count(LayuiTable::rows([['id'], ['title']])), 2);

// render / script
$config = LayuiTable::render(['elem' => '#table-demo', 'cols' => ['id', 'title']]);
TestCase::same('render cols wrapped', $config['cols'], [[
    ['field' => 'id', 'title' => 'id'],
    ['field' => 'title', 'title' => 'title'],
]]);
TestCase::same('render defaults', [$config['page'], $config['limit'], $config['cellMinWidth']], [true, 10, 80]);
TestCase::same('render limits', count($config['limits']), 5);
TestCase::same('render keeps two dimensional cols',
    LayuiTable::render(['cols' => [[['field' => 'id', 'title' => 'ID']]]])['cols'][0][0]['title'], 'ID');
TestCase::same('render single column', LayuiTable::render(['cols' => ['field' => 'id', 'title' => 'ID']])['cols'],
    [[['field' => 'id', 'title' => 'ID']]]);

$script = LayuiTable::script(['elem' => '#table-demo', 'cols' => ['id']]);
TestCase::contains('script module', $script, "layui.use('table'");
TestCase::contains('script render', $script, 'table.render(');
TestCase::contains('script json', $script, '"#table-demo"');
TestCase::notContains('script escapes closing tag',
    LayuiTable::script(['elem' => '#x', 'title' => '</script><script>alert(1)</script>']), '</script>');
TestCase::throws('script rejects non-serializable value', JsonException::class,
    static fn () => LayuiTable::script(['cols' => ['id'], 'bad' => fopen('php://memory', 'r')]));

// 配置值对象
TestCase::same('table config with', TableConfig::fromApp()->with(['statusName' => 'status'])->statusName, 'status');
TestCase::throws('table config rejects unknown key', InvalidArgumentException::class,
    static fn () => TableConfig::fromArray(['unknown' => 1]));
TestCase::throws('table limit must be integer', InvalidArgumentException::class,
    static fn () => TableConfig::fromArray(['limit' => '10']));

// Layui 2 demo3.json：嵌套响应结构 + parseData 归一化
$demo3 = [
    'statusName' => 'status',
    'statusCode' => 200,
    'msgName'    => 'message',
    'countName'  => 'total',
    'dataName'   => 'rows.item',
];
$demo3Response = LayuiTable::response([['id' => '10001', 'username' => '杜甫']], 8, $demo3);
TestCase::same('demo3 response shape', $demo3Response, [
    'status'  => 200,
    'message' => '',
    'total'   => 8,
    'rows'    => ['item' => [['id' => '10001', 'username' => '杜甫']]],
]);
TestCase::same('demo3 error response', LayuiTable::error('失败', 400, $demo3),
    ['status' => 400, 'message' => '失败']);
TestCase::same('demo3 parseData js', LayuiTable::parseDataJs($demo3),
    'function(res){return {code:res.status,msg:res.message,count:res.total,data:res.rows?.item};}');
TestCase::same('default needs no parseData', LayuiTable::parseDataJs(), '');
TestCase::same('nested status/count merge', LayuiTable::response($rows, 3, [
    'statusName' => 'meta.code', 'statusCode' => 200,
    'msgName' => 'meta.message', 'countName' => 'meta.total',
]), [
    'meta' => ['code' => 200, 'message' => '', 'total' => 3],
    'data' => $rows,
]);

// 从应用配置同步 response / request / parseData 到前端
\think\facade\Config::set(['layui_table' => $demo3 + [
    'pageName' => 'curr', 'limitName' => 'nums',
]], 'layui_helper');
$client = LayuiTable::render(['elem' => '#ID-table-demo-parse']);
TestCase::same('render syncs response statusCode', $client['response'], ['statusCode' => 200]);
TestCase::same('render syncs request names', $client['request'], ['pageName' => 'curr', 'limitName' => 'nums']);
TestCase::same('render user response override wins',
    LayuiTable::render(['response' => ['statusCode' => 201]])['response'], ['statusCode' => 201]);

$demo3Script = LayuiTable::script([
    'elem' => '#ID-table-demo-parse', 'url' => '/api/users', 'height' => 315, 'cols' => ['id'],
]);
TestCase::contains('script injects parseData function', $demo3Script,
    '"parseData":function(res){return {code:res.status,msg:res.message,count:res.total,data:res.rows?.item};}');
TestCase::contains('script syncs response', $demo3Script, '"response":{"statusCode":200}');
TestCase::contains('script syncs request', $demo3Script, '"request":{"pageName":"curr","limitName":"nums"}');

// 点路径校验
TestCase::throws('invalid data path rejected', InvalidArgumentException::class,
    static fn () => TableConfig::fromArray(['dataName' => 'rows..item']));
TestCase::throws('dotted request name rejected', InvalidArgumentException::class,
    static fn () => TableConfig::fromArray(['pageName' => 'page.curr']));

// 统一响应：initearth/think-response 的 JsonResponse
Config::set(['layui_table' => []], 'layui_helper');
$unified = LayuiTable::jsonResponse($rows, 100, [], ['X-Test' => '1']);
TestCase::same('jsonResponse type', get_class($unified), \Initearth\ThinkResponse\http\JsonResponse::class);
TestCase::same('jsonResponse content', json_decode($unified->getContent(), true), [
    'code' => 0, 'msg' => '', 'count' => 100, 'data' => $rows,
]);
TestCase::same('jsonResponse header', $unified->getHeader('X-Test'), '1');
$unifiedError = LayuiTable::jsonError('失败');
TestCase::same('jsonError type', get_class($unifiedError), \Initearth\ThinkResponse\http\JsonResponse::class);
TestCase::same('jsonError content', $unifiedError->getContent(), '{"code":1,"msg":"失败"}');

// 严格输入校验
TestCase::throws('invalid defaultOrder rejected', InvalidArgumentException::class,
    static fn () => TableConfig::fromArray(['defaultOrder' => 'random']));
TestCase::throws('non-numeric page rejected', InvalidArgumentException::class,
    static fn () => LayuiTable::page([], ['page' => 'abc']));
TestCase::throws('non-numeric limit rejected', InvalidArgumentException::class,
    static fn () => LayuiTable::page([], ['limit' => '10x']));
TestCase::throws('non-string sort field rejected', InvalidArgumentException::class,
    static fn () => LayuiTable::sort([], [], ['field' => ['id'], 'order' => 'asc']));
TestCase::throws('non-array row rejected', InvalidArgumentException::class,
    static fn () => LayuiTable::response(['ok']));
TestCase::throws('invalid column rejected', InvalidArgumentException::class,
    static fn () => LayuiTable::columns([null]));
TestCase::same('string column children normalized',
    LayuiTable::columns([['field' => 'id', 'title' => 'ID', 'children' => ['sub']]])[0][0]['children'],
    [['field' => 'sub', 'title' => 'sub']]);

TestCase::finish();
