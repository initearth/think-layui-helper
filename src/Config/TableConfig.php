<?php

declare(strict_types=1);

namespace Initearth\ThinkLayuiHelper\Config;

use Initearth\ThinkLayuiHelper\Support\Arr;
use Initearth\ThinkLayuiHelper\Support\Values;
use InvalidArgumentException;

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
        // 响应字段支持点路径（如 rows.item）；请求参数名必须是单个标识符
        foreach ([$statusName, $msgName, $countName, $dataName] as $path) {
            Arr::segments($path);
        }
        foreach ([$pageName, $limitName, $fieldName, $orderName] as $name) {
            if (count(Arr::segments($name)) !== 1) {
                throw new InvalidArgumentException('Request parameter names must not contain dots.');
            }
        }
        if ($page < 1 || $limit < 1 || $maxLimit < 1) {
            throw new InvalidArgumentException('Table page, limit and maxLimit must be positive integers.');
        }
        if (!in_array(strtolower($defaultOrder), ['', 'asc', 'desc'], true)) {
            throw new InvalidArgumentException('Table defaultOrder must be empty, "asc" or "desc".');
        }
    }

    public static function fromArray(array $config = []): self
    {
        Arr::assertKnownKeys($config, array_keys(self::defaults()), 'table');
        $values = array_replace(self::defaults(), $config);

        return new self(
            statusName: Values::string($values['statusName'], 'table.statusName'),
            statusCode: Values::int($values['statusCode'], 'table.statusCode'),
            msgName: Values::string($values['msgName'], 'table.msgName'),
            msg: Values::string($values['msg'], 'table.msg'),
            countName: Values::string($values['countName'], 'table.countName'),
            dataName: Values::string($values['dataName'], 'table.dataName'),
            pageName: Values::string($values['pageName'], 'table.pageName'),
            limitName: Values::string($values['limitName'], 'table.limitName'),
            page: Values::int($values['page'], 'table.page'),
            limit: Values::int($values['limit'], 'table.limit'),
            maxLimit: Values::int($values['maxLimit'], 'table.maxLimit'),
            fieldName: Values::string($values['fieldName'], 'table.fieldName'),
            orderName: Values::string($values['orderName'], 'table.orderName'),
            defaultField: Values::string($values['defaultField'], 'table.defaultField'),
            defaultOrder: Values::string($values['defaultOrder'], 'table.defaultOrder'),
        );
    }

    public static function fromApp(): self
    {
        return self::fromArray(ComponentConfig::section('layui_table'));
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

    /** Layui table.render 的 response 覆盖项（parseData 会归一化为标准字段名） */
    public function clientResponse(): array
    {
        return $this->statusCode === 0 ? [] : ['statusCode' => $this->statusCode];
    }

    /** Layui table.render 的 request 覆盖项 */
    public function clientRequest(): array
    {
        $request = [];
        if ($this->pageName !== 'page') {
            $request['pageName'] = $this->pageName;
        }
        if ($this->limitName !== 'limit') {
            $request['limitName'] = $this->limitName;
        }

        return $request;
    }

    /** 响应字段与 Layui 默认字段名或结构不一致时，需要 parseData 转换 */
    public function needsParseData(): bool
    {
        return $this->statusName !== 'code'
            || $this->msgName !== 'msg'
            || $this->countName !== 'count'
            || $this->dataName !== 'data';
    }

    /** 生成将当前响应结构归一化为 Layui 标准格式的 parseData 函数表达式 */
    public function parseDataJs(): string
    {
        if (!$this->needsParseData()) {
            return '';
        }

        $expr = static fn (string $path): string => 'res.' . implode('?.', Arr::segments($path));

        return 'function(res){return {code:' . $expr($this->statusName)
            . ',msg:' . $expr($this->msgName)
            . ',count:' . $expr($this->countName)
            . ',data:' . $expr($this->dataName) . '};}';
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

}
