<?php

declare(strict_types=1);

namespace Initearth\ThinkLayuiHelper\Tree;

use Initearth\ThinkLayuiHelper\Support\Arr;
use Initearth\ThinkLayuiHelper\Support\Html;
use Initearth\ThinkLayuiHelper\Support\Values;
use InvalidArgumentException;

/**
 * Layui 2 tree.render 组件级只读选项
 */
final readonly class TreeRenderOptions
{
    public const EDIT_ACTIONS = ['add', 'update', 'del'];
    public const CUSTOM_NAME_KEYS = ['id', 'title', 'children'];
    public const TEXT_KEYS = ['defaultNodeName', 'none'];

    /** @param bool|list<string> $edit @param array<string, string> $customName @param array<string, string> $text */
    public function __construct(
        public string $elem = 'layui-tree',
        public ?string $id = null,
        public bool $showCheckbox = false,
        public bool|array $edit = false,
        public bool $accordion = false,
        public bool $onlyIconControl = false,
        public bool $isJump = false,
        public bool $showLine = true,
        public array $customName = [],
        public array $text = [],
        public string $class = '',
        public ?string $style = null,
        public ?string $click = null,
        public ?string $oncheck = null,
        public ?string $operate = null,
    ) {
        if (preg_match('/^[A-Za-z][A-Za-z0-9_-]*$/', $this->elem) !== 1) {
            throw new InvalidArgumentException('tree render elem must be a valid container id.');
        }
        if ($id !== null && preg_match('/^[A-Za-z][A-Za-z0-9_-]*$/', $id) !== 1) {
            throw new InvalidArgumentException('tree render id must be a valid identifier.');
        }
        if (is_array($edit)) {
            Arr::assertKnownKeys(array_fill_keys($edit, true), self::EDIT_ACTIONS, 'tree render edit');
        }
        Arr::assertKnownKeys($customName, self::CUSTOM_NAME_KEYS, 'tree render customName');
        foreach ($customName as $key => $value) {
            if (!is_string($value) || preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/', $value) !== 1) {
                throw new InvalidArgumentException("tree render customName.{$key} must be a valid field name.");
            }
        }
        Arr::assertKnownKeys($text, self::TEXT_KEYS, 'tree render text');
        foreach ($text as $value) {
            Values::string($value, 'tree render text value');
        }
        foreach (['click' => $click, 'oncheck' => $oncheck, 'operate' => $operate] as $key => $expression) {
            if ($expression !== null) {
                Html::assertJsExpression($expression, "tree render {$key}");
            }
        }
    }

    public static function fromArray(array $options = []): self
    {
        Arr::assertKnownKeys($options, [
            'elem', 'id', 'showCheckbox', 'edit', 'accordion', 'onlyIconControl',
            'isJump', 'showLine', 'customName', 'text', 'class', 'style',
            'click', 'oncheck', 'operate',
        ], 'tree render option');

        $elem = Values::string($options['elem'] ?? 'layui-tree', 'tree render option elem');
        $edit = $options['edit'] ?? false;
        if (is_array($edit)) {
            if (!array_is_list($edit)) {
                throw new InvalidArgumentException('tree render option edit must be a boolean or a list of actions.');
            }
            foreach ($edit as $action) {
                Values::string($action, 'tree render edit action');
            }
        } else {
            $edit = Values::bool($edit, 'tree render option edit');
        }

        $customName = $options['customName'] ?? [];
        $text       = $options['text'] ?? [];
        if (!is_array($customName) || !is_array($text)) {
            throw new InvalidArgumentException('tree render option customName and text must be arrays.');
        }

        return new self(
            elem: ltrim($elem, '#'),
            id: Values::string($options['id'] ?? null, 'tree render option id', true),
            showCheckbox: Values::bool($options['showCheckbox'] ?? false, 'tree render option showCheckbox'),
            edit: $edit,
            accordion: Values::bool($options['accordion'] ?? false, 'tree render option accordion'),
            onlyIconControl: Values::bool($options['onlyIconControl'] ?? false, 'tree render option onlyIconControl'),
            isJump: Values::bool($options['isJump'] ?? false, 'tree render option isJump'),
            showLine: Values::bool($options['showLine'] ?? true, 'tree render option showLine'),
            customName: $customName,
            text: $text,
            class: Values::string($options['class'] ?? '', 'tree render option class'),
            style: Values::string($options['style'] ?? null, 'tree render option style', true),
            click: Values::string($options['click'] ?? null, 'tree render option click', true),
            oncheck: Values::string($options['oncheck'] ?? null, 'tree render option oncheck', true),
            operate: Values::string($options['operate'] ?? null, 'tree render option operate', true),
        );
    }
}
