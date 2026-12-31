<?php

declare(strict_types=1);

namespace Initearth\ThinkLayuiHelper\Config;

use Initearth\ThinkLayuiHelper\Support\Arr;
use InvalidArgumentException;
use think\Container;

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

        $active = array_filter([$id, $pid, $title, $children, $isLast, $checked, $disabled]);
        if (count($active) !== count(array_unique($active))) {
            throw new InvalidArgumentException('Tree field names must be distinct.');
        }
    }

    public static function fromArray(array $config = []): self
    {
        Arr::assertKnownKeys($config, ['id', 'pid', 'title', 'children', 'is_last', 'checked', 'disabled'], 'tree');

        return new self(
            id: (string) ($config['id'] ?? 'id'),
            pid: (string) ($config['pid'] ?? 'pid'),
            title: (string) ($config['title'] ?? 'title'),
            children: (string) ($config['children'] ?? 'children'),
            isLast: (string) ($config['is_last'] ?? 'is_last'),
            checked: (string) ($config['checked'] ?? 'checked'),
            disabled: (string) ($config['disabled'] ?? 'disabled'),
        );
    }

    public static function fromApp(): self
    {
        $container = Container::getInstance();
        $config    = $container->has('config')
            ? (array) $container->make('config')->get('layui_helper.tree', [])
            : [];

        return self::fromArray($config);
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
