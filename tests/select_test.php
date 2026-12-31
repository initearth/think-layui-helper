<?php

declare(strict_types=1);

/**
 * Layui 2 form select 自测：php tests/select_test.php
 */

require __DIR__ . '/bootstrap.php';
require __DIR__ . '/TestCase.php';

use Initearth\ThinkLayuiHelper\Config\TreeConfig;
use Initearth\ThinkLayuiHelper\Layui\LayuiSelect;
use Initearth\ThinkLayuiHelper\Tree\SelectOptions;

// 普通选择框（参考 Layui 2 form/select 示例）
$flat = [
    ['id' => 1, 'pid' => 0, 'title' => 'AAA'],
    ['id' => 2, 'pid' => 0, 'title' => 'aaa'],
    ['id' => 3, 'pid' => 0, 'title' => 'BBB'],
];
$plain = (new LayuiSelect($flat))->toSelect([
    'name'        => 'modules',
    'id'          => 'demo-select',
    'filter'      => 'demo-filter',
    'placeholder' => '请选择',
    'selected'    => 2,
    'disabledOptions' => [3],
]);
TestCase::contains('select tag', $plain, '<select name="modules" id="demo-select" lay-filter="demo-filter">');
TestCase::contains('placeholder', $plain, '<option value="">请选择</option>');
TestCase::contains('selected option', $plain, '<option value="2" selected>aaa</option>');
TestCase::contains('disabled option', $plain, '<option value="3" disabled>BBB</option>');
TestCase::notContains('no search by default', $plain, 'lay-search');
TestCase::notContains('no creatable by default', $plain, 'lay-creatable');

// 搜索与大小写敏感（lay-search="" / lay-search="{caseSensitive:true}"）
$search = (new LayuiSelect($flat))->toSelect(['search' => true]);
TestCase::contains('lay-search empty', $search, 'lay-search=""');

$caseSensitive = (new LayuiSelect($flat))->toSelect([
    'search' => ['caseSensitive' => true],
    'placeholder' => '请选择或搜索（设置区分大小写）',
]);
TestCase::contains('lay-search json attr', $caseSensitive, 'lay-search="{&quot;caseSensitive&quot;:true}"');

$fuzzy = (new LayuiSelect($flat))->toSelect(['search' => ['caseSensitive' => false, 'fuzzy' => true]]);
TestCase::contains('lay-search fuzzy', $fuzzy, '&quot;fuzzy&quot;:true');

$creatable = (new LayuiSelect($flat))->toSelect(['search' => true, 'creatable' => true]);
TestCase::contains('lay-creatable', $creatable, 'lay-creatable=""');

// 表单公共属性与独立选择框
$formAttrs = (new LayuiSelect($flat))->toSelect([
    'class' => 'demo',
    'verify' => 'required',
    'reqtext' => '请选择模块',
    'appendTo' => 'body',
    'appendPosition' => 'fixed',
    'disabled' => true,
]);
TestCase::contains('lay-verify', $formAttrs, 'class="demo" lay-verify="required" lay-reqtext="请选择模块"');
TestCase::contains('lay-append-to', $formAttrs, 'lay-append-to="body" lay-append-position="fixed" disabled>');

// 分组选择框（optgroup）
$grouped = new LayuiSelect([
    ['id' => 1, 'pid' => 0, 'title' => '分组a'],
    ['id' => 2, 'pid' => 0, 'title' => '分组b'],
    ['id' => 'a1', 'pid' => 1, 'title' => 'a1'],
    ['id' => 'a2', 'pid' => 1, 'title' => 'a2'],
    ['id' => 'b1', 'pid' => 2, 'title' => 'b1'],
    ['id' => 'a11', 'pid' => 'a1', 'title' => 'a11'],
]);
$html = $grouped->toSelect(['placeholder' => '请搜索', 'search' => true, 'selected' => ['a2', 'a11']]);
TestCase::contains('optgroup a', $html, '<optgroup label="分组a">');
TestCase::contains('optgroup b', $html, '<optgroup label="分组b">');
TestCase::contains('option a2 selected', $html, '<option value="a2" selected>a2</option>');
TestCase::contains('option a11 selected', $html, '<option value="a11" selected>a11</option>');
TestCase::same('optgroup count', substr_count($html, '<optgroup'), 2);
TestCase::same('option count', substr_count($html, '<option'), 4); // placeholder + a2 + a11 + b1
TestCase::notContains('group label is not option', $html, '<option value="1"');
TestCase::notContains('no nested optgroup', $html, '<optgroup label="a1">');

$selectable = $grouped->toSelect(['groupSelectable' => true]);
TestCase::contains('group selectable parent', $selectable, '<option value="1">分组a</option>');
TestCase::contains('group selectable nested parent', $selectable, '<option value="a1">a1</option>');

// 自定义字段与 valueField
$custom = (new LayuiSelect([
    ['cid' => 1, 'parent_id' => 0, 'label' => '分类', 'code' => 'cat'],
    ['cid' => 2, 'parent_id' => 1, 'label' => '文章', 'code' => 'article'],
], new TreeConfig(id: 'cid', pid: 'parent_id', title: 'label')))->toSelect(['valueField' => 'code']);
TestCase::contains('custom valueField', $custom, '<option value="article">文章</option>');
TestCase::same('custom optgroup count', substr_count($custom, '<optgroup'), 1);

// 节点级 selected / disabled 标记
$flags = (new LayuiSelect([
    ['id' => 1, 'pid' => 0, 'title' => 'A', 'selected' => true],
    ['id' => 2, 'pid' => 0, 'title' => 'B', 'disabled' => true],
]))->toSelect();
TestCase::contains('node selected flag', $flags, '<option value="1" selected>A</option>');
TestCase::contains('node disabled flag', $flags, '<option value="2" disabled>B</option>');

// XSS 转义
$xss = (new LayuiSelect([
    ['id' => 1, 'pid' => 0, 'title' => '<script>alert(1)</script>'],
]))->toSelect([
    'name' => 'x" onmouseover="alert(1)',
    'placeholder' => '<b>请选择</b>',
    'search' => ['caseSensitive' => true],
]);
TestCase::notContains('escapes script in option', $xss, '<script>');
TestCase::notContains('escapes placeholder', $xss, '<b>请选择</b>');
TestCase::notContains('escapes attribute injection', $xss, 'onmouseover="alert(1)');
TestCase::contains('escaped option text', $xss, '&lt;script&gt;alert(1)&lt;/script&gt;');

// 禁用父分组时整组禁用
$disabledGroup = (new LayuiSelect([
    ['id' => 1, 'pid' => 0, 'title' => '分组a'],
    ['id' => 'a1', 'pid' => 1, 'title' => 'a1'],
]))->toSelect(disabledIds: [1]);
TestCase::contains('disabled optgroup', $disabledGroup, '<optgroup label="分组a" disabled>');

// 选项校验
TestCase::throws('creatable requires search', InvalidArgumentException::class,
    static fn () => SelectOptions::fromArray(['creatable' => true]));
TestCase::throws('unknown lay-search key', InvalidArgumentException::class,
    static fn () => SelectOptions::fromArray(['search' => ['unknown' => true]]));
TestCase::throws('lay-search value must be bool', InvalidArgumentException::class,
    static fn () => SelectOptions::fromArray(['search' => ['fuzzy' => 'yes']]));
TestCase::throws('unknown select option', InvalidArgumentException::class,
    static fn () => SelectOptions::fromArray(['escape' => false]));
TestCase::throws('select creatable must be boolean', InvalidArgumentException::class,
    static fn () => SelectOptions::fromArray(['search' => true, 'creatable' => 'true']));
TestCase::throws('select search must be boolean or array', InvalidArgumentException::class,
    static fn () => SelectOptions::fromArray(['search' => 'true']));

TestCase::finish();
