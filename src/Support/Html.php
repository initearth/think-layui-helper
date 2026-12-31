<?php

declare(strict_types=1);

namespace Initearth\ThinkLayuiHelper\Support;

use JsonException;

/**
 * HTML 与 JSON 属性输出
 */
final class Html
{
    public const JS_PLACEHOLDER_PREFIX = '__LAYUI_JS__';

    public static function escape(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    /** 编码为可安全嵌入 HTML 内联脚本的 JSON（转义 < > &，支持深层结构） */
    public static function json(mixed $data, int $depth = 100000): string
    {
        return json_encode(
            $data,
            JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP,
            $depth
        );
    }

    /** 将原始 JS 表达式编码为 JSON 占位字符串 */
    public static function jsPlaceholder(string $expression, string $prefix = self::JS_PLACEHOLDER_PREFIX): string
    {
        return $prefix . base64_encode($expression) . '__';
    }

    public static function isJsPlaceholder(mixed $value, string $prefix = self::JS_PLACEHOLDER_PREFIX): bool
    {
        return is_string($value)
            && str_starts_with($value, $prefix)
            && str_ends_with($value, '__');
    }

    /** 将 JSON 中的 JS 占位符还原为未加引号的表达式，并转义闭合 script 标签 */
    public static function restoreJs(string $json, string $prefix = self::JS_PLACEHOLDER_PREFIX): string
    {
        return preg_replace_callback(
            '~"' . preg_quote($prefix, '~') . '([A-Za-z0-9+/=]+)__"~',
            static fn (array $match): string => self::safeJs(base64_decode($match[1], true) ?: ''),
            $json
        ) ?? $json;
    }

    public static function assertJsExpression(string $expression, string $label): void
    {
        if (preg_match('/^(function\b|\([^)]*\)\s*=>|[A-Za-z_$][A-Za-z0-9_$]*\s*=>)/', $expression) !== 1) {
            throw new \InvalidArgumentException("{$label} must be a JavaScript function expression.");
        }
    }

    private static function safeJs(string $expression): string
    {
        return preg_replace('~</(script)~i', '<\\/$1', $expression) ?? $expression;
    }

    /**
     * 编码为可安全放入单引号 HTML 属性的 JSON
     */
    public static function jsonAttribute(array $data): string
    {
        $json = json_encode(
            $data,
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR
        );

        return str_replace(
            ['&', "'", '<', '>'],
            ['&amp;', '&#039;', '&lt;', '&gt;'],
            $json
        );
    }
}
