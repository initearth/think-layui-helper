<?php

declare(strict_types=1);

return [
    // 树形组件共享的源字段映射（LayuiTree / LayuiTreeTable / LayuiMenu / LayuiNav / LayuiSelect）
    'tree' => [
        'id'       => 'id',
        'pid'      => 'pid',
        'title'    => 'title',
        'children' => 'children',

        // 标识无子级的最终栏目（可写入内容）；设为空字符串可关闭输出
        'is_last'  => 'is_last',

        // 树节点状态源字段，统一输出为 Layui 标准布尔 checked / disabled；设为空字符串可关闭
        'checked'  => 'checked',
        'disabled' => 'disabled',
    ],

    // LayuiTree::toTree() 的默认输出选项；childrenKey / isLastKey 为 null 时沿用 tree 共享映射
    'layui_tree' => [
        'rootPid'     => null,
        'childrenKey' => null,
        'isLastKey'   => null,
    ],

    // LayuiTreeTable::toTreeTable() 的默认输出选项；isLastKey 为 null 时沿用 tree 共享映射
    'layui_tree_table' => [
        'rootPid'     => null,
        'pidKey'      => 'parentId',
        'isParentKey' => 'isParent',
        'isLastKey'   => null,
    ],

    // LayuiMenu::toMenu() 的默认渲染选项
    'layui_menu' => [
        'id'       => null,
        'filter'   => null,
        'class'    => '',
        'href'     => 'javascript:;',
        'selected' => null,
        'expanded' => false,
    ],

    // LayuiNav::toNav() 的默认渲染选项
    'layui_nav' => [
        'id'        => null,
        'filter'    => null,
        'class'     => '',
        'href'      => 'javascript:;',
        'selected'  => null,
        'expanded'  => false,
        'tree'      => false,
        'side'      => false,
        'accordion' => false,
    ],

    // LayuiSelect::toSelect() 的默认渲染选项
    'layui_select' => [
        'name'            => null,
        'id'              => null,
        'class'           => '',
        'filter'          => null,
        'placeholder'     => '',
        'search'          => false,
        'creatable'       => false,
        'disabled'        => false,
        'selected'        => null,
        'disabledOptions' => null,
        'verify'          => null,
        'reqtext'         => null,
        'appendTo'        => null,
        'appendPosition'  => null,
        'groupSelectable' => false,
        'valueField'      => null,
    ],

    // LayuiTable 响应字段与请求参数
    'layui_table' => [
        'statusName'   => 'code',
        'statusCode'   => 0,
        'msgName'      => 'msg',
        'msg'          => '',
        'countName'    => 'count',
        'dataName'     => 'data',
        'pageName'     => 'page',
        'limitName'    => 'limit',
        'page'         => 1,
        'limit'        => 10,
        'maxLimit'     => 1000,
        'fieldName'    => 'field',
        'orderName'    => 'order',
        'defaultField' => '',
        'defaultOrder' => '',
    ],

    // LayuiPage 分页样式与自定义分页地址
    // url 支持 {page} / {curr} / {limit} / {offset} 占位符；留空时脚本跳转使用当前地址，静态链接生成 ?page={page}
    'layui_page' => [
        'elem'      => null,
        'count'     => 0,
        'curr'      => 1,
        'limit'     => 10,
        'limits'    => [10, 20, 30, 40, 50],
        'groups'    => 5,
        'layout'    => ['prev', 'page', 'next'],
        'first'     => null,       // null 沿用 Layui 默认，false 隐藏
        'last'      => null,       // null 自动取总页数，false 隐藏
        'prev'      => '上一页',
        'next'      => '下一页',
        'theme'     => null,       // 颜色值或自定义主题类名
        'hash'      => null,
        'url'       => '',
        'query'     => [],
        'pageName'  => 'page',
        'limitName' => 'limit',
        'jump'      => null,       // 自定义 JS 回调表达式，不能与 url 同时使用
    ],

    // LayuiDropdown 下拉菜单默认选项；elemJs / templetJs / ready / click / close / onClickOutside 为原始 JS 表达式
    'layui_dropdown' => [
        'elem'           => null,
        'elemJs'         => null,       // DOM 对象表达式（如表格行工具事件中的 that），与 elem 互斥
        'data'           => [],
        'id'             => null,
        'trigger'        => 'click',
        'closeOnClick'   => true,
        'show'           => false,
        'align'          => 'left',
        'isAllowSpread'  => true,
        'isSpreadItem'   => true,
        'accordion'      => false,
        'delay'          => [200, 300],
        'className'      => null,
        'style'          => null,
        'shade'          => 0,
        'templet'        => null,
        'templetJs'      => null,       // 函数式全局模板，与 templet 互斥
        'content'        => null,
        'clickScope'     => '',
        'customName'     => [],
        'ready'          => null,
        'click'          => null,
        'close'          => null,
        'onClickOutside' => null,
        'disabledIds'    => [],         // 按 id 禁用菜单项（与源数据 disabled 取并集）
    ],
];
