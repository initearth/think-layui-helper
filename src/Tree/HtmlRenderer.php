<?php

declare(strict_types=1);

namespace Initearth\ThinkLayuiHelper\Tree;

use Initearth\ThinkLayuiHelper\Config\TreeConfig;
use Initearth\ThinkLayuiHelper\Support\Html;

/**
 * menu / nav HTML 渲染公共能力
 */
abstract class HtmlRenderer
{
    public function __construct(protected readonly TreeConfig $config)
    {
    }

    protected function containerAttributes(string $class, RenderOptions $options, bool $accordion = false): string
    {
        $attrs = ['class="' . Html::escape(trim($class)) . '"'];

        if ($options->id !== null && $options->id !== '') {
            $attrs[] = 'id="' . Html::escape($options->id) . '"';
        }
        if ($options->filter !== null && $options->filter !== '') {
            $attrs[] = 'lay-filter="' . Html::escape($options->filter) . '"';
        }
        if ($accordion) {
            $attrs[] = 'lay-accordion';
        }

        return implode(' ', $attrs);
    }

    protected function hrefFor(array $node, RenderOptions $options): string
    {
        $href = $node['href'] ?? null;
        if (is_string($href) && $href !== '') {
            return $href;
        }

        return $options->href instanceof \Closure
            ? (string) ($options->href)($node)
            : $options->href;
    }

    protected function matches(int|string $id, bool|int|string|array|null $flag): bool
    {
        if (is_bool($flag)) {
            return $flag;
        }
        if (is_array($flag)) {
            foreach ($flag as $item) {
                if ((string) $item === (string) $id) {
                    return true;
                }
            }
            return false;
        }

        return $flag !== null && (string) $flag === (string) $id;
    }

    protected function e(string $value): string
    {
        return Html::escape($value);
    }
}
