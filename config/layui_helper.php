<?php

declare(strict_types=1);

return [
    // LayuiTree 字段映射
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

    // LayuiTable 响应与请求参数
    'table' => [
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
