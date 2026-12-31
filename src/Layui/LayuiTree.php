<?php

declare(strict_types=1);

namespace Initearth\ThinkLayuiHelper\Layui;

use Initearth\ThinkLayuiHelper\Tree\AbstractTreeComponent;
use Initearth\ThinkLayuiHelper\Tree\TreeOutputOptions;
use Initearth\ThinkLayuiHelper\Tree\TreeRenderOptions;
use Initearth\ThinkLayuiHelper\Tree\TreeRenderer;

/**
 * Layui tree 组件：输出嵌套树结构数据
 */
final class LayuiTree extends AbstractTreeComponent
{
    /** @var list<array>|null 默认状态与选项下的树数据缓存 */
    private ?array $baseTree = null;

    private ?TreeOutputOptions $baseOptions = null;

    /**
     * @param array{rootPid?: int|string|null, childrenKey?: ?string, isLastKey?: ?string} $options
     * @param list<int|string> $selectedIds 默认选中的节点 id
     * @param list<int|string> $disabledIds 默认禁止选中的节点 id
     */
    public function toTree(
        array $options = [],
        array $selectedIds = [],
        array $disabledIds = [],
    ): array {
        $parsed = TreeOutputOptions::fromApp('layui_tree', $options);
        if ($selectedIds === [] && $disabledIds === [] && $parsed == $this->baseOptions) {
            return $this->baseTree ??= $this->source->builder()->toTree($parsed);
        }

        return $this->source->builder()->toTree(
            $parsed,
            $this->stateIds($selectedIds, 'selectedIds'),
            $this->stateIds($disabledIds, 'disabledIds')
        );
    }

    /** 输出 tree 的 HTML 容器（id 与 render 选项 elem 对应） */
    public function toHtml(array $options = []): string
    {
        return TreeRenderer::html(TreeRenderOptions::fromArray($options));
    }

    /** 输出 tree.render 配置数组（含 data 与官方组件级选项） */
    public function toRenderConfig(
        array $options = [],
        array $selectedIds = [],
        array $disabledIds = [],
    ): array {
        return TreeRenderer::config(
            TreeRenderOptions::fromArray($options),
            $this->treeData($options, $selectedIds, $disabledIds)
        );
    }

    /** 输出可直接嵌入 HTML 的 tree.render 配置 JSON（不含 JS 回调） */
    public function toRenderJson(
        array $options = [],
        array $selectedIds = [],
        array $disabledIds = [],
    ): string {
        return TreeRenderer::json(
            TreeRenderOptions::fromArray($options),
            $this->treeData($options, $selectedIds, $disabledIds)
        );
    }

    /** 输出完整的 tree.render JS 调用片段（还原 JS 回调表达式） */
    public function toRenderScript(
        array $options = [],
        array $selectedIds = [],
        array $disabledIds = [],
    ): string {
        return TreeRenderer::script(
            TreeRenderOptions::fromArray($options),
            $this->treeData($options, $selectedIds, $disabledIds)
        );
    }

    /** @param array<string, mixed> $options */
    private function treeData(array $options, array $selectedIds, array $disabledIds): array
    {
        return $this->toTree(
            array_intersect_key($options, array_flip(['rootPid', 'childrenKey', 'isLastKey'])),
            $selectedIds,
            $disabledIds
        );
    }
}
