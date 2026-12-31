<?php

declare(strict_types=1);

/**
 * LayuiPage 自测：php tests/page_test.php
 */

require __DIR__ . '/bootstrap.php';
require __DIR__ . '/TestCase.php';

use Initearth\ThinkLayuiHelper\Layui\LayuiPage;
use Initearth\ThinkLayuiHelper\Page\PageOptions;
use Initearth\ThinkLayuiHelper\Page\PageUrl;

// 默认配置与 laypage.render 配置数组
$config = LayuiPage::config();
TestCase::same('default count/curr/limit', [$config['count'], $config['curr'], $config['limit']], [0, 1, 10]);
TestCase::same('default limits/groups/layout',
    [$config['limits'], $config['groups'], $config['layout']],
    [[10, 20, 30, 40, 50], 5, ['prev', 'page', 'next']]);
TestCase::same('default text', [$config['prev'], $config['next']], ['上一页', '下一页']);

$full = LayuiPage::config([
    'elem'   => 'demo-laypage',
    'count'  => 100,
    'curr'   => 3,
    'limit'  => 15,
    'limits' => [15, 30],
    'groups' => 3,
    'layout' => ['count', 'prev', 'page', 'next', 'limit', 'refresh', 'skip'],
    'first'  => '首页',
    'last'   => false,
    'prev'   => false,
    'next'   => '→',
    'theme'  => '#1E9FFF',
    'hash'   => 'curr',
]);
TestCase::same('custom laypage config',
    [$full['elem'], $full['count'], $full['curr'], $full['limit'], $full['limits'], $full['groups'],
        $full['first'], $full['last'], $full['prev'], $full['next'], $full['theme'], $full['hash']],
    ['demo-laypage', 100, 3, 15, [15, 30], 3, '首页', false, false, '→', '#1E9FFF', 'curr']);
TestCase::same('limit auto added to limits',
    LayuiPage::config(['limit' => 25, 'layout' => ['prev', 'page', 'next', 'limit']])['limits'],
    [10, 20, 25, 30, 40, 50]);
TestCase::same('curr clamped to page count',
    LayuiPage::config(['count' => 25, 'curr' => 99])['curr'], 3);
TestCase::same('no jump by default', array_key_exists('jump', $config), false);

// 自定义地址与 JS 跳转
$script = LayuiPage::script([
    'elem'  => 'pager',
    'count' => 100,
    'url'   => '/articles?keyword=abc&page={page}&limit={limit}',
]);
TestCase::contains('script layui.use', $script, "layui.use('laypage', function () {");
TestCase::contains('script laypage.render', $script, 'laypage.render({');
TestCase::contains('script custom url jump', $script,
    '"jump":function(obj, first){if(!first){location.href="/articles?keyword=abc&page=" + obj.curr + "&limit=" + obj.limit;}}');
TestCase::notContains('script does not quote jump', $script, '"jump":"function');

$offsetScript = LayuiPage::script(['count' => 50, 'url' => '/list?offset={offset}&limit={limit}']);
TestCase::contains('script offset expression', $offsetScript, '((obj.curr - 1) * obj.limit)');

$queryScript = LayuiPage::script(['count' => 50, 'query' => ['keyword' => 'abc']]);
TestCase::contains('script query auto page', $queryScript,
    'location.href="?keyword=abc&page=" + obj.curr;');

$jumpScript = LayuiPage::script(['count' => 50, 'jump' => 'function(obj, first){console.log(obj);}']);
TestCase::contains('script custom jump callback', $jumpScript, '"jump":function(obj, first){console.log(obj);}');

TestCase::contains('script escapes closing tag',
    LayuiPage::script(['count' => 10, 'url' => '/x/</script>?page={page}']), '\u003C/script\u003E');

// 静态链接与自定义地址模板
$links = LayuiPage::links([
    'count'  => 100,
    'curr'   => 3,
    'groups' => 3,
    'theme'  => '#1E9FFF',
    'url'    => '/articles/category/{page}',
    'layout' => ['count', 'first', 'prev', 'page', 'next', 'last'],
]);
TestCase::contains('links container', $links, '<div class="layui-laypage">');
TestCase::contains('links count', $links, '<span class="layui-laypage-count">共 100 条</span>');
TestCase::contains('links first url', $links, '<a class="layui-laypage-first" href="/articles/category/1">首页</a>');
TestCase::contains('links prev url', $links, '<a class="layui-laypage-prev" href="/articles/category/2">上一页</a>');
TestCase::contains('links next url', $links, '<a class="layui-laypage-next" href="/articles/category/4">下一页</a>');
TestCase::contains('links last url', $links, '<a class="layui-laypage-last" href="/articles/category/10">10</a>');
TestCase::contains('links current theme color', $links, 'style="background-color:#1E9FFF;"');
TestCase::contains('links ellipsis', $links, '<span class="layui-laypage-spr">…</span>');
TestCase::same('links page and controls count', substr_count($links, 'href="/articles/category/'), 8);

$disabled = LayuiPage::links(['count' => 0, 'layout' => ['first', 'prev', 'page', 'next', 'last']]);
TestCase::contains('links disabled prev', $disabled, '<span class="layui-laypage-prev layui-disabled">上一页</span>');
TestCase::contains('links disabled next', $disabled, '<span class="layui-laypage-next layui-disabled">下一页</span>');
TestCase::contains('links single current page', $disabled, '<em>1</em>');

$themeClass = LayuiPage::links(['count' => 20, 'theme' => 'green', 'layout' => ['page']]);
TestCase::contains('links theme class', $themeClass, '<div class="layui-laypage layui-laypage-green">');

$escaped = LayuiPage::links(['count' => 30, 'url' => '/list?page={page}&tag=<script>', 'layout' => ['page']]);
TestCase::notContains('links escapes url', $escaped, '<script>');
TestCase::contains('links escaped amp', $escaped, '?page=2&amp;tag=');

// URL 模板解析
TestCase::same('url page placeholder', LayuiPage::url(3, ['url' => '/list/{page}']), '/list/3');
TestCase::same('url curr alias', LayuiPage::url(3, ['url' => '/list?curr={curr}']), '/list?curr=3');
TestCase::same('url limit placeholder', LayuiPage::url(3, ['url' => '/list', 'limit' => 20, 'query' => ['size' => '{limit}']]),
    '/list?size=20&page=3');
TestCase::same('url offset placeholder', LayuiPage::url(3, ['limit' => 10, 'query' => ['start' => '{offset}']]),
    '?start=20&page=3');
TestCase::same('url default relative', LayuiPage::url(2, ['limit' => 20]), '?page=2');
TestCase::same('url merges query', LayuiPage::url(2, ['url' => '/articles', 'query' => ['keyword' => 'a&b']]),
    '/articles?keyword=a%26b&page=2');
TestCase::same('url preserves fragment', LayuiPage::url(4, ['url' => '/list?page={page}#top']), '/list?page=4#top');
TestCase::same('url absolute', LayuiPage::url(2, ['url' => 'https://example.com/list?page={page}']),
    'https://example.com/list?page=2');
TestCase::same('PageUrl assertTemplate accepts known', PageUrl::assertTemplate('/a/{page}/{limit}/{offset}/{curr}'), null);

// 严格选项校验
TestCase::throws('negative count rejected', InvalidArgumentException::class,
    static fn () => LayuiPage::config(['count' => -1]));
TestCase::throws('zero curr rejected', InvalidArgumentException::class,
    static fn () => LayuiPage::config(['curr' => 0]));
TestCase::throws('zero limit rejected', InvalidArgumentException::class,
    static fn () => LayuiPage::config(['limit' => 0]));
TestCase::throws('invalid limits rejected', InvalidArgumentException::class,
    static fn () => LayuiPage::config(['limits' => [10, '20']]));
TestCase::throws('unknown layout token rejected', InvalidArgumentException::class,
    static fn () => LayuiPage::config(['layout' => ['unknown']]));
TestCase::throws('unsupported static layout token rejected', InvalidArgumentException::class,
    static fn () => LayuiPage::links(['count' => 10, 'layout' => ['skip']]));
TestCase::throws('unknown option rejected', InvalidArgumentException::class,
    static fn () => LayuiPage::config(['unknown' => 1]));
TestCase::throws('unknown url placeholder rejected', InvalidArgumentException::class,
    static fn () => LayuiPage::url(1, ['url' => '/list?p={unknown}']));
TestCase::throws('invalid query value rejected', InvalidArgumentException::class,
    static fn () => LayuiPage::config(['query' => ['a' => []]]));
TestCase::throws('invalid pageName rejected', InvalidArgumentException::class,
    static fn () => LayuiPage::config(['pageName' => 'p.n']));
TestCase::throws('url and jump cannot combine', InvalidArgumentException::class,
    static fn () => LayuiPage::config(['url' => '/list', 'jump' => 'function(){}']));
TestCase::same('text option false hides button', PageOptions::fromArray(['first' => false])->first, false);
TestCase::throws('text option rejects int', InvalidArgumentException::class,
    static fn () => PageOptions::fromArray(['prev' => 123]));
TestCase::throws('first rejects int', InvalidArgumentException::class,
    static fn () => PageOptions::fromArray(['first' => 0]));

TestCase::finish();
