<?php

declare(strict_types=1);

namespace AdroSoftware\EpubBuilder\Renderers\Marks;

use AdroSoftware\EpubBuilder\Contracts\MarkHandlerInterface;

final class LinkMark implements MarkHandlerInterface
{
    public function render(string $content, array $mark): string
    {
        $attrs  = $mark['attrs'] ?? [];
        $href   = htmlspecialchars((string) ($attrs['href'] ?? '#'), ENT_XML1 | ENT_QUOTES, 'UTF-8');
        $target = $attrs['target'] ?? null;

        $targetAttr = '';
        $relAttr    = '';
        if ($target !== null && $target !== '') {
            $safeTarget = htmlspecialchars((string) $target, ENT_XML1 | ENT_QUOTES, 'UTF-8');
            $targetAttr = " target=\"{$safeTarget}\"";
            if ($target === '_blank') {
                $relAttr = ' rel="noopener noreferrer"';
            }
        }

        return "<a href=\"{$href}\"{$targetAttr}{$relAttr}>{$content}</a>";
    }
}
