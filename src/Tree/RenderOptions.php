<?php

declare(strict_types=1);

namespace Initearth\ThinkLayuiHelper\Tree;

use Closure;
use Initearth\ThinkLayuiHelper\Config\ComponentConfig;
use Initearth\ThinkLayuiHelper\Support\Arr;
use Initearth\ThinkLayuiHelper\Support\Values;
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
        Arr::assertKnownKeys(
            $options,
            ['id', 'filter', 'class', 'href', 'selected', 'expanded', 'tree', 'side', 'accordion'],
            'render option'
        );

        $href = $options['href'] ?? 'javascript:;';
        if (!is_string($href) && !$href instanceof Closure) {
            throw new InvalidArgumentException('Render option href must be a string or a Closure.');
        }

        $expanded = $options['expanded'] ?? false;
        if (is_bool($expanded)) {
            $expanded = Values::bool($expanded, 'Render option expanded');
        } else {
            $expanded = Values::idOrList($expanded, 'Render option expanded');
        }

        return new self(
            id: Values::string($options['id'] ?? null, 'Render option id', true),
            filter: Values::string($options['filter'] ?? null, 'Render option filter', true),
            class: Values::string($options['class'] ?? '', 'Render option class') ?? '',
            href: $href,
            selected: Values::idOrList($options['selected'] ?? null, 'Render option selected'),
            expanded: $expanded,
            tree: Values::bool($options['tree'] ?? false, 'Render option tree'),
            side: Values::bool($options['side'] ?? false, 'Render option side'),
            accordion: Values::bool($options['accordion'] ?? false, 'Render option accordion'),
        );
    }

    /** 读取指定组件配置段（layui_menu / layui_nav），调用时选项优先 */
    public static function fromApp(string $component, array $options = []): self
    {
        return self::fromArray(ComponentConfig::section($component, $options));
    }
}
