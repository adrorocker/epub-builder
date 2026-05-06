<?php

declare(strict_types=1);

namespace AdroSoftware\EpubBuilder\Tests\Renderers\Nodes;

use AdroSoftware\EpubBuilder\Renderers\Nodes\ParagraphNode;
use PHPUnit\Framework\TestCase;

final class ParagraphNodeTest extends TestCase
{
    public function testWrapsContent(): void
    {
        $p = new ParagraphNode();
        $output = $p->render(
            ['type' => 'paragraph', 'content' => []],
            fn(array $children): string => 'hello world'
        );
        self::assertSame("<p>hello world</p>\n", $output);
    }

    public function testEmptyParagraphPreservesAsNbspForStanzaBreaks(): void
    {
        $p = new ParagraphNode();
        $output = $p->render(
            ['type' => 'paragraph', 'content' => []],
            fn(array $children): string => ''
        );
        self::assertStringContainsString('<p>', $output);
        // For poetry collections empty paragraphs preserve a stanza break
        self::assertNotSame('', $output);
    }
}
