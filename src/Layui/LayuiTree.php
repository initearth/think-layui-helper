<?php

declare(strict_types=1);

namespace Initearth\ThinkLayuiHelper\Layui;

use Initearth\ThinkLayuiHelper\Tree\AbstractTreeComponent;
use Initearth\ThinkLayuiHelper\Tree\TreeOutputOptions;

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
}
