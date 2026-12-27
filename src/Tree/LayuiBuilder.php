<?php

namespace Initearth\ThinkLayuiHelper\Tree;

/**
 * Layui tree / treeTable 数据构建器
 *
 * 基于 TreeIndex 递归组装嵌套树或深度优先平铺数据，并补充 Layui 默认字段别名。
 */
final class LayuiBuilder
{
    public function __construct(
        private TreeIndex $index,
        private FieldMap $fields,
    ) {
    }

    /**
     * 输出 Layui tree 所需的嵌套数据
     *
     * @param int|string|null $root
     */
    public function toTree($root = null, ?string $childrenName = null): array
    {
        return $this->buildTree(
            $this->index->roots($root),
            $childrenName ?? $this->fields->childrenName,
            []
        );
    }

    private function buildTree(array $items, string $childrenName, array $visited): array
    {
        $nodes = [];

        foreach ($items as $item) {
            $id = (string) $item[$this->fields->pk];
            if (isset($visited[$id])) {
                continue;
            }
            $next = $visited;
            $next[$id] = true;

            $children = $this->index->childrenOf($id);
            $node     = $this->normalizeNode($item);
            if ($children) {
                $node[$childrenName] = $this->buildTree($children, $childrenName, $next);
            }
            $nodes[] = $node;
        }

        return $nodes;
    }

    /**
     * 输出 Layui treeTable 所需的平铺数据（深度优先，父节点在前）
     *
     * @param int|string|null $root
     * @param int|string|bool $isParentKey
     */
    public function toTreeTable($root = null, string $pidField = 'parentId', $isParentKey = 'isParent'): array
    {
        $rows = [];
        $this->walk($this->index->roots($root), $pidField, $isParentKey, $rows, []);

        return $rows;
    }

    private function walk(array $items, string $pidField, $isParentKey, array &$rows, array $visited): void
    {
        $pk = $this->fields->pk;
        $pid = $this->fields->pid;

        foreach ($items as $item) {
            $id = (string) $item[$pk];
            if (isset($visited[$id])) {
                continue;
            }
            $next = $visited;
            $next[$id] = true;

            $children = $this->index->childrenOf($id);
            $row      = $this->normalizeNode($item);
            unset($row[$pid]);
            $row[$pidField] = $item[$pid];
            if ($isParentKey) {
                $row[$isParentKey] = (bool) $children;
            }
            $rows[] = $row;

            if ($children) {
                $this->walk($children, $pidField, $isParentKey, $rows, $next);
            }
        }
    }

    /**
     * 补充 Layui 默认的 id / title 字段，使自定义字段配置也能被前端直接识别
     */
    private function normalizeNode(array $item): array
    {
        if ($this->fields->pk !== 'id' && array_key_exists($this->fields->pk, $item)) {
            $item['id'] = $item[$this->fields->pk];
        }
        if ($this->fields->title !== 'title' && array_key_exists($this->fields->title, $item)) {
            $item['title'] = $item[$this->fields->title];
        }

        return $item;
    }
}
