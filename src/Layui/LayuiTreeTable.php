<?php

declare(strict_types=1);

namespace Initearth\ThinkLayuiHelper\Layui;

use Initearth\ThinkLayuiHelper\Tree\AbstractTreeComponent;
use Initearth\ThinkLayuiHelper\Tree\TreeOutputOptions;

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
}
