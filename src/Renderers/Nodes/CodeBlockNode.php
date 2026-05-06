<?php

declare(strict_types=1);

namespace AdroSoftware\EpubBuilder\Renderers\Nodes;

use AdroSoftware\EpubBuilder\Contracts\NodeHandlerInterface;

final class CodeBlockNode implements NodeHandlerInterface
{
    public function render(array $node, callable $renderChildren): string
    {
        $language = (string) (($node['attrs'] ?? [])['language'] ?? '');

        // Code blocks contain raw text nodes; we escape their literal text directly
        // (without applying marks) since code blocks should be verbatim.
        $text = '';
        foreach ($node['content'] ?? [] as $child) {
            if (is_array($child) && ($child['type'] ?? null) === 'text') {
                $text .= (string) ($child['text'] ?? '');
            }
        }

        $escaped = htmlspecialchars($text, ENT_XML1 | ENT_QUOTES, 'UTF-8');

        if ($language !== '') {
            $langSafe = htmlspecialchars($language, ENT_XML1 | ENT_QUOTES, 'UTF-8');
            return "<pre><code class=\"language-{$langSafe}\">{$escaped}</code></pre>\n";
        }

        return "<pre><code>{$escaped}</code></pre>\n";
    }
}
