<?php

declare(strict_types=1);

namespace Initearth\ThinkLayuiHelper\Tree;

use Initearth\ThinkLayuiHelper\Config\ComponentConfig;
use Initearth\ThinkLayuiHelper\Support\Arr;
use InvalidArgumentException;

/**
 * LayuiTree 输出选项（toTree / toTreeTable 共用）
 */
final readonly class TreeOutputOptions
{
    public function __construct(
        public int|string|null $rootPid = null,
        public ?string $childrenKey = null,
        public ?string $isLastKey = null,
        public string $pidKey = 'parentId',
        public ?string $isParentKey = 'isParent',
    ) {
        if ($childrenKey === '' || $pidKey === '') {
            throw new InvalidArgumentException('Tree output field keys must not be empty; use null to disable.');
        }
    }

    public static function fromArray(array $options = []): self
    {
        Arr::assertKnownKeys(
            $options,
            ['rootPid', 'childrenKey', 'isLastKey', 'pidKey', 'isParentKey'],
            'tree output option'
        );

        $pidKey = $options['pidKey'] ?? 'parentId';
        if (!is_string($pidKey)) {
            throw new InvalidArgumentException('Tree output option pidKey must be a string.');
        }
        $rootPid = $options['rootPid'] ?? null;
        if ($rootPid !== null && !(is_int($rootPid) || (is_string($rootPid) && $rootPid !== ''))) {
            throw new InvalidArgumentException('Tree output option rootPid must be a non-empty int or string, or null.');
        }

        return new self(
            rootPid: $rootPid,
            childrenKey: self::stringOrNull($options, 'childrenKey'),
            isLastKey: self::stringOrNull($options, 'isLastKey'),
            pidKey: $pidKey,
            isParentKey: array_key_exists('isParentKey', $options)
                ? self::stringOrNull($options, 'isParentKey')
                : 'isParent',
        );
    }

    /** 读取指定组件配置段（layui_tree / layui_tree_table），调用时选项优先 */
    public static function fromApp(string $component, array $options = []): self
    {
        return self::fromArray(ComponentConfig::section($component, $options));
    }

    private static function stringOrNull(array $options, string $key): ?string
    {
        if (!array_key_exists($key, $options) || $options[$key] === null) {
            return null;
        }
        if (!is_string($options[$key])) {
            throw new InvalidArgumentException("Tree output option {$key} must be a string or null.");
        }

        return $options[$key];
    }
}
