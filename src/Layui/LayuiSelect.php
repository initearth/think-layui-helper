<?php

declare(strict_types=1);

namespace Initearth\ThinkLayuiHelper\Layui;

use Initearth\ThinkLayuiHelper\Tree\AbstractTreeComponent;
use Initearth\ThinkLayuiHelper\Tree\SelectOptions;
use Initearth\ThinkLayuiHelper\Tree\SelectRenderer;
use Initearth\ThinkLayuiHelper\Tree\TreeOutputOptions;

/**
 * Layui 2 form select 组件：输出原生 select / optgroup / option HTML
 */
final class LayuiSelect extends AbstractTreeComponent
{
    /**
     * @param list<int|string> $selectedIds 默认选中的节点 id
     * @param list<int|string> $disabledIds 默认禁止选中的节点 id
     */
    public function toSelect(array $options = [], array $selectedIds = [], array $disabledIds = []): string
    {
        $nodes = $this->source->builder()->toTree(
            TreeOutputOptions::fromArray(),
            $this->stateIds($selectedIds, 'selectedIds'),
            $this->stateIds($disabledIds, 'disabledIds')
        );

        return (new SelectRenderer($this->config()))->render(
            $nodes,
            $this->config()->children,
            SelectOptions::fromApp($options)
        );
    }
}
