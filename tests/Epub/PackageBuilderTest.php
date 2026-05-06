<?php

declare(strict_types=1);

namespace AdroSoftware\EpubBuilder\Tests\Epub;

use AdroSoftware\EpubBuilder\Book\BookMetadata;
use AdroSoftware\EpubBuilder\Book\Chapter;
use AdroSoftware\EpubBuilder\Epub\AssetManager;
use AdroSoftware\EpubBuilder\Epub\PackageBuilder;
use PHPUnit\Framework\TestCase;

final class PackageBuilderTest extends TestCase
{
    public function testBuildsValidOpfWithRequiredEpub3Metadata(): void
    {
        $metadata = (new BookMetadata())
            ->title('Test')
            ->author('Alice')
            ->language('en')
            ->identifier('urn:uuid:00000000-0000-4000-8000-000000000000');

        $chapters = [new Chapter('Intro', 1)];
        $assets   = new AssetManager();

        $builder = new PackageBuilder($metadata, $chapters, $assets, hasCoverPage: false);
        $opf = $builder->build();

        $dom = new \DOMDocument();
        self::assertTrue($dom->loadXML($opf));

        self::assertStringContainsString('<dc:title', $opf);
        self::assertStringContainsString('<dc:creator', $opf);
        self::assertStringContainsString('<dc:language', $opf);
        // DOM serializer may add xmlns:dc on each dc:* element; just check the id+text.
        self::assertMatchesRegularExpression(
            '#<dc:identifier[^>]*\bid="BookId"[^>]*>urn:uuid:#',
            $opf
        );
        self::assertStringContainsString('property="dcterms:modified"', $opf);
        self::assertStringContainsString('properties="nav"', $opf);
        self::assertStringContainsString('page-progression-direction="ltr"', $opf);
    }

    public function testCoverPageProducesCoverImageAndCoverItem(): void
    {
        $imgPath = sys_get_temp_dir() . '/epub-cover-' . uniqid() . '.jpg';
        file_put_contents($imgPath, 'fake-jpeg-bytes');

        try {
            $metadata = (new BookMetadata())->title('T')->author('A')->coverImage($imgPath);
            $chapters = [new Chapter('Intro', 1)];
            $assets = new AssetManager();
            $assets->setCoverImage($imgPath);

            $opf = (new PackageBuilder($metadata, $chapters, $assets, hasCoverPage: true))->build();

            self::assertStringContainsString('properties="cover-image"', $opf);
            self::assertStringContainsString('id="cover"', $opf);
            self::assertStringContainsString('idref="cover"', $opf);
        } finally {
            unlink($imgPath);
        }
    }
}
