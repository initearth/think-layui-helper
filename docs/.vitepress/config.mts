import { defineConfig } from 'vitepress'

// GitHub Pages 项目站点：https://initearth.github.io/think-layui-helper/
// 若使用自定义域名，请将 base 改为 '/'
export default defineConfig({
  title: 'think-layui-helper',
  description: 'ThinkPHP 8 与 Layui 2 的树形结构与表格助手',
  lang: 'zh-CN',
  base: '/think-layui-helper/',
  outDir: 'dist',
  themeConfig: {
    nav: [
      { text: '指南', link: '/guide/getting-started' },
      { text: 'API 参考', link: '/api/tree' },
    ],
    sidebar: [
      {
        text: '指南',
        items: [
          { text: '快速开始', link: '/guide/getting-started' },
          { text: '配置', link: '/guide/configuration' },
          { text: '树形组件', link: '/guide/tree' },
          { text: '选择框', link: '/guide/select' },
          { text: '表格组件', link: '/guide/table' },
          { text: '分页组件', link: '/guide/page' },
          { text: '下拉菜单', link: '/guide/dropdown' },
          { text: '输出形式', link: '/guide/output-formats' },
          { text: '项目结构', link: '/guide/structure' },
        ],
      },
      {
        text: 'API 参考',
        items: [
          { text: 'LayuiTree', link: '/api/tree' },
          { text: 'LayuiTable', link: '/api/table' },
          { text: 'LayuiPage', link: '/api/page' },
          { text: 'LayuiDropdown', link: '/api/dropdown' },
        ],
      },
    ],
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
