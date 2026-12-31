<?php

declare(strict_types=1);

namespace Initearth\ThinkLayuiHelper;

use Initearth\ThinkLayuiHelper\Config\TreeConfig;
use Initearth\ThinkLayuiHelper\Tree\MenuRenderer;
use Initearth\ThinkLayuiHelper\Tree\NavRenderer;
use Initearth\ThinkLayuiHelper\Tree\Node;
use Initearth\ThinkLayuiHelper\Tree\RenderOptions;
use Initearth\ThinkLayuiHelper\Tree\SelectOptions;
use Initearth\ThinkLayuiHelper\Tree\SelectRenderer;
use Initearth\ThinkLayuiHelper\Tree\TreeBuilder;
use Initearth\ThinkLayuiHelper\Tree\TreeIndex;
use Initearth\ThinkLayuiHelper\Tree\TreeOutputOptions;

/**
 * 不可变的树形结构工具：扁平数据 → Layui tree / treeTable / menu / nav 与节点查询
 */
final class LayuiTree
{
    private readonly TreeConfig $config;
    private readonly TreeIndex $index;
    private readonly TreeBuilder $builder;
    private readonly array $rows;

    /** @var list<array>|null 默认参数下的树数据缓存（实例不可变） */
    private ?array $baseTree = null;

    public function __construct(iterable $rows = [], ?TreeConfig $config = null)
    {
        $this->config  = $config ?? TreeConfig::fromApp();
        $this->rows    = is_array($rows) ? $rows : iterator_to_array($rows);
        $this->index   = new TreeIndex($this->rows, $this->config);
        $this->builder = new TreeBuilder($this->index, $this->config);
    }

    public static function of(iterable $rows = [], ?TreeConfig $config = null): self
    {
        return new self($rows, $config);
    }

    public function config(): TreeConfig
    {
        return $this->config;
    }

    public function withRows(iterable $rows): self
    {
        return new self($rows, $this->config);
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

    /**
     * 输出 Layui tree 组件所需的嵌套数据
     *
     * @param array{rootPid?: int|string|null, childrenKey?: ?string, isLastKey?: ?string} $options
     * @param list<int|string> $selectedIds 默认选中的节点 id
     * @param list<int|string> $disabledIds 默认禁止选中的节点 id
     */
    public function toTree(
        array $options = [],
        array $selectedIds = [],
        array $disabledIds = [],
    ): array {
        $parsed = TreeOutputOptions::fromArray($options);
        if ($options === [] && $selectedIds === [] && $disabledIds === []) {
            return $this->baseTree ??= $this->builder->toTree($parsed);
        }

        return $this->builder->toTree($parsed, $selectedIds, $disabledIds);
    }

    /**
     * 输出 Layui treeTable 组件所需的平铺数据
     *
     * @param array{rootPid?: int|string|null, pidKey?: string, isParentKey?: ?string, isLastKey?: ?string} $options
     * @param list<int|string> $selectedIds 默认选中的节点 id
     * @param list<int|string> $disabledIds 默认禁止选中的节点 id
     */
    public function toTreeTable(
        array $options = [],
        array $selectedIds = [],
        array $disabledIds = [],
    ): array {
        return $this->builder->toTreeTable(TreeOutputOptions::fromArray($options), $selectedIds, $disabledIds);
    }

    /**
     * 输出 Layui menu 组件的 HTML（ul.layui-menu）
     *
     * @param list<int|string> $selectedIds 默认选中的节点 id
     * @param list<int|string> $disabledIds 默认禁止选中的节点 id
     */
    public function toMenu(array $options = [], array $selectedIds = [], array $disabledIds = []): string
    {
        return (new MenuRenderer($this->config))->render(
            $this->toTree(selectedIds: $selectedIds, disabledIds: $disabledIds),
            $this->config->children,
            RenderOptions::fromArray($options)
        );
    }

    /**
     * 输出 Layui nav 组件的 HTML（ul.layui-nav）
     *
     * @param list<int|string> $selectedIds 默认选中的节点 id
     * @param list<int|string> $disabledIds 默认禁止选中的节点 id
     */
    public function toNav(array $options = [], array $selectedIds = [], array $disabledIds = []): string
    {
        return (new NavRenderer($this->config))->render(
            $this->toTree(selectedIds: $selectedIds, disabledIds: $disabledIds),
            $this->config->children,
            RenderOptions::fromArray($options)
        );
    }

    /**
     * 输出 Layui 2 form select 的 HTML（支持 lay-search / lay-creatable / optgroup）
     *
     * @param list<int|string> $selectedIds 默认选中的节点 id（输出 selected）
     * @param list<int|string> $disabledIds 默认禁止选中的节点 id（输出 disabled）
     */
    public function toSelect(array $options = [], array $selectedIds = [], array $disabledIds = []): string
    {
        return (new SelectRenderer($this->config))->render(
            $this->toTree(selectedIds: $selectedIds, disabledIds: $disabledIds),
            $this->config->children,
            SelectOptions::fromArray($options)
        );
    }

}
