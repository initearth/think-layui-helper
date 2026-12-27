<?php

namespace Initearth\ThinkLayuiHelper\Tree;

/**
 * 传统树形结构构建器
 *
 * 保留 getTreeArray / getTreeList / multipleChild 的 spacer、childlist、haschild 输出格式。
 */
final class LegacyBuilder
{
    /** @var array<string, array<int, array>> multipleChild 使用的父级分组 */
    private array $groups = [];

    public function __construct(
        private TreeIndex $index,
        private FieldMap $fields,
    ) {
    }

    /**
     * 获取带 spacer 前缀与 childlist 子级的树状数组
     *
     * @param int|string $myid
     */
    public function treeArray($myid, string $itemprefix = ''): array
    {
        return $this->collectTreeArray($myid, $itemprefix, [(string) $myid => true]);
    }

    private function collectTreeArray($myid, string $itemprefix, array $visited): array
    {
        $childs = $this->index->directChildren($myid);
        foreach (array_keys($childs) as $id) {
            if (isset($visited[(string) $id])) {
                unset($childs[$id]);
            }
        }

        $data   = [];
        $number = 1;

        if ($childs) {
            $total = count($childs);
            foreach ($childs as $id => $value) {
                $visited[(string) $id] = true;
                $j = '';
                $k = '';
                if ($number == $total) {
                    $j .= $this->fields->icon[2];
                    $k = $itemprefix ? $this->fields->nbsp : '';
                } else {
                    $j .= $this->fields->icon[1];
                    $k = $itemprefix ? $this->fields->icon[0] : '';
                }
                $value['spacer'] = $itemprefix ? $itemprefix . $j : '';
                $data[]          = $value;
                $index           = count($data) - 1;
                $data[$index][$this->fields->childName] = $this->collectTreeArray(
                    $id,
                    $itemprefix . $k . $this->fields->nbsp,
                    $visited
                );
                $number++;
            }
        }

        return $data;
    }

    /**
     * 将 treeArray 结果拍平为带 spacer 前缀与 haschild 标记的二维数组
     */
    public function treeList(array $data, ?string $field = null): array
    {
        $field = $field ?? $this->fields->title;
        $arr   = [];
        $childName = $this->fields->childName;
        $pk = $this->fields->pk;

        foreach ($data as $value) {
            $childlist = $value[$childName] ?? [];
            unset($value[$childName]);
            $value[$field]     = ($value['spacer'] ?? '') . ' ' . ($value[$field] ?? '');
            $value['haschild'] = $childlist ? 1 : 0;
            if (!empty($value[$pk])) {
                $arr[] = $value;
            }
            if ($childlist) {
                $arr = array_merge($arr, $this->treeList($childlist, $field));
            }
        }

        return $arr;
    }

    /**
     * 组装嵌套 childlist 的多维数组
     *
     * @param array<string, array<int, array>>|null $groups 输出分组引用，保持 LayuiTree::$children 兼容
     */
    public function multipleChild(array $rows, ?array &$groups = null): array
    {
        $pks     = [];
        $grouped = [];
        $pk = $this->fields->pk;
        $pid = $this->fields->pid;

        foreach ($rows as $item) {
            if (!is_array($item) || !isset($item[$pk], $item[$pid])) {
                continue;
            }
            $pks[] = $item[$pk];
            $grouped[$item[$pid]][] = $item;
        }

        $topLevelData = [];
        foreach ($rows as $item) {
            if (!is_array($item) || !isset($item[$pk], $item[$pid])) {
                continue;
            }
            if (!in_array($item[$pid], $pks)) {
                $topLevelData[] = $item;
            }
        }

        $this->groups = $grouped;
        $groups = $grouped;

        if (!$grouped) {
            return $rows;
        }

        foreach ($topLevelData as $key => $item) {
            $topLevelData[$key][$this->fields->childName] = $this->collectChildren(
                $grouped[$item[$pk]] ?? [],
                []
            );
        }

        return $topLevelData;
    }

    private function collectChildren(array $data, array $visited): array
    {
        $pk = $this->fields->pk;
        $childName = $this->fields->childName;

        foreach ($data as $key => $item) {
            if (!isset($item[$pk])) {
                continue;
            }
            $id = (string) $item[$pk];
            if (isset($visited[$id])) {
                continue;
            }
            if (array_key_exists($item[$pk], $this->groups)) {
                $next = $visited;
                $next[$id] = true;
                $data[$key][$childName] = $this->collectChildren($this->groups[$item[$pk]], $next);
            }
        }

        return $data;
    }
}
