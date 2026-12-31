<?php

declare(strict_types=1);

namespace Initearth\ThinkLayuiHelper\Config;

use Initearth\ThinkLayuiHelper\Support\Arr;
use Initearth\ThinkLayuiHelper\Support\Values;
use InvalidArgumentException;

/**
 * 树形组件字段映射
 */
final readonly class TreeConfig
{
    /** @param string $isLast 最终栏目标识字段名；空字符串表示不输出
     *  @param string $checked 节点选中状态源字段名；空字符串表示不输出 checked 状态
     *  @param string $disabled 节点禁用状态源字段名；空字符串表示不输出 disabled 状态
     */
    public function __construct(
        public string $id = 'id',
        public string $pid = 'pid',
        public string $title = 'title',
        public string $children = 'children',
        public string $isLast = 'is_last',
        public string $checked = 'checked',
        public string $disabled = 'disabled',
    ) {
        foreach ([$id, $pid, $title, $children] as $field) {
            if ($field === '') {
                throw new InvalidArgumentException('Tree field names must not be empty.');
            }
        }

        Arr::assertDistinctKeys([$id, $pid, $title, $children, $isLast, $checked, $disabled], 'tree field');
    }

    public static function fromArray(array $config = []): self
    {
        Arr::assertKnownKeys($config, ['id', 'pid', 'title', 'children', 'is_last', 'checked', 'disabled'], 'tree');

        return new self(
            id: Values::string($config['id'] ?? 'id', 'tree.id'),
            pid: Values::string($config['pid'] ?? 'pid', 'tree.pid'),
            title: Values::string($config['title'] ?? 'title', 'tree.title'),
            children: Values::string($config['children'] ?? 'children', 'tree.children'),
            isLast: Values::string($config['is_last'] ?? 'is_last', 'tree.is_last'),
            checked: Values::string($config['checked'] ?? 'checked', 'tree.checked'),
            disabled: Values::string($config['disabled'] ?? 'disabled', 'tree.disabled'),
        );
    }

    public static function fromApp(): self
    {
        return self::fromArray(ComponentConfig::section('tree'));
    }

    public function with(array $overrides): self
    {
        return self::fromArray(array_replace($this->toArray(), $overrides));
    }

    public function toArray(): array
    {
        return [
            'id'       => $this->id,
            'pid'      => $this->pid,
            'title'    => $this->title,
            'children' => $this->children,
            'is_last'  => $this->isLast,
            'checked'  => $this->checked,
            'disabled' => $this->disabled,
        ];
    }
}
