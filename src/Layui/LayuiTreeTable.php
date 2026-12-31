<?php

declare(strict_types=1);

namespace Initearth\ThinkLayuiHelper\Layui;

use Initearth\ThinkLayuiHelper\Tree\AbstractTreeComponent;
use Initearth\ThinkLayuiHelper\Tree\TreeOutputOptions;
use Initearth\ThinkLayuiHelper\Tree\TreeTableRenderOptions;
use Initearth\ThinkLayuiHelper\Tree\TreeTableRenderer;

/**
 * Layui treeTable 组件：输出深度优先平铺的树表数据
 */
final class LayuiTreeTable extends AbstractTreeComponent
{
    /**
     * @param array{rootPid?: int|string|null, pidKey?: string, isParentKey?: ?string, isLastKey?: ?string} $options
     * @param list<int|string> $selectedIds 默认选中的节点 id
     * @param list<int|string> $disabledIds 默认禁止选中的节点 id
     */
    public function toTreeTable(
        array $options = [],
        array $selectedIds = [],
        array $disabledIds = [],
    ): array {
        return $this->source->builder()->toTreeTable(
            TreeOutputOptions::fromApp('layui_tree_table', $options),
            $this->stateIds($selectedIds, 'selectedIds'),
            $this->stateIds($disabledIds, 'disabledIds')
        );
    }

    /** 输出 treeTable 的 HTML 容器（id 与 render 选项 elem 对应） */
    public function toHtml(array $options = []): string
    {
        return TreeTableRenderer::html(TreeTableRenderOptions::fromArray($options));
    }

    /** 输出 treeTable.render 配置数组（含 cols 与 tree.data） */
    public function toRenderConfig(
        array $options = [],
        array $selectedIds = [],
        array $disabledIds = [],
    ): array {
        return TreeTableRenderer::config(
            TreeTableRenderOptions::fromArray($options),
            $this->renderData($options, $selectedIds, $disabledIds)
        );
    }

    /** 输出可直接嵌入 HTML 的 treeTable.render 配置 JSON（不含 JS 回调） */
    public function toRenderJson(
        array $options = [],
        array $selectedIds = [],
        array $disabledIds = [],
    ): string {
        return TreeTableRenderer::json(
            TreeTableRenderOptions::fromArray($options),
            $this->renderData($options, $selectedIds, $disabledIds)
        );
    }

    /** 输出完整的 treeTable.render JS 调用片段（还原 JS 回调表达式） */
    public function toRenderScript(
        array $options = [],
        array $selectedIds = [],
        array $disabledIds = [],
    ): string {
        return TreeTableRenderer::script(
            TreeTableRenderOptions::fromArray($options),
            $this->renderData($options, $selectedIds, $disabledIds)
        );
    }

    /** @param array<string, mixed> $options @return list<array<string, mixed>> */
    private function renderData(array $options, array $selectedIds, array $disabledIds): array
    {
        $mode    = $options['mode'] ?? 'flat';
        $output  = array_intersect_key($options, array_flip(['rootPid', 'pidKey', 'isParentKey', 'isLastKey']));
        $treeOpt = is_array($options['tree'] ?? null) ? $options['tree'] : [];
        $rootPid = $treeOpt['rootPid'] ?? ($output['rootPid'] ?? null);
        if ($rootPid !== null) {
            $output['rootPid'] = $rootPid;
        }

        if ($mode === 'nested') {
            return $this->source->builder()->toTree(
                new TreeOutputOptions(rootPid: $rootPid, isLastKey: $output['isLastKey'] ?? null),
                $this->stateIds($selectedIds, 'selectedIds'),
                $this->stateIds($disabledIds, 'disabledIds')
            );
        }

        return $this->toTreeTable($output, $selectedIds, $disabledIds);
    }
}
