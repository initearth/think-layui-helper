<?php

declare(strict_types=1);

/**
 * LayuiDropdown 自测：php tests/dropdown_test.php
 */

require __DIR__ . '/bootstrap.php';
require __DIR__ . '/TestCase.php';

use Initearth\ThinkLayuiHelper\Config\TreeConfig;
use Initearth\ThinkLayuiHelper\Dropdown\DropdownOptions;
use Initearth\ThinkLayuiHelper\Layui\LayuiDropdown;

// 默认配置与 render 配置数组
$default = LayuiDropdown::config();
TestCase::true('options instance', LayuiDropdown::options() instanceof DropdownOptions);
TestCase::same('default trigger and align', [$default['trigger'], $default['align']], ['click', 'left']);
TestCase::same('default boolean flags', [
    $default['closeOnClick'], $default['show'], $default['isAllowSpread'],
    $default['isSpreadItem'], $default['accordion'],
], [true, false, true, true, false]);
TestCase::same('default delay and data', [$default['delay'], $default['data']], [[200, 300], []]);
TestCase::same('optional defaults omitted', isset($default['elem'], $default['id'], $default['shade'], $default['click']), false);

$full = LayuiDropdown::config([
    'elem'          => 'demo-dropdown',
    'id'            => 'my-dropdown',
    'trigger'       => 'contextmenu',
    'closeOnClick'  => false,
    'show'          => true,
    'align'         => 'right',
    'isAllowSpread' => false,
    'isSpreadItem'  => false,
    'accordion'     => true,
    'delay'         => [100, 250],
    'className'     => 'my-dropdown',
    'style'         => 'min-width: 180px;',
    'shade'         => [0.3, '#000'],
    'templet'       => '{{= d.title }}',
    'content'       => '<div id="custom">自定义内容</div>',
    'clickScope'    => 'all',
    'customName'    => ['id' => 'key', 'title' => 'label', 'children' => 'child'],
]);
TestCase::same('full render config', [
    $full['elem'], $full['id'], $full['trigger'], $full['closeOnClick'], $full['show'],
    $full['align'], $full['isAllowSpread'], $full['isSpreadItem'], $full['accordion'],
    $full['delay'], $full['className'], $full['style'], $full['shade'],
    $full['templet'], $full['content'], $full['clickScope'], $full['customName'],
], [
    'demo-dropdown', 'my-dropdown', 'contextmenu', false, true,
    'right', false, false, true,
    [100, 250], 'my-dropdown', 'min-width: 180px;', [0.3, '#000'],
    '{{= d.title }}', '<div id="custom">自定义内容</div>', 'all',
    ['id' => 'key', 'title' => 'label', 'children' => 'child'],
]);
TestCase::same('numeric delay and shade', [
    LayuiDropdown::config(['delay' => 300, 'shade' => 0.5])['delay'],
    LayuiDropdown::config(['delay' => 300, 'shade' => 0.5])['shade'],
], [300, 0.5]);

// data 规范化：无限层级 child、group/parent、分割线、disabled、templet
$items = [
    ['title' => 'menu 1', 'id' => 1],
    ['title' => 'menu 2', 'id' => 2, 'child' => [
        ['title' => 'menu 2-1', 'id' => 21],
    ]],
    ['type' => '-'],
    ['title' => 'menu group', 'id' => 3, 'type' => 'group', 'isSpreadItem' => false, 'child' => [
        ['title' => 'menu 3-1', 'id' => 31, 'href' => '/articles', 'target' => '_blank',
            'disabled' => true, 'templet' => '<b>{{= d.title }}</b>'],
    ]],
];
$normalized = LayuiDropdown::items($items, [2, 31]);
TestCase::same('normal item keys', $normalized[0], ['title' => 'menu 1', 'id' => 1]);
TestCase::same('nested child and disabledIds', $normalized[1], [
    'title' => 'menu 2', 'id' => 2, 'disabled' => true,
    'child' => [['title' => 'menu 2-1', 'id' => 21]],
]);
TestCase::same('separator item', $normalized[2], ['type' => '-']);
TestCase::same('group item', [
    $normalized[3]['title'], $normalized[3]['id'], $normalized[3]['type'], $normalized[3]['isSpreadItem'],
], ['menu group', 3, 'group', false]);
TestCase::same('child attributes', $normalized[3]['child'][0], [
    'title' => 'menu 3-1', 'id' => 31, 'href' => '/articles', 'target' => '_blank',
    'disabled' => true, 'templet' => '<b>{{= d.title }}</b>',
]);
TestCase::same('empty child omitted', LayuiDropdown::items([['title' => 'a', 'child' => []]]),
    [['title' => 'a']]);
TestCase::same('string id disabledIds',
    LayuiDropdown::items([['title' => 'a', 'id' => 'del']], ['del'])[0]['disabled'], true);

// JS 表达式：elemJs、templetJs、ready/click/close/onClickOutside
$script = LayuiDropdown::script([
    'elemJs' => 'that',
    'show'   => true,
    'data'   => [['title' => '删除', 'id' => 'del',
        'templetJs' => 'function(d){return "<i></i>" + d.title;}']],
    'ready'          => 'function(elemPanel, elem){console.log(elemPanel);}',
    'click'          => 'function(data, othis){return false;}',
    'close'          => 'function(elem){console.log(elem);}',
    'onClickOutside' => 'function(event){console.log(event);}',
]);
TestCase::contains('script layui.use', $script, 'layui.use(function () {');
TestCase::contains('script dropdown.render', $script, 'dropdown.render({');
TestCase::contains('script elemJs unquoted', $script, '"elem":that');
TestCase::contains('script item templetJs', $script, '"templet":function(d){return "<i></i>" + d.title;}');
TestCase::contains('script ready callback', $script, '"ready":function(elemPanel, elem){console.log(elemPanel);}');
TestCase::contains('script click callback', $script, '"click":function(data, othis){return false;}');
TestCase::contains('script close callback', $script, '"close":function(elem){console.log(elem);}');
TestCase::contains('script onClickOutside callback', $script, '"onClickOutside":function(event){console.log(event);}');
TestCase::notContains('script does not quote callbacks', $script, '"click":"function');
TestCase::true('config uses JS placeholder',
    str_starts_with(LayuiDropdown::config(['click' => 'function(){}'])['click'], '__LAYUI_DROPDOWN_JS__'));
TestCase::contains('script global templetJs',
    LayuiDropdown::script(['templetJs' => 'function(d){return d.title;}']),
    '"templet":function(d){return d.title;}');
TestCase::contains('script escapes closing tag in content',
    LayuiDropdown::script(['content' => '</script>']), '\u003C/script\u003E');
TestCase::contains('script escapes closing tag in callback',
    LayuiDropdown::script(['click' => 'function(){var s="</script>";}']), '<\/script>');
TestCase::same('nested child rendered once', substr_count(
    LayuiDropdown::script(['data' => [['title' => 'a', 'id' => 1, 'child' => [['title' => 'b', 'id' => 2]]]]]),
    '"title":"b"'
), 1);

// 严格校验
TestCase::throws('unknown option rejected', InvalidArgumentException::class,
    static fn () => LayuiDropdown::config(['unknown' => 1]));
TestCase::throws('invalid align rejected', InvalidArgumentException::class,
    static fn () => LayuiDropdown::config(['align' => 'top']));
TestCase::throws('invalid trigger rejected', InvalidArgumentException::class,
    static fn () => LayuiDropdown::config(['trigger' => 'click()']));
TestCase::throws('invalid id rejected', InvalidArgumentException::class,
    static fn () => LayuiDropdown::config(['id' => 'a b']));
TestCase::throws('negative delay rejected', InvalidArgumentException::class,
    static fn () => LayuiDropdown::config(['delay' => -1]));
TestCase::throws('invalid delay array rejected', InvalidArgumentException::class,
    static fn () => LayuiDropdown::config(['delay' => [100]]));
TestCase::throws('string delay rejected', InvalidArgumentException::class,
    static fn () => LayuiDropdown::config(['delay' => '300']));
TestCase::throws('shade opacity out of range rejected', InvalidArgumentException::class,
    static fn () => LayuiDropdown::config(['shade' => 1.5]));
TestCase::throws('invalid shade array rejected', InvalidArgumentException::class,
    static fn () => LayuiDropdown::config(['shade' => [0.3]]));
TestCase::throws('invalid clickScope rejected', InvalidArgumentException::class,
    static fn () => LayuiDropdown::config(['clickScope' => 'parent']));
TestCase::throws('unknown customName key rejected', InvalidArgumentException::class,
    static fn () => LayuiDropdown::config(['customName' => ['foo' => 'bar']]));
TestCase::throws('invalid customName value rejected', InvalidArgumentException::class,
    static fn () => LayuiDropdown::config(['customName' => ['id' => '1bad']]));
TestCase::throws('elem and elemJs conflict', InvalidArgumentException::class,
    static fn () => LayuiDropdown::config(['elem' => '#a', 'elemJs' => 'that']));
TestCase::throws('templet and templetJs conflict', InvalidArgumentException::class,
    static fn () => LayuiDropdown::config(['templet' => 'x', 'templetJs' => 'function(){}']));
TestCase::throws('invalid callback expression rejected', InvalidArgumentException::class,
    static fn () => LayuiDropdown::config(['click' => 'alert(1)']));
TestCase::throws('invalid disabledIds rejected', InvalidArgumentException::class,
    static fn () => LayuiDropdown::config(['disabledIds' => [[]]]));
TestCase::throws('non-list data rejected', InvalidArgumentException::class,
    static fn () => LayuiDropdown::config(['data' => ['a' => ['title' => 'x']]]));
TestCase::throws('unknown data item key rejected', InvalidArgumentException::class,
    static fn () => LayuiDropdown::items([['title' => 'x', 'foo' => 1]]));
TestCase::throws('missing title rejected', InvalidArgumentException::class,
    static fn () => LayuiDropdown::items([['id' => 1]]));
TestCase::throws('invalid item type rejected', InvalidArgumentException::class,
    static fn () => LayuiDropdown::items([['title' => 'x', 'type' => 'menu']]));
TestCase::throws('separator with extra keys rejected', InvalidArgumentException::class,
    static fn () => LayuiDropdown::items([['type' => '-', 'title' => 'sep']]));
TestCase::throws('invalid disabled flag rejected', InvalidArgumentException::class,
    static fn () => LayuiDropdown::items([['title' => 'x', 'disabled' => 'false']]));
TestCase::throws('non-list child rejected', InvalidArgumentException::class,
    static fn () => LayuiDropdown::items([['title' => 'x', 'child' => ['a' => []]]]));
TestCase::throws('item templet conflict rejected', InvalidArgumentException::class,
    static fn () => LayuiDropdown::items([['title' => 'x', 'templet' => 'a', 'templetJs' => 'function(){}']]));
TestCase::throws('invalid item templetJs rejected', InvalidArgumentException::class,
    static fn () => LayuiDropdown::items([['title' => 'x', 'templetJs' => 'alert(1)']]));

// 扁平行数据转换（TreeSource 索引 + 迭代建树）
$rows = [
    ['id' => 1, 'pid' => 0, 'title' => '首页', 'href' => '/home'],
    ['id' => 2, 'pid' => 0, 'title' => '系统', 'target' => '_self'],
    ['id' => 3, 'pid' => 2, 'title' => '用户管理'],
    ['id' => 4, 'pid' => 3, 'title' => '新增用户'],
];
$tree = LayuiDropdown::data($rows, [
    'branchType'  => 'parent',
    'hrefField'   => 'href',
    'targetField' => 'target',
], [4]);
TestCase::same('flat rows leaf item', $tree[0], ['title' => '首页', 'id' => 1, 'href' => '/home']);
TestCase::same('flat rows branch item', [
    $tree[1]['title'], $tree[1]['id'], $tree[1]['type'], $tree[1]['target'],
], ['系统', 2, 'parent', '_self']);
TestCase::same('flat rows nested child', $tree[1]['child'][0]['title'], '用户管理');
TestCase::same('flat rows disabled leaf', $tree[1]['child'][0]['child'][0], [
    'title' => '新增用户', 'id' => 4, 'disabled' => true,
]);
TestCase::same('flat rows rootPid', LayuiDropdown::data($rows, ['rootPid' => 2]),
    [['title' => '用户管理', 'id' => 3, 'type' => 'group', 'child' => [
        ['title' => '新增用户', 'id' => 4],
    ]]]);
TestCase::same('flat rows traversable', LayuiDropdown::data(new ArrayIterator($rows))[0]['title'], '首页');

$mapped = TreeConfig::fromArray(['id' => 'cid', 'pid' => 'parent_id', 'title' => 'name']);
TestCase::same('flat rows custom TreeConfig', LayuiDropdown::data([
    ['cid' => 10, 'parent_id' => 0, 'name' => '内容'],
    ['cid' => 11, 'parent_id' => 10, 'name' => '文章'],
], ['config' => $mapped]), [['title' => '内容', 'id' => 10, 'type' => 'group', 'child' => [
    ['title' => '文章', 'id' => 11],
]]]);
TestCase::throws('unknown data option rejected', InvalidArgumentException::class,
    static fn () => LayuiDropdown::data($rows, ['foo' => 1]));
TestCase::throws('invalid branchType rejected', InvalidArgumentException::class,
    static fn () => LayuiDropdown::data($rows, ['branchType' => 'parent2']));
TestCase::throws('missing title field rejected', InvalidArgumentException::class,
    static fn () => LayuiDropdown::data([['id' => 1, 'pid' => 0]]));

// 深链迭代安全
$depth = 2000;
$deep  = [['id' => 1, 'pid' => 0, 'title' => 'node-1']];
for ($i = 2; $i <= $depth; $i++) {
    $deep[] = ['id' => $i, 'pid' => $i - 1, 'title' => "node-{$i}"];
}
$deepTree = LayuiDropdown::data($deep);
$cursor   = $deepTree[0];
$levels   = 1;
while (isset($cursor['child'])) {
    $cursor = $cursor['child'][0];
    $levels++;
}
TestCase::same('deep chain levels', $levels, $depth);
TestCase::same('deep chain leaf', $cursor['title'], 'node-' . $depth);

$nested = ['title' => 'node-' . $depth, 'id' => $depth];
for ($i = $depth - 1; $i >= 1; $i--) {
    $nested = ['title' => "node-{$i}", 'id' => $i, 'child' => [$nested]];
}
$deepItems = LayuiDropdown::items([$nested], [$depth]);
$cursor    = $deepItems[0];
$levels    = 1;
while (isset($cursor['child'])) {
    $cursor = $cursor['child'][0];
    $levels++;
}
TestCase::same('deep items normalization levels', $levels, $depth);
TestCase::same('deep items disabled leaf', $cursor['disabled'], true);
TestCase::contains('deep script renders leaf', LayuiDropdown::script(['data' => $deepItems]), '"disabled":true');

TestCase::finish();
