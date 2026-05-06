<?php

declare(strict_types=1);

namespace AdroSoftware\EpubBuilder\Renderers\Nodes;

use AdroSoftware\EpubBuilder\Book\TocBuilder;
use AdroSoftware\EpubBuilder\Contracts\NodeHandlerInterface;

final class HeadingNode implements NodeHandlerInterface
{
    private string $currentChapterId = 'chapter-001';
    private string $currentChapterFilename = 'chapter-001.xhtml';
    private int $levelOffset = 0;

    public function __construct(private readonly TocBuilder $tocBuilder)
    {
    }

    public function setCurrentChapter(string $chapterId, string $chapterFilename, int $levelOffset = 0): void
    {
        $this->currentChapterId = $chapterId;
        $this->currentChapterFilename = $chapterFilename;
        $this->levelOffset = $levelOffset;
    }

    public function render(array $node, callable $renderChildren): string
    {
        $rawLevel = (int) (($node['attrs'] ?? [])['level'] ?? 1);
        // Apply the level offset to BOTH the rendered tag and the TOC nesting,
        // so inner headings stay subordinate to the chapter-title H1 that
        // EpubBuilder prepends to every chapter body.
        $level = max(1, min(6, $rawLevel + $this->levelOffset));

        /** @var array<int, array<string, mixed>> $children */
        $children = $node['content'] ?? [];
        $content = $renderChildren($children);

        $text = trim(strip_tags($content));
        if ($text === '') {
            $text = 'section';
        }

        $id = $this->tocBuilder->register(
            $level,
            $text,
            $this->currentChapterId,
            $this->currentChapterFilename,
        );

        return "<h{$level} id=\"{$id}\">{$content}</h{$level}>\n";
    }
}
