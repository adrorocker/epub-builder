<?php

declare(strict_types=1);

namespace AdroSoftware\EpubBuilder\Tests\Renderers\Nodes;

use AdroSoftware\EpubBuilder\Epub\AssetManager;
use AdroSoftware\EpubBuilder\Exceptions\AssetException;
use AdroSoftware\EpubBuilder\Renderers\Nodes\ImageNode;
use PHPUnit\Framework\TestCase;

final class ImageNodeTest extends TestCase
{
    private string $imagePath;

    protected function setUp(): void
    {
        $this->imagePath = sys_get_temp_dir() . '/epub-test-image-' . uniqid() . '.png';
        // Tiny valid PNG (1x1 transparent)
        $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNkAAIAAAoAAv/lxKUAAAAASUVORK5CYII=');
        file_put_contents($this->imagePath, $png);
    }

    protected function tearDown(): void
    {
        if (file_exists($this->imagePath)) {
            unlink($this->imagePath);
        }
    }

    public function testRendersFigureWithEscapedAlt(): void
    {
        $assets = new AssetManager();
        $node = new ImageNode($assets);

        $output = $node->render(
            ['type' => 'image', 'attrs' => ['src' => $this->imagePath, 'alt' => 'My "Cat"']],
            fn() => ''
        );

        self::assertStringContainsString('<figure>', $output);
        self::assertStringContainsString('<img src="../images/img-', $output);
        self::assertStringContainsString('alt="My &quot;Cat&quot;"', $output);
    }

    public function testRegistersAssetWithManager(): void
    {
        $assets = new AssetManager();
        $node = new ImageNode($assets);

        $node->render(
            ['type' => 'image', 'attrs' => ['src' => $this->imagePath, 'alt' => '']],
            fn() => ''
        );

        self::assertCount(1, $assets->getImages());
    }

    public function testMissingLocalImageThrows(): void
    {
        $assets = new AssetManager();
        $node = new ImageNode($assets);

        $this->expectException(AssetException::class);

        $node->render(
            ['type' => 'image', 'attrs' => ['src' => '/nonexistent/path/img.png', 'alt' => '']],
            fn() => ''
        );
    }
}
