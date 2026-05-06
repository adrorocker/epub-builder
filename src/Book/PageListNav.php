<?php

declare(strict_types=1);

namespace AdroSoftware\EpubBuilder\Book;

final class PageListNav
{
    public function render(PageListBuilder $pageListBuilder, string $chapterDir = 'chapters/'): string
    {
        if ($pageListBuilder->isEmpty()) {
            return '';
        }

        $items = [];
        foreach ($pageListBuilder->getEntries() as $entry) {
            $href = htmlspecialchars(
                $chapterDir . $entry['chapterFilename'] . '#' . $entry['anchorId'],
                ENT_XML1 | ENT_QUOTES,
                'UTF-8'
            );
            $label = htmlspecialchars($entry['label'], ENT_XML1 | ENT_QUOTES, 'UTF-8');
            $items[] = "        <li><a href=\"{$href}\">{$label}</a></li>";
        }
        $body = implode("\n", $items);

        return <<<XHTML
        <nav epub:type="page-list" id="page-list" hidden="hidden">
              <h2>Page List</h2>
              <ol>
        {$body}
              </ol>
            </nav>
        XHTML;
    }
}
