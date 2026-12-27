# 项目结构

包以门面类保持完整公开 API，内部按配置、索引、数据构建、渲染分层，便于维护与扩展。

```
config/layui_helper.php      # 默认配置（发布到应用 config/）
src/
  Service.php                # ThinkPHP 服务入口，合并配置
  LayuiTree.php              # LayuiTree 门面，保持完整公开 API
  LayuiTable.php             # LayuiTable 门面，保持完整公开 API
  Config/ConfigManager.php   # 配置读取、分组与合并（兼容旧版扁平配置）
  Support/Html.php           # HTML / JSON 属性转义
  Tree/
    FieldMap.php             # 字段映射与旧参数别名
    TreeIndex.php            # 主键/父级索引与循环安全遍历
    LegacyBuilder.php        # getTreeArray / getTreeList / multipleChild
    LayuiBuilder.php         # toTree / toTreeTable
    HtmlRenderer.php         # menu / nav 公共渲染基类
    MenuRenderer.php         # toMenu
    NavRenderer.php          # toNav
  Table/
    ResponseBuilder.php      # response / error 与数据归一化
    QueryParser.php          # page / sort / where 请求参数解析
    ColumnBuilder.php        # column / columns 列配置
    Renderer.php             # render / script
tests/
  bootstrap.php              # 独立 PSR-4 测试引导
  layui_tree_test.php
  layui_table_test.php
  thinkphp_config_test.php
```

## 设计要点

- **线性建索引**：`TreeIndex` 一次扫描建立主键与父级索引，替代原先反复全表扫描的递归查询。
- **循环引用安全**：后代、祖先、嵌套树与传统树形构建均对异常循环数据做访问标记防护。
- **配置集中管理**：`ConfigManager` 统一处理 ThinkPHP 配置上下文、分组配置和旧版扁平配置兼容。
- **渲染复用**：`HtmlRenderer` 抽取 `menu` / `nav` 共享的容器属性、链接与选中状态逻辑，`Support\Html` 统一转义。
- **公开属性兼容**：`LayuiTree` 的 `$arr`、`$pk`、`$pidname`、`$title`、`$nbsp`、`$childname`、`$childrenname`、`$icon` 仍可读写，运行时修改会作用于后续构建。

## 测试

```bash
composer test
```

也可以单独运行：

```bash
php tests/layui_tree_test.php
php tests/layui_table_test.php
php tests/thinkphp_config_test.php
```

`tests/bootstrap.php` 优先使用 Composer 自动加载，未安装依赖时注册本包 PSR-4 自动加载器，因此树形与表格自测可在无第三方依赖的情况下运行。
