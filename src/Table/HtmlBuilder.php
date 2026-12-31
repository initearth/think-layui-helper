<?php

declare(strict_types=1);

namespace Initearth\ThinkLayuiHelper\Table;

use Initearth\ThinkLayuiHelper\Support\Arr;
use Initearth\ThinkLayuiHelper\Support\Html;
use Initearth\ThinkLayuiHelper\Support\Values;
use InvalidArgumentException;

/**
 * Layui 2 table 的 HTML 结构生成：方法配置容器、lay-options 模板渲染与 text/html 模板
 */
final class HtmlBuilder
{
    /** @param array<string, mixed> $options @return array<string, mixed> */
    public static function parse(array $options = []): array
    {
        Arr::assertKnownKeys($options, ['elem', 'filter', 'class', 'style', 'columns', 'url', 'templates'], 'table html option');

        $columns = $options['columns'] ?? [];
        if (!is_array($columns) || !array_is_list($columns)) {
            throw new InvalidArgumentException('table html option columns must be a list.');
        }
        $templates = $options['templates'] ?? [];
        if (!is_array($templates)) {
            throw new InvalidArgumentException('table html option templates must be an array.');
        }
        foreach ($templates as $id => $body) {
            if (!(is_int($id) || (is_string($id) && $id !== '')) || !is_string($body)) {
                throw new InvalidArgumentException('table html templates must map non-empty ids to HTML strings.');
            }
        }

        return [
            'elem'      => ltrim(Values::string($options['elem'] ?? 'layui-table', 'table html option elem'), '#'),
            'filter'    => Values::string($options['filter'] ?? null, 'table html option filter', true),
            'class'     => Values::string($options['class'] ?? '', 'table html option class'),
            'style'     => Values::string($options['style'] ?? null, 'table html option style', true),
            'columns'   => ColumnBuilder::normalizeRow($columns),
            'url'       => Values::string($options['url'] ?? null, 'table html option url', true),
            'templates' => $templates,
        ];
    }

    /** @param array<string, mixed> $options */
    public static function html(array $options = []): string
    {
        $parsed = self::parse($options);
        $class  = $parsed['columns'] !== []
            ? 'layui-table' . ($parsed['class'] !== '' ? ' ' . $parsed['class'] : '')
            : $parsed['class'];

        $html = '<table id="' . Html::escape($parsed['elem']) . '"';
        if ($class !== '') {
            $html .= ' class="' . Html::escape($class) . '"';
        }
        if ($parsed['filter'] !== null && $parsed['filter'] !== '') {
            $html .= ' lay-filter="' . Html::escape($parsed['filter']) . '"';
        }
        if ($parsed['style'] !== null) {
            $html .= ' style="' . Html::escape($parsed['style']) . '"';
        }
        if ($parsed['columns'] !== [] && $parsed['url'] !== null) {
            $html .= " lay-options='" . Html::jsonAttribute(['url' => $parsed['url']]) . "'";
        }
        $html .= '>';

        if ($parsed['columns'] !== []) {
            $html .= "\n  <thead>\n    <tr>\n";
            foreach ($parsed['columns'] as $column) {
                $title = isset($column['title']) && is_string($column['title']) ? $column['title'] : '';
                $html .= "      <th lay-options='" . Html::jsonAttribute($column) . "'>"
                    . Html::escape($title) . "</th>\n";
            }
            $html .= "    </tr>\n  </thead>\n";
        }
        $html .= "</table>\n";

        foreach ($parsed['templates'] as $id => $body) {
            $html .= '<script type="text/html" id="' . Html::escape((string) $id) . '">' . $body . "</script>\n";
        }

        return $html;
    }
}
