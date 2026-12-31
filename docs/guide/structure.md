# 项目结构

`src/Layui/` 为每种 Layui 组件提供一个独立入口类；内部按配置、索引、输出选项、数据构建与渲染分层实现。

```
config/layui_helper.php        # 默认配置（发布到应用 config/）
src/
  Service.php                  # ThinkPHP 服务入口，补齐默认配置
  Layui/
    LayuiTree.php              # Layui tree 组件：toTree / toHtml / toRender*
    LayuiTreeTable.php         # Layui treeTable 组件：toTreeTable / toHtml / toRender*
    LayuiMenu.php              # Layui menu 组件：toMenu
    LayuiNav.php               # Layui nav 组件：toNav
    LayuiSelect.php            # Layui 2 form select 组件：toSelect
    LayuiTable.php             # Layui table 组件静态门面
    LayuiPage.php              # Layui laypage 分页组件静态门面
    LayuiDropdown.php          # Layui dropdown 下拉菜单组件静态门面
  Config/
    ComponentConfig.php        # 读取 layui_helper 组件配置段并合并覆盖值
    TreeConfig.php             # 只读树字段映射
    TableConfig.php            # 只读表格响应与请求参数配置
  Support/
    Arr.php                    # 数组点路径与配置键校验
    Html.php                   # HTML / JSON / JS 表达式安全输出
    Values.php                 # 配置与选项的严格值校验
  Tree/
    TreeSource.php             # 不可变共享数据源（索引 + 构建器 + 节点查询）
    AbstractTreeComponent.php  # 树形组件公共基类（构造、不可变更新、节点查询）
    Node.php                   # 规范化树节点
    TreeIndex.php              # 主键/父级/根节点索引与循环安全遍历
    TreeBuilder.php            # toTree / toTreeTable 与状态合并
    TreeOutputOptions.php      # 只读 toTree / toTreeTable 输出选项
    RenderOptions.php          # 只读 menu / nav 渲染选项
    HtmlRenderer.php           # menu / nav 公共渲染基类
    MenuRenderer.php           # toMenu 渲染器
    NavRenderer.php            # toNav 渲染器
    SelectOptions.php          # 只读 form select 渲染选项
    SelectRenderer.php         # toSelect 渲染器
    TreeRenderOptions.php      # 只读 tree.render 组件选项
    TreeRenderer.php           # tree HTML 容器、render 配置与脚本
    TreeTableRenderOptions.php # 只读 treeTable.render 选项
    TreeTableRenderer.php      # treeTable HTML 容器、render 配置与脚本
  Page/
    PageOptions.php            # 只读 laypage 选项
    PageUrl.php                # 分页地址模板解析与 JS 表达式
    PageRenderer.php           # laypage.render / script / 静态链接
  Dropdown/
    DropdownOptions.php        # 只读 dropdown.render 选项
    DropdownItems.php          # data 规范化与扁平树数据转换
    DropdownRenderer.php       # dropdown.render 配置、HTML 与 JS 脚本
  Table/
    ResponseBuilder.php        # response / error 与数据归一化
    JsonResponseFactory.php    # 基于 think-response 的统一 JsonResponse
    QueryParser.php            # page / sort / where 请求参数解析
    ColumnBuilder.php          # column / columns / rows / cols
    HtmlBuilder.php            # table HTML 结构与 lay-options 模板渲染
    Renderer.php               # render / script
tests/
  bootstrap.php                # Composer 自动加载与 ThinkPHP 配置容器
  TestCase.php                 # 轻量断言工具
  tree_test.php
  select_test.php
  table_test.php
  page_test.php
  dropdown_test.php
  formats_test.php
  config_test.php
docs/                          # VitePress 文档站
```

## 设计要点

- **组件入口独立**：`src/Layui/` 中每个文件只对应一个 Layui 组件，入口类只暴露该组件的输出方法；`LayuiTable` / `LayuiPage` / `LayuiDropdown` 为静态工具门面，无需实例化。每个组件在 `config/layui_helper.php` 中有同名独立配置段（`layui_tree` / `layui_tree_table` / `layui_menu` / `layui_nav` / `layui_select` / `layui_table` / `layui_page` / `layui_dropdown`），由 `ComponentConfig` 读取并支持方法 `$options` 覆盖。
- **共享数据源**：`TreeSource` 一次构建 `TreeIndex` 与 `TreeBuilder`，并提供节点查询；`AbstractTreeComponent` 统一构造、不可变更新与查询转发，多个组件可通过 `TreeSource::from($rows)` 共享索引。
- **统一输出签名**：五个树形输出方法统一接收 `(array $options = [], array $selectedIds = [], array $disabledIds = [])`；选项由只读的 `TreeOutputOptions` / `RenderOptions` / `SelectOptions` 解析与校验。
- **按需输出三种形式**：依据各组件官方渲染机制，分别提供 HTML 结构、HTML 用 render / 属性 JSON（`lay-options`、`lay-search`、配置 JSON 与脚本）与 JSON 接口数据；`Support\Html` 统一处理 HTML 转义、内联脚本 JSON 与 JS 表达式占位符，详见 [输出形式与组件能力矩阵](/guide/output-formats)。
- **全链路迭代遍历**：`TreeIndex` 一次扫描建立主键、父级与根节点索引；`TreeBuilder`、`TreeTableRenderer`、`DropdownItems` 与 menu / nav / select 渲染器均使用显式栈迭代，无 PHP 递归深度限制，并保留路径级循环引用防护；`LayuiTree` 默认树数据缓存按输出选项键控，配置变化后自动刷新。
- **不可变状态**：`TreeConfig` / `TableConfig` / 输出选项对象 / `TreeSource` / `Node` 均为 `final readonly` 类，无单例全局状态。
- **严格输入**：`Support\Values` 统一提供严格值校验，拒绝隐式类型转换（如 `'false'` 被当作 `true`）；字段缺失、重复主键、非法类型、未知配置键、输出键冲突或非法点路径均抛出 `InvalidArgumentException`，不静默降级。
- **循环安全**：后代、祖先、嵌套树与下拉菜单构建均对异常循环数据做访问标记防护，`is_last` 与 `isParent` 按实际渲染出的子级判定。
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
php tests/page_test.php
php tests/dropdown_test.php
php tests/formats_test.php
php tests/config_test.php
```

`tests/bootstrap.php` 加载 Composer 自动加载并初始化 ThinkPHP 配置容器，全部测试可在开发仓库中直接运行。
