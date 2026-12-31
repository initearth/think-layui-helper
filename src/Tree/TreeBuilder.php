<?php

declare(strict_types=1);

namespace Initearth\ThinkLayuiHelper\Tree;

use Initearth\ThinkLayuiHelper\Config\TreeConfig;
use Initearth\ThinkLayuiHelper\Support\Arr;
use InvalidArgumentException;

/**
 * Layui tree / treeTable 数据构建器
 */
final readonly class TreeBuilder
{
    public function __construct(
        private TreeIndex $index,
        private TreeConfig $config,
    ) {
    }

    /**
     * 输出 Layui tree 所需的嵌套结构
     *
     * @param list<int|string> $selectedIds 初始选中的节点 id
     * @param list<int|string> $disabledIds 禁用的节点 id
     */
    public function toTree(
        TreeOutputOptions $options,
        array $selectedIds = [],
        array $disabledIds = [],
    ): array {
        $childrenKey = $options->childrenKey ?? $this->config->children;
        $isLastKey   = $options->isLastKey ?? $this->config->isLast;
        [$checked, $disabled] = $this->resolveState($selectedIds, $disabledIds, [$childrenKey, $isLastKey]);

        return $this->build($this->index->roots($options->rootPid), $childrenKey, $isLastKey, [], $checked, $disabled);
    }

    /**
     * 输出 Layui treeTable 所需的深度优先平铺结构
     *
     * @param list<int|string> $selectedIds 初始选中的节点 id
     * @param list<int|string> $disabledIds 禁用的节点 id
     */
    public function toTreeTable(
        TreeOutputOptions $options,
        array $selectedIds = [],
        array $disabledIds = [],
    ): array {
        $isLastKey = $options->isLastKey ?? $this->config->isLast;
        [$checked, $disabled] = $this->resolveState(
            $selectedIds,
            $disabledIds,
            [$options->pidKey, $options->isParentKey, $isLastKey]
        );

        $rows = [];
        $this->walk(
            $this->index->roots($options->rootPid),
            $options->pidKey,
            $options->isParentKey,
            $isLastKey,
            $rows,
            [],
            $checked,
            $disabled
        );

        return $rows;
    }

    /**
     * @param list<Node> $nodes
     * @param array<string, true> $visited
     * @param array<string, true> $checked
     * @param array<string, true> $disabled
     */
    private function build(
        array $nodes,
        string $childrenKey,
        ?string $isLastKey,
        array $visited,
        array $checked,
        array $disabled,
    ): array {
        $result = [];

        foreach ($nodes as $node) {
            $id = $node->idKey();
            if (isset($visited[$id])) {
                continue;
            }
            $next = $visited + [$id => true];

            $children    = $this->build($this->index->childrenOf($node->id), $childrenKey, $isLastKey, $next, $checked, $disabled);
            $item        = $this->normalize($node, $checked, $disabled);
            $isLast      = $children === [];
            if (!$isLast) {
                $item[$childrenKey] = $children;
            }
            if ($isLastKey !== null && $isLastKey !== '') {
                $item[$isLastKey] = $isLast;
            }
            $result[] = $item;
        }

        return $result;
    }

    /**
     * @param list<Node> $nodes
     * @param array<string, true> $visited
     * @param list<array> $rows
     * @param array<string, true> $checked
     * @param array<string, true> $disabled
     * @return bool 当前层是否产生了后代节点
     */
    private function walk(
        array $nodes,
        string $pidKey,
        ?string $isParentKey,
        ?string $isLastKey,
        array &$rows,
        array $visited,
        array $checked,
        array $disabled,
    ): bool {
        $hasNodes = false;

        foreach ($nodes as $node) {
            $id = $node->idKey();
            if (isset($visited[$id])) {
                continue;
            }
            $hasNodes = true;
            $next = $visited + [$id => true];

            $row = $this->normalize($node, $checked, $disabled);
            if ($pidKey !== $this->config->pid) {
                unset($row[$this->config->pid]);
            }
            $row[$pidKey] = $node->pid;

            $index = count($rows);
            $rows[] = $row;
            $children = $this->walk(
                $this->index->childrenOf($node->id),
                $pidKey,
                $isParentKey,
                $isLastKey,
                $rows,
                $next,
                $checked,
                $disabled
            );

            if ($isParentKey !== null && $isParentKey !== '') {
                $rows[$index][$isParentKey] = $children;
            }
            if ($isLastKey !== null && $isLastKey !== '') {
                $rows[$index][$isLastKey] = !$children;
            }
        }

        return $hasNodes;
    }

    /** 补充 Layui 默认的 id / title / checked / disabled 字段 */
    private function normalize(Node $node, array $checked, array $disabled): array
    {
        $data = $node->data;
        if ($this->config->id !== 'id') {
            $data['id'] = $node->id;
        }
        if ($this->config->title !== 'title' && array_key_exists($this->config->title, $data)) {
            $data['title'] = $data[$this->config->title];
        }

        foreach ([
            'checked'  => [$this->config->checked, $checked],
            'disabled' => [$this->config->disabled, $disabled],
        ] as $key => [$source, $ids]) {
            $id = $node->idKey();
            if ($source === '' && $ids === []) {
                continue;
            }
            $flag = $source !== '' && array_key_exists($source, $data)
                ? self::toBool($data[$source], $key, $id)
                : false;
            $data[$key] = $flag || isset($ids[$id]);
        }

        return $data;
    }

    /**
     * @param list<int|string> $selectedIds
     * @param list<int|string> $disabledIds
     * @param list<?string> $outputKeys
     * @return array{0: array<string, true>, 1: array<string, true>}
     */
    private function resolveState(array $selectedIds, array $disabledIds, array $outputKeys): array
    {
        $checked  = self::normalizeIds($selectedIds, 'selectedIds');
        $disabled = self::normalizeIds($disabledIds, 'disabledIds');
        Arr::assertDistinctKeys(
            [...$outputKeys, ...$this->stateKeys($checked !== [], $disabled !== [])],
            'tree output'
        );

        return [$checked, $disabled];
    }

    /** @return list<string> 输出中占用的 Layui 状态字段名 */
    private function stateKeys(bool $hasChecked, bool $hasDisabled): array
    {
        $keys = [];
        if ($this->config->checked !== '' || $hasChecked) {
            $keys[] = 'checked';
        }
        if ($this->config->disabled !== '' || $hasDisabled) {
            $keys[] = 'disabled';
        }

        return $keys;
    }

    /** @param list<int|string> $ids @return array<string, true> */
    private static function normalizeIds(array $ids, string $name): array
    {
        $result = [];
        foreach ($ids as $id) {
            if (!(is_int($id) || (is_string($id) && $id !== ''))) {
                throw new InvalidArgumentException(
                    sprintf('Tree %s ids must be non-empty int or string.', $name)
                );
            }
            $result[(string) $id] = true;
        }

        return $result;
    }

    private static function toBool(mixed $value, string $field, string $id): bool
    {
        if (is_bool($value)) {
            return $value;
        }
        if ($value === null || $value === 0 || $value === 0.0 || $value === '') {
            return false;
        }
        if ($value === 1 || $value === 1.0) {
            return true;
        }
        if (is_string($value)) {
            return match (strtolower($value)) {
                '0', 'false' => false,
                '1', 'true'  => true,
                default      => throw new InvalidArgumentException(
                    sprintf('Tree node "%s" field "%s" must be a boolean-compatible value.', $id, $field)
                ),
            };
        }

        throw new InvalidArgumentException(
            sprintf('Tree node "%s" field "%s" must be a boolean-compatible value.', $id, $field)
        );
    }
}
