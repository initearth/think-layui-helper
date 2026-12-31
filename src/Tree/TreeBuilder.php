<?php

declare(strict_types=1);

namespace Initearth\ThinkLayuiHelper\Tree;

use Initearth\ThinkLayuiHelper\Config\TreeConfig;
use Initearth\ThinkLayuiHelper\Support\Arr;
use InvalidArgumentException;

/**
 * Layui tree / treeTable 数据构建器（显式栈迭代，无递归深度限制）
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
     * @param list<string> $selectedIds 初始选中的节点 id
     * @param list<string> $disabledIds 禁用的节点 id
     */
    public function toTree(
        TreeOutputOptions $options,
        array $selectedIds = [],
        array $disabledIds = [],
    ): array {
        $childrenKey = $options->childrenKey ?? $this->config->children;
        $isLastKey   = $options->isLastKey ?? $this->config->isLast;
        [$checked, $disabled] = $this->resolveState($selectedIds, $disabledIds, [$childrenKey, $isLastKey]);

        return $this->build($this->index->roots($options->rootPid), $childrenKey, $isLastKey, $checked, $disabled);
    }

    /**
     * 输出 Layui treeTable 所需的深度优先平铺结构
     *
     * @param list<string> $selectedIds 初始选中的节点 id
     * @param list<string> $disabledIds 禁用的节点 id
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

        return $this->walk(
            $this->index->roots($options->rootPid),
            $options->pidKey,
            $options->isParentKey,
            $isLastKey,
            $checked,
            $disabled
        );
    }

    /** @param array<string, true> $checked @param array<string, true> $disabled */
    private function build(
        array $roots,
        string $childrenKey,
        ?string $isLastKey,
        array $checked,
        array $disabled,
    ): array {
        $result = [];
        $stack  = [[
            'nodes'    => $roots,
            'pos'      => 0,
            'visited'  => [],
            'item'     => null,
            'children' => [],
        ]];

        while ($stack !== []) {
            $top = count($stack) - 1;

            if ($stack[$top]['pos'] >= count($stack[$top]['nodes'])) {
                $frame = $stack[$top];
                array_pop($stack);

                if ($frame['item'] === null) {
                    $result = $frame['children'];
                    continue;
                }

                $isLast = $frame['children'] === [];
                $item   = $frame['item'];
                if (!$isLast) {
                    $item[$childrenKey] = $frame['children'];
                }
                if ($isLastKey !== null && $isLastKey !== '') {
                    $item[$isLastKey] = $isLast;
                }
                $stack[count($stack) - 1]['children'][] = $item;
                continue;
            }

            $node = $stack[$top]['nodes'][$stack[$top]['pos']++];
            $id   = $node->idKey();
            if (isset($stack[$top]['visited'][$id])) {
                continue;
            }

            $stack[] = [
                'nodes'    => $this->index->childrenOf($node->id),
                'pos'      => 0,
                'visited'  => $stack[$top]['visited'] + [$id => true],
                'item'     => $this->normalize($node, $checked, $disabled),
                'children' => [],
            ];
        }

        return $result;
    }

    /** @param array<string, true> $checked @param array<string, true> $disabled */
    private function walk(
        array $roots,
        string $pidKey,
        ?string $isParentKey,
        ?string $isLastKey,
        array $checked,
        array $disabled,
    ): array {
        $rows  = [];
        $stack = [[
            'nodes'    => $roots,
            'pos'      => 0,
            'visited'  => [],
            'emitted'  => 0,
            'rowIndex' => null,
        ]];

        while ($stack !== []) {
            $top = count($stack) - 1;

            if ($stack[$top]['pos'] >= count($stack[$top]['nodes'])) {
                $frame = $stack[$top];
                array_pop($stack);

                if ($frame['rowIndex'] !== null) {
                    $hasChildren = $frame['emitted'] > 0;
                    if ($isParentKey !== null && $isParentKey !== '') {
                        $rows[$frame['rowIndex']][$isParentKey] = $hasChildren;
                    }
                    if ($isLastKey !== null && $isLastKey !== '') {
                        $rows[$frame['rowIndex']][$isLastKey] = !$hasChildren;
                    }
                }
                continue;
            }

            $node = $stack[$top]['nodes'][$stack[$top]['pos']++];
            $id   = $node->idKey();
            if (isset($stack[$top]['visited'][$id])) {
                continue;
            }

            $row = $this->normalize($node, $checked, $disabled);
            if ($pidKey !== $this->config->pid) {
                unset($row[$this->config->pid]);
            }
            $row[$pidKey] = $node->pid;

            $index  = count($rows);
            $rows[] = $row;
            $stack[$top]['emitted']++;

            $stack[] = [
                'nodes'    => $this->index->childrenOf($node->id),
                'pos'      => 0,
                'visited'  => $stack[$top]['visited'] + [$id => true],
                'emitted'  => 0,
                'rowIndex' => $index,
            ];
        }

        return $rows;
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

    /** @param array<string, true> $checked @param array<string, true> $disabled */
    private function resolveState(array $selectedIds, array $disabledIds, array $outputKeys): array
    {
        $checked  = array_fill_keys($selectedIds, true);
        $disabled = array_fill_keys($disabledIds, true);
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
