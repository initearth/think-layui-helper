<?php

namespace Initearth\ThinkLayuiHelper\Tree;

/**
 * 扁平树数据索引
 *
 * 一次线性扫描建立主键/父级索引，将后代、祖先与根节点查询从重复全表扫描降为按索引遍历，
 * 并对异常数据的循环引用做防护。
 */
final class TreeIndex
{
    /** @var array<int, array> 有效行（保持原始顺序） */
    private array $rows = [];

    /** @var array<string, array> 主键 → 行（同 id 保留首条） */
    private array $byId = [];

    /** @var array<string, array<int, array>> 父级 → 直接子级列表 */
    private array $byPid = [];

    public function __construct(array $rows, private FieldMap $fields)
    {
        $pk = $fields->pk;
        $pid = $fields->pid;

        foreach ($rows as $row) {
            if (!is_array($row) || !isset($row[$pk], $row[$pid])) {
                continue;
            }
            $this->rows[] = $row;
            $id = (string) $row[$pk];
            if (!isset($this->byId[$id])) {
                $this->byId[$id] = $row;
            }
            $this->byPid[(string) $row[$pid]][] = $row;
        }
    }

    public function rows(): array
    {
        return $this->rows;
    }

    /**
     * @param int|string $id
     */
    public function hasId($id): bool
    {
        return isset($this->byId[(string) $id]);
    }

    /**
     * @param int|string $id
     */
    public function rowOf($id): ?array
    {
        return $this->byId[(string) $id] ?? null;
    }

    /**
     * 按父级索引取直接子级（严格字符串匹配）
     *
     * @param int|string $pid
     */
    public function childrenOf($pid): array
    {
        return $this->byPid[(string) $pid] ?? [];
    }

    /**
     * 兼容传统 getChild()：宽松比较父级，并以主键作为数组键
     *
     * @param int|string $myid
     */
    public function directChildren($myid): array
    {
        $result = [];
        $pk = $this->fields->pk;
        $pid = $this->fields->pid;

        foreach ($this->rows as $row) {
            if ($row[$pid] == $myid) {
                $result[$row[$pk]] = $row;
            }
        }

        return $result;
    }

    /**
     * 获取根节点：未指定 root 时，父级不存在的节点即为根节点
     *
     * @param int|string|null $root
     */
    public function roots($root = null): array
    {
        $roots = [];
        $pidField = $this->fields->pid;

        foreach ($this->rows as $row) {
            $pid = (string) $row[$pidField];
            if ($root === null) {
                if (!isset($this->byId[$pid])) {
                    $roots[] = $row;
                }
            } elseif ($pid === (string) $root) {
                $roots[] = $row;
            }
        }

        return $roots;
    }

    /**
     * 全部后代节点（深度优先，循环引用安全）
     *
     * @param int|string $myid
     */
    public function descendants($myid, bool $withself = false): array
    {
        $visited  = [(string) $myid => true];
        $children = $this->collectDescendants((string) $myid, $visited);

        if (!$withself) {
            return $children;
        }

        $self = $this->rowOf($myid);

        return $self === null ? $children : array_merge([$self], $children);
    }

    private function collectDescendants(string $pid, array &$visited): array
    {
        $result = [];
        $pk = $this->fields->pk;

        foreach ($this->childrenOf($pid) as $row) {
            $id = (string) $row[$pk];
            if (isset($visited[$id])) {
                continue;
            }
            $visited[$id] = true;
            $result[] = $row;
            foreach ($this->collectDescendants($id, $visited) as $nested) {
                $result[] = $nested;
            }
        }

        return $result;
    }

    /**
     * 直接父节点（宽松比较，兼容传统 getParent）
     *
     * @param int|string $myid
     */
    public function parent($myid): array
    {
        $pid = 0;
        $pk = $this->fields->pk;
        $pidField = $this->fields->pid;

        foreach ($this->rows as $row) {
            if ($row[$pk] == $myid) {
                $pid = $row[$pidField];
                break;
            }
        }

        if (!$pid) {
            return [];
        }

        foreach ($this->rows as $row) {
            if ($row[$pk] == $pid) {
                return [$row];
            }
        }

        return [];
    }

    /**
     * 全部祖先节点，顺序为「顶层 → 直接父级」，循环引用安全
     *
     * @param int|string $myid
     */
    public function ancestors($myid, bool $withself = false): array
    {
        $self = $this->rowOf($myid);
        if ($self === null) {
            return [];
        }

        $visited = [(string) $myid => true];
        $parents = $withself ? [$self] : [];
        $pid = $self[$this->fields->pid];
        $pidField = $this->fields->pid;

        while ($pid && !isset($visited[(string) $pid]) && ($parent = $this->rowOf($pid)) !== null) {
            $visited[(string) $pid] = true;
            array_unshift($parents, $parent);
            $pid = $parent[$pidField];
        }

        return $parents;
    }
}
