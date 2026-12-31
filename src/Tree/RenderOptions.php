<?php

declare(strict_types=1);

namespace Initearth\ThinkLayuiHelper\Tree;

use Closure;
use InvalidArgumentException;

/**
 * menu / nav HTML 渲染选项
 */
final readonly class RenderOptions
{
    /** @param Closure(array):string|string $href */
    public function __construct(
        public ?string $id = null,
        public ?string $filter = null,
        public string $class = '',
        public Closure|string $href = 'javascript:;',
        public int|string|array|null $selected = null,
        public bool|int|string|array $expanded = false,
        public bool $tree = false,
        public bool $side = false,
        public bool $accordion = false,
    ) {
    }

    public static function fromArray(array $options = []): self
    {
        $known = ['id', 'filter', 'class', 'href', 'selected', 'expanded', 'tree', 'side', 'accordion'];
        $unknown = array_diff(array_keys($options), $known);
        if ($unknown !== []) {
            throw new InvalidArgumentException('Unknown render option(s): ' . implode(', ', $unknown));
        }

        return new self(
            id: array_key_exists('id', $options) && $options['id'] !== null ? (string) $options['id'] : null,
            filter: array_key_exists('filter', $options) && $options['filter'] !== null ? (string) $options['filter'] : null,
            class: (string) ($options['class'] ?? ''),
            href: $options['href'] ?? 'javascript:;',
            selected: $options['selected'] ?? null,
            expanded: $options['expanded'] ?? false,
            tree: (bool) ($options['tree'] ?? false),
            side: (bool) ($options['side'] ?? false),
            accordion: (bool) ($options['accordion'] ?? false),
        );
    }
}
