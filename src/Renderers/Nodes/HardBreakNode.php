<?php

declare(strict_types=1);

namespace Epub\Builder\Renderers\Nodes;

use Epub\Builder\Contracts\NodeHandlerInterface;

final class HardBreakNode implements NodeHandlerInterface
{
    public function render(array $node, callable $renderChildren): string
    {
        return '<br/>';
    }
}
