<?php

declare(strict_types=1);

namespace Epub\Builder\Renderers\Nodes;

use Epub\Builder\Contracts\NodeHandlerInterface;

final class OrderedListNode implements NodeHandlerInterface
{
    public function render(array $node, callable $renderChildren): string
    {
        $start = (int) (($node['attrs'] ?? [])['start'] ?? 1);
        $startAttr = $start !== 1 ? " start=\"{$start}\"" : '';

        /** @var array<int, array<string, mixed>> $children */
        $children = $node['content'] ?? [];
        return "<ol{$startAttr}>\n" . $renderChildren($children) . "</ol>\n";
    }
}
