<?php

declare(strict_types=1);

return [
    // LayuiTree 字段映射
    'tree' => [
        'id'       => 'id',
        'pid'      => 'pid',
        'title'    => 'title',
        'children' => 'children',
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
