<?php

declare(strict_types=1);

namespace Initearth\ThinkLayuiHelper\Page;

use Initearth\ThinkLayuiHelper\Config\ComponentConfig;
use Initearth\ThinkLayuiHelper\Support\Arr;
use Initearth\ThinkLayuiHelper\Support\Values;
use InvalidArgumentException;

/**
 * Layui 2 laypage 分页选项
 */
final readonly class PageOptions
{
    public const LAYOUT_TOKENS = ['count', 'first', 'prev', 'page', 'next', 'last', 'limit', 'refresh', 'skip'];
    public const STATIC_LAYOUT_TOKENS = ['count', 'first', 'prev', 'page', 'next', 'last'];

    /** @param list<int> $limits @param list<string> $layout @param array<string, int|string> $query */
    public function __construct(
        public ?string $elem = null,
        public int $count = 0,
        public int $curr = 1,
        public int $limit = 10,
        public array $limits = [10, 20, 30, 40, 50],
        public int $groups = 5,
        public array $layout = ['prev', 'page', 'next'],
        public string|false|null $first = null,
        public string|false|null $last = null,
        public string|false $prev = '上一页',
        public string|false $next = '下一页',
        public ?string $theme = null,
        public ?string $hash = null,
        public string $url = '',
        public array $query = [],
        public string $pageName = 'page',
        public string $limitName = 'limit',
        public ?string $jump = null,
    ) {
        if ($count < 0 || $curr < 1 || $limit < 1 || $groups < 1) {
            throw new InvalidArgumentException('laypage count must be >= 0 and curr, limit, groups must be >= 1.');
        }
        if ($limits === [] || !array_is_list($limits)) {
            throw new InvalidArgumentException('laypage limits must be a non-empty list of positive integers.');
        }
        foreach ($limits as $value) {
            if (!is_int($value) || $value < 1) {
                throw new InvalidArgumentException('laypage limits must contain only positive integers.');
            }
        }
        if ($layout === [] || !array_is_list($layout)) {
            throw new InvalidArgumentException('laypage layout must be a non-empty list.');
        }
        Arr::assertKnownKeys(array_fill_keys($layout, true), self::LAYOUT_TOKENS, 'laypage layout');
        foreach ($query as $key => $value) {
            if (!is_string($key) || $key === '' || !(is_int($value) || is_string($value))) {
                throw new InvalidArgumentException('laypage query must map non-empty string keys to int or string values.');
            }
        }
        foreach ([$pageName, $limitName] as $name) {
            if (preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/', $name) !== 1) {
                throw new InvalidArgumentException('laypage pageName and limitName must be valid parameter names.');
            }
        }
        PageUrl::assertTemplate($url);
        foreach ($query as $value) {
            PageUrl::assertTemplate((string) $value);
        }
        if ($url !== '' && $jump !== null) {
            throw new InvalidArgumentException('laypage jump cannot be combined with a custom url.');
        }
    }

    public static function fromArray(array $options = []): self
    {
        Arr::assertKnownKeys($options, [
            'elem', 'count', 'curr', 'limit', 'limits', 'groups', 'layout', 'first', 'last',
            'prev', 'next', 'theme', 'hash', 'url', 'query', 'pageName', 'limitName', 'jump',
        ], 'laypage option');

        $textOrFalseOrNull = static fn (string $key, mixed $default = null): string|false|null =>
            array_key_exists($key, $options)
                ? (is_bool($options[$key]) && $options[$key] === false
                    ? false
                    : Values::string($options[$key], "laypage option {$key}", true))
                : $default;

        $prev = $options['prev'] ?? '上一页';
        $next = $options['next'] ?? '下一页';
        $limits = $options['limits'] ?? [10, 20, 30, 40, 50];
        if (!is_array($limits) || !array_is_list($limits)) {
            throw new InvalidArgumentException('laypage option limits must be a list of positive integers.');
        }
        $limit = Values::int($options['limit'] ?? 10, 'laypage option limit');
        if (!in_array($limit, $limits, true)) {
            $limits[] = $limit;
            sort($limits);
        }

        return new self(
            elem: Values::string($options['elem'] ?? null, 'laypage option elem', true),
            count: Values::int($options['count'] ?? 0, 'laypage option count'),
            curr: Values::int($options['curr'] ?? 1, 'laypage option curr'),
            limit: $limit,
            limits: $limits,
            groups: Values::int($options['groups'] ?? 5, 'laypage option groups'),
            layout: self::layout($options['layout'] ?? ['prev', 'page', 'next']),
            first: $textOrFalseOrNull('first'),
            last: $textOrFalseOrNull('last'),
            prev: self::textOrFalse($prev, 'prev'),
            next: self::textOrFalse($next, 'next'),
            theme: Values::string($options['theme'] ?? null, 'laypage option theme', true),
            hash: Values::string($options['hash'] ?? null, 'laypage option hash', true),
            url: Values::string($options['url'] ?? '', 'laypage option url'),
            query: self::query($options['query'] ?? []),
            pageName: Values::string($options['pageName'] ?? 'page', 'laypage option pageName'),
            limitName: Values::string($options['limitName'] ?? 'limit', 'laypage option limitName'),
            jump: Values::string($options['jump'] ?? null, 'laypage option jump', true),
        );
    }

    public static function fromApp(array $options = []): self
    {
        return self::fromArray(ComponentConfig::section('layui_page', $options));
    }

    /** @return list<string> */
    private static function layout(mixed $value): array
    {
        if (!is_array($value) || !array_is_list($value)) {
            throw new InvalidArgumentException('laypage option layout must be a list of strings.');
        }
        foreach ($value as $item) {
            Values::string($item, 'laypage layout item');
        }

        return $value;
    }

    /** @return array<string, int|string> */
    private static function query(mixed $value): array
    {
        if (!is_array($value)) {
            throw new InvalidArgumentException('laypage option query must be an array.');
        }
        foreach ($value as $key => $item) {
            if (!(is_int($item) || is_string($item))) {
                throw new InvalidArgumentException('laypage query values must be int or string.');
            }
        }

        return $value;
    }

    private static function textOrFalse(mixed $value, string $key): string|false
    {
        if ($value === false) {
            return false;
        }

        return Values::string($value, "laypage option {$key}") ?? '';
    }
}
