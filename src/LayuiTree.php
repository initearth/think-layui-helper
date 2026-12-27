<?php

namespace Initearth\ThinkLayuiHelper;

use Initearth\ThinkLayuiHelper\Config\ConfigManager;
use Initearth\ThinkLayuiHelper\Tree\FieldMap;
use Initearth\ThinkLayuiHelper\Tree\LayuiBuilder;
use Initearth\ThinkLayuiHelper\Tree\LegacyBuilder;
use Initearth\ThinkLayuiHelper\Tree\MenuRenderer;
use Initearth\ThinkLayuiHelper\Tree\NavRenderer;
use Initearth\ThinkLayuiHelper\Tree\TreeIndex;

/**
 * 树形结构工具门面（ThinkPHP / Layui）
 *
 * 负责配置字段、单例与数据入口，具体索引、组装与 HTML 渲染由 Tree 子模块承担。
 *
 * 用法：
 *   $tree = LayuiTree::instance()->init($list);
 *   $data = $tree->toTree();
 */
class LayuiTree
{
    /** @var ?LayuiTree 基类单例 */
    protected static ?LayuiTree $instance = null;

    /** @var array<string, LayuiTree> 子类单例（按类名隔离） */
    protected static array $instances = [];

    /** 生成树型结构所需要的二维数据 */
    public array $arr = [];

    /** multipleChild() 使用的父级分组（保留兼容） */
    protected array $children = [];

    /** 生成树型结构所需修饰符号 */
    public array $icon = ['│', '├', '└'];

    /** 父级字段名称 */
    public string $pidname = 'pid';

    /** 主键字段名称 */
    public string $pk = 'id';

    /** 名称字段名称 */
    public string $title = 'title';

    /** 空格占位符 */
    public string $nbsp = '&nbsp;';

    /** 传统结构子级字段名称 */
    public string $childname = 'childlist';

    /** toTree() 输出的子级字段名称 */
    public string $childrenname = 'children';

    /**
     * @param array $options 覆盖配置项：id / pid / title / children，兼容旧参数 pk / pidname / childname，另支持 icon / nbsp
     */
    public function __construct(array $options = [])
    {
        $fields = FieldMap::resolve($options, ConfigManager::group('tree'));

        $this->pk           = $fields->pk;
        $this->pidname      = $fields->pid;
        $this->title        = $fields->title;
        $this->childrenname = $fields->childrenName;
        $this->icon         = $fields->icon;
        $this->childname    = $fields->childName;
        $this->nbsp         = $fields->nbsp;
    }

    /**
     * 获取单例；基类与子类分别持有各自的单例
     *
     * @param array $options 配置项，仅首次实例化时生效
     */
    public static function instance(array $options = []): LayuiTree
    {
        $class = static::class;

        if ($class === self::class) {
            if (is_null(self::$instance)) {
                self::$instance = new static($options);
            }

            return self::$instance;
        }

        if (!isset(self::$instances[$class])) {
            self::$instances[$class] = new static($options);
        }

        return self::$instances[$class];
    }

    /**
     * 初始化数据
     *
     * @param array       $arr       扁平二维数组
     * @param string|null $pidname   父字段名称
     * @param string|null $nbsp      空格占位符
     * @param string|null $pk        主键字段名称
     * @param string|null $childname 子级字段名称
     * @param string|null $title     名称字段名称
     */
    public function init(
        array $arr = [],
        ?string $pidname = null,
        ?string $nbsp = null,
        ?string $pk = null,
        ?string $childname = null,
        ?string $title = null
    ): LayuiTree {
        $this->arr = $arr;

        if (!is_null($pidname)) {
            $this->pidname = $pidname;
        }
        if (!is_null($nbsp)) {
            $this->nbsp = $nbsp;
        }
        if (!is_null($pk)) {
            $this->pk = $pk;
        }
        if (!is_null($childname)) {
            $this->childname = $childname;
        }
        if (!is_null($title)) {
            $this->title = $title;
        }

        return $this;
    }

    /**
     * 当前字段映射（每次从公开属性构建，兼容运行时直接改写属性）
     */
    protected function fields(): FieldMap
    {
        return new FieldMap(
            pk: $this->pk,
            pid: $this->pidname,
            title: $this->title,
            childName: $this->childname,
            childrenName: $this->childrenname,
            icon: $this->icon,
            nbsp: $this->nbsp,
        );
    }

    protected function index(): TreeIndex
    {
        return new TreeIndex($this->arr, $this->fields());
    }

    /**
     * 得到子级数组（以主键为键）
     *
     * @param int|string $myid
     */
    public function getChild($myid): array
    {
        return $this->index()->directChildren($myid);
    }

    /**
     * 读取指定节点的所有后代节点
     *
     * @param int|string $myid
     */
    public function getChildren($myid, bool $withself = false): array
    {
        return $this->index()->descendants($myid, $withself);
    }

    /**
     * 读取指定节点的所有后代节点 ID
     *
     * @param int|string $myid
     */
    public function getChildrenIds($myid, bool $withself = false): array
    {
        $ids = [];
        foreach ($this->getChildren($myid, $withself) as $value) {
            $ids[] = $value[$this->pk];
        }

        return $ids;
    }

    /**
     * 得到直接父辈数组
     *
     * @param int|string $myid
     */
    public function getParent($myid): array
    {
        return $this->index()->parent($myid);
    }

    /**
     * 得到所有父辈数组（顶层 → 直接父级）
     *
     * @param int|string $myid
     */
    public function getParents($myid, bool $withself = false): array
    {
        return $this->index()->ancestors($myid, $withself);
    }

    /**
     * 读取指定节点所有父辈节点 ID
     *
     * @param int|string $myid
     */
    public function getParentsIds($myid, bool $withself = false): array
    {
        $ids = [];
        foreach ($this->getParents($myid, $withself) as $value) {
            $ids[] = $value[$this->pk];
        }

        return $ids;
    }

    /**
     * 获取带 spacer 前缀与 childlist 子级的树状数组
     *
     * @param int|string $myid
     */
    public function getTreeArray($myid, string $itemprefix = ''): array
    {
        return (new LegacyBuilder($this->index(), $this->fields()))->treeArray($myid, $itemprefix);
    }

    /**
     * 将 getTreeArray 的结果拍平为二维数组
     */
    public function getTreeList(array $data = [], ?string $field = null): array
    {
        return (new LegacyBuilder($this->index(), $this->fields()))->treeList($data, $field);
    }

    /**
     * 递归组装嵌套 childlist 的多维数组
     */
    public function multipleChild(): array
    {
        return (new LegacyBuilder($this->index(), $this->fields()))->multipleChild($this->arr, $this->children);
    }

    /**
     * 转换为 Layui tree 组件所需的数据（嵌套 children）
     *
     * @param array $options 支持 root、children
     */
    public function toTree(array $options = []): array
    {
        return $this->builder()->toTree($options['root'] ?? null, $options['children'] ?? null);
    }

    /**
     * 转换为 Layui treeTable 组件所需的平铺数据
     *
     * @param array $options 支持 root、pid、isParent
     */
    public function toTreeTable(array $options = []): array
    {
        return $this->builder()->toTreeTable(
            $options['root'] ?? null,
            $options['pid'] ?? 'parentId',
            $options['isParent'] ?? 'isParent'
        );
    }

    /**
     * 转换为 Layui menu 组件的 HTML 结构（ul.layui-menu）
     *
     * @param array $options 支持 id、filter、class、href、selected、expanded、escape
     */
    public function toMenu(array $options = []): string
    {
        return (new MenuRenderer($this->fields()))->render(
            $this->toTree(['children' => '__children']),
            $options
        );
    }

    /**
     * 转换为 Layui nav 组件的 HTML 结构（ul.layui-nav）
     *
     * @param array $options 支持 id、filter、class、href、selected、expanded、escape、tree、side、accordion
     */
    public function toNav(array $options = []): string
    {
        return (new NavRenderer($this->fields()))->render(
            $this->toTree(['children' => '__children']),
            $options
        );
    }

    protected function builder(): LayuiBuilder
    {
        return new LayuiBuilder($this->index(), $this->fields());
    }
}
