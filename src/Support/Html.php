<?php

declare(strict_types=1);

namespace Initearth\ThinkLayuiHelper\Support;

use JsonException;

/**
 * HTML 与 JSON 属性输出
 */
final class Html
{
    public static function escape(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    /**
     * 编码为可安全放入单引号 HTML 属性的 JSON
     */
    public static function jsonAttribute(array $data): string
    {
        $json = json_encode(
            $data,
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR
        );

        return str_replace(
            ['&', "'", '<', '>'],
            ['&amp;', '&#039;', '&lt;', '&gt;'],
            $json
        );
    }
}
