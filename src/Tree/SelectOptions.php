<?php

declare(strict_types=1);

namespace Initearth\ThinkLayuiHelper\Tree;

use InvalidArgumentException;

/**
 * Layui 2 form select 渲染选项
 */
final readonly class SelectOptions
{
    /** @param bool|array{caseSensitive?: bool, fuzzy?: bool} $search */
    public function __construct(
        public ?string $name = null,
        public ?string $id = null,
        public string $class = '',
        public ?string $filter = null,
        public string $placeholder = '',
        public bool|array $search = false,
        public bool $creatable = false,
        public bool $disabled = false,
        public int|string|array|null $selected = null,
        public int|string|array|null $disabledOptions = null,
        public ?string $verify = null,
        public ?string $reqtext = null,
        public ?string $appendTo = null,
        public ?string $appendPosition = null,
        public bool $groupSelectable = false,
        public ?string $valueField = null,
    ) {
        if ($creatable && $search === false) {
            throw new InvalidArgumentException('lay-creatable requires lay-search to be enabled.');
        }

        if (is_array($search)) {
            $unknown = array_diff(array_keys($search), ['caseSensitive', 'fuzzy']);
            if ($unknown !== []) {
                throw new InvalidArgumentException('Unknown lay-search option(s): ' . implode(', ', $unknown));
            }
            foreach ($search as $key => $value) {
                if (!is_bool($value)) {
                    throw new InvalidArgumentException("lay-search.{$key} must be a boolean.");
                }
            }
        }
    }

    public static function fromArray(array $options = []): self
    {
        $known = [
            'name', 'id', 'class', 'filter', 'placeholder', 'search', 'creatable', 'disabled',
            'selected', 'disabledOptions', 'verify', 'reqtext', 'appendTo', 'appendPosition',
            'groupSelectable', 'valueField',
        ];
        $unknown = array_diff(array_keys($options), $known);
        if ($unknown !== []) {
            throw new InvalidArgumentException('Unknown select option(s): ' . implode(', ', $unknown));
        }

        $stringOrNull = static fn (string $key): ?string =>
            array_key_exists($key, $options) && $options[$key] !== null ? (string) $options[$key] : null;

        return new self(
            name: $stringOrNull('name'),
            id: $stringOrNull('id'),
            class: (string) ($options['class'] ?? ''),
            filter: $stringOrNull('filter'),
            placeholder: (string) ($options['placeholder'] ?? ''),
            search: $options['search'] ?? false,
            creatable: (bool) ($options['creatable'] ?? false),
            disabled: (bool) ($options['disabled'] ?? false),
            selected: $options['selected'] ?? null,
            disabledOptions: $options['disabledOptions'] ?? null,
            verify: $stringOrNull('verify'),
            reqtext: $stringOrNull('reqtext'),
            appendTo: $stringOrNull('appendTo'),
            appendPosition: $stringOrNull('appendPosition'),
            groupSelectable: (bool) ($options['groupSelectable'] ?? false),
            valueField: $stringOrNull('valueField'),
        );
    }
}
