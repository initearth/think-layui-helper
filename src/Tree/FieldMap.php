<?php

namespace Initearth\ThinkLayuiHelper\Tree;

/**
 * 树形字段映射
 *
 * 集中管理主键、父级、名称、子级字段与树形装饰符，兼容旧版参数别名。
 */
final class FieldMap
{
    public function __construct(
        public string $pk = 'id',
        public string $pid = 'pid',
        public string $title = 'title',
        public string $childName = 'childlist',
        public string $childrenName = 'children',
        public array $icon = ['│', '├', '└'],
        public string $nbsp = '&nbsp;',
    ) {
    }

    /**
     * 按「实例化参数 > 应用配置 > 默认值」解析字段映射
     */
    public static function resolve(array $options = [], array $config = []): self
    {
        $map = new self();
        $map->pk           = (string) ($options['pk'] ?? $options['id'] ?? $config['id'] ?? $map->pk);
        $map->pid          = (string) ($options['pidname'] ?? $options['pid'] ?? $config['pid'] ?? $map->pid);
        $map->title        = (string) ($options['title'] ?? $config['title'] ?? $map->title);
        $map->childrenName = (string) ($options['children'] ?? $config['children'] ?? $map->childrenName);

        if (isset($options['icon'])) {
            $map->icon = $options['icon'];
        }
        if (isset($options['childname'])) {
            $map->childName = (string) $options['childname'];
        }
        if (isset($options['nbsp'])) {
            $map->nbsp = (string) $options['nbsp'];
        }

        return $map;
    }
}
