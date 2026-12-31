<?php

declare(strict_types=1);

namespace Initearth\ThinkLayuiHelper\Tree;

use Initearth\ThinkLayuiHelper\Config\TreeConfig;
use Initearth\ThinkLayuiHelper\Support\Values;

/**
 * Layui 树形组件入口的公共基类：持有共享 TreeSource，统一构造、不可变更新与节点查询
 */
abstract class AbstractTreeComponent
{
    protected readonly TreeSource $source;

    public function __construct(iterable|TreeSource $rows = [], ?TreeConfig $config = null)
    {
        $this->source = $rows instanceof TreeSource ? $rows : TreeSource::from($rows, $config);
    }

    public static function of(iterable $rows = [], ?TreeConfig $config = null): static
    {
        return new static($rows, $config);
    }

    public static function fromSource(TreeSource $source): static
    {
        return new static($source);
    }

    public function source(): TreeSource
    {
        return $this->source;
    }

    public function config(): TreeConfig
    {
        return $this->source->config;
    }

    public function withRows(iterable $rows): static
    {
        return new static($this->source->withRows($rows));
    }

    public function withConfig(TreeConfig $config): static
    {
        return new static($this->source->withConfig($config));
    }

    /** @return list<array> */
    public function childrenOf(int|string|null $pid): array
    {
        return $this->source->childrenOf($pid);
    }

    /** @return list<array> 深度优先的全部后代 */
    public function descendantsOf(int|string $id, bool $includeSelf = false): array
    {
        return $this->source->descendantsOf($id, $includeSelf);
    }

    /** @return list<int|string> */
    public function descendantIdsOf(int|string $id, bool $includeSelf = false): array
    {
        return $this->source->descendantIdsOf($id, $includeSelf);
    }

    public function parentOf(int|string $id): ?array
    {
        return $this->source->parentOf($id);
    }

    /** @return list<array> 顶层 → 直接父级 */
    public function ancestorsOf(int|string $id, bool $includeSelf = false): array
    {
        return $this->source->ancestorsOf($id, $includeSelf);
    }

    /** @return list<int|string> */
    public function ancestorIdsOf(int|string $id, bool $includeSelf = false): array
    {
        return $this->source->ancestorIdsOf($id, $includeSelf);
    }

    /** @return list<string> */
    protected function stateIds(array $ids, string $name): array
    {
        return Values::idList($ids, "Tree {$name}");
    }
}
