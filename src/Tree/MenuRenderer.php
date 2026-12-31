<?php

declare(strict_types=1);

namespace Initearth\ThinkLayuiHelper\Tree;

use Initearth\ThinkLayuiHelper\Support\Html;

/**
 * Layui menu 组件 HTML 渲染器
 */
final class MenuRenderer extends HtmlRenderer
{
    /** @param list<array> $nodes */
    public function render(array $nodes, string $childrenKey, RenderOptions $options = new RenderOptions()): string
    {
        return '<ul ' . $this->containerAttributes('layui-menu ' . $options->class, $options) . ">\n"
            . $this->renderItems($nodes, $childrenKey, $options, 1)
            . "</ul>\n";
    }

    /** @param list<array> $nodes */
    private function renderItems(array $nodes, string $childrenKey, RenderOptions $options, int $level): string
    {
        $html  = '';
        $stack = [['nodes' => $nodes, 'pos' => 0, 'level' => $level, 'hasChildren' => false, 'root' => true]];
        $idField = $this->config->id;
        $titleField = $this->config->title;

        while ($stack !== []) {
            $top = count($stack) - 1;
            if ($stack[$top]['pos'] >= count($stack[$top]['nodes'])) {
                $frame  = $stack[$top];
                array_pop($stack);
                if ($frame['root']) {
                    continue;
                }
                $indent = str_repeat('  ', $frame['level']);
                $html  .= ($frame['hasChildren'] ? $indent . "  </ul>\n" : '')
                    . $indent . "</li>\n";
                continue;
            }

            $node    = $stack[$top]['nodes'][$stack[$top]['pos']++];
            $indent  = str_repeat('  ', $stack[$top]['level']);
            $id      = $node[$idField] ?? '';
            $title   = (string) ($node[$titleField] ?? '');
            $children = $node[$childrenKey] ?? [];
            $classes = [];
            $layOptions = ['id' => $id];

            if ($children !== []) {
                $classes[]            = 'layui-menu-item-group';
                $layOptions['type']   = 'group';
                if ($this->matches($id, $options->expanded)) {
                    $classes[] = 'layui-menu-item-down';
                }
            }
            if ($this->matches($id, $options->selected) || !empty($node['checked'])) {
                $classes[] = 'layui-menu-item-checked';
            }
            $disabled = !empty($node['disabled']);
            if ($disabled) {
                $classes[]              = 'layui-disabled';
                $layOptions['disabled'] = true;
            }

            $html .= $indent . '<li';
            if ($classes !== []) {
                $html .= ' class="' . implode(' ', $classes) . '"';
            }
            $html .= " lay-options='" . Html::jsonAttribute($layOptions) . "'>\n";
            $html .= $indent . '  <div class="layui-menu-body-title">';

            if ($children !== []) {
                $html .= $this->e($title);
            } else {
                $href = $this->hrefFor($node, $options, $disabled);
                $html .= '<a href="' . $this->e($href) . '">' . $this->e($title) . '</a>';
            }
            $html .= "</div>\n";

            if ($children !== []) {
                $html .= $indent . "  <ul>\n";
                $stack[$top]['hasChildren'] = true;
                $stack[] = [
                    'nodes'       => $children,
                    'pos'         => 0,
                    'level'       => $stack[$top]['level'] + 2,
                    'hasChildren' => false,
                    'root'        => false,
                ];
            }
        }

        return $html;
    }
}
