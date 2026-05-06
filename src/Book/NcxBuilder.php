<?php

declare(strict_types=1);

namespace AdroSoftware\EpubBuilder\Book;

use AdroSoftware\EpubBuilder\Contracts\BookMetadataInterface;

/**
 * Generates the legacy EPUB 2 NCX (Navigation Control file for XML) document.
 *
 * EPUB 3 supersedes NCX with the XHTML nav doc, but many readers (older Kindle
 * apps, Adobe Digital Editions before v4, calibre's older table-of-contents
 * UI) still fall back to NCX when present. EPUBCheck doesn't require it; we
 * include it for cross-reader robustness.
 *
 * Spec: https://idpf.org/epub/20/spec/OPF_2.0.1_draft.htm#Section2.4.1
 */
final class NcxBuilder
{
    public function build(BookMetadataInterface $metadata, TocBuilder $tocBuilder, string $chapterDir = 'chapters/'): string
    {
        $entries = $tocBuilder->toNestedArray();
        $playOrder = 0;
        $depth = 0;
        $navPoints = $this->renderEntries($entries, $chapterDir, $playOrder, $depth, 1);

        $uid    = $this->escape($metadata->getIdentifier());
        $title  = $this->escape($metadata->getTitle());
        $author = $this->escape($metadata->getAuthors()[0] ?? '');

        $authorBlock = $author !== ''
            ? "  <docAuthor><text>{$author}</text></docAuthor>\n"
            : '';

        return <<<XML
        <?xml version="1.0" encoding="UTF-8"?>
        <!DOCTYPE ncx PUBLIC "-//NISO//DTD ncx 2005-1//EN" "http://www.daisy.org/z3986/2005/ncx-2005-1.dtd">
        <ncx xmlns="http://www.daisy.org/z3986/2005/ncx/" version="2005-1">
          <head>
            <meta name="dtb:uid" content="{$uid}"/>
            <meta name="dtb:depth" content="{$depth}"/>
            <meta name="dtb:totalPageCount" content="0"/>
            <meta name="dtb:maxPageNumber" content="0"/>
          </head>
          <docTitle><text>{$title}</text></docTitle>
        {$authorBlock}  <navMap>
        {$navPoints}  </navMap>
        </ncx>
        XML;
    }

    /**
     * @param TocEntry[] $entries
     */
    private function renderEntries(
        array $entries,
        string $chapterDir,
        int &$playOrder,
        int &$depth,
        int $currentDepth,
    ): string {
        if ($entries === []) {
            return '';
        }

        if ($currentDepth > $depth) {
            $depth = $currentDepth;
        }

        $out = '';
        foreach ($entries as $entry) {
            $playOrder++;
            $myOrder = $playOrder;

            $hrefRaw = $chapterDir . $entry->chapterFilename;
            if ($entry->id !== '') {
                $hrefRaw .= '#' . $entry->id;
            }
            $href  = $this->escape($hrefRaw);
            $label = $this->escape($entry->title);
            $idAttr = $this->escape("navpoint-{$myOrder}");

            $children = '';
            if ($entry->children !== []) {
                $children = $this->renderEntries($entry->children, $chapterDir, $playOrder, $depth, $currentDepth + 1);
            }

            if ($children !== '') {
                $out .= "    <navPoint id=\"{$idAttr}\" playOrder=\"{$myOrder}\">\n"
                     .  "      <navLabel><text>{$label}</text></navLabel>\n"
                     .  "      <content src=\"{$href}\"/>\n"
                     .  $children
                     .  "    </navPoint>\n";
            } else {
                $out .= "    <navPoint id=\"{$idAttr}\" playOrder=\"{$myOrder}\">\n"
                     .  "      <navLabel><text>{$label}</text></navLabel>\n"
                     .  "      <content src=\"{$href}\"/>\n"
                     .  "    </navPoint>\n";
            }
        }
        return $out;
    }

    private function escape(string $text): string
    {
        return htmlspecialchars($text, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }
}
