<?php

declare(strict_types=1);

namespace Epub\Builder\Renderers\Nodes;

use Epub\Builder\Contracts\NodeHandlerInterface;

final class TableRowNode implements NodeHandlerInterface
{
    public function render(array $node, callable $renderChildren): string
    {
        /** @var array<int, array<string, mixed>> $children */
        $children = $node['content'] ?? [];
        return "<tr>\n" . $renderChildren($children) . "</tr>\n";
    }
}
