<?php

declare(strict_types=1);

namespace AdroSoftware\EpubBuilder\Contracts;

interface NodeHandlerInterface
{
    /**
     * Render a single Tiptap node into an XHTML string fragment.
     *
     * @param  array<string, mixed>            $node           The raw Tiptap node array
     * @param  callable(array<int, array<string, mixed>>): string $renderChildren Recurse into a list of child nodes
     * @return string
     */
    public function render(array $node, callable $renderChildren): string;
}
