<?php

declare(strict_types=1);

namespace Initearth\ThinkLayuiHelper\Tree;

use Initearth\ThinkLayuiHelper\Config\TreeConfig;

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

    /** 输出 Layui tree 所需的嵌套结构 */
    public function toTree(int|string|null $rootPid = null, ?string $childrenKey = null): array
    {
        return $this->build($this->index->roots($rootPid), $childrenKey ?? $this->config->children, []);
    }

    /** 输出 Layui treeTable 所需的深度优先平铺结构 */
    public function toTreeTable(
        int|string|null $rootPid = null,
        string $pidKey = 'parentId',
        ?string $isParentKey = 'isParent',
    ): array {
        $rows = [];
        $this->walk($this->index->roots($rootPid), $pidKey, $isParentKey, $rows, []);

        return $rows;
    }

    /** @param list<Node> $nodes @param array<string, true> $visited */
    private function build(array $nodes, string $childrenKey, array $visited): array
    {
        $result = [];

        foreach ($nodes as $node) {
            $id = $node->idKey();
            if (isset($visited[$id])) {
                continue;
            }
            $next = $visited + [$id => true];

            $children = $this->index->childrenOf($node->id);
            $item     = $this->normalize($node);
            if ($children !== []) {
                $item[$childrenKey] = $this->build($children, $childrenKey, $next);
            }
            $result[] = $item;
        }

        return $result;
    }

    /** @param list<Node> $nodes @param array<string, true> $visited @param list<array> $rows */
    private function walk(array $nodes, string $pidKey, ?string $isParentKey, array &$rows, array $visited): void
    {
        foreach ($nodes as $node) {
            $id = $node->idKey();
            if (isset($visited[$id])) {
                continue;
            }
            $next = $visited + [$id => true];

            $children = $this->index->childrenOf($node->id);
            $row      = $this->normalize($node);
            if ($pidKey !== $this->config->pid) {
                unset($row[$this->config->pid]);
            }
            $row[$pidKey] = $node->pid;
            if ($isParentKey !== null && $isParentKey !== '') {
                $row[$isParentKey] = $children !== [];
            }
            $rows[] = $row;

            if ($children !== []) {
                $this->walk($children, $pidKey, $isParentKey, $rows, $next);
            }
        }
    }

    /** 补充 Layui 默认的 id / title 字段，使自定义字段配置也能被前端直接识别 */
    private function normalize(Node $node): array
    {
        $data = $node->data;
        if ($this->config->id !== 'id') {
            $data['id'] = $node->id;
        }
        if ($this->config->title !== 'title' && array_key_exists($this->config->title, $data)) {
            $data['title'] = $data[$this->config->title];
        }

        return $data;
    }
}
