<?php

declare(strict_types=1);

namespace Initearth\ThinkLayuiHelper\Layui;

use Initearth\ThinkLayuiHelper\Tree\AbstractTreeComponent;
use Initearth\ThinkLayuiHelper\Tree\NavRenderer;
use Initearth\ThinkLayuiHelper\Tree\RenderOptions;
use Initearth\ThinkLayuiHelper\Tree\TreeOutputOptions;

/**
 * Layui nav 组件：输出 ul.layui-nav HTML
 */
final class LayuiNav extends AbstractTreeComponent
{
    /**
     * @param array{id?: ?string, filter?: ?string, class?: string, href?: string|\Closure, selected?: int|string|array|null, expanded?: bool|int|string|array, tree?: bool, side?: bool, accordion?: bool} $options
     * @param list<int|string> $selectedIds 默认选中的节点 id
     * @param list<int|string> $disabledIds 默认禁止选中的节点 id
     */
    public function toNav(array $options = [], array $selectedIds = [], array $disabledIds = []): string
    {
        $nodes = $this->source->builder()->toTree(
            TreeOutputOptions::fromArray(),
            $this->stateIds($selectedIds, 'selectedIds'),
            $this->stateIds($disabledIds, 'disabledIds')
        );

        return (new NavRenderer($this->config()))->render(
            $nodes,
            $this->config()->children,
            RenderOptions::fromApp('layui_nav', $options)
        );
    }
}
