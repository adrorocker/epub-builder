<?php

declare(strict_types=1);

namespace AdroSoftware\EpubBuilder\Tests\Examples;

use AdroSoftware\EpubBuilder\Book\PageListBuilder;
use AdroSoftware\EpubBuilder\Book\TocBuilder;
use AdroSoftware\EpubBuilder\Epub\AssetManager;
use AdroSoftware\EpubBuilder\Examples\UnsplashImageHandler;
use AdroSoftware\EpubBuilder\Renderers\DefaultTiptapRenderer;
use PHPUnit\Framework\TestCase;

final class UnsplashImageHandlerTest extends TestCase
{
    private function unsplashNode(): array
    {
        return [
            'type'  => 'unsplashImage',
            'attrs' => [
                'src'              => 'https://images.unsplash.com/photo-test.jpg',
                'alt'              => 'a sample alt',
                'width'            => '38%',
                'photographerName' => 'Aman Upadhyay',
                'photographerUrl'  => 'https://unsplash.com/@iaman_upadhyay',
            ],
        ];
    }

    public function testRendersFigureWithCaptionAndRegistersAsset(): void
    {
        $assets = new AssetManager();
        $handler = new UnsplashImageHandler($assets);

        $output = $handler->render($this->unsplashNode(), fn() => '');

        self::assertStringContainsString('<figure>', $output);
        self::assertStringContainsString('<img src="../images/img-', $output);
        self::assertStringContainsString('alt="a sample alt"', $output);
        self::assertStringContainsString('style="width: 38%;"', $output);
        self::assertStringContainsString('Photo by <a href="https://unsplash.com/@iaman_upadhyay">Aman Upadhyay</a> on Unsplash', $output);
        self::assertCount(1, $assets->getImages());
    }

    public function testEmptyAltAndMissingPhotographerStillRenders(): void
    {
        $assets = new AssetManager();
        $handler = new UnsplashImageHandler($assets);

        $output = $handler->render(
            ['type' => 'unsplashImage', 'attrs' => ['src' => 'https://example.com/x.jpg']],
            fn() => ''
        );

        self::assertStringContainsString('<img src="../images/img-', $output);
        self::assertStringNotContainsString('<figcaption', $output);
    }

    public function testEscapesAttributesInOutput(): void
    {
        $assets = new AssetManager();
        $handler = new UnsplashImageHandler($assets);

        $output = $handler->render(
            [
                'type' => 'unsplashImage',
                'attrs' => [
                    'src'              => 'https://example.com/x.jpg',
                    'alt'              => 'a "quoted" alt',
                    'photographerName' => 'A & B',
                    'photographerUrl'  => 'https://example.com/?a=1&b=2',
                ],
            ],
            fn() => ''
        );

        self::assertStringContainsString('alt="a &quot;quoted&quot; alt"', $output);
        self::assertStringContainsString('A &amp; B', $output);
        self::assertStringContainsString('https://example.com/?a=1&amp;b=2', $output);
    }

    public function testIntegratesWithDefaultTiptapRendererViaRegister(): void
    {
        $assets = new AssetManager();
        $renderer = DefaultTiptapRenderer::make(new TocBuilder(), $assets, new PageListBuilder());
        $renderer->setCurrentChapter('chapter-001', 'chapter-001.xhtml');
        $renderer->register('unsplashImage', new UnsplashImageHandler($assets));

        $doc = [
            'type' => 'doc',
            'content' => [
                ['type' => 'paragraph', 'content' => [['type' => 'text', 'text' => 'before']]],
                $this->unsplashNode(),
                ['type' => 'paragraph', 'content' => [['type' => 'text', 'text' => 'after']]],
            ],
        ];

        $output = $renderer->render($doc);

        self::assertStringContainsString('before', $output);
        self::assertStringContainsString('after', $output);
        self::assertStringContainsString('<figure>', $output);
        self::assertStringContainsString('Aman Upadhyay', $output);
    }
}
