<?php

declare(strict_types=1);

namespace Initearth\ThinkLayuiHelper\Dropdown;

use JsonException;

/**
 * Layui 2 dropdown.render 渲染器：生成配置数组与 JS 调用片段
 */
final class DropdownRenderer
{
    public const JS_PREFIX = '__LAYUI_DROPDOWN_JS__';

    /** 将原始 JS 表达式编码为 config() 中的占位字符串，script() 会还原为未加引号的 JS */
    public static function jsPlaceholder(string $expression): string
    {
        return self::JS_PREFIX . base64_encode($expression) . '__';
    }

    /** @return array<string, mixed> */
    public static function config(DropdownOptions $options): array
    {
        $config = [
            'trigger'       => $options->trigger,
            'closeOnClick'  => $options->closeOnClick,
            'show'          => $options->show,
            'align'         => $options->align,
            'isAllowSpread' => $options->isAllowSpread,
            'isSpreadItem'  => $options->isSpreadItem,
            'accordion'     => $options->accordion,
            'data'          => self::prepareData($options->data),
        ];

        if ($options->elem !== null) {
            $config['elem'] = $options->elem;
        } elseif ($options->elemJs !== null) {
            $config['elem'] = self::jsPlaceholder($options->elemJs);
        }

        foreach (['id' => $options->id, 'className' => $options->className,
            'style' => $options->style, 'content' => $options->content] as $key => $value) {
            if ($value !== null) {
                $config[$key] = $value;
            }
        }

        if ($options->delay !== null) {
            $config['delay'] = $options->delay;
        }
        if ($options->shade !== 0) {
            $config['shade'] = $options->shade;
        }
        if ($options->templet !== null) {
            $config['templet'] = $options->templet;
        } elseif ($options->templetJs !== null) {
            $config['templet'] = self::jsPlaceholder($options->templetJs);
        }
        if ($options->clickScope !== '') {
            $config['clickScope'] = $options->clickScope;
        }
        if ($options->customName !== []) {
            $config['customName'] = $options->customName;
        }

        foreach (['ready' => $options->ready, 'click' => $options->click,
            'close' => $options->close, 'onClickOutside' => $options->onClickOutside] as $key => $expression) {
            if ($expression !== null) {
                $config[$key] = self::jsPlaceholder($expression);
            }
        }

        return $config;
    }

    /** @throws JsonException */
    public static function script(DropdownOptions $options): string
    {
        $json = json_encode(
            self::config($options),
            JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP,
            100000 // 支持深层嵌套 child，避免默认 512 层限制
        );

        $json = preg_replace_callback(
            '~"' . self::JS_PREFIX . '([A-Za-z0-9+/=]+)__"~',
            static fn (array $match): string => self::safeJs(base64_decode($match[1], true) ?: ''),
            $json
        );

        return "layui.use(function () {\n"
            . "  var dropdown = layui.dropdown;\n"
            . "  dropdown.render({$json});\n"
            . '});';
    }

    /** @param list<array<string, mixed>> $items @return list<array<string, mixed>> */
    private static function prepareData(array $items): array
    {
        $result = [];
        $stack  = [['nodes' => $items, 'pos' => 0, 'path' => []]];

        while ($stack !== []) {
            $top = count($stack) - 1;

            if ($stack[$top]['pos'] >= count($stack[$top]['nodes'])) {
                array_pop($stack);
                continue;
            }

            $index = $stack[$top]['pos']++;
            $node  = $stack[$top]['nodes'][$index];
            if (isset($node['templetJs'])) {
                $node['templet'] = self::jsPlaceholder($node['templetJs']);
                unset($node['templetJs']);
            }
            $path     = [...$stack[$top]['path'], $index];
            $children = $node['child'] ?? [];
            unset($node['child']);
            self::append($result, $path, $node);

            if ($children !== []) {
                $stack[] = ['nodes' => $children, 'pos' => 0, 'path' => $path];
            }
        }

        return $result;
    }

    /** @param list<int> $path */
    private static function append(array &$root, array $path, array $item): void
    {
        $cursor = &$root;
        $last   = count($path) - 1;

        foreach ($path as $depth => $key) {
            if ($depth === $last) {
                $cursor[] = $item;
                return;
            }
            $cursor = &$cursor[$key]['child'];
        }
    }

    private static function safeJs(string $expression): string
    {
        return preg_replace('~</(script)~i', '<\\/$1', $expression) ?? $expression;
    }
}
