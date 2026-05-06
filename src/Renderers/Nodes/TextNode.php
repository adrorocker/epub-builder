<?php

declare(strict_types=1);

namespace Epub\Builder\Renderers\Nodes;

use Epub\Builder\Contracts\NodeHandlerInterface;
use Epub\Builder\Renderers\MarkRegistry;

final class TextNode implements NodeHandlerInterface
{
    public function __construct(private readonly MarkRegistry $markRegistry)
    {
    }

    public function render(array $node, callable $renderChildren): string
    {
        $text = htmlspecialchars((string) ($node['text'] ?? ''), ENT_XML1 | ENT_QUOTES, 'UTF-8');

        /** @var array<int, array<string, mixed>> $marks */
        $marks = $node['marks'] ?? [];

        // Apply marks in original order so the FIRST mark wraps the text first
        // (innermost) and the LAST mark wraps last (outermost). This matches Tiptap's
        // convention: marks listed first in the array are the innermost wrappers.
        foreach ($marks as $mark) {
            if (!is_array($mark) || !isset($mark['type'])) {
                continue;
            }
            $handler = $this->markRegistry->resolve((string) $mark['type']);
            if ($handler !== null) {
                $text = $handler->render($text, $mark);
            }
        }

        return $text;
    }
}
