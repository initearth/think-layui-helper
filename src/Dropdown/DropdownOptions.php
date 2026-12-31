<?php

declare(strict_types=1);

namespace Initearth\ThinkLayuiHelper\Dropdown;

use Initearth\ThinkLayuiHelper\Config\ComponentConfig;
use Initearth\ThinkLayuiHelper\Support\Arr;
use Initearth\ThinkLayuiHelper\Support\Values;
use InvalidArgumentException;

/**
 * Layui 2 dropdown.render 只读选项
 */
final readonly class DropdownOptions
{
    public const ALIGN = ['left', 'center', 'right'];
    public const CUSTOM_NAME_KEYS = ['id', 'title', 'children', 'type', 'href', 'target', 'disabled', 'templet'];

    /** @param list<array<string, mixed>> $data @param list<string> $disabledIds @param array<string, string> $customName */
    public function __construct(
        public ?string $elem = null,
        public ?string $elemJs = null,
        public array $data = [],
        public ?string $id = null,
        public string $trigger = 'click',
        public bool $closeOnClick = true,
        public bool $show = false,
        public string $align = 'left',
        public bool $isAllowSpread = true,
        public bool $isSpreadItem = true,
        public bool $accordion = false,
        public int|array|null $delay = [200, 300],
        public ?string $className = null,
        public ?string $style = null,
        public int|float|array $shade = 0,
        public ?string $templet = null,
        public ?string $templetJs = null,
        public ?string $content = null,
        public string $clickScope = '',
        public array $customName = [],
        public ?string $ready = null,
        public ?string $click = null,
        public ?string $close = null,
        public ?string $onClickOutside = null,
        public array $disabledIds = [],
    ) {
        if ($elem !== null && $elemJs !== null) {
            throw new InvalidArgumentException('dropdown elem and elemJs cannot be combined.');
        }
        if ($templet !== null && $templetJs !== null) {
            throw new InvalidArgumentException('dropdown templet and templetJs cannot be combined.');
        }
        if ($id !== null && preg_match('/^[A-Za-z_][A-Za-z0-9_-]*$/', $id) !== 1) {
            throw new InvalidArgumentException('dropdown id must be a valid identifier.');
        }
        if (preg_match('/^[A-Za-z][A-Za-z0-9]*$/', $trigger) !== 1) {
            throw new InvalidArgumentException('dropdown trigger must be a valid event name.');
        }
        if (!in_array($align, self::ALIGN, true)) {
            throw new InvalidArgumentException('dropdown align must be left, center or right.');
        }
        if (!in_array($clickScope, ['', 'all'], true)) {
            throw new InvalidArgumentException('dropdown clickScope must be empty or all.');
        }
        if ($delay !== null) {
            self::assertDelay($delay);
        }
        self::assertShade($shade);
        Arr::assertKnownKeys($customName, self::CUSTOM_NAME_KEYS, 'dropdown customName');
        foreach ($customName as $key => $value) {
            if (!is_string($value) || preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/', $value) !== 1) {
                throw new InvalidArgumentException("dropdown customName.{$key} must be a valid field name.");
            }
        }
        foreach (['ready' => $ready, 'click' => $click, 'close' => $close,
            'onClickOutside' => $onClickOutside, 'templetJs' => $templetJs] as $key => $expression) {
            if ($expression !== null) {
                self::assertJsExpression($expression, "dropdown {$key}");
            }
        }
    }

    public static function fromArray(array $options = []): self
    {
        Arr::assertKnownKeys($options, [
            'elem', 'elemJs', 'data', 'id', 'trigger', 'closeOnClick', 'show', 'align',
            'isAllowSpread', 'isSpreadItem', 'accordion', 'delay', 'className', 'style',
            'shade', 'templet', 'templetJs', 'content', 'clickScope', 'customName',
            'ready', 'click', 'close', 'onClickOutside', 'disabledIds',
        ], 'dropdown option');

        $data = $options['data'] ?? [];
        if (!is_array($data) || !array_is_list($data)) {
            throw new InvalidArgumentException('dropdown option data must be a list.');
        }

        $delay = $options['delay'] ?? [200, 300];
        if ($delay !== null) {
            if (is_int($delay)) {
                if ($delay < 0) {
                    throw new InvalidArgumentException('dropdown option delay must be >= 0.');
                }
            } elseif (is_array($delay) && array_is_list($delay) && count($delay) === 2) {
                foreach ($delay as $value) {
                    Values::int($value, 'dropdown option delay item');
                    if ($value < 0) {
                        throw new InvalidArgumentException('dropdown option delay items must be >= 0.');
                    }
                }
            } else {
                throw new InvalidArgumentException('dropdown option delay must be a non-negative int or a list of two non-negative ints.');
            }
        }

        $shade = $options['shade'] ?? 0;
        if (is_array($shade)) {
            if (!array_is_list($shade) || count($shade) !== 2) {
                throw new InvalidArgumentException('dropdown option shade array must contain [opacity, color].');
            }
            self::assertOpacity($shade[0]);
            Values::string($shade[1], 'dropdown option shade color');
        } else {
            self::assertOpacity($shade);
        }

        $customName = $options['customName'] ?? [];
        if (!is_array($customName)) {
            throw new InvalidArgumentException('dropdown option customName must be an array.');
        }

        $disabledIds = Values::idList($options['disabledIds'] ?? [], 'dropdown option disabledIds');

        return new self(
            elem: Values::string($options['elem'] ?? null, 'dropdown option elem', true),
            elemJs: Values::string($options['elemJs'] ?? null, 'dropdown option elemJs', true),
            data: DropdownItems::normalize($data, $disabledIds),
            id: Values::string($options['id'] ?? null, 'dropdown option id', true),
            trigger: Values::string($options['trigger'] ?? 'click', 'dropdown option trigger'),
            closeOnClick: Values::bool($options['closeOnClick'] ?? true, 'dropdown option closeOnClick'),
            show: Values::bool($options['show'] ?? false, 'dropdown option show'),
            align: Values::string($options['align'] ?? 'left', 'dropdown option align'),
            isAllowSpread: Values::bool($options['isAllowSpread'] ?? true, 'dropdown option isAllowSpread'),
            isSpreadItem: Values::bool($options['isSpreadItem'] ?? true, 'dropdown option isSpreadItem'),
            accordion: Values::bool($options['accordion'] ?? false, 'dropdown option accordion'),
            delay: $delay,
            className: Values::string($options['className'] ?? null, 'dropdown option className', true),
            style: Values::string($options['style'] ?? null, 'dropdown option style', true),
            shade: $shade,
            templet: Values::string($options['templet'] ?? null, 'dropdown option templet', true),
            templetJs: Values::string($options['templetJs'] ?? null, 'dropdown option templetJs', true),
            content: Values::string($options['content'] ?? null, 'dropdown option content', true),
            clickScope: Values::string($options['clickScope'] ?? '', 'dropdown option clickScope'),
            customName: $customName,
            ready: Values::string($options['ready'] ?? null, 'dropdown option ready', true),
            click: Values::string($options['click'] ?? null, 'dropdown option click', true),
            close: Values::string($options['close'] ?? null, 'dropdown option close', true),
            onClickOutside: Values::string($options['onClickOutside'] ?? null, 'dropdown option onClickOutside', true),
            disabledIds: $disabledIds,
        );
    }

    public static function fromApp(array $options = []): self
    {
        return self::fromArray(ComponentConfig::section('layui_dropdown', $options));
    }

    private static function assertDelay(int|array $delay): void
    {
        if (is_int($delay)) {
            if ($delay < 0) {
                throw new InvalidArgumentException('dropdown delay must be >= 0.');
            }

            return;
        }
        if (!array_is_list($delay) || count($delay) !== 2) {
            throw new InvalidArgumentException('dropdown delay array must contain exactly two non-negative integers.');
        }
        foreach ($delay as $value) {
            Values::int($value, 'dropdown delay item');
            if ($value < 0) {
                throw new InvalidArgumentException('dropdown delay items must be >= 0.');
            }
        }
    }

    private static function assertShade(int|float|array $shade): void
    {
        if (is_array($shade)) {
            if (!array_is_list($shade) || count($shade) !== 2) {
                throw new InvalidArgumentException('dropdown shade array must contain [opacity, color].');
            }
            self::assertOpacity($shade[0]);
            Values::string($shade[1], 'dropdown shade color');

            return;
        }
        self::assertOpacity($shade);
    }

    private static function assertOpacity(int|float $value): void
    {
        if (!is_int($value) && !is_float($value)) {
            throw new InvalidArgumentException('dropdown shade opacity must be a number between 0 and 1.');
        }
        if ($value < 0 || $value > 1) {
            throw new InvalidArgumentException('dropdown shade opacity must be between 0 and 1.');
        }
    }

    public static function assertJsExpression(string $expression, string $label): void
    {
        if (preg_match('/^(function\b|\([^)]*\)\s*=>|[A-Za-z_$][A-Za-z0-9_$]*\s*=>)/', $expression) !== 1) {
            throw new InvalidArgumentException("{$label} must be a JavaScript function expression.");
        }
    }
}
