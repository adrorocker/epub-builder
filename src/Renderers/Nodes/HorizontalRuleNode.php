<?php

declare(strict_types=1);

namespace Epub\Builder\Renderers\Nodes;

use Epub\Builder\Contracts\NodeHandlerInterface;

final class HorizontalRuleNode implements NodeHandlerInterface
{
    public function render(array $node, callable $renderChildren): string
    {
        return "<hr/>\n";
    }
}
