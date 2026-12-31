<?php

declare(strict_types=1);

namespace Initearth\ThinkLayuiHelper\Tree;

use Initearth\ThinkLayuiHelper\Config\ComponentConfig;
use Initearth\ThinkLayuiHelper\Support\Arr;
use Initearth\ThinkLayuiHelper\Support\Values;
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
            Arr::assertKnownKeys($search, ['caseSensitive', 'fuzzy'], 'lay-search option');
            foreach ($search as $key => $value) {
                Values::bool($value, "lay-search.{$key}");
            }
        }
    }

    public static function fromArray(array $options = []): self
    {
        Arr::assertKnownKeys($options, [
            'name', 'id', 'class', 'filter', 'placeholder', 'search', 'creatable', 'disabled',
            'selected', 'disabledOptions', 'verify', 'reqtext', 'appendTo', 'appendPosition',
            'groupSelectable', 'valueField',
        ], 'select option');

        $stringOrNull = static fn (string $key): ?string =>
            Values::string($options[$key] ?? null, "Select option {$key}", true);

        $search = $options['search'] ?? false;
        if (is_array($search)) {
            Arr::assertKnownKeys($search, ['caseSensitive', 'fuzzy'], 'lay-search option');
            foreach ($search as $key => $value) {
                Values::bool($value, "lay-search.{$key}");
            }
        } else {
            $search = Values::bool($search, 'Select option search');
        }

        return new self(
            name: $stringOrNull('name'),
            id: $stringOrNull('id'),
            class: Values::string($options['class'] ?? '', 'Select option class') ?? '',
            filter: $stringOrNull('filter'),
            placeholder: Values::string($options['placeholder'] ?? '', 'Select option placeholder') ?? '',
            search: $search,
            creatable: Values::bool($options['creatable'] ?? false, 'Select option creatable'),
            disabled: Values::bool($options['disabled'] ?? false, 'Select option disabled'),
            selected: Values::idOrList($options['selected'] ?? null, 'Select option selected'),
            disabledOptions: Values::idOrList($options['disabledOptions'] ?? null, 'Select option disabledOptions'),
            verify: $stringOrNull('verify'),
            reqtext: $stringOrNull('reqtext'),
            appendTo: $stringOrNull('appendTo'),
            appendPosition: $stringOrNull('appendPosition'),
            groupSelectable: Values::bool($options['groupSelectable'] ?? false, 'Select option groupSelectable'),
            valueField: $stringOrNull('valueField'),
        );
    }

    /** 读取 layui_select 配置段，调用时选项优先 */
    public static function fromApp(array $options = []): self
    {
        return self::fromArray(ComponentConfig::section('layui_select', $options));
    }
}
