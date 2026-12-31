<?php

declare(strict_types=1);

namespace Initearth\ThinkLayuiHelper\Config;

use InvalidArgumentException;
use think\Container;

/**
 * 表格组件响应字段与请求参数配置
 */
final readonly class TableConfig
{
    public function __construct(
        public string $statusName = 'code',
        public int $statusCode = 0,
        public string $msgName = 'msg',
        public string $msg = '',
        public string $countName = 'count',
        public string $dataName = 'data',
        public string $pageName = 'page',
        public string $limitName = 'limit',
        public int $page = 1,
        public int $limit = 10,
        public int $maxLimit = 1000,
        public string $fieldName = 'field',
        public string $orderName = 'order',
        public string $defaultField = '',
        public string $defaultOrder = '',
    ) {
        foreach ([$statusName, $msgName, $countName, $dataName, $pageName, $limitName, $fieldName, $orderName] as $name) {
            if ($name === '') {
                throw new InvalidArgumentException('Table field names must not be empty.');
            }
        }
        if ($page < 1 || $limit < 1 || $maxLimit < 1) {
            throw new InvalidArgumentException('Table page, limit and maxLimit must be positive integers.');
        }
    }

    public static function fromArray(array $config = []): self
    {
        self::assertKnownKeys($config, array_keys(self::defaults()));
        $values = array_replace(self::defaults(), $config);

        return new self(
            statusName: (string) $values['statusName'],
            statusCode: (int) $values['statusCode'],
            msgName: (string) $values['msgName'],
            msg: (string) $values['msg'],
            countName: (string) $values['countName'],
            dataName: (string) $values['dataName'],
            pageName: (string) $values['pageName'],
            limitName: (string) $values['limitName'],
            page: (int) $values['page'],
            limit: (int) $values['limit'],
            maxLimit: (int) $values['maxLimit'],
            fieldName: (string) $values['fieldName'],
            orderName: (string) $values['orderName'],
            defaultField: (string) $values['defaultField'],
            defaultOrder: (string) $values['defaultOrder'],
        );
    }

    public static function fromApp(): self
    {
        $container = Container::getInstance();
        $config    = $container->has('config')
            ? (array) $container->make('config')->get('layui_helper.table', [])
            : [];

        return self::fromArray($config);
    }

    public function with(array $overrides): self
    {
        return self::fromArray(array_replace($this->toArray(), $overrides));
    }

    public function toArray(): array
    {
        return [
            'statusName'   => $this->statusName,
            'statusCode'   => $this->statusCode,
            'msgName'      => $this->msgName,
            'msg'          => $this->msg,
            'countName'    => $this->countName,
            'dataName'     => $this->dataName,
            'pageName'     => $this->pageName,
            'limitName'    => $this->limitName,
            'page'         => $this->page,
            'limit'        => $this->limit,
            'maxLimit'     => $this->maxLimit,
            'fieldName'    => $this->fieldName,
            'orderName'    => $this->orderName,
            'defaultField' => $this->defaultField,
            'defaultOrder' => $this->defaultOrder,
        ];
    }

    private static function defaults(): array
    {
        return [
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
        ];
    }

    private static function assertKnownKeys(array $config, array $allowed): void
    {
        $unknown = array_diff(array_keys($config), $allowed);
        if ($unknown !== []) {
            throw new InvalidArgumentException('Unknown table config key(s): ' . implode(', ', $unknown));
        }
    }
}
