<?php

declare(strict_types=1);

namespace AdroSoftware\EpubBuilder\Tests\Renderers\Nodes;

use AdroSoftware\EpubBuilder\Book\TocBuilder;
use AdroSoftware\EpubBuilder\Renderers\Nodes\HeadingNode;
use PHPUnit\Framework\TestCase;

final class HeadingNodeTest extends TestCase
{
    public function testLevelOneHeading(): void
    {
        $toc = new TocBuilder();
        $heading = new HeadingNode($toc);
        $heading->setCurrentChapter('chapter-001', 'chapter-001.xhtml');

        $output = $heading->render(
            ['type' => 'heading', 'attrs' => ['level' => 1], 'content' => []],
            fn(array $children): string => 'Hello'
        );

        self::assertStringStartsWith('<h1 id="', $output);
        self::assertStringEndsWith("</h1>\n", $output);
        self::assertStringContainsString('Hello', $output);
    }

    public function testRegistersWithTocBuilder(): void
    {
        $toc = new TocBuilder();
        $heading = new HeadingNode($toc);
        $heading->setCurrentChapter('chapter-001', 'chapter-001.xhtml');

        $heading->render(
            ['type' => 'heading', 'attrs' => ['level' => 2], 'content' => []],
            fn(array $children): string => 'Section'
        );

        $entries = $toc->getEntries();
        self::assertCount(1, $entries);
        self::assertSame('Section', $entries[0]->title);
        self::assertSame('chapter-001', $entries[0]->chapterId);
        self::assertSame('chapter-001.xhtml', $entries[0]->chapterFilename);
    }

    public function testHeadingIdMatchesTocEntryId(): void
    {
        $toc = new TocBuilder();
        $heading = new HeadingNode($toc);
        $heading->setCurrentChapter('chapter-001', 'chapter-001.xhtml');

        $output = $heading->render(
            ['type' => 'heading', 'attrs' => ['level' => 1], 'content' => []],
            fn(array $children): string => 'Foo Bar'
        );

        $entries = $toc->getEntries();
        $expectedId = $entries[0]->id;
        self::assertStringContainsString("id=\"{$expectedId}\"", $output);
    }

    public function testLevelClampedToValidRange(): void
    {
        $toc = new TocBuilder();
        $heading = new HeadingNode($toc);
        $heading->setCurrentChapter('chapter-001', 'chapter-001.xhtml');

        $low = $heading->render(
            ['type' => 'heading', 'attrs' => ['level' => 0], 'content' => []],
            fn(array $children): string => 'A'
        );
        $high = $heading->render(
            ['type' => 'heading', 'attrs' => ['level' => 9], 'content' => []],
            fn(array $children): string => 'B'
        );

        self::assertStringStartsWith('<h1 ', $low);
        self::assertStringStartsWith('<h6 ', $high);
    }

    public function testLevelOffsetAffectsBothRenderAndTocLevel(): void
    {
        $toc = new TocBuilder();
        $heading = new HeadingNode($toc);
        $heading->setCurrentChapter('chapter-001', 'chapter-001.xhtml', 1);

        $output = $heading->render(
            ['type' => 'heading', 'attrs' => ['level' => 1], 'content' => []],
            fn(array $children): string => 'Inner H1'
        );

        // With offset 1, an inner Tiptap H1 renders as H2 (subordinate to the
        // chapter-title H1 the EpubBuilder injects) and nests at TOC level 2.
        self::assertStringStartsWith('<h2 ', $output);
        $entries = $toc->getEntries();
        self::assertSame(2, $entries[0]->level);
    }
}
