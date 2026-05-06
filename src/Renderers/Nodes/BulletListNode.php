<?php

declare(strict_types=1);

namespace AdroSoftware\EpubBuilder\Renderers\Nodes;

use AdroSoftware\EpubBuilder\Contracts\NodeHandlerInterface;

final class BulletListNode implements NodeHandlerInterface
{
    public function render(array $node, callable $renderChildren): string
    {
        /** @var array<int, array<string, mixed>> $children */
        $children = $node['content'] ?? [];
        return "<ul>\n" . $renderChildren($children) . "</ul>\n";
    }
}
