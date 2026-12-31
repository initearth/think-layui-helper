<?php

declare(strict_types=1);

namespace Initearth\ThinkLayuiHelper\Tree;

use Initearth\ThinkLayuiHelper\Config\TreeConfig;

/**
 * 不可变的树形数据源：封装原始行、字段配置、索引与数据构建器，供各 Layui 组件共享
 */
final readonly class TreeSource
{
    private TreeIndex $index;
    private TreeBuilder $builder;

    /** @param list<array> $rows */
    public function __construct(public array $rows, public TreeConfig $config)
    {
        $this->index   = new TreeIndex($rows, $config);
        $this->builder = new TreeBuilder($this->index, $config);
    }

    public static function from(iterable $rows = [], ?TreeConfig $config = null): self
    {
        return new self(
            is_array($rows) ? $rows : iterator_to_array($rows),
            $config ?? TreeConfig::fromApp()
        );
    }

    public function index(): TreeIndex
    {
        return $this->index;
    }

    public function builder(): TreeBuilder
    {
        return $this->builder;
    }

    public function withRows(iterable $rows): self
    {
        return new self(is_array($rows) ? $rows : iterator_to_array($rows), $this->config);
    }

    public function withConfig(TreeConfig $config): self
    {
        return new self($this->rows, $config);
    }

    /** @return list<array> */
    public function childrenOf(int|string|null $pid): array
    {
        return array_map(static fn (Node $node): array => $node->data, $this->index->childrenOf($pid));
    }

    /** @return list<array> 深度优先的全部后代 */
    public function descendantsOf(int|string $id, bool $includeSelf = false): array
    {
        return array_map(
            static fn (Node $node): array => $node->data,
            $this->index->descendantsOf($id, $includeSelf)
        );
    }

    /** @return list<int|string> */
    public function descendantIdsOf(int|string $id, bool $includeSelf = false): array
    {
        return array_map(
            static fn (Node $node): int|string => $node->id,
            $this->index->descendantsOf($id, $includeSelf)
        );
    }

    public function parentOf(int|string $id): ?array
    {
        return $this->index->parentOf($id)?->data;
    }

    /** @return list<array> 顶层 → 直接父级 */
    public function ancestorsOf(int|string $id, bool $includeSelf = false): array
    {
        return array_map(
            static fn (Node $node): array => $node->data,
            $this->index->ancestorsOf($id, $includeSelf)
        );
    }

    /** @return list<int|string> */
    public function ancestorIdsOf(int|string $id, bool $includeSelf = false): array
    {
        return array_map(
            static fn (Node $node): int|string => $node->id,
            $this->index->ancestorsOf($id, $includeSelf)
        );
    }
}
