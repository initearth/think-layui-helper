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
];
