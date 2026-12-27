<?php

return [
    // 树形组件（LayuiTree）配置
    'tree' => [
        // 主键字段名
        'id'       => 'id',

        // 父级字段名
        'pid'      => 'pid',

        // 名称字段名
        'title'    => 'title',

        // toTree() 输出的子级字段名
        'children' => 'children',
    ],

    // 表格组件（LayuiTable）配置
    'table' => [
        // 异步响应字段
        'statusName' => 'code',
        'statusCode' => 0,
        'msgName'    => 'msg',
        'msg'        => '',
        'countName'  => 'count',
        'dataName'   => 'data',

        // 分页参数名与默认值
        'pageName'   => 'page',
        'limitName'  => 'limit',
        'page'       => 1,
        'limit'      => 10,
        'maxLimit'   => 1000,

        // 排序参数名与默认值
        'fieldName'   => 'field',
        'orderName'   => 'order',
        'defaultField' => '',
        'defaultOrder' => '',
    ],
];
