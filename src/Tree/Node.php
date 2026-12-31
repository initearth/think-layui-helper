<?php

declare(strict_types=1);

namespace Initearth\ThinkLayuiHelper\Tree;

use Initearth\ThinkLayuiHelper\Config\TreeConfig;
use InvalidArgumentException;

/**
 * 树节点：规范化后的主键、父级标识与原始数据
 */
final readonly class Node
{
    private function __construct(
        public int|string $id,
        public int|string|null $pid,
        public array $data,
    ) {
    }

    public static function fromArray(array $row, TreeConfig $config): self
    {
        if (!array_key_exists($config->id, $row) || !array_key_exists($config->pid, $row)) {
            throw new InvalidArgumentException(
                sprintf('Tree row must contain "%s" and "%s" fields.', $config->id, $config->pid)
            );
        }

        $id  = $row[$config->id];
        $pid = $row[$config->pid];

        if (!(is_int($id) || (is_string($id) && $id !== ''))) {
            throw new InvalidArgumentException('Tree node id must be a non-empty int or string.');
        }

        if ($pid !== null && !(is_int($pid) || (is_string($pid) && $pid !== ''))) {
            throw new InvalidArgumentException('Tree node pid must be null, an int or a non-empty string.');
        }

        return new self($id, $pid, $row);
    }

    public function idKey(): string
    {
        return (string) $this->id;
    }

    public function pidKey(): ?string
    {
        return $this->pid === null ? null : (string) $this->pid;
    }
}
