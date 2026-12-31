---
layout: home

hero:
  name: think-layui-helper
  text: ThinkPHP × Layui 2 树形与表格助手
  tagline: 为 tree、treeTable、table、menu、nav、form select、dropdown 与 laypage 提供数据、HTML、render 配置与 JSON 接口
  actions:
    - theme: brand
      text: 快速开始
      link: /guide/getting-started
    - theme: alt
      text: API 参考
      link: /api/tree

features:
  - title: 现代 PHP 8.4 与 ThinkPHP 8.1+
    details: 全量严格类型与只读值对象，集成 initearth/think-response 统一响应，服务自动补齐默认配置。
  - title: 组件化入口与独立配置
    details: src/Layui/ 每个组件一个入口类，共享 TreeSource 索引；config/layui_helper.php 为每个组件提供独立配置段。
  - title: 最终栏目与节点状态
    details: 输出 is_last、checked、disabled 布尔字段，selectedIds / disabledIds 统一驱动五个树形输出方法。
  - title: 按需三类输出
    details: 依据官方渲染机制提供 HTML 结构、HTML 用 render / 属性 JSON 与 JSON 接口数据，不给不适用的组件强加实现。
  - title: 前后端表格协议同步
    details: 响应字段支持 rows.item 点路径，自动生成 response / request / parseData，与统一 JsonResponse 保持一致。
  - title: 全链路迭代与严格校验
    details: 显式栈遍历无递归深度限制，循环引用安全；拒绝隐式类型转换，HTML 与内联脚本输出始终转义。
---
