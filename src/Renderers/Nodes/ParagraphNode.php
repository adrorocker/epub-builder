<?php

declare(strict_types=1);

namespace Epub\Builder\Renderers\Nodes;

use Epub\Builder\Contracts\NodeHandlerInterface;

final class ParagraphNode implements NodeHandlerInterface
{
    public function render(array $node, callable $renderChildren): string
    {
        /** @var array<int, array<string, mixed>> $children */
        $children = $node['content'] ?? [];
        $content = $renderChildren($children);

        if (trim(strip_tags($content)) === '') {
            return "<p>\u{00A0}</p>\n";
        }

        return "<p>{$content}</p>\n";
    }
}
