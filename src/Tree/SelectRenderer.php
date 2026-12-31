<?php

declare(strict_types=1);

namespace Initearth\ThinkLayuiHelper\Tree;

use JsonException;

/**
 * Layui 2 form select HTML 渲染器
 *
 * 父节点渲染为 optgroup，其直接子节点（及更深层后代）渲染为 option；
 * HTML 不支持嵌套 optgroup，因此更深层节点会平铺到所属分组中。
 */
final class SelectRenderer extends HtmlRenderer
{
    /** @param list<array> $nodes @throws JsonException */
    public function render(array $nodes, string $childrenKey, SelectOptions $options = new SelectOptions()): string
    {
        $html = '<select' . $this->attributes($options) . ">\n";

        if ($options->placeholder !== '') {
            $html .= '  <option value="">' . $this->e($options->placeholder) . "</option>\n";
        }
        $html .= $this->renderNodes($nodes, $childrenKey, $options);

        return $html . "</select>\n";
    }

    /** @throws JsonException */
    private function attributes(SelectOptions $options): string
    {
        $attrs = [];
        foreach ([
            'name'                => $options->name,
            'id'                  => $options->id,
            'class'               => $options->class,
            'lay-filter'          => $options->filter,
            'lay-verify'          => $options->verify,
            'lay-reqtext'         => $options->reqtext,
            'lay-append-to'       => $options->appendTo,
            'lay-append-position' => $options->appendPosition,
        ] as $name => $value) {
            if ($value !== null && $value !== '') {
                $attrs[] = $name . '="' . $this->e($value) . '"';
            }
        }

        if ($options->search !== false) {
            $value = is_array($options->search)
                ? json_encode($options->search, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
                : '';
            $attrs[] = 'lay-search="' . $this->e($value) . '"';
        }
        if ($options->creatable) {
            $attrs[] = 'lay-creatable=""';
        }
        if ($options->disabled) {
            $attrs[] = 'disabled';
        }

        return $attrs === [] ? '' : ' ' . implode(' ', $attrs);
    }

    /** @param list<array> $nodes */
    private function renderNodes(array $nodes, string $childrenKey, SelectOptions $options): string
    {
        $html       = '';
        $valueField = $options->valueField ?? $this->config->id;
        $titleField = $this->config->title;
        $stack      = [['nodes' => $nodes, 'pos' => 0, 'level' => 1, 'inGroup' => false, 'close' => '']];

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
            $value    = (string) ($node[$valueField] ?? '');
            $title    = (string) ($node[$titleField] ?? '');
            $children = $node[$childrenKey] ?? [];

            if ($children !== [] && !$frame['inGroup']) {
                if ($options->groupSelectable) {
                    $html .= $this->option($indent, $value, $title, $node, $options);
                }
                $html .= $indent . '<optgroup label="' . $this->e($title) . '"'
                    . (!empty($node['disabled']) ? ' disabled' : '') . ">\n";
                $stack[] = [
                    'nodes'   => $children,
                    'pos'     => 0,
                    'level'   => $frame['level'] + 1,
                    'inGroup' => true,
                    'close'   => $indent . "</optgroup>\n",
                ];
                continue;
            }

            if ($children !== []) {
                if ($options->groupSelectable) {
                    $html .= $this->option($indent, $value, $title, $node, $options);
                }
                $stack[] = [
                    'nodes'   => $children,
                    'pos'     => 0,
                    'level'   => $frame['level'],
                    'inGroup' => true,
                    'close'   => '',
                ];
                continue;
            }

            $html .= $this->option($indent, $value, $title, $node, $options);
        }

        return $html;
    }

    private function option(string $indent, string $value, string $title, array $node, SelectOptions $options): string
    {
        $attrs = ' value="' . $this->e($value) . '"';
        if ($this->matches($value, $options->selected) || !empty($node['selected']) || !empty($node['checked'])) {
            $attrs .= ' selected';
        }
        if ($this->matches($value, $options->disabledOptions) || !empty($node['disabled'])) {
            $attrs .= ' disabled';
        }

        return $indent . '<option' . $attrs . '>' . $this->e($title) . "</option>\n";
    }
}
