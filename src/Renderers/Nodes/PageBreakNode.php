<?php

declare(strict_types=1);

namespace AdroSoftware\EpubBuilder\Renderers\Nodes;

use AdroSoftware\EpubBuilder\Book\PageListBuilder;
use AdroSoftware\EpubBuilder\Contracts\NodeHandlerInterface;

final class PageBreakNode implements NodeHandlerInterface
{
    private string $currentChapterFilename = 'chapter-001.xhtml';

    public function __construct(private readonly PageListBuilder $pageListBuilder)
    {
    }

    public function setCurrentChapter(string $chapterFilename): void
    {
        $this->currentChapterFilename = $chapterFilename;
    }

    public function render(array $node, callable $renderChildren): string
    {
        $attrs = $node['attrs'] ?? [];
        $label = (string) ($attrs['label'] ?? ($attrs['page'] ?? ''));
        if ($label === '') {
            $label = (string) ($this->pageListBuilder->count() + 1);
        }

        $anchorId = $this->pageListBuilder->register($label, $this->currentChapterFilename);

        $idSafe    = htmlspecialchars($anchorId, ENT_XML1 | ENT_QUOTES, 'UTF-8');
        $labelSafe = htmlspecialchars($label, ENT_XML1 | ENT_QUOTES, 'UTF-8');

        return "<span epub:type=\"pagebreak\" id=\"{$idSafe}\" title=\"{$labelSafe}\" role=\"doc-pagebreak\"/>\n";
    }
}
