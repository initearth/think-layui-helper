<?php

declare(strict_types=1);

namespace Initearth\ThinkLayuiHelper\Config;

use InvalidArgumentException;
use think\Container;

/**
 * 树形组件字段映射
 */
final readonly class TreeConfig
{
    public function __construct(
        public string $id = 'id',
        public string $pid = 'pid',
        public string $title = 'title',
        public string $children = 'children',
    ) {
        foreach ([$id, $pid, $title, $children] as $field) {
            if ($field === '') {
                throw new InvalidArgumentException('Tree field names must not be empty.');
            }
        }
    }

    public static function fromArray(array $config = []): self
    {
        self::assertKnownKeys($config, ['id', 'pid', 'title', 'children']);

        return new self(
            id: (string) ($config['id'] ?? 'id'),
            pid: (string) ($config['pid'] ?? 'pid'),
            title: (string) ($config['title'] ?? 'title'),
            children: (string) ($config['children'] ?? 'children'),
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
        ];
    }

    private static function assertKnownKeys(array $config, array $allowed): void
    {
        $unknown = array_diff(array_keys($config), $allowed);
        if ($unknown !== []) {
            throw new InvalidArgumentException('Unknown tree config key(s): ' . implode(', ', $unknown));
        }
    }
}
