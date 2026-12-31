<?php

declare(strict_types=1);

namespace Initearth\ThinkLayuiHelper\Table;

use Initearth\ThinkLayuiHelper\Config\TableConfig;
use Initearth\ThinkLayuiHelper\Support\Arr;
use InvalidArgumentException;
use think\Collection;
use think\Paginator;
use Traversable;

/**
 * Layui table 异步数据响应构建器
 */
final class ResponseBuilder
{
    /** @return array<string, mixed> */
    public static function response(mixed $data, TableConfig $config, ?int $count = null): array
    {
        [$items, $total] = self::normalize($data, $count);
        $result = [];

        Arr::set($result, $config->statusName, $config->statusCode);
        Arr::set($result, $config->msgName, $config->msg);
        Arr::set($result, $config->countName, $total);
        Arr::set($result, $config->dataName, $items);

        return $result;
    }

    /** @return array<string, mixed> */
    public static function error(TableConfig $config, string $message, int $code): array
    {
        $result = [];
        Arr::set($result, $config->statusName, $code);
        Arr::set($result, $config->msgName, $message);

        return $result;
    }

    /** @return array{0: list<array>, 1: int} */
    private static function normalize(mixed $data, ?int $count): array
    {
        if ($data instanceof Paginator) {
            $count ??= $data->total();
            $data   = $data->items();
        }
        if ($data instanceof Collection) {
            $data = $data->toArray();
        }
        if ($data instanceof Traversable) {
            $data = iterator_to_array($data);
        }
        if (is_object($data) && method_exists($data, 'toArray')) {
            $data = $data->toArray();
        }
        if (!is_array($data)) {
            throw new InvalidArgumentException('Table data must be an array, Paginator, Collection or Traversable.');
        }

        $count ??= count($data);
        $items = [];
        foreach (array_values($data) as $item) {
            if (is_object($item) && method_exists($item, 'toArray')) {
                $item = $item->toArray();
            }
            if (!is_array($item)) {
                throw new InvalidArgumentException('Table row must be an array or an object with toArray().');
            }
            $items[] = $item;
        }

        return [$items, $count];
    }
}
