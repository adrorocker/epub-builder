<?php

declare(strict_types=1);

namespace AdroSoftware\EpubBuilder\Tests\Epub;

use AdroSoftware\EpubBuilder\EpubBuilder;
use PHPUnit\Framework\TestCase;

final class OcfWriterTest extends TestCase
{
    public function testProducedZipHasMimetypeAsFirstStoredEntry(): void
    {
        $output = EpubBuilder::create()
            ->setMetadata(fn($m) => $m->title('T')->author('A'))
            ->addChapter('One', ['type' => 'doc', 'content' => [['type' => 'paragraph', 'content' => [['type' => 'text', 'text' => 'hi']]]]])
            ->build(sys_get_temp_dir() . '/epub-ocf-' . uniqid() . '.epub');

        try {
            $zip = new \ZipArchive();
            self::assertTrue($zip->open($output->getPath()) === true);

            $stat = $zip->statIndex(0);
            self::assertNotFalse($stat);
            self::assertSame('mimetype', $stat['name']);
            self::assertSame(\ZipArchive::CM_STORE, (int) $stat['comp_method']);

            $contents = $zip->getFromName('mimetype');
            self::assertSame('application/epub+zip', $contents);

            $zip->close();
        } finally {
            $output->delete();
        }
    }
}
