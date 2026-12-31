# 项目结构

包以 `LayuiTree` 与 `LayuiTable` 两个门面类提供公开 API，内部按配置、索引、输出选项、数据构建与渲染分层实现。

```
config/layui_helper.php      # 默认配置（发布到应用 config/）
src/
  Service.php                # ThinkPHP 服务入口，补齐默认配置
  LayuiTree.php              # 不可变树形工具
  LayuiTable.php             # 表格工具静态门面
  Config/
    TreeConfig.php           # 只读树字段映射
    TableConfig.php          # 只读表格响应与请求参数配置
  Support/
    Arr.php                  # 数组点路径与配置键校验
    Html.php                 # HTML / JSON 属性转义
  Tree/
    Node.php                 # 规范化树节点
    TreeIndex.php            # 主键/父级/根节点索引与循环安全遍历
    TreeBuilder.php          # toTree / toTreeTable 与状态合并
    TreeOutputOptions.php    # 只读 toTree / toTreeTable 输出选项
    RenderOptions.php        # 只读 menu / nav 渲染选项
    HtmlRenderer.php         # menu / nav 公共渲染基类
    MenuRenderer.php         # toMenu
    NavRenderer.php          # toNav
    SelectOptions.php        # 只读 form select 渲染选项
    SelectRenderer.php       # toSelect
  Table/
    ResponseBuilder.php      # response / error 与数据归一化
    JsonResponseFactory.php  # 基于 think-response 的统一 JsonResponse
    QueryParser.php          # page / sort / where 请求参数解析
    ColumnBuilder.php        # column / columns / rows / cols
    Renderer.php             # render / script
tests/
  bootstrap.php              # Composer 自动加载与 ThinkPHP 配置容器
  TestCase.php               # 轻量断言工具
  tree_test.php
  select_test.php
  table_test.php
  config_test.php
docs/                        # VitePress 文档站
```

## 设计要点

- **统一输出签名**：`LayuiTree` 的 `toTree()` / `toTreeTable()` / `toMenu()` / `toNav()` / `toSelect()` 统一接收 `(array $options = [], array $selectedIds = [], array $disabledIds = [])`；选项由只读的 `TreeOutputOptions` / `RenderOptions` / `SelectOptions` 解析与校验，避免各方法参数漂移。
- **线性建索引**：`TreeIndex` 一次扫描建立主键、父级与根节点索引，节点查询与树构建均按索引遍历；主键与父级统一规范化为字符串键，避免松散比较歧义；后代遍历使用显式栈，默认树数据缓存复用。
- **不可变状态**：`TreeConfig` / `TableConfig` / 输出选项对象 / `Node` 均为只读类，`LayuiTree` 通过 `withRows()` / `withConfig()` 返回新实例，无单例全局状态。
- **严格输入**：字段缺失、重复主键、非法类型、未知配置键、输出键冲突或非法点路径均抛出 `InvalidArgumentException`，不静默降级。
- **循环安全**：后代、祖先与嵌套树构建均对异常循环数据做访问标记防护，`is_last` 与 `isParent` 按实际渲染出的子级判定。
- **渲染复用**：`HtmlRenderer` 抽取 `menu` / `nav` 共享的容器属性、链接与选中/禁用状态逻辑，`Support\Html` 统一转义；HTML 输出始终转义，`href` 回调必须返回字符串。
- **前后端表格配置同步**：`Support\Arr` 支持响应字段点路径（如 `rows.item`），`Renderer` 据此输出匹配的 `response` / `request` 与 `parseData`，无需在前端重复维护映射。
- **统一响应对象**：`JsonResponseFactory` 复用 `initearth/think-response` 的 `JsonResponse` 与响应工厂，在保持 Layui 协议的前提下统一 HTTP 状态码、响应头与选项。

## 测试

```bash
composer test
```

也可以单独运行：

```bash
php tests/tree_test.php
php tests/select_test.php
php tests/table_test.php
php tests/config_test.php
```

`tests/bootstrap.php` 加载 Composer 自动加载并初始化 ThinkPHP 配置容器，全部测试可在开发仓库中直接运行。
