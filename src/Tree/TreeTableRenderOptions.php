<?php

declare(strict_types=1);

namespace Initearth\ThinkLayuiHelper\Tree;

use Initearth\ThinkLayuiHelper\Support\Arr;
use Initearth\ThinkLayuiHelper\Support\Html;
use Initearth\ThinkLayuiHelper\Support\Values;
use InvalidArgumentException;

/**
 * Layui 2 treeTable.render 只读选项
 */
final readonly class TreeTableRenderOptions
{
    public const TREE_KEYS = [
        'isSimpleData', 'rootPid', 'cascade', 'expandAllDefault', 'showIcon',
        'icon', 'iconClose', 'iconOpen', 'iconLeaf', 'showFlexIconIfNotParent',
        'dblClickExpand', 'flexIconClose', 'flexIconOpen', 'async',
        'beforeExpand', 'onExpand',
    ];
    public const CASCADE = ['all', 'parent', 'children', 'none'];
    public const ASYNC_KEYS = ['enable', 'url', 'type', 'contentType', 'headers', 'where', 'autoParam', 'format'];

    /** @param list<array<string, mixed>> $cols @param list<int> $limits @param array<string, mixed> $tree */
    public function __construct(
        public string $elem = 'layui-tree-table',
        public ?string $id = null,
        public array $cols = [],
        public int|string|null $height = null,
        public bool $page = true,
        public int $limit = 10,
        public array $limits = [10, 20, 30, 40, 50],
        public int $cellMinWidth = 80,
        public ?string $title = null,
        public ?string $skin = null,
        public ?string $size = null,
        public bool $even = true,
        public string $mode = 'flat',
        public string $class = '',
        public ?string $style = null,
        public array $tree = [],
    ) {
        if (preg_match('/^[A-Za-z][A-Za-z0-9_-]*$/', $this->elem) !== 1) {
            throw new InvalidArgumentException('treeTable render elem must be a valid container id.');
        }
        if ($id !== null && preg_match('/^[A-Za-z][A-Za-z0-9_-]*$/', $id) !== 1) {
            throw new InvalidArgumentException('treeTable render id must be a valid identifier.');
        }
        if ($height !== null && !(is_int($height) || is_string($height))) {
            throw new InvalidArgumentException('treeTable render height must be an int or string.');
        }
        if ($limit < 1 || $cellMinWidth < 1) {
            throw new InvalidArgumentException('treeTable render limit and cellMinWidth must be >= 1.');
        }
        if ($limits === [] || !array_is_list($limits)) {
            throw new InvalidArgumentException('treeTable render limits must be a non-empty list of positive integers.');
        }
        foreach ($limits as $value) {
            if (!is_int($value) || $value < 1) {
                throw new InvalidArgumentException('treeTable render limits must contain only positive integers.');
            }
        }
        if ($size !== null && !in_array($size, ['sm', 'lg'], true)) {
            throw new InvalidArgumentException('treeTable render size must be sm, lg or null.');
        }
        if (!in_array($mode, ['flat', 'nested'], true)) {
            throw new InvalidArgumentException('treeTable render mode must be flat or nested.');
        }
        Arr::assertKnownKeys($tree, self::TREE_KEYS, 'treeTable render tree');
        foreach (['isSimpleData', 'expandAllDefault', 'showIcon', 'showFlexIconIfNotParent', 'dblClickExpand'] as $key) {
            if (array_key_exists($key, $tree)) {
                Values::bool($tree[$key], "treeTable render tree.{$key}");
            }
        }
        if (array_key_exists('cascade', $tree) && !in_array($tree['cascade'], self::CASCADE, true)) {
            throw new InvalidArgumentException('treeTable render tree.cascade is invalid.');
        }
        if (array_key_exists('rootPid', $tree) && !($tree['rootPid'] === null
            || (is_int($tree['rootPid']) || (is_string($tree['rootPid']) && $tree['rootPid'] !== '')))) {
            throw new InvalidArgumentException('treeTable render tree.rootPid is invalid.');
        }
        if (array_key_exists('async', $tree)) {
            if (!is_array($tree['async'])) {
                throw new InvalidArgumentException('treeTable render tree.async must be an array.');
            }
            Arr::assertKnownKeys($tree['async'], self::ASYNC_KEYS, 'treeTable render tree.async');
            if (array_key_exists('enable', $tree['async'])) {
                Values::bool($tree['async']['enable'], 'treeTable render tree.async.enable');
            }
            foreach (['url', 'type', 'contentType'] as $key) {
                if (array_key_exists($key, $tree['async'])) {
                    Values::string($tree['async'][$key], "treeTable render tree.async.{$key}");
                }
            }
        }
    }

    public static function fromArray(array $options = []): self
    {
        Arr::assertKnownKeys($options, [
            'elem', 'id', 'cols', 'height', 'page', 'limit', 'limits', 'cellMinWidth',
            'title', 'skin', 'size', 'even', 'mode', 'class', 'style', 'tree',
        ], 'treeTable render option');

        $tree = $options['tree'] ?? [];
        if (!is_array($tree)) {
            throw new InvalidArgumentException('treeTable render option tree must be an array.');
        }
        $tree = self::callbacks($tree);

        return new self(
            elem: ltrim(Values::string($options['elem'] ?? 'layui-tree-table', 'treeTable render option elem'), '#'),
            id: Values::string($options['id'] ?? null, 'treeTable render option id', true),
            cols: self::cols($options['cols'] ?? []),
            height: $options['height'] ?? null,
            page: Values::bool($options['page'] ?? true, 'treeTable render option page'),
            limit: Values::int($options['limit'] ?? 10, 'treeTable render option limit'),
            limits: $options['limits'] ?? [10, 20, 30, 40, 50],
            cellMinWidth: Values::int($options['cellMinWidth'] ?? 80, 'treeTable render option cellMinWidth'),
            title: Values::string($options['title'] ?? null, 'treeTable render option title', true),
            skin: Values::string($options['skin'] ?? null, 'treeTable render option skin', true),
            size: Values::string($options['size'] ?? null, 'treeTable render option size', true),
            even: Values::bool($options['even'] ?? true, 'treeTable render option even'),
            mode: Values::string($options['mode'] ?? 'flat', 'treeTable render option mode'),
            class: Values::string($options['class'] ?? '', 'treeTable render option class'),
            style: Values::string($options['style'] ?? null, 'treeTable render option style', true),
            tree: $tree,
        );
    }

    /** @return list<array<string, mixed>> */
    private static function cols(mixed $value): array
    {
        if (!is_array($value) || !array_is_list($value)) {
            throw new InvalidArgumentException('treeTable render option cols must be a list.');
        }

        return $value;
    }

    /** @param array<string, mixed> $tree @return array<string, mixed> */
    private static function callbacks(array $tree): array
    {
        foreach (['beforeExpand', 'onExpand'] as $key) {
            if (isset($tree[$key])) {
                $expression = Values::string($tree[$key], "treeTable render tree.{$key}");
                Html::assertJsExpression($expression, "treeTable render tree.{$key}");
                $tree[$key] = Html::jsPlaceholder($expression, TreeTableRenderer::JS_PREFIX);
            }
        }
        if (isset($tree['async']['format'])) {
            $expression = Values::string($tree['async']['format'], 'treeTable render tree.async.format');
            Html::assertJsExpression($expression, 'treeTable render tree.async.format');
            $tree['async']['format'] = Html::jsPlaceholder($expression, TreeTableRenderer::JS_PREFIX);
        }

        return $tree;
    }
}
