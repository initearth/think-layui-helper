---
layout: home

hero:
  name: think-layui-helper
  text: ThinkPHP × Layui 树形与表格助手
  tagline: 把扁平数据转换为 Layui tree、treeTable、table、menu、nav 所需的数据、配置与 HTML
  actions:
    - theme: brand
      text: 快速开始
      link: /guide/getting-started
    - theme: alt
      text: API 参考
      link: /api/tree

features:
  - title: 开箱即用
    details: 面向 ThinkPHP 8，自动注册服务并发布配置文件，默认 id / pid / title 字段即可驱动。
  - title: 全组件适配
    details: 输出 tree 嵌套数据、treeTable 平铺数据、menu / nav 的 HTML，以及 table 的响应与列配置。
  - title: 字段可配置
    details: 在 config/layui_helper.php 统一配置字段名与分页、排序参数，兼容旧版扁平配置。
  - title: 模块化结构
    details: 门面类保持完整公开 API，底层按配置、索引、数据构建与 HTML 渲染分层实现，树遍历线性建索引且循环引用安全。
---
