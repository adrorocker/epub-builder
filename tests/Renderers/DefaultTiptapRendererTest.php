<?php

declare(strict_types=1);

namespace AdroSoftware\EpubBuilder\Tests\Renderers;

use AdroSoftware\EpubBuilder\Book\PageListBuilder;
use AdroSoftware\EpubBuilder\Book\TocBuilder;
use AdroSoftware\EpubBuilder\Contracts\NodeHandlerInterface;
use AdroSoftware\EpubBuilder\Epub\AssetManager;
use AdroSoftware\EpubBuilder\Renderers\DefaultTiptapRenderer;
use PHPUnit\Framework\TestCase;

final class DefaultTiptapRendererTest extends TestCase
{
    private function makeRenderer(): DefaultTiptapRenderer
    {
        return DefaultTiptapRenderer::make(new TocBuilder(), new AssetManager(), new PageListBuilder());
    }

    public function testRendersSimpleDoc(): void
    {
        $json = (array) json_decode((string) file_get_contents(__DIR__ . '/../Fixtures/simple-doc.json'), true);
        $renderer = $this->makeRenderer();
        $renderer->setCurrentChapter('chapter-001', 'chapter-001.xhtml');

        $output = $renderer->render($json);

        self::assertStringContainsString('<h1', $output);
        self::assertStringContainsString('<p>', $output);
        self::assertStringContainsString('<strong>bold</strong>', $output);
    }

    public function testEmptyDocReturnsEmptyString(): void
    {
        $renderer = $this->makeRenderer();
        $renderer->setCurrentChapter('chapter-001', 'chapter-001.xhtml');

        self::assertSame('', $renderer->render(['type' => 'doc', 'content' => []]));
    }

    public function testOverrideReplacesHandler(): void
    {
        $custom = new class implements NodeHandlerInterface {
            public function render(array $node, callable $renderChildren): string
            {
                return '<override/>';
            }
        };

        $renderer = $this->makeRenderer();
        $renderer->setCurrentChapter('chapter-001', 'chapter-001.xhtml');
        $renderer->override('paragraph', $custom);

        $output = $renderer->render([
            'type' => 'doc',
            'content' => [
                ['type' => 'paragraph', 'content' => [['type' => 'text', 'text' => 'x']]],
            ],
        ]);

        self::assertSame('<override/>', $output);
    }

    public function testRegisterAddsCustomNodeType(): void
    {
        $callout = new class implements NodeHandlerInterface {
            public function render(array $node, callable $renderChildren): string
            {
                return '<div class="callout">x</div>';
            }
        };

        $renderer = $this->makeRenderer();
        $renderer->setCurrentChapter('chapter-001', 'chapter-001.xhtml');
        $renderer->register('callout', $callout);

        $output = $renderer->render([
            'type' => 'doc',
            'content' => [['type' => 'callout']],
        ]);

        self::assertStringContainsString('class="callout"', $output);
    }

    public function testUnknownNodeTypeIsSilentlySkipped(): void
    {
        $renderer = $this->makeRenderer();
        $renderer->setCurrentChapter('chapter-001', 'chapter-001.xhtml');

        $output = $renderer->render([
            'type' => 'doc',
            'content' => [
                ['type' => 'paragraph', 'content' => [['type' => 'text', 'text' => 'kept']]],
                ['type' => 'unsplashImage', 'attrs' => ['src' => 'https://example.com/x.jpg']],
                ['type' => 'paragraph', 'content' => [['type' => 'text', 'text' => 'also kept']]],
            ],
        ]);

        self::assertStringContainsString('kept', $output);
        self::assertStringContainsString('also kept', $output);
        self::assertStringNotContainsString('unsplashImage', $output);
        self::assertStringNotContainsString('example.com', $output);
    }
}
