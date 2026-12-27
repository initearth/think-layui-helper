<?php

namespace Initearth\ThinkLayuiHelper\Tree;

use Initearth\ThinkLayuiHelper\Support\Html;

/**
 * Layui menu 组件 HTML 渲染器
 */
final class MenuRenderer extends HtmlRenderer
{
    public function render(array $nodes, array $options = []): string
    {
        $options = array_merge([
            'id'       => null,
            'filter'   => null,
            'class'    => '',
            'href'     => 'javascript:;',
            'selected' => null,
            'expanded' => false,
            'escape'   => true,
        ], $options);

        return '<ul ' . $this->containerAttributes('layui-menu ' . $options['class'], $options) . ">\n"
            . $this->renderItems($nodes, 1, $options)
            . "</ul>\n";
    }

    private function renderItems(array $nodes, int $level, array $options): string
    {
        $html    = '';
        $indent  = str_repeat('  ', $level);
        $escape  = (bool) $options['escape'];
        $pk      = $this->fields->pk;
        $titleField = $this->fields->title;

        foreach ($nodes as $node) {
            $id         = $node[$pk] ?? '';
            $title      = (string) ($node[$titleField] ?? '');
            $children   = $node['__children'] ?? [];
            $class      = [];
            $layOptions = ['id' => $id];

            if ($children) {
                $class[]            = 'layui-menu-item-group';
                $layOptions['type'] = 'group';
                if ($this->isFlagged($id, $options['expanded'])) {
                    $class[] = 'layui-menu-item-down';
                }
            }
            if ($this->isFlagged($id, $options['selected'])) {
                $class[] = 'layui-menu-item-checked';
            }

            $html .= $indent . '<li';
            if ($class) {
                $html .= ' class="' . implode(' ', $class) . '"';
            }
            $html .= " lay-options='" . Html::jsonAttribute($layOptions, $escape) . "'>\n";
            $html .= $indent . '  <div class="layui-menu-body-title">';

            if ($children) {
                $html .= $this->escape($title, $escape);
            } else {
                $html .= '<a href="' . $this->escape($this->nodeHref($node, $options), $escape) . '">'
                    . $this->escape($title, $escape) . '</a>';
            }

            $html .= "</div>\n";

            if ($children) {
                $html .= $indent . "  <ul>\n"
                    . $this->renderItems($children, $level + 2, $options)
                    . $indent . "  </ul>\n";
            }

            $html .= $indent . "</li>\n";
        }

        return $html;
    }
}
