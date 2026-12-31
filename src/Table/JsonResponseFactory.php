<?php

declare(strict_types=1);

namespace Initearth\ThinkLayuiHelper\Table;

use Initearth\ThinkResponse\http\JsonResponse;
use Initearth\ThinkResponse\support\formatting\ResponseFactory;
use Initearth\ThinkResponse\value\Code;
use Initearth\ThinkResponse\value\ResponseConfig;
use think\App;
use think\Container;

/**
 * 通过 initearth/think-response 创建统一的 JsonResponse
 *
 * 保持 Layui 所需的数据协议不变，仅统一响应对象、HTTP 状态码、头与选项。
 */
final class JsonResponseFactory
{
    public static function create(
        array $payload,
        int $httpStatus = 200,
        array $headers = [],
        array $options = [],
    ): JsonResponse {
        $container = Container::getInstance();
        if (!$container->has(ResponseFactory::class)) {
            $config = $container->has('config')
                ? (array) $container->make('config')->get('think_response', [])
                : [];
            $container->instance(
                ResponseFactory::class,
                new ResponseFactory($container->make(App::class), ResponseConfig::fromArray($config))
            );
        }

        return $container->make(ResponseFactory::class)->create(
            $payload,
            Code::parse($httpStatus),
            $headers,
            $options
        );
    }
}
