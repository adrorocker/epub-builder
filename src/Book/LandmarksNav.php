<?php

declare(strict_types=1);

namespace AdroSoftware\EpubBuilder\Book;

final class LandmarksNav
{
    public function render(bool $hasCover, string $firstChapterFilename): string
    {
        // EPUB 3.3 §6.4 (epub-packages-33) requires landmark items to reference
        // spine resources. The nav document itself (properties="nav") is not a
        // spine item, so we deliberately omit a `epub:type="toc"` landmark —
        // the nav doc is already the canonical TOC by virtue of properties="nav".
        $items = [];

        if ($hasCover) {
            $items[] = '<li><a epub:type="cover" href="chapters/cover.xhtml">Cover</a></li>';
        }

        $firstSafe = htmlspecialchars($firstChapterFilename, ENT_XML1 | ENT_QUOTES, 'UTF-8');
        $items[] = "<li><a epub:type=\"bodymatter\" href=\"chapters/{$firstSafe}\">Start of Content</a></li>";

        $body = "      " . implode("\n      ", $items);

        return <<<XHTML
        <nav epub:type="landmarks" id="landmarks">
              <h2>Guide</h2>
              <ol>
        {$body}
              </ol>
            </nav>
        XHTML;
    }
}
