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

    private function renderItems(array $nodes, string $childrenKey, RenderOptions $options, int $level): string
    {
        $html       = '';
        $indent     = str_repeat('  ', $level);
        $idField    = $this->config->id;
        $titleField = $this->config->title;

        foreach ($nodes as $node) {
            $id         = $node[$idField] ?? '';
            $title      = (string) ($node[$titleField] ?? '');
            $children   = $node[$childrenKey] ?? [];
            $classes    = [];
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
                $classes[]           = 'layui-disabled';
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
                $href = $disabled ? 'javascript:;' : $this->hrefFor($node, $options);
                $html .= '<a href="' . $this->e($href) . '">'
                    . $this->e($title) . '</a>';
            }
            $html .= "</div>\n";

            if ($children !== []) {
                $html .= $indent . "  <ul>\n"
                    . $this->renderItems($children, $childrenKey, $options, $level + 2)
                    . $indent . "  </ul>\n";
            }

            $html .= $indent . "</li>\n";
        }

        return $html;
    }
}
