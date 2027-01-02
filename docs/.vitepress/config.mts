import { defineConfig } from 'vitepress'

export default defineConfig({
  title: 'think-layui-helper',
  description: 'ThinkPHP 8 与 Layui 2 的树形结构、表格、分页与下拉菜单助手',
  lang: 'zh-CN',
  base: '/think-layui-helper/',
  outDir: 'dist',
  lastUpdated: { text: '最后更新' },
  editLink: {
    pattern: 'https://github.com/initearth/think-layui-helper/edit/main/docs/:path',
    text: '在 GitHub 上编辑此页',
  },
  themeConfig: {
    nav: [
      {
        text: '指南',
        items: [
          { text: '快速开始', link: '/guide/getting-started' },
          { text: '配置', link: '/guide/configuration' },
          { text: '完整示例', link: '/guide/examples' },
          { text: '常见问题', link: '/guide/faq' },
        ],
      },
      { text: '输出形式', link: '/guide/output-formats' },
      {
        text: 'API 参考',
        items: [
          { text: '树形组件', link: '/api/tree' },
          { text: 'LayuiTable', link: '/api/table' },
          { text: 'LayuiPage', link: '/api/page' },
          { text: 'LayuiDropdown', link: '/api/dropdown' },
        ],
      },
    ],
    sidebar: [
      {
        text: '指南',
        items: [
          { text: '快速开始', link: '/guide/getting-started' },
          { text: '配置', link: '/guide/configuration' },
          { text: '输出形式与能力矩阵', link: '/guide/output-formats' },
          { text: '树形组件', link: '/guide/tree' },
          { text: '选择框', link: '/guide/select' },
          { text: '表格组件', link: '/guide/table' },
          { text: '分页组件', link: '/guide/page' },
          { text: '下拉菜单组件', link: '/guide/dropdown' },
          { text: '完整示例', link: '/guide/examples' },
          { text: '常见问题', link: '/guide/faq' },
          { text: '项目结构', link: '/guide/structure' },
        ],
      },
      {
        text: 'API 参考',
        items: [
          { text: '树形组件 API', link: '/api/tree' },
          { text: 'LayuiTable API', link: '/api/table' },
          { text: 'LayuiPage API', link: '/api/page' },
          { text: 'LayuiDropdown API', link: '/api/dropdown' },
        ],
      },
    ],
    outline: {
      level: [2, 3],
      label: '本页目录',
    },
    docFooter: {
      prev: '上一页',
      next: '下一页',
    },
    search: {
      provider: 'local',
    },
    socialLinks: [
      { icon: 'github', link: 'https://github.com/initearth/think-layui-helper' },
    ],
    footer: {
      message: 'MIT License',
      copyright: 'Copyright © 2026 initearth',
    },
  },
})
