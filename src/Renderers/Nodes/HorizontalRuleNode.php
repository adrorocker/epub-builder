<?php

declare(strict_types=1);

namespace AdroSoftware\EpubBuilder\Renderers\Nodes;

use AdroSoftware\EpubBuilder\Contracts\NodeHandlerInterface;

final class HorizontalRuleNode implements NodeHandlerInterface
{
    public function render(array $node, callable $renderChildren): string
    {
        return "<hr/>\n";
    }
}
