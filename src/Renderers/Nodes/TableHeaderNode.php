<?php

declare(strict_types=1);

namespace AdroSoftware\EpubBuilder\Renderers\Nodes;

use AdroSoftware\EpubBuilder\Contracts\NodeHandlerInterface;

final class TableHeaderNode implements NodeHandlerInterface
{
    public function render(array $node, callable $renderChildren): string
    {
        $attrs = $node['attrs'] ?? [];
        $attrString = $this->buildCellAttrs($attrs);

        /** @var array<int, array<string, mixed>> $children */
        $children = $node['content'] ?? [];
        return "<th{$attrString}>" . $renderChildren($children) . "</th>\n";
    }

    /**
     * @param array<string, mixed> $attrs
     */
    private function buildCellAttrs(array $attrs): string
    {
        $out = '';
        $colspan = max(0, min(1000, (int) ($attrs['colspan'] ?? 0)));
        $rowspan = max(0, min(1000, (int) ($attrs['rowspan'] ?? 0)));
        if ($colspan > 1) {
            $out .= " colspan=\"{$colspan}\"";
        }
        if ($rowspan > 1) {
            $out .= " rowspan=\"{$rowspan}\"";
        }
        return $out;
    }
}
