<?php

declare(strict_types=1);

namespace AdroSoftware\EpubBuilder\Book;

final class TocBuilder
{
    /** @var TocEntry[] */
    private array $entries = [];

    /** @var array<string, int> Used to ensure id uniqueness */
    private array $idCounts = [];

    /**
     * Register a TOC entry. Returns the slug-id used for the heading anchor.
     *
     * @param int    $level     1-6 (h1..h6 logical level for nesting)
     * @param string $title     Display text
     * @param string $chapterId The chapter identifier (e.g. "chapter-001" or "cover")
     * @param string $chapterFilename The chapter filename inside OEBPS/chapters/ (e.g. "chapter-001.xhtml")
     */
    public function register(int $level, string $title, string $chapterId, string $chapterFilename): string
    {
        $level = max(1, min(6, $level));

        $base = $this->slugify($title);
        if ($base === '') {
            $base = 'section';
        }

        $id = $base;
        $count = $this->idCounts[$base] ?? 0;
        if ($count > 0) {
            $id = "{$base}-{$count}";
        }
        $this->idCounts[$base] = $count + 1;

        $this->entries[] = new TocEntry($level, $id, $title, $chapterId, $chapterFilename);
        return $id;
    }

    /**
     * Register a top-level chapter entry. Generates a unique slug (used as the
     * id of the chapter-title H1 that EpubBuilder prepends to the chapter body)
     * and returns it so the caller can apply the same id to the heading.
     */
    public function registerChapter(string $title, string $chapterId, string $chapterFilename): string
    {
        $base = $this->slugify($title);
        if ($base === '') {
            $base = 'chapter';
        }

        $id = $base;
        $count = $this->idCounts[$base] ?? 0;
        if ($count > 0) {
            $id = "{$base}-{$count}";
        }
        $this->idCounts[$base] = $count + 1;

        $this->entries[] = new TocEntry(1, $id, $title, $chapterId, $chapterFilename);
        return $id;
    }

    /** @return TocEntry[] */
    public function getEntries(): array
    {
        return $this->entries;
    }

    public function isEmpty(): bool
    {
        return $this->entries === [];
    }

    /** @return TocEntry[] */
    public function toNestedArray(): array
    {
        $root = [];
        /** @var array<int, TocEntry> $stack indexed by level */
        $stack = [];

        foreach ($this->entries as $entry) {
            // Reset entry's children list (we may rebuild more than once)
            $entry->children = [];

            // Pop the stack until we find a parent with a lower level
            foreach (array_keys($stack) as $stackedLevel) {
                if ($stackedLevel >= $entry->level) {
                    unset($stack[$stackedLevel]);
                }
            }

            $parentLevel = empty($stack) ? null : max(array_keys($stack));
            if ($parentLevel === null) {
                $root[] = $entry;
            } else {
                $stack[$parentLevel]->children[] = $entry;
            }

            $stack[$entry->level] = $entry;
        }

        return $root;
    }

    public function toNavXhtml(string $chapterDir = 'chapters/'): string
    {
        if ($this->isEmpty()) {
            return '<nav epub:type="toc" id="toc"><h1>Table of Contents</h1><ol></ol></nav>';
        }

        $tree = $this->toNestedArray();
        $list = $this->renderList($tree, $chapterDir);

        return <<<XHTML
        <nav epub:type="toc" id="toc">
              <h1>Table of Contents</h1>
        {$list}
            </nav>
        XHTML;
    }

    /**
     * @param TocEntry[] $entries
     */
    private function renderList(array $entries, string $chapterDir, int $depth = 0): string
    {
        $indent = str_repeat('  ', $depth + 3);
        $itemIndent = str_repeat('  ', $depth + 4);
        $items = [];
        foreach ($entries as $entry) {
            $hrefRaw = $chapterDir . $entry->chapterFilename;
            if ($entry->id !== '') {
                $hrefRaw .= '#' . $entry->id;
            }
            $href  = htmlspecialchars($hrefRaw, ENT_XML1 | ENT_QUOTES, 'UTF-8');
            $title = htmlspecialchars($entry->title, ENT_XML1 | ENT_QUOTES, 'UTF-8');

            if ($entry->children !== []) {
                $childList = $this->renderList($entry->children, $chapterDir, $depth + 2);
                $items[] = "{$itemIndent}<li><a href=\"{$href}\">{$title}</a>\n{$childList}\n{$itemIndent}</li>";
            } else {
                $items[] = "{$itemIndent}<li><a href=\"{$href}\">{$title}</a></li>";
            }
        }

        $body = implode("\n", $items);
        return "{$indent}<ol>\n{$body}\n{$indent}</ol>";
    }

    public function reset(): void
    {
        $this->entries = [];
        $this->idCounts = [];
    }

    private function slugify(string $text): string
    {
        $text = strtolower($text);
        // Transliterate accented characters to ASCII when iconv is available
        if (function_exists('iconv')) {
            $converted = @iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $text);
            if ($converted !== false) {
                $text = $converted;
            }
        }
        $text = (string) preg_replace('/[^a-z0-9]+/', '-', $text);
        $text = (string) preg_replace('/-+/', '-', $text);
        return trim($text, '-');
    }
}
