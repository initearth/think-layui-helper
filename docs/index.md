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
    details: 面向 ThinkPHP 8 与 PHP 8.3+，服务自动注册，默认 id / pid / title 字段即可驱动。
  - title: 全组件适配
    details: 输出 tree 嵌套数据、treeTable 平铺数据、menu / nav / form select 的 HTML，以及 table 的响应与列配置。
  - title: 前后端表格配置同步
    details: 响应字段支持 rows.item 等点路径，自动生成 Layui parseData 与 response/request 配置。
  - title: 类型安全
    details: 只读配置对象、不可变树实例、严格类型与未知配置键校验，避免隐式全局状态。
  - title: 高性能与循环安全
    details: 线性建索引，节点查询与树构建均对异常循环引用做访问标记防护。
---
