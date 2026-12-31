---
layout: home

hero:
  name: think-layui-helper
  text: ThinkPHP × Layui 树形与表格助手
  tagline: 把扁平数据转换为 Layui tree、treeTable、table、menu、nav、form select、dropdown 所需的数据、配置与 HTML
  actions:
    - theme: brand
      text: 快速开始
      link: /guide/getting-started
    - theme: alt
      text: API 参考
      link: /api/tree

features:
  - title: 面向现代 PHP 与 Layui 2
    details: 要求 PHP ^8.4、ThinkPHP ^8.1、Layui 2.14+，集成 initearth/think-response 统一响应，服务自动注册。
  - title: 组件化入口与统一签名
    details: src/Layui/ 每个组件一个独立入口类，共享 TreeSource；输出方法统一为 (options, selectedIds, disabledIds)。
  - title: 最终栏目与节点状态
    details: 输出 is_last、checked、disabled 布尔字段，字段名可配置或关闭，便于限制仅最终栏目写入内容。
  - title: 全组件适配
    details: 输出 tree / treeTable 数据、menu / nav / form select 的 HTML、table 的响应与列配置、laypage 自定义地址分页，以及 dropdown 无限层级下拉菜单。
  - title: 前后端表格协议同步
    details: 响应字段支持 rows.item 等点路径，自动生成 response / request / parseData，无需手写转换。
  - title: 不可变与类型安全
    details: 只读配置与选项对象、线性索引、迭代式遍历、未知配置键与非法参数校验，HTML 输出始终转义。
---
