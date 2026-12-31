<?php

declare(strict_types=1);

namespace Initearth\ThinkLayuiHelper\Page;

use InvalidArgumentException;
use JsonException;

/**
 * 自定义分页地址模板解析：{page} / {curr} / {limit} / {offset}
 */
final class PageUrl
{
    private const TOKENS = ['{page}', '{curr}', '{limit}', '{offset}'];
    private const GUARDS = ['{page}' => '__LAYUIPAGE__', '{limit}' => '__LAYUILIMIT__', '{offset}' => '__LAYUIOFFSET__'];

    public static function assertTemplate(string $template): void
    {
        $stripped = str_replace(self::TOKENS, '', $template);
        if (str_contains($stripped, '{') || str_contains($stripped, '}')) {
            throw new InvalidArgumentException("Unknown laypage url placeholder in: {$template}");
        }
    }

    /** 归一化 URL 模板：合并 query 并按需补齐页码/每页条数参数，仍保留占位符 */
    public static function normalize(PageOptions $options): string
    {
        $template = str_replace('{curr}', '{page}', $options->url);
        $parts    = parse_url($template);
        if ($parts === false) {
            throw new InvalidArgumentException("Invalid laypage url: {$template}");
        }

        $base     = self::rebuildBase($parts);
        $fragment = isset($parts['fragment']) ? '#' . $parts['fragment'] : '';
        $rawQuery = $parts['query'] ?? '';
        parse_str($rawQuery, $params);

        foreach ($options->query as $key => $value) {
            $params[$key] = str_replace('{curr}', '{page}', (string) $value);
        }

        $hasPage      = self::containsToken($base, $rawQuery, $fragment, $params, '{page}');
        $hasLimit     = self::containsToken($base, $rawQuery, $fragment, $params, '{limit}', '{offset}');
        $limitInValue = self::containsValueToken($base, $rawQuery, $fragment, $params, '{limit}', '{offset}');
        if (!$hasPage) {
            $params[$options->pageName] = '{page}';
        }
        if (!$limitInValue
            && ($hasLimit || in_array('limit', $options->layout, true))
            && !array_key_exists($options->limitName, $params)
        ) {
            $params[$options->limitName] = '{limit}';
        }

        $guarded = [];
        foreach ($params as $key => $value) {
            $guarded[$key] = strtr((string) $value, self::GUARDS);
        }

        $query = http_build_query($guarded, '', '&', PHP_QUERY_RFC3986);
        $query = strtr($query, array_flip(self::GUARDS));

        return $base . ($query !== '' ? '?' . $query : '') . $fragment;
    }

    /** 解析指定页码与每页条数的实际地址 */
    public static function resolve(PageOptions $options, int $page): string
    {
        return self::substitute(self::normalize($options), $page, $options->limit);
    }

    /** 生成 jump 回调中动态计算地址的 JS 表达式
     * @throws JsonException
     */
    public static function jumpExpression(PageOptions $options): string
    {
        $template = self::normalize($options);
        $chunks   = preg_split('/(\{page\}|\{limit\}|\{offset\})/', $template, -1, PREG_SPLIT_DELIM_CAPTURE);
        if ($chunks === false) {
            throw new InvalidArgumentException("Invalid laypage url: {$template}");
        }

        $parts = [];
        foreach ($chunks as $chunk) {
            if ($chunk === '') {
                continue;
            }
            $parts[] = match ($chunk) {
                '{page}'   => 'obj.curr',
                '{limit}'  => 'obj.limit',
                '{offset}' => '((obj.curr - 1) * obj.limit)',
                default    => self::jsString($chunk),
            };
        }

        return 'function(obj, first){if(!first){location.href=' . implode(' + ', $parts) . ';}}';
    }

    private static function substitute(string $template, int $page, int $limit): string
    {
        return strtr($template, [
            '{page}'   => (string) $page,
            '{limit}'  => (string) $limit,
            '{offset}' => (string) (($page - 1) * $limit),
        ]);
    }

    /** @param array<string|int, mixed> $params @param list<string> $tokens */
    private static function containsToken(string $base, string $query, string $fragment, array $params, string ...$tokens): bool
    {
        foreach ($tokens as $token) {
            if (str_contains($base . $query . $fragment, $token)) {
                return true;
            }
            foreach ($params as $key => $value) {
                if (str_contains((string) $key, $token) || str_contains((string) $value, $token)) {
                    return true;
                }
            }
        }

        return false;
    }

    /** @param array<string|int, mixed> $params @param list<string> $tokens */
    private static function containsValueToken(string $base, string $query, string $fragment, array $params, string ...$tokens): bool
    {
        foreach ($tokens as $token) {
            if (str_contains($base . $query . $fragment, $token)) {
                return true;
            }
            foreach ($params as $value) {
                if (str_contains((string) $value, $token)) {
                    return true;
                }
            }
        }

        return false;
    }

    /** @param array<string|int, mixed> $parts */
    private static function rebuildBase(array $parts): string
    {
        $base = '';
        if (isset($parts['scheme'], $parts['host'])) {
            $base .= $parts['scheme'] . '://' . $parts['host'];
            if (isset($parts['port'])) {
                $base .= ':' . $parts['port'];
            }
        } elseif (isset($parts['host'])) {
            $base .= '//' . $parts['host'];
        }
        $base .= $parts['path'] ?? '';

        return $base;
    }

    private static function jsString(string $value): string
    {
        return json_encode(
            $value,
            JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG
        );
    }
}
