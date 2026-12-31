<?php

declare(strict_types=1);

namespace Initearth\ThinkLayuiHelper\Tree;

/**
 * Layui nav 组件 HTML 渲染器（Layui nav 仅支持两级，更深层节点平铺到第二级）
 */
final class NavRenderer extends HtmlRenderer
{
    /** @param list<array> $nodes */
    public function render(array $nodes, string $childrenKey, RenderOptions $options = new RenderOptions()): string
    {
        $class = 'layui-nav';
        if ($options->tree) {
            $class .= ' layui-nav-tree';
        }
        if ($options->side) {
            $class .= ' layui-nav-side';
        }

        return '<ul ' . $this->containerAttributes(
            $class . ' ' . $options->class,
            $options,
            $options->accordion
        ) . ">\n"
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
            $id       = $node[$idField] ?? '';
            $title    = (string) ($node[$titleField] ?? '');
            $children = $node[$childrenKey] ?? [];
            $classes  = ['layui-nav-item'];

            $classes  = $this->classes($id, $node, $options, $children !== [], 'layui-nav-item');
            $disabled = !empty($node['disabled']);

            $href = $this->hrefFor($node, $options, $disabled);
            $html .= $indent . '<li class="' . implode(' ', $classes) . "\">\n";
            $html .= $indent . '  <a href="' . $this->e($href) . '">'
                . $this->e($title) . "</a>\n";

            if ($children !== []) {
                $html .= $indent . "  <dl class=\"layui-nav-child\">\n"
                    . $this->renderChildren($children, $childrenKey, $options, $level + 1)
                    . $indent . "  </dl>\n";
            }

            $html .= $indent . "</li>\n";
        }

        return $html;
    }

    private function renderChildren(array $nodes, string $childrenKey, RenderOptions $options, int $level): string
    {
        $html       = '';
        $indent     = str_repeat('  ', $level);
        $idField    = $this->config->id;
        $titleField = $this->config->title;

        foreach ($nodes as $node) {
            $id       = $node[$idField] ?? '';
            $title    = (string) ($node[$titleField] ?? '');
            $children = $node[$childrenKey] ?? [];

            $disabled = !empty($node['disabled']);
            $classes  = $this->classes($id, $node, $options, false);

            $href = $this->hrefFor($node, $options, $disabled);
            $html .= $indent . '<dd';
            if ($classes !== []) {
                $html .= ' class="' . implode(' ', $classes) . '"';
            }
            $html .= '><a href="' . $this->e($href) . '">'
                . $this->e($title) . "</a></dd>\n";

            if ($children !== []) {
                $html .= $this->renderChildren($children, $childrenKey, $options, $level);
            }
        }

        return $html;
    }

    /** @return list<string> */
    private function classes(
        int|string $id,
        array $node,
        RenderOptions $options,
        bool $hasChildren,
        string $base = '',
    ): array {
        $classes  = $base === '' ? [] : [$base];
        $disabled = !empty($node['disabled']);

        if ($this->matches($id, $options->selected) || !empty($node['checked'])) {
            $classes[] = 'layui-this';
        }
        if ($disabled) {
            $classes[] = 'layui-disabled';
        }
        if ($hasChildren && $this->matches($id, $options->expanded)) {
            $classes[] = 'layui-nav-itemed';
        }

        return $classes;
    }
}
