<?php

declare(strict_types=1);

namespace AdroSoftware\EpubBuilder\Tests\Renderers\Nodes;

use AdroSoftware\EpubBuilder\Renderers\MarkRegistry;
use AdroSoftware\EpubBuilder\Renderers\Marks\BoldMark;
use AdroSoftware\EpubBuilder\Renderers\Marks\ItalicMark;
use AdroSoftware\EpubBuilder\Renderers\Marks\LinkMark;
use AdroSoftware\EpubBuilder\Renderers\Nodes\TextNode;
use PHPUnit\Framework\TestCase;

final class TextNodeTest extends TestCase
{
    public function testEscapesHtmlSpecialChars(): void
    {
        $registry = new MarkRegistry();
        $node = new TextNode($registry);

        $output = $node->render(['type' => 'text', 'text' => '<script>'], fn() => '');

        self::assertSame('&lt;script&gt;', $output);
    }

    public function testSingleBoldMark(): void
    {
        $registry = (new MarkRegistry())->register('bold', new BoldMark());
        $node = new TextNode($registry);

        $output = $node->render(
            ['type' => 'text', 'text' => 'hi', 'marks' => [['type' => 'bold']]],
            fn() => ''
        );

        self::assertSame('<strong>hi</strong>', $output);
    }

    public function testMultipleMarksAppliedLastBecomesOutermost(): void
    {
        $registry = (new MarkRegistry())
            ->register('bold', new BoldMark())
            ->register('italic', new ItalicMark());
        $node = new TextNode($registry);

        // Tiptap convention: marks listed innermost-first.
        // ['bold', 'italic'] => italic is outermost
        $output = $node->render(
            ['type' => 'text', 'text' => 'x', 'marks' => [['type' => 'bold'], ['type' => 'italic']]],
            fn() => ''
        );

        self::assertSame('<em><strong>x</strong></em>', $output);
    }

    public function testLinkMarkWithBlankTargetGetsRel(): void
    {
        $registry = (new MarkRegistry())->register('link', new LinkMark());
        $node = new TextNode($registry);

        $output = $node->render(
            [
                'type' => 'text',
                'text' => 'click',
                'marks' => [['type' => 'link', 'attrs' => ['href' => 'https://example.com', 'target' => '_blank']]],
            ],
            fn() => ''
        );

        self::assertStringContainsString('href="https://example.com"', $output);
        self::assertStringContainsString('target="_blank"', $output);
        self::assertStringContainsString('rel="noopener noreferrer"', $output);
    }

    public function testUnknownMarkIsIgnored(): void
    {
        $registry = new MarkRegistry();
        $node = new TextNode($registry);

        $output = $node->render(
            ['type' => 'text', 'text' => 'hi', 'marks' => [['type' => 'fancyMark']]],
            fn() => ''
        );

        self::assertSame('hi', $output);
    }
}
