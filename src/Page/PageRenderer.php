<?php

declare(strict_types=1);

namespace Initearth\ThinkLayuiHelper\Page;

use Initearth\ThinkLayuiHelper\Support\Arr;
use Initearth\ThinkLayuiHelper\Support\Html;
use InvalidArgumentException;
use JsonException;

/**
 * Layui 2 laypage 渲染器：JS 配置/脚本与静态 HTML 分页链接
 */
final class PageRenderer
{
    /** config() 中 jump 的占位标记；script() 会替换为真实 JS 函数表达式 */
    private const JUMP_PLACEHOLDER = '__LAYUI_PAGE_JUMP_FN__';

    /** @return array<string, mixed> */
    public static function config(PageOptions $options): array
    {
        $pages = self::pages($options);
        $curr  = min(max(1, $options->curr), $pages);
        $config = [
            'count'  => $options->count,
            'curr'   => $curr,
            'limit'  => $options->limit,
            'limits' => $options->limits,
            'groups' => $options->groups,
            'layout' => $options->layout,
            'prev'   => $options->prev,
            'next'   => $options->next,
        ];

        foreach (['elem' => $options->elem, 'first' => $options->first, 'last' => $options->last,
            'theme' => $options->theme, 'hash' => $options->hash] as $key => $value) {
            if ($value !== null) {
                $config[$key] = $value;
            }
        }

        if ($options->url !== '' || $options->query !== [] || $options->jump !== null) {
            $config['jump'] = self::JUMP_PLACEHOLDER; // script() 中替换为真实 JS 函数
        }

        return $config;
    }

    /** @throws JsonException */
    public static function script(PageOptions $options): string
    {
        $config = self::config($options);
        $jump   = null;
        if (isset($config['jump'])) {
            $jump = $options->url !== '' || $options->query !== []
                ? PageUrl::jumpExpression($options)
                : ($options->jump ?? '');
            unset($config['jump']);
        }

        $json = json_encode(
            $config,
            JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP
        );
        if ($jump !== null) {
            $json = substr($json, 0, -1) . ',"jump":' . $jump . '}';
        }

        return "layui.use('laypage', function () {\n"
            . "  var laypage = layui.laypage;\n"
            . "  laypage.render({$json});\n"
            . '});';
    }

    /** 输出不依赖 JS 的静态分页链接（layout 仅支持 count / first / prev / page / next / last） */
    public static function links(PageOptions $options): string
    {
        Arr::assertKnownKeys(array_fill_keys($options->layout, true), PageOptions::STATIC_LAYOUT_TOKENS, 'static laypage layout');

        $pages    = self::pages($options);
        $curr     = min(max(1, $options->curr), $pages);
        $half     = intdiv($options->groups, 2);
        $start    = max(1, $curr - $half);
        $end      = min($pages, $start + $options->groups - 1);
        $start    = max(1, $end - $options->groups + 1);
        $theme    = $options->theme;
        $isColor  = $theme !== null && (str_starts_with($theme, '#') || str_starts_with($theme, 'rgb') || str_starts_with($theme, 'hsl'));
        $class    = 'layui-laypage' . ($theme !== null && !$isColor ? ' layui-laypage-' . $theme : '');

        $html = '<div class="' . Html::escape($class) . '"';
        if ($options->elem !== null && $options->elem !== '') {
            $html .= ' id="' . Html::escape($options->elem) . '"';
        }
        $html .= ">\n";

        foreach ($options->layout as $token) {
            $html .= match ($token) {
                'count' => '  <span class="layui-laypage-count">共 ' . $options->count . " 条</span>\n",
                'first' => $options->first === false
                    ? ''
                    : self::thisLink($options, 1, $options->first ?? '首页', 'layui-laypage-first', $curr <= 1),
                'prev'  => $options->prev === false
                    ? ''
                    : self::thisLink($options, max(1, $curr - 1), $options->prev, 'layui-laypage-prev', $curr <= 1),
                'page'  => self::pageLinks($options, $curr, $start, $end, $pages, $isColor ? $theme : null),
                'next'  => $options->next === false
                    ? ''
                    : self::thisLink($options, min($pages, $curr + 1), $options->next, 'layui-laypage-next', $curr >= $pages),
                'last'  => $options->last === false
                    ? ''
                    : self::thisLink($options, $pages, $options->last ?? (string) $pages, 'layui-laypage-last', $curr >= $pages),
                default => throw new InvalidArgumentException("Unsupported static laypage layout token: {$token}"),
            };
        }

        return $html . "</div>\n";
    }

    private static function pages(PageOptions $options): int
    {
        return max(1, (int) ceil($options->count / $options->limit));
    }

    private static function pageLinks(
        PageOptions $options,
        int $curr,
        int $start,
        int $end,
        int $pages,
        ?string $color,
    ): string {
        $html = '';
        if ($start > 1) {
            $html .= self::link($options, 1, '1');
            if ($start > 2) {
                $html .= "  <span class=\"layui-laypage-spr\">…</span>\n";
            }
        }

        for ($page = $start; $page <= $end; $page++) {
            if ($page === $curr) {
                $style = $color !== null ? ' style="background-color:' . Html::escape($color) . ';"' : '';
                $html .= '  <span class="layui-laypage-curr"><em class="layui-laypage-em"' . $style
                    . "></em><em>{$page}</em></span>\n";
            } else {
                $html .= self::link($options, $page, (string) $page);
            }
        }

        if ($end < $pages) {
            if ($end < $pages - 1) {
                $html .= "  <span class=\"layui-laypage-spr\">…</span>\n";
            }
            $html .= self::link($options, $pages, (string) $pages);
        }

        return $html;
    }

    private static function link(PageOptions $options, int $page, string $text): string
    {
        return '  <a href="' . Html::escape(PageUrl::resolve($options, $page)) . '">'
            . Html::escape($text) . "</a>\n";
    }

    private static function thisLink(
        PageOptions $options,
        int $page,
        string $text,
        string $class,
        bool $disabled,
    ): string {
        if ($disabled) {
            return '  <span class="' . $class . ' layui-disabled">' . Html::escape($text) . "</span>\n";
        }

        return '  <a class="' . $class . '" href="' . Html::escape(PageUrl::resolve($options, $page)) . '">'
            . Html::escape($text) . "</a>\n";
    }
}
