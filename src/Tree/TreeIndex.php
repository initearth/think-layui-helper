<?php

declare(strict_types=1);

namespace Initearth\ThinkLayuiHelper\Tree;

use Initearth\ThinkLayuiHelper\Config\TreeConfig;
use InvalidArgumentException;

/**
 * 扁平树数据索引：一次线性扫描建立主键、父级与根节点索引，遍历时防止循环引用
 */
final class TreeIndex
{
    /** @var list<Node> */
    private array $nodes = [];

    /** @var list<Node> */
    private array $roots = [];

    /** @var array<string, Node> */
    private array $byId = [];

    /** @var array<string, list<Node>> */
    private array $byPid = [];

    public function __construct(iterable $rows, private readonly TreeConfig $config)
    {
        foreach ($rows as $row) {
            if (is_object($row) && method_exists($row, 'toArray')) {
                $row = $row->toArray();
            }
            if (!is_array($row)) {
                throw new InvalidArgumentException('Tree row must be an array or an object with toArray().');
            }

            $node = Node::fromArray($row, $config);
            $key  = $node->idKey();
            if (isset($this->byId[$key])) {
                throw new InvalidArgumentException("Duplicate tree node id: {$key}");
            }

            $this->nodes[]     = $node;
            $this->byId[$key]  = $node;

            $pid = $node->pidKey();
            if ($pid !== null) {
                $this->byPid[$pid][] = $node;
            }
        }

        foreach ($this->nodes as $node) {
            $pid = $node->pidKey();
            if ($pid === null || !isset($this->byId[$pid])) {
                $this->roots[] = $node;
            }
        }
    }

    public function config(): TreeConfig
    {
        return $this->config;
    }

    /** @return list<Node> */
    public function nodes(): array
    {
        return $this->nodes;
    }

    public function find(int|string $id): ?Node
    {
        return $this->byId[(string) $id] ?? null;
    }

    /** @return list<Node> */
    public function childrenOf(int|string|null $pid): array
    {
        $key = $pid === null ? null : (string) $pid;

        return $key === null ? [] : ($this->byPid[$key] ?? []);
    }

    /** 未指定 rootPid 时，pid 为 null 或父级不存在的节点视为根节点 */
    public function roots(int|string|null $rootPid = null): array
    {
        return $rootPid === null ? $this->roots : $this->childrenOf($rootPid);
    }

    public function parentOf(int|string $id): ?Node
    {
        $pid = $this->find($id)?->pidKey();

        return $pid === null ? null : ($this->byId[$pid] ?? null);
    }

    /** @return list<Node> 深度优先的全部后代 */
    public function descendantsOf(int|string $id, bool $includeSelf = false): array
    {
        $key     = (string) $id;
        $visited = [$key => true];
        $result  = $this->collectDescendants($key, $visited);

        if (!$includeSelf) {
            return $result;
        }

        $self = $this->byId[$key] ?? null;

        return $self === null ? $result : [$self, ...$result];
    }

    /** @return list<Node> 顶层 → 直接父级 */
    public function ancestorsOf(int|string $id, bool $includeSelf = false): array
    {
        $self = $this->find($id);
        if ($self === null) {
            return [];
        }

        $visited   = [$self->idKey() => true];
        $ancestors = $includeSelf ? [$self] : [];
        $pid       = $self->pidKey();

        while ($pid !== null && !isset($visited[$pid]) && isset($this->byId[$pid])) {
            $visited[$pid] = true;
            array_unshift($ancestors, $this->byId[$pid]);
            $pid = $this->byId[$pid]->pidKey();
        }

        return $ancestors;
    }

    /** @param array<string, true> $visited */
    private function collectDescendants(string $pid, array &$visited): array
    {
        $result = [];
        $stack  = array_reverse($this->byPid[$pid] ?? []);

        while ($stack !== []) {
            $child = array_pop($stack);
            $key   = $child->idKey();
            if (isset($visited[$key])) {
                continue;
            }
            $visited[$key] = true;
            $result[]      = $child;

            foreach (array_reverse($this->byPid[$key] ?? []) as $grandchild) {
                $stack[] = $grandchild;
            }
        }

        return $result;
    }
}
