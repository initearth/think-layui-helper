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
            . $this->renderItems($nodes, $childrenKey, $options)
            . "</ul>\n";
    }

    /** @param list<array> $nodes */
    private function renderItems(array $nodes, string $childrenKey, RenderOptions $options): string
    {
        $html       = '';
        $idField    = $this->config->id;
        $titleField = $this->config->title;
        $stack      = [['nodes' => $nodes, 'pos' => 0, 'level' => 1, 'mode' => 'li', 'close' => '']];

        while ($stack !== []) {
            $top = count($stack) - 1;
            if ($stack[$top]['pos'] >= count($stack[$top]['nodes'])) {
                $html .= $stack[$top]['close'];
                array_pop($stack);
                continue;
            }

            $pos      = $stack[$top]['pos']++;
            $frame    = $stack[$top];
            $node     = $frame['nodes'][$pos];
            $indent   = str_repeat('  ', $frame['level']);
            $id       = $node[$idField] ?? '';
            $title    = (string) ($node[$titleField] ?? '');
            $children = $node[$childrenKey] ?? [];
            $disabled = !empty($node['disabled']);
            $href     = $this->hrefFor($node, $options, $disabled);

            if ($frame['mode'] === 'li') {
                $classes = $this->classes($id, $node, $options, $children !== [], 'layui-nav-item');
                $html .= $indent . '<li class="' . implode(' ', $classes) . "\">\n";
                $html .= $indent . '  <a href="' . $this->e($href) . '">' . $this->e($title) . "</a>\n";

                if ($children !== []) {
                    $html .= $indent . "  <dl class=\"layui-nav-child\">\n";
                    $stack[] = [
                        'nodes' => $children,
                        'pos'   => 0,
                        'level' => $frame['level'] + 1,
                        'mode'  => 'dd',
                        'close' => $indent . "  </dl>\n" . $indent . "</li>\n",
                    ];
                } else {
                    $html .= $indent . "</li>\n";
                }
                continue;
            }

            $classes = $this->classes($id, $node, $options, false);
            $html .= $indent . '<dd';
            if ($classes !== []) {
                $html .= ' class="' . implode(' ', $classes) . '"';
            }
            $html .= '><a href="' . $this->e($href) . '">' . $this->e($title) . "</a></dd>\n";

            if ($children !== []) {
                $stack[] = [
                    'nodes' => $children,
                    'pos'   => 0,
                    'level' => $frame['level'],
                    'mode'  => 'dd',
                    'close' => '',
                ];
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
