<?php

declare(strict_types=1);

namespace AdroSoftware\EpubBuilder\Tests;

use AdroSoftware\EpubBuilder\Contracts\ContentRendererInterface;
use AdroSoftware\EpubBuilder\EpubBuilder;
use AdroSoftware\EpubBuilder\Exceptions\ConformanceException;
use PHPUnit\Framework\TestCase;

final class EpubBuilderTest extends TestCase
{
    /** @var string[] */
    private array $tempPaths = [];

    protected function tearDown(): void
    {
        foreach ($this->tempPaths as $path) {
            if (is_file($path)) {
                @unlink($path);
            }
        }
        $this->tempPaths = [];
    }

    private function tempPath(): string
    {
        $p = sys_get_temp_dir() . '/epub-test-' . uniqid() . '.epub';
        $this->tempPaths[] = $p;
        return $p;
    }

    private function fixture(string $name): array
    {
        return (array) json_decode((string) file_get_contents(__DIR__ . "/Fixtures/{$name}.json"), true);
    }

    public function testBuildsValidEpubWithExpectedFiles(): void
    {
        $output = EpubBuilder::create()
            ->setMetadata(fn($m) => $m->title('Hello')->author('Author'))
            ->addChapter('Intro', $this->fixture('simple-doc'))
            ->build($this->tempPath());

        self::assertFileExists($output->getPath());

        $zip = new \ZipArchive();
        self::assertTrue($zip->open($output->getPath()) === true);

        self::assertNotFalse($zip->statName('mimetype'));
        self::assertNotFalse($zip->statName('META-INF/container.xml'));
        self::assertNotFalse($zip->statName('OEBPS/content.opf'));
        self::assertNotFalse($zip->statName('OEBPS/nav.xhtml'));
        self::assertNotFalse($zip->statName('OEBPS/css/stylesheet.css'));
        self::assertNotFalse($zip->statName('OEBPS/chapters/chapter-001.xhtml'));

        $zip->close();
    }

    public function testMultipleChaptersInSpineOrder(): void
    {
        $output = EpubBuilder::create()
            ->setMetadata(fn($m) => $m->title('Multi')->author('A'))
            ->addChapter('Poem 1', $this->fixture('simple-doc'))
            ->addChapter('Poem 2', $this->fixture('simple-doc'))
            ->addChapter('Poem 3', $this->fixture('simple-doc'))
            ->build($this->tempPath());

        $zip = new \ZipArchive();
        $zip->open($output->getPath());
        $opf = (string) $zip->getFromName('OEBPS/content.opf');
        $zip->close();

        $pos1 = strpos($opf, 'idref="chapter-001"');
        $pos2 = strpos($opf, 'idref="chapter-002"');
        $pos3 = strpos($opf, 'idref="chapter-003"');

        self::assertNotFalse($pos1);
        self::assertNotFalse($pos2);
        self::assertNotFalse($pos3);
        self::assertLessThan($pos2, $pos1);
        self::assertLessThan($pos3, $pos2);
    }

    public function testCustomRendererIsCalledOncePerChapter(): void
    {
        $renderer = new class implements ContentRendererInterface {
            public int $callCount = 0;
            public function render(array $tiptapJson): string
            {
                $this->callCount++;
                return '<p>custom</p>';
            }
        };

        EpubBuilder::create()
            ->setMetadata(fn($m) => $m->title('R')->author('A'))
            ->setRenderer($renderer)
            ->addChapter('A', ['type' => 'doc', 'content' => []])
            ->addChapter('B', ['type' => 'doc', 'content' => []])
            ->build($this->tempPath());

        self::assertSame(2, $renderer->callCount);
    }

    public function testMissingTitleThrowsBeforeWriting(): void
    {
        $path = $this->tempPath();

        $this->expectException(ConformanceException::class);

        EpubBuilder::create()
            ->setMetadata(fn($m) => $m->author('A'))
            ->addChapter('A', ['type' => 'doc', 'content' => []])
            ->build($path);

        self::assertFileDoesNotExist($path);
    }

    public function testCoverImageProducesCoverPage(): void
    {
        $imgPath = sys_get_temp_dir() . '/epub-cover-' . uniqid() . '.png';
        $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNkAAIAAAoAAv/lxKUAAAAASUVORK5CYII=');
        file_put_contents($imgPath, $png);

        try {
            $output = EpubBuilder::create()
                ->setMetadata(fn($m) => $m->title('Covered')->author('A')->coverImage($imgPath))
                ->addChapter('One', $this->fixture('simple-doc'))
                ->build($this->tempPath());

            $zip = new \ZipArchive();
            $zip->open($output->getPath());

            self::assertNotFalse($zip->statName('OEBPS/chapters/cover.xhtml'));
            self::assertNotFalse($zip->statName('OEBPS/images/cover.png'));

            $opf = (string) $zip->getFromName('OEBPS/content.opf');
            self::assertStringContainsString('properties="cover-image"', $opf);

            $zip->close();
        } finally {
            unlink($imgPath);
        }
    }

    public function testCoverPageRendersMetadataAsTitlePage(): void
    {
        $imgPath = sys_get_temp_dir() . '/epub-cover-' . uniqid() . '.png';
        file_put_contents($imgPath, base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNkAAIAAAoAAv/lxKUAAAAASUVORK5CYII='));

        try {
            $output = EpubBuilder::create()
                ->setMetadata(fn($m) => $m
                    ->title('Selected Poems')
                    ->author('Robert Frost')
                    ->author('Jane Doe')
                    ->publisher('Sample Press')
                    ->description('A short collection of poems.')
                    ->rights('Public domain')
                    ->coverImage($imgPath)
                )
                ->addChapter('First', $this->fixture('simple-doc'))
                ->build($this->tempPath());

            $zip = new \ZipArchive();
            $zip->open($output->getPath());
            $cover = (string) $zip->getFromName('OEBPS/chapters/cover.xhtml');
            $zip->close();

            self::assertStringContainsString('Selected Poems', $cover);
            self::assertStringContainsString('Robert Frost', $cover);
            self::assertStringContainsString('Jane Doe', $cover);
            self::assertStringContainsString('Sample Press', $cover);
            self::assertStringContainsString('A short collection of poems.', $cover);
            self::assertStringContainsString('Public domain', $cover);
            // Two authors joined with an ampersand
            self::assertStringContainsString('Robert Frost &amp; Jane Doe', $cover);
        } finally {
            unlink($imgPath);
        }
    }

    public function testAutoPageListProducesEntryPerChapter(): void
    {
        $output = EpubBuilder::create()
            ->setMetadata(fn($m) => $m->title('Pages')->author('A'))
            ->addChapter('One', $this->fixture('simple-doc'))
            ->addChapter('Two', $this->fixture('simple-doc'))
            ->build($this->tempPath());

        $zip = new \ZipArchive();
        $zip->open($output->getPath());
        $nav = (string) $zip->getFromName('OEBPS/nav.xhtml');
        $zip->close();

        self::assertStringContainsString('epub:type="page-list"', $nav);
        self::assertStringContainsString('chapter-001.xhtml#page-1', $nav);
        self::assertStringContainsString('chapter-002.xhtml#page-2', $nav);
    }

    public function testTocIncludesEveryChapter(): void
    {
        $output = EpubBuilder::create()
            ->setMetadata(fn($m) => $m->title('TOC')->author('A'))
            ->addChapter('Poem One', $this->fixture('simple-doc'))
            ->addChapter('Poem Two', $this->fixture('simple-doc'))
            ->build($this->tempPath());

        $zip = new \ZipArchive();
        $zip->open($output->getPath());
        $nav = (string) $zip->getFromName('OEBPS/nav.xhtml');
        $zip->close();

        self::assertStringContainsString('Poem One', $nav);
        self::assertStringContainsString('Poem Two', $nav);
        self::assertStringContainsString('epub:type="toc"', $nav);
        self::assertStringContainsString('epub:type="landmarks"', $nav);
    }

    public function testChapterTitleRenderedInBodyAsH1(): void
    {
        $output = EpubBuilder::create()
            ->setMetadata(fn($m) => $m->title('B')->author('A'))
            ->addChapter('My Chapter Title', $this->fixture('simple-doc'))
            ->build($this->tempPath());

        $zip = new \ZipArchive();
        $zip->open($output->getPath());
        $chapter = (string) $zip->getFromName('OEBPS/chapters/chapter-001.xhtml');
        $zip->close();

        self::assertStringContainsString('<h1 class="chapter-title" id="my-chapter-title">My Chapter Title</h1>', $chapter);
    }

    public function testInnerHeadingsAreSubordinateToChapterTitle(): void
    {
        $output = EpubBuilder::create()
            ->setMetadata(fn($m) => $m->title('B')->author('A'))
            ->addChapter('Chapter', $this->fixture('simple-doc'))
            ->build($this->tempPath());

        $zip = new \ZipArchive();
        $zip->open($output->getPath());
        $chapter = (string) $zip->getFromName('OEBPS/chapters/chapter-001.xhtml');
        $zip->close();

        // simple-doc.json has a Tiptap H1 ("Hello World") — it should now
        // render as <h2> so the only <h1> is the injected chapter title.
        self::assertSame(1, substr_count($chapter, '<h1 '));
        self::assertStringContainsString('<h2 ', $chapter);
    }

    public function testChapterIsWrappedInSectionWithEpubType(): void
    {
        $output = EpubBuilder::create()
            ->setMetadata(fn($m) => $m->title('B')->author('A'))
            ->addChapter('Chapter', $this->fixture('simple-doc'))
            ->build($this->tempPath());

        $zip = new \ZipArchive();
        $zip->open($output->getPath());
        $chapter = (string) $zip->getFromName('OEBPS/chapters/chapter-001.xhtml');
        $zip->close();

        self::assertStringContainsString('<section epub:type="chapter">', $chapter);
        self::assertStringContainsString('</section>', $chapter);
    }

    public function testSubjectsRenderedInOpf(): void
    {
        $output = EpubBuilder::create()
            ->setMetadata(fn($m) => $m
                ->title('Tagged')
                ->author('A')
                ->subject('Poetry')
                ->subject('Classic Fiction')
            )
            ->addChapter('One', $this->fixture('simple-doc'))
            ->build($this->tempPath());

        $zip = new \ZipArchive();
        $zip->open($output->getPath());
        $opf = (string) $zip->getFromName('OEBPS/content.opf');
        $zip->close();

        self::assertStringContainsString('<dc:subject>Poetry</dc:subject>', $opf);
        self::assertStringContainsString('<dc:subject>Classic Fiction</dc:subject>', $opf);
    }

    public function testContributorsRenderedInOpfWithRoleRefinement(): void
    {
        $output = EpubBuilder::create()
            ->setMetadata(fn($m) => $m
                ->title('Translated')
                ->author('A')
                ->contributor('Constance Garnett', 'trl')
                ->contributor('Anne Editor', 'edt')
            )
            ->addChapter('One', $this->fixture('simple-doc'))
            ->build($this->tempPath());

        $zip = new \ZipArchive();
        $zip->open($output->getPath());
        $opf = (string) $zip->getFromName('OEBPS/content.opf');
        $zip->close();

        self::assertStringContainsString('Constance Garnett', $opf);
        self::assertStringContainsString('Anne Editor', $opf);
        self::assertStringContainsString('refines="#contributor-1" property="role" scheme="marc:relators">trl', $opf);
        self::assertStringContainsString('refines="#contributor-2" property="role" scheme="marc:relators">edt', $opf);
    }

    public function testContributorsRenderedOnCoverPageWithRoleLabels(): void
    {
        $imgPath = sys_get_temp_dir() . '/epub-cover-' . uniqid() . '.png';
        file_put_contents($imgPath, base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNkAAIAAAoAAv/lxKUAAAAASUVORK5CYII='));

        try {
            $output = EpubBuilder::create()
                ->setMetadata(fn($m) => $m
                    ->title('Translated')
                    ->author('Dostoyevsky')
                    ->contributor('Constance Garnett', 'trl')
                    ->coverImage($imgPath)
                )
                ->addChapter('One', $this->fixture('simple-doc'))
                ->build($this->tempPath());

            $zip = new \ZipArchive();
            $zip->open($output->getPath());
            $cover = (string) $zip->getFromName('OEBPS/chapters/cover.xhtml');
            $zip->close();

            self::assertStringContainsString('Translated by', $cover);
            self::assertStringContainsString('Constance Garnett', $cover);
        } finally {
            unlink($imgPath);
        }
    }

    public function testNcxFallbackEmittedByDefault(): void
    {
        $output = EpubBuilder::create()
            ->setMetadata(fn($m) => $m->title('Book')->author('A'))
            ->addChapter('First', $this->fixture('simple-doc'))
            ->addChapter('Second', $this->fixture('simple-doc'))
            ->build($this->tempPath());

        $zip = new \ZipArchive();
        $zip->open($output->getPath());

        self::assertNotFalse($zip->statName('OEBPS/toc.ncx'), 'toc.ncx should be in the archive');

        $opf = (string) $zip->getFromName('OEBPS/content.opf');
        $ncx = (string) $zip->getFromName('OEBPS/toc.ncx');
        $zip->close();

        self::assertStringContainsString('id="ncx"', $opf);
        self::assertStringContainsString('media-type="application/x-dtbncx+xml"', $opf);
        self::assertStringContainsString('toc="ncx"', $opf);

        self::assertStringContainsString('<ncx ', $ncx);
        self::assertStringContainsString('<navMap>', $ncx);
        self::assertStringContainsString('<text>First</text>', $ncx);
        self::assertStringContainsString('<text>Second</text>', $ncx);
    }

    public function testDisableNcxOmitsItEntirely(): void
    {
        $output = EpubBuilder::create()
            ->setMetadata(fn($m) => $m->title('Book')->author('A'))
            ->disableNcx()
            ->addChapter('Only', $this->fixture('simple-doc'))
            ->build($this->tempPath());

        $zip = new \ZipArchive();
        $zip->open($output->getPath());

        self::assertFalse($zip->statName('OEBPS/toc.ncx'));
        $opf = (string) $zip->getFromName('OEBPS/content.opf');
        $zip->close();

        self::assertStringNotContainsString('id="ncx"', $opf);
        self::assertStringNotContainsString('toc="ncx"', $opf);
    }

    public function testGuideBlockEmittedInOpf(): void
    {
        $imgPath = sys_get_temp_dir() . '/epub-cover-' . uniqid() . '.png';
        file_put_contents($imgPath, base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNkAAIAAAoAAv/lxKUAAAAASUVORK5CYII='));

        try {
            $output = EpubBuilder::create()
                ->setMetadata(fn($m) => $m->title('B')->author('A')->coverImage($imgPath))
                ->addChapter('First', $this->fixture('simple-doc'))
                ->build($this->tempPath());

            $zip = new \ZipArchive();
            $zip->open($output->getPath());
            $opf = (string) $zip->getFromName('OEBPS/content.opf');
            $zip->close();

            self::assertStringContainsString('<guide>', $opf);
            self::assertStringContainsString('type="cover"', $opf);
            self::assertStringContainsString('type="toc"', $opf);
            self::assertStringContainsString('type="text"', $opf);
        } finally {
            unlink($imgPath);
        }
    }

    public function testBuildToStreamWritesValidEpubAndCleansTempFile(): void
    {
        $sink = fopen('php://memory', 'w+b');
        self::assertNotFalse($sink);

        $written = EpubBuilder::create()
            ->setMetadata(fn($m) => $m->title('Streamed')->author('A'))
            ->addChapter('First', $this->fixture('simple-doc'))
            ->buildToStream($sink);

        self::assertGreaterThan(0, $written);

        rewind($sink);
        $bytes = (string) stream_get_contents($sink);
        fclose($sink);

        // ZIP magic — confirms we got a real EPUB ZIP, not stray bytes.
        self::assertSame("PK\x03\x04", substr($bytes, 0, 4));
        self::assertSame($written, strlen($bytes));

        // Internal temp file should be gone.
        $leftovers = glob(sys_get_temp_dir() . '/epub_*.epub') ?: [];
        foreach ($leftovers as $leftover) {
            self::assertFileDoesNotExist($leftover, "buildToStream leaked temp file: {$leftover}");
        }
    }

    public function testBuildToStringReturnsEpubBytes(): void
    {
        $bytes = EpubBuilder::create()
            ->setMetadata(fn($m) => $m->title('S')->author('A'))
            ->addChapter('First', $this->fixture('simple-doc'))
            ->buildToString();

        self::assertSame("PK\x03\x04", substr($bytes, 0, 4));

        // Round-trip through ZipArchive to confirm it's a valid archive.
        $tmp = sys_get_temp_dir() . '/epub-build-to-string-' . uniqid() . '.epub';
        file_put_contents($tmp, $bytes);
        $this->tempPaths[] = $tmp;

        $zip = new \ZipArchive();
        self::assertTrue($zip->open($tmp) === true);
        self::assertNotFalse($zip->statName('mimetype'));
        self::assertNotFalse($zip->statName('OEBPS/content.opf'));
        $zip->close();
    }

    public function testEpubOutputChunksGeneratesCompleteFile(): void
    {
        $output = EpubBuilder::create()
            ->setMetadata(fn($m) => $m->title('C')->author('A'))
            ->addChapter('First', $this->fixture('simple-doc'))
            ->build($this->tempPath());

        $assembled = '';
        foreach ($output->chunks(64) as $chunk) {
            $assembled .= $chunk;
        }

        self::assertSame((string) file_get_contents($output->getPath()), $assembled);
    }

    public function testBuildToStreamRejectsNonResource(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        EpubBuilder::create()
            ->setMetadata(fn($m) => $m->title('X')->author('A'))
            ->addChapter('First', $this->fixture('simple-doc'))
            ->buildToStream('not-a-resource');
    }
}
