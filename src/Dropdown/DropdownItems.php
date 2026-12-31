<?php

declare(strict_types=1);

namespace Initearth\ThinkLayuiHelper\Dropdown;

use Initearth\ThinkLayuiHelper\Config\TreeConfig;
use Initearth\ThinkLayuiHelper\Support\Arr;
use Initearth\ThinkLayuiHelper\Support\Values;
use Initearth\ThinkLayuiHelper\Tree\Node;
use Initearth\ThinkLayuiHelper\Tree\TreeIndex;
use Initearth\ThinkLayuiHelper\Tree\TreeSource;
use InvalidArgumentException;

/**
 * Layui 2 dropdown data 规范化与树形数据转换（显式栈迭代，无递归深度限制）
 */
final class DropdownItems
{
    public const ITEM_KEYS = [
        'title', 'id', 'type', 'href', 'target', 'disabled', 'templet', 'templetJs',
        'isSpreadItem', 'child',
    ];

    /** @param list<array<string, mixed>> $items @param list<int|string> $disabledIds
     *  @return list<array<string, mixed>> */
    public static function normalize(array $items, array $disabledIds = []): array
    {
        if (!array_is_list($items)) {
            throw new InvalidArgumentException('dropdown data must be a list.');
        }

        $disabled = array_fill_keys(Values::idList($disabledIds, 'dropdown disabledIds'), true);
        $result   = [];
        $stack    = [['nodes' => $items, 'pos' => 0, 'path' => []]];

        while ($stack !== []) {
            $top = count($stack) - 1;

            if ($stack[$top]['pos'] >= count($stack[$top]['nodes'])) {
                array_pop($stack);
                continue;
            }

            $index = $stack[$top]['pos']++;
            $item  = self::item($stack[$top]['nodes'][$index], $disabled);
            $path  = [...$stack[$top]['path'], $index];
            self::append($result, $path, $item['data']);

            if ($item['children'] !== []) {
                $stack[] = ['nodes' => $item['children'], 'pos' => 0, 'path' => $path];
            }
        }

        return $result;
    }

    /**
     * 将扁平 id/pid 行数据转换为 dropdown 的 data 结构
     *
     * @param list<int|string> $disabledIds
     * @return list<array<string, mixed>>
     */
    public static function fromRows(iterable $rows, array $options = [], array $disabledIds = []): array
    {
        Arr::assertKnownKeys(
            $options,
            ['config', 'rootPid', 'branchType', 'hrefField', 'targetField', 'templetField'],
            'dropdown data option'
        );

        $config = $options['config'] ?? TreeConfig::fromApp();
        if (!$config instanceof TreeConfig) {
            throw new InvalidArgumentException('dropdown data option config must be a TreeConfig.');
        }
        $branchType = Values::string($options['branchType'] ?? 'group', 'dropdown data option branchType');
        if (!in_array($branchType, ['group', 'parent'], true)) {
            throw new InvalidArgumentException('dropdown data option branchType must be group or parent.');
        }
        $rootPid = $options['rootPid'] ?? null;
        if ($rootPid !== null && !(is_int($rootPid) || (is_string($rootPid) && $rootPid !== ''))) {
            throw new InvalidArgumentException('dropdown data option rootPid must be a non-empty int or string, or null.');
        }
        $hrefField    = Values::string($options['hrefField'] ?? null, 'dropdown data option hrefField', true);
        $targetField  = Values::string($options['targetField'] ?? null, 'dropdown data option targetField', true);
        $templetField = Values::string($options['templetField'] ?? null, 'dropdown data option templetField', true);

        $index    = TreeSource::from($rows, $config)->index();
        $disabled = array_fill_keys(Values::idList($disabledIds, 'dropdown disabledIds'), true);

        return self::build($index, $config, $rootPid, $branchType, $hrefField, $targetField, $templetField, $disabled);
    }

    /**
     * @param array<string, true> $disabled
     * @return array{data: array<string, mixed>, children: list<array<string, mixed>>}
     */
    private static function item(mixed $raw, array $disabled): array
    {
        if (!is_array($raw)) {
            throw new InvalidArgumentException('dropdown data item must be an array.');
        }
        Arr::assertKnownKeys($raw, self::ITEM_KEYS, 'dropdown data item');

        $type = Values::string($raw['type'] ?? 'normal', 'dropdown data item type');
        if (!in_array($type, ['normal', 'group', 'parent', '-'], true)) {
            throw new InvalidArgumentException('dropdown data item type must be normal, group, parent or -.');
        }

        if ($type === '-') {
            if (count($raw) > 1) {
                throw new InvalidArgumentException('dropdown separator item only accepts the type key.');
            }

            return ['data' => ['type' => '-'], 'children' => []];
        }

        $title = Values::string($raw['title'] ?? null, 'dropdown data item title');
        $id    = $raw['id'] ?? null;
        if ($id !== null && !(is_int($id) || (is_string($id) && $id !== ''))) {
            throw new InvalidArgumentException('dropdown data item id must be a non-empty int or string, or null.');
        }

        $item  = ['title' => $title];
        if ($id !== null) {
            $item['id'] = $id;
        }
        if ($type !== 'normal') {
            $item['type'] = $type;
        }
        foreach (['href', 'target'] as $key) {
            $value = Values::string($raw[$key] ?? null, "dropdown data item {$key}", true);
            if ($value !== null) {
                $item[$key] = $value;
            }
        }

        $flag = Values::bool($raw['disabled'] ?? false, 'dropdown data item disabled');
        if ($id !== null && isset($disabled[(string) $id])) {
            $flag = true;
        }
        if ($flag) {
            $item['disabled'] = true;
        }

        $templet   = Values::string($raw['templet'] ?? null, 'dropdown data item templet', true);
        $templetJs = Values::string($raw['templetJs'] ?? null, 'dropdown data item templetJs', true);
        if ($templet !== null && $templetJs !== null) {
            throw new InvalidArgumentException('dropdown data item templet and templetJs cannot be combined.');
        }
        if ($templetJs !== null) {
            DropdownOptions::assertJsExpression($templetJs, 'dropdown data item templetJs');
            $item['templetJs'] = $templetJs;
        } elseif ($templet !== null) {
            $item['templet'] = $templet;
        }

        $spread = array_key_exists('isSpreadItem', $raw)
            ? Values::bool($raw['isSpreadItem'], 'dropdown data item isSpreadItem')
            : null;
        if ($spread !== null) {
            $item['isSpreadItem'] = $spread;
        }

        $children = [];
        if (array_key_exists('child', $raw)) {
            $child = $raw['child'];
            if (!is_array($child) || !array_is_list($child)) {
                throw new InvalidArgumentException('dropdown data item child must be a list.');
            }
            if ($child !== []) {
                $item['child'] = [];
                $children      = $child;
            }
        }

        return ['data' => $item, 'children' => $children];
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

    /** @param array<string, true> $disabled @return list<array<string, mixed>> */
    private static function build(
        TreeIndex $index,
        TreeConfig $config,
        int|string|null $rootPid,
        string $branchType,
        ?string $hrefField,
        ?string $targetField,
        ?string $templetField,
        array $disabled,
    ): array {
        $result = [];
        $stack  = [[
            'nodes'   => $index->roots($rootPid),
            'pos'     => 0,
            'path'    => [],
            'visited' => [],
        ]];

        while ($stack !== []) {
            $top = count($stack) - 1;

            if ($stack[$top]['pos'] >= count($stack[$top]['nodes'])) {
                array_pop($stack);
                continue;
            }

            /** @var Node $node */
            $node = $stack[$top]['nodes'][$stack[$top]['pos']++];
            $key  = $node->idKey();
            if (isset($stack[$top]['visited'][$key])) {
                continue;
            }

            $children = $index->childrenOf($node->id);
            $item     = [
                'title' => self::title($node, $config),
                'id'    => $node->id,
            ];
            if ($children !== []) {
                $item['type']  = $branchType;
                $item['child'] = [];
            }
            if (isset($disabled[$key])) {
                $item['disabled'] = true;
            }
            foreach ([$hrefField => 'href', $targetField => 'target', $templetField => 'templet'] as $field => $target) {
                if ($field !== null && array_key_exists($field, $node->data)) {
                    $item[$target] = Values::string($node->data[$field], "dropdown data field {$field}");
                }
            }

            $path = [...$stack[$top]['path'], $stack[$top]['pos'] - 1];
            self::append($result, $path, $item);

            if ($children !== []) {
                $stack[] = [
                    'nodes'   => $children,
                    'pos'     => 0,
                    'path'    => $path,
                    'visited' => $stack[$top]['visited'] + [$key => true],
                ];
            }
        }

        return $result;
    }

    private static function title(Node $node, TreeConfig $config): string
    {
        if (!array_key_exists($config->title, $node->data)) {
            throw new InvalidArgumentException(
                sprintf('Tree row must contain "%s" field.', $config->title)
            );
        }

        return Values::string($node->data[$config->title], 'dropdown data item title');
    }
}
