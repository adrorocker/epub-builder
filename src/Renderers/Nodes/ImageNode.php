<?php

declare(strict_types=1);

namespace AdroSoftware\EpubBuilder\Renderers\Nodes;

use AdroSoftware\EpubBuilder\Contracts\NodeHandlerInterface;
use AdroSoftware\EpubBuilder\Epub\AssetManager;

final class ImageNode implements NodeHandlerInterface
{
    public function __construct(private readonly AssetManager $assetManager)
    {
    }

    public function render(array $node, callable $renderChildren): string
    {
        $attrs = $node['attrs'] ?? [];
        $src   = (string) ($attrs['src'] ?? '');
        $alt   = (string) ($attrs['alt'] ?? '');
        $title = $attrs['title'] ?? null;

        if ($src === '') {
            return '';
        }

        $epubSrc = $this->assetManager->addImage($src);

        $altSafe = htmlspecialchars($alt, ENT_XML1 | ENT_QUOTES, 'UTF-8');
        $srcSafe = htmlspecialchars($epubSrc, ENT_XML1 | ENT_QUOTES, 'UTF-8');

        $titleAttr = '';
        if (is_string($title) && $title !== '') {
            $titleSafe = htmlspecialchars($title, ENT_XML1 | ENT_QUOTES, 'UTF-8');
            $titleAttr = " title=\"{$titleSafe}\"";
        }

        return "<figure>\n  <img src=\"{$srcSafe}\" alt=\"{$altSafe}\"{$titleAttr}/>\n</figure>\n";
    }
}
