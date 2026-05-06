<?php

declare(strict_types=1);

namespace Epub\Builder\Renderers\Nodes;

use Epub\Builder\Contracts\NodeHandlerInterface;

final class BlockquoteNode implements NodeHandlerInterface
{
    public function render(array $node, callable $renderChildren): string
    {
        /** @var array<int, array<string, mixed>> $children */
        $children = $node['content'] ?? [];
        return "<blockquote>\n" . $renderChildren($children) . "</blockquote>\n";
    }
}
