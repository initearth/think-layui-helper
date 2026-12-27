<?php

namespace Initearth\ThinkLayuiHelper\Support;

/**
 * HTML 与 JSON 属性输出工具
 */
final class Html
{
    private const JSON_FLAGS = JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES;

    /**
     * HTML 转义
     */
    public static function escape(string $value, bool $escape = true): string
    {
        return $escape ? htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') : $value;
    }

    /**
     * 编码为可嵌入属性的 JSON
     */
    public static function encode(array $data): string
    {
        $json = json_encode($data, self::JSON_FLAGS);

        return $json === false ? '{}' : $json;
    }

    /**
     * 将 JSON 安全地放入单引号包裹的 HTML 属性中
     */
    public static function jsonAttribute(array $data, bool $escape = true): string
    {
        $json = self::encode($data);
        if (!$escape) {
            return $json;
        }

        return str_replace(
            ['&', "'", '<', '>'],
            ['&amp;', '&#039;', '&lt;', '&gt;'],
            $json
        );
    }
}
