<?php

declare(strict_types=1);

namespace AdroSoftware\EpubBuilder\Renderers\Nodes;

use AdroSoftware\EpubBuilder\Contracts\NodeHandlerInterface;

final class HardBreakNode implements NodeHandlerInterface
{
    public function render(array $node, callable $renderChildren): string
    {
        return '<br/>';
    }
}
