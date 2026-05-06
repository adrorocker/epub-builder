<?php

declare(strict_types=1);

namespace AdroSoftware\EpubBuilder\Tests\Book;

use AdroSoftware\EpubBuilder\Book\TocBuilder;
use PHPUnit\Framework\TestCase;

final class TocBuilderTest extends TestCase
{
    public function testRegisterReturnsSlugId(): void
    {
        $toc = new TocBuilder();
        $id = $toc->register(1, 'Introduction', 'chapter-001', 'chapter-001.xhtml');
        self::assertSame('introduction', $id);
    }

    public function testDuplicateTitlesGetUniqueIds(): void
    {
        $toc = new TocBuilder();
        $a = $toc->register(1, 'Notes', 'chapter-001', 'chapter-001.xhtml');
        $b = $toc->register(1, 'Notes', 'chapter-002', 'chapter-002.xhtml');
        self::assertNotSame($a, $b);
    }

    public function testToNavXhtmlContainsExpectedMarkup(): void
    {
        $toc = new TocBuilder();
        $toc->register(1, 'Introduction', 'chapter-001', 'chapter-001.xhtml');

        $xhtml = $toc->toNavXhtml();

        self::assertStringContainsString('epub:type="toc"', $xhtml);
        self::assertStringContainsString('<ol>', $xhtml);
        self::assertStringContainsString('href="chapters/chapter-001.xhtml#introduction"', $xhtml);
    }

    public function testNestedHeadingsProduceNestedNav(): void
    {
        $toc = new TocBuilder();
        $toc->register(1, 'Part One', 'c1', 'c1.xhtml');
        $toc->register(2, 'Section A', 'c1', 'c1.xhtml');
        $toc->register(2, 'Section B', 'c1', 'c1.xhtml');
        $toc->register(1, 'Part Two', 'c2', 'c2.xhtml');

        $tree = $toc->toNestedArray();

        self::assertCount(2, $tree);
        self::assertCount(2, $tree[0]->children);
        self::assertSame('Part Two', $tree[1]->title);
    }
}
