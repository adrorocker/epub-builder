<?php

declare(strict_types=1);

namespace AdroSoftware\EpubBuilder;

use AdroSoftware\EpubBuilder\Book\BookMetadata;
use AdroSoftware\EpubBuilder\Book\Chapter;
use AdroSoftware\EpubBuilder\Book\CoverPageBuilder;
use AdroSoftware\EpubBuilder\Book\LandmarksNav;
use AdroSoftware\EpubBuilder\Book\NcxBuilder;
use AdroSoftware\EpubBuilder\Book\PageListBuilder;
use AdroSoftware\EpubBuilder\Book\PageListNav;
use AdroSoftware\EpubBuilder\Book\TocBuilder;
use AdroSoftware\EpubBuilder\Contracts\ContentRendererInterface;
use AdroSoftware\EpubBuilder\Epub\AssetManager;
use AdroSoftware\EpubBuilder\Epub\ConformanceValidator;
use AdroSoftware\EpubBuilder\Epub\OcfWriter;
use AdroSoftware\EpubBuilder\Epub\PackageBuilder;
use AdroSoftware\EpubBuilder\Epub\StyleManager;
use AdroSoftware\EpubBuilder\Epub\XhtmlWrapper;
use AdroSoftware\EpubBuilder\Output\EpubOutput;
use AdroSoftware\EpubBuilder\Renderers\DefaultTiptapRenderer;

final class EpubBuilder
{
    private BookMetadata $metadata;
    private TocBuilder $tocBuilder;
    private PageListBuilder $pageListBuilder;
    private AssetManager $assetManager;
    private StyleManager $styleManager;
    private XhtmlWrapper $xhtmlWrapper;
    private LandmarksNav $landmarksNav;
    private PageListNav $pageListNav;
    private CoverPageBuilder $coverPageBuilder;
    private NcxBuilder $ncxBuilder;

    private ?ContentRendererInterface $renderer = null;
    private bool $autoPageList = true;
    private bool $emitNcx = true;

    /** @var Chapter[] */
    private array $chapters = [];

    private function __construct()
    {
        $this->metadata = new BookMetadata();
        $this->tocBuilder = new TocBuilder();
        $this->pageListBuilder = new PageListBuilder();
        $this->assetManager = new AssetManager();
        $this->styleManager = new StyleManager();
        $this->xhtmlWrapper = new XhtmlWrapper();
        $this->landmarksNav = new LandmarksNav();
        $this->pageListNav = new PageListNav();
        $this->coverPageBuilder = new CoverPageBuilder();
        $this->ncxBuilder = new NcxBuilder();
    }

    /**
     * Disable the legacy EPUB 2 NCX fallback. By default we emit `toc.ncx` for
     * cross-reader compatibility with older readers (Kindle apps, ADE pre-v4).
     */
    public function disableNcx(): static
    {
        $this->emitNcx = false;
        return $this;
    }

    public static function create(): static
    {
        return new static();
    }

    /**
     * @param callable(BookMetadata): void $callback
     */
    public function setMetadata(callable $callback): static
    {
        $callback($this->metadata);
        return $this;
    }

    public function metadata(): BookMetadata
    {
        return $this->metadata;
    }

    /**
     * Internal AssetManager. Custom node handlers (e.g. for image-bearing Tiptap nodes)
     * need this to register remote/local image assets so they get embedded in the EPUB.
     */
    public function assetManager(): AssetManager
    {
        return $this->assetManager;
    }

    /**
     * Internal TocBuilder. Custom node handlers for heading-like nodes can register
     * TOC entries through this.
     */
    public function tocBuilder(): TocBuilder
    {
        return $this->tocBuilder;
    }

    /**
     * Internal PageListBuilder. Custom page-break nodes can register page entries here.
     */
    public function pageListBuilder(): PageListBuilder
    {
        return $this->pageListBuilder;
    }

    public function setRenderer(ContentRendererInterface $renderer): static
    {
        $this->renderer = $renderer;
        return $this;
    }

    public function setStylesheet(string $path): static
    {
        $this->styleManager->setCustomStylesheet($path);
        return $this;
    }

    public function addCss(string $css): static
    {
        $this->styleManager->addCss($css);
        return $this;
    }

    public function disableAutoPageList(): static
    {
        $this->autoPageList = false;
        return $this;
    }

    /**
     * @param array<string, mixed> $tiptapJson
     */
    public function addChapter(string $title, array $tiptapJson): static
    {
        $index = count($this->chapters) + 1;
        $chapter = new Chapter($title, $index);
        $this->chapters[] = $chapter;

        // Register the chapter as a top-level TOC entry. registerChapter returns
        // a unique slug we use as the id of the chapter-title H1 below — so the
        // TOC link resolves to a real element in the chapter body.
        $chapterAnchor = $this->tocBuilder->registerChapter($title, $chapter->id, $chapter->filename);

        $renderer = $this->getRenderer();

        // Bump inner Tiptap headings down by one level so they're subordinate
        // to the injected chapter-title H1 (an inner Tiptap H1 renders as H2,
        // H2 → H3, etc). Keeps the document outline single-rooted.
        if ($renderer instanceof DefaultTiptapRenderer) {
            $renderer->setCurrentChapter($chapter->id, $chapter->filename, 1);
        }

        $body = $renderer->render($tiptapJson);

        // Prepend the chapter title as a visible H1. EPUB readers — Apple Books,
        // calibre, Adobe Digital Editions, Thorium, etc — display the chapter
        // by rendering its body content; the <title> element in <head> is not
        // shown. Without this, the chapter looks unlabelled.
        $titleSafe = htmlspecialchars($title, ENT_XML1 | ENT_QUOTES, 'UTF-8');
        $anchorSafe = htmlspecialchars($chapterAnchor, ENT_XML1 | ENT_QUOTES, 'UTF-8');
        $body = "<h1 class=\"chapter-title\" id=\"{$anchorSafe}\">{$titleSafe}</h1>\n" . $body;

        // Auto-page-list: prepend a pagebreak marker so the chapter is the
        // anchor target for page entry N. (Goes before the chapter-title H1
        // so the page anchor is the very first thing in the body.)
        if ($this->autoPageList) {
            $page = $this->pageListBuilder->nextChapterPage($chapter->filename, (string) $index);
            $idSafe = htmlspecialchars($page['anchorId'], ENT_XML1 | ENT_QUOTES, 'UTF-8');
            $labelSafe = htmlspecialchars($page['label'], ENT_XML1 | ENT_QUOTES, 'UTF-8');
            $marker = "<span epub:type=\"pagebreak\" id=\"{$idSafe}\" title=\"{$labelSafe}\" role=\"doc-pagebreak\"/>\n";
            $body = $marker . $body;
        }

        // Wrap the chapter body in a <section epub:type="chapter"> for
        // accessibility and EPUB 3 structural semantics. Screen readers
        // announce chapter boundaries; spec-aware readers can present
        // chapter-aware UI (per-chapter bookmarks, percentage-through, etc).
        $body = "<section epub:type=\"chapter\">\n" . $body . "</section>\n";

        $chapter->xhtmlBody = $body;
        $chapter->xhtmlDocument = $this->xhtmlWrapper->wrap(
            bodyContent: $body,
            title: $chapter->title,
            language: $this->metadata->getLanguage(),
            direction: $this->metadata->getDirection(),
            stylesheetPath: '../css/stylesheet.css',
        );

        return $this;
    }

    public function build(?string $outputPath = null): EpubOutput
    {
        $validator = new ConformanceValidator();
        $validator->validate($this->metadata, $this->chapters, $this->styleManager);

        $coverXhtml = null;
        $coverImagePath = $this->metadata->getCoverImagePath();
        if ($coverImagePath !== null && $coverImagePath !== '') {
            $coverRel = $this->assetManager->setCoverImage($coverImagePath);
            $coverXhtml = $this->coverPageBuilder->build(
                coverImageRelativeSrc: $coverRel,
                metadata: $this->metadata,
            );
        }

        $outputPath ??= sys_get_temp_dir() . '/epub_' . bin2hex(random_bytes(16)) . '.epub';

        $packageBuilder = new PackageBuilder(
            metadata: $this->metadata,
            chapters: $this->chapters,
            assetManager: $this->assetManager,
            hasCoverPage: $coverXhtml !== null,
            pageCount: $this->pageListBuilder->count(),
            hasNcx: $this->emitNcx,
        );

        $writer = new OcfWriter();
        $writer->write(
            outputPath: $outputPath,
            metadata: $this->metadata,
            chapters: $this->chapters,
            coverXhtml: $coverXhtml,
            packageBuilder: $packageBuilder,
            tocBuilder: $this->tocBuilder,
            assetManager: $this->assetManager,
            styleManager: $this->styleManager,
            landmarksNav: $this->landmarksNav,
            pageListNav: $this->pageListNav,
            pageListBuilder: $this->pageListBuilder,
            xhtmlWrapper: $this->xhtmlWrapper,
            ncxBuilder: $this->emitNcx ? $this->ncxBuilder : null,
        );

        return new EpubOutput($outputPath);
    }

    public function getRenderer(): ContentRendererInterface
    {
        if ($this->renderer === null) {
            $this->renderer = DefaultTiptapRenderer::make(
                $this->tocBuilder,
                $this->assetManager,
                $this->pageListBuilder,
            );
        }
        return $this->renderer;
    }

    /**
     * Builds the EPUB and streams its bytes into the supplied writable
     * resource (e.g. a file handle, php://output, a socket). The temp
     * file used internally is deleted once streaming finishes, so the
     * caller never has to manage a filesystem path.
     *
     * Returns the number of bytes written to $resource.
     */
    public function buildToStream($resource, int $chunkSize = 8192): int
    {
        if (!is_resource($resource)) {
            throw new \InvalidArgumentException('buildToStream() requires a writable stream resource.');
        }

        $output = $this->build();
        try {
            return $output->streamTo($resource, $chunkSize);
        } finally {
            $output->delete();
        }
    }

    /**
     * Builds the EPUB and returns it as a binary string. Convenience
     * for in-memory pipelines (S3 putObject, in-process attachments)
     * that don't want a temp file lying around afterwards. The temp
     * file is deleted once the bytes are loaded.
     *
     * Note: holds the full EPUB in memory. For large books prefer
     * buildToStream().
     */
    public function buildToString(): string
    {
        $output = $this->build();
        try {
            return $output->getContents();
        } finally {
            $output->delete();
        }
    }
}
