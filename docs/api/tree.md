# LayuiTree API

命名空间：`Initearth\ThinkLayuiHelper\LayuiTree`

## 构造与单例

| 方法 | 说明 |
| --- | --- |
| `__construct(array $options = [])` | 读取应用配置并覆盖字段：`id` / `pid` / `title` / `children`，兼容旧参数 `pk` / `pidname` / `childname`，另支持 `icon` / `nbsp` |
| `instance(array $options = []): LayuiTree` | 获取/初始化单例，仅首次实例化时生效；基类与子类分别持有各自的单例 |
| `init(array $arr = [], ?string $pidname = null, ?string $nbsp = null, ?string $pk = null, ?string $childname = null, ?string $title = null): LayuiTree` | 注入扁平数据，链式返回自身，可同时覆盖字段名 |

## Layui 输出

| 方法 | 说明 |
| --- | --- |
| `toTree(array $options = []): array` | Layui tree 嵌套数据，支持 `root`、`children` |
| `toTreeTable(array $options = []): array` | Layui treeTable 平铺数据，支持 `root`、`pid`（默认 `parentId`）、`isParent`（默认 `isParent`） |
| `toMenu(array $options = []): string` | Layui menu 的 HTML 结构，支持 `id`、`filter`、`class`、`href`、`selected`、`expanded`、`escape` |
| `toNav(array $options = []): string` | Layui nav 的 HTML 结构，支持上述选项及 `tree`、`side`、`accordion` |

## 节点查询

| 方法 | 说明 |
| --- | --- |
| `getChild($myid): array` | 直接子级，以主键为数组键 |
| `getChildren($myid, bool $withself = false): array` | 全部后代（深度优先） |
| `getChildrenIds($myid, bool $withself = false): array` | 全部后代 ID |
| `getParent($myid): array` | 直接父级 |
| `getParents($myid, bool $withself = false): array` | 全部祖先（顶层 → 直接父级） |
| `getParentsIds($myid, bool $withself = false): array` | 全部祖先 ID |

## 传统树形结构

| 方法 | 说明 |
| --- | --- |
| `getTreeArray($myid, string $itemprefix = ''): array` | 带 `spacer` / `childlist` 的树形数组 |
| `getTreeList(array $data = [], ?string $field = null): array` | 拍平为二维数组并附 `haschild`，默认使用配置的 title |
| `multipleChild(): array` | 组装嵌套 `childlist` / 自定义子级字段的多维数组 |

## 公开属性

| 属性 | 默认值 | 说明 |
| --- | --- | --- |
| `$arr` | `[]` | 扁平二维数据 |
| `$pk` | `'id'` | 主键字段名 |
| `$pidname` | `'pid'` | 父级字段名 |
| `$title` | `'title'` | 名称字段名 |
| `$childrenname` | `'children'` | `toTree()` 输出的子级字段名 |
| `$childname` | `'childlist'` | 传统结构子级字段名 |
| `$icon` | `['│', '├', '└']` | `getTreeArray()` 修饰符号 |
| `$nbsp` | `'&nbsp;'` | 空格占位符 |
