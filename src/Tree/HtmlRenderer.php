<?php

namespace Initearth\ThinkLayuiHelper\Tree;

use Initearth\ThinkLayuiHelper\Support\Html;

/**
 * Layui menu / nav HTML 渲染公共能力
 */
abstract class HtmlRenderer
{
    public function __construct(protected FieldMap $fields)
    {
    }

    /**
     * 组装 ul 容器属性
     */
    protected function containerAttributes(string $class, array $options, bool $accordion = false): string
    {
        $escape = (bool) $options['escape'];
        $attrs  = ['class="' . Html::escape(trim($class), $escape) . '"'];

        if (!is_null($options['id']) && $options['id'] !== '') {
            $attrs[] = 'id="' . Html::escape((string) $options['id'], $escape) . '"';
        }
        if (!is_null($options['filter']) && $options['filter'] !== '') {
            $attrs[] = 'lay-filter="' . Html::escape((string) $options['filter'], $escape) . '"';
        }
        if ($accordion) {
            $attrs[] = 'lay-accordion';
        }

        return implode(' ', $attrs);
    }

    /**
     * 获取节点链接：节点自带 href 优先，其次回调，最后使用统一默认值
     */
    protected function nodeHref(array $node, array $options): string
    {
        if (isset($node['href']) && $node['href'] !== '') {
            return (string) $node['href'];
        }
        if (is_callable($options['href'])) {
            return (string) call_user_func($options['href'], $node);
        }

        return (string) $options['href'];
    }

    /**
     * 判断节点是否命中选中/展开标记
     *
     * @param mixed $id
     * @param mixed $flag true / false / 单个 id / id 数组
     */
    protected function isFlagged($id, $flag): bool
    {
        if (is_bool($flag)) {
            return $flag;
        }
        if (is_array($flag)) {
            foreach ($flag as $item) {
                if ((string) $item === (string) $id) {
                    return true;
                }
            }
            return false;
        }
        if (is_null($flag)) {
            return false;
        }

        return (string) $flag === (string) $id;
    }

    protected function escape(string $value, bool $escape): string
    {
        return Html::escape($value, $escape);
    }
}
