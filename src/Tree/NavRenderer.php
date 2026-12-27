<?php

namespace Initearth\ThinkLayuiHelper\Tree;

/**
 * Layui nav 组件 HTML 渲染器
 *
 * nav 仅支持两级菜单，更深层级的节点会平铺到第二级。
 */
final class NavRenderer extends HtmlRenderer
{
    public function render(array $nodes, array $options = []): string
    {
        $options = array_merge([
            'id'        => null,
            'filter'    => null,
            'class'     => '',
            'href'      => 'javascript:;',
            'selected'  => null,
            'expanded'  => false,
            'escape'    => true,
            'tree'      => false,
            'side'      => false,
            'accordion' => false,
        ], $options);

        $class = 'layui-nav';
        if ($options['tree']) {
            $class .= ' layui-nav-tree';
        }
        if ($options['side']) {
            $class .= ' layui-nav-side';
        }

        return '<ul ' . $this->containerAttributes(
            $class . ' ' . $options['class'],
            $options,
            (bool) $options['accordion']
        ) . ">\n"
            . $this->renderItems($nodes, 1, $options)
            . "</ul>\n";
    }

    private function renderItems(array $nodes, int $level, array $options): string
    {
        $html       = '';
        $indent     = str_repeat('  ', $level);
        $escape     = (bool) $options['escape'];
        $pk         = $this->fields->pk;
        $titleField = $this->fields->title;

        foreach ($nodes as $node) {
            $id       = $node[$pk] ?? '';
            $title    = (string) ($node[$titleField] ?? '');
            $children = $node['__children'] ?? [];
            $class    = ['layui-nav-item'];

            if ($this->isFlagged($id, $options['selected'])) {
                $class[] = 'layui-this';
            }
            if ($children && $this->isFlagged($id, $options['expanded'])) {
                $class[] = 'layui-nav-itemed';
            }

            $html .= $indent . '<li class="' . implode(' ', $class) . "\">\n";
            $html .= $indent . '  <a href="' . $this->escape($this->nodeHref($node, $options), $escape) . '">'
                . $this->escape($title, $escape) . "</a>\n";

            if ($children) {
                $html .= $indent . "  <dl class=\"layui-nav-child\">\n"
                    . $this->renderChildren($children, $level + 1, $options)
                    . $indent . "  </dl>\n";
            }

            $html .= $indent . "</li>\n";
        }

        return $html;
    }

    private function renderChildren(array $nodes, int $level, array $options): string
    {
        $html       = '';
        $indent     = str_repeat('  ', $level);
        $escape     = (bool) $options['escape'];
        $pk         = $this->fields->pk;
        $titleField = $this->fields->title;

        foreach ($nodes as $node) {
            $id       = $node[$pk] ?? '';
            $title    = (string) ($node[$titleField] ?? '');
            $children = $node['__children'] ?? [];

            $html .= $indent . '<dd';
            if ($this->isFlagged($id, $options['selected'])) {
                $html .= ' class="layui-this"';
            }
            $html .= '><a href="' . $this->escape($this->nodeHref($node, $options), $escape) . '">'
                . $this->escape($title, $escape) . "</a></dd>\n";

            if ($children) {
                $html .= $this->renderChildren($children, $level, $options);
            }
        }

        return $html;
    }
}
