<?php

declare(strict_types=1);

namespace AdroSoftware\EpubBuilder\Epub;

use AdroSoftware\EpubBuilder\Book\Chapter;
use AdroSoftware\EpubBuilder\Contracts\BookMetadataInterface;

final class PackageBuilder
{
    private const NS_OPF = 'http://www.idpf.org/2007/opf';
    private const NS_DC  = 'http://purl.org/dc/elements/1.1/';

    /**
     * @param Chapter[] $chapters
     */
    public function __construct(
        private readonly BookMetadataInterface $metadata,
        private readonly array $chapters,
        private readonly AssetManager $assetManager,
        private readonly bool $hasCoverPage,
        private readonly int $pageCount = 0,
        private readonly bool $hasNcx = true,
    ) {
    }

    public function build(): string
    {
        $dom = new \DOMDocument('1.0', 'UTF-8');
        $dom->formatOutput = true;
        $dom->preserveWhiteSpace = false;

        // Declare both the default OPF namespace AND the dc prefix on the root.
        // Children are then created with createElement (not createElementNS) so
        // libxml does not redeclare xmlns:dc on every dc:* element — Apple Books
        // is strict about this and may ignore metadata when the prefix is
        // re-declared on each element.
        $package = $dom->createElementNS(self::NS_OPF, 'package');
        $package->setAttribute('version', '3.0');
        $package->setAttribute('unique-identifier', 'BookId');
        $package->setAttribute('xml:lang', $this->metadata->getLanguage());
        $package->setAttribute('dir', $this->metadata->getDirection());
        $package->setAttributeNS('http://www.w3.org/2000/xmlns/', 'xmlns:dc', self::NS_DC);
        $dom->appendChild($package);

        $package->appendChild($this->buildMetadataElement($dom));
        $package->appendChild($this->buildManifestElement($dom));
        $package->appendChild($this->buildSpineElement($dom));

        $guide = $this->buildGuideElement($dom);
        if ($guide !== null) {
            $package->appendChild($guide);
        }

        return (string) $dom->saveXML();
    }

    private function buildMetadataElement(\DOMDocument $dom): \DOMElement
    {
        $metadata = $dom->createElement('metadata');

        $metadata->appendChild($this->dc($dom, 'identifier', $this->metadata->getIdentifier(), ['id' => 'BookId']));
        $metadata->appendChild($this->dc($dom, 'title', $this->metadata->getTitle()));
        $metadata->appendChild($this->dc($dom, 'language', $this->metadata->getLanguage()));

        // dc:date — many EPUB readers (Apple Books included) display this as
        // the publication date and may hide a book from the catalog without it.
        $metadata->appendChild($this->dc(
            $dom,
            'date',
            $this->metadata->getModified()->setTimezone(new \DateTimeZone('UTC'))->format('Y-m-d'),
        ));

        foreach ($this->metadata->getAuthors() as $i => $author) {
            $creatorId = 'creator-' . ($i + 1);
            $metadata->appendChild($this->dc($dom, 'creator', $author, ['id' => $creatorId]));

            $role = $dom->createElement('meta', 'aut');
            $role->setAttribute('refines', "#{$creatorId}");
            $role->setAttribute('property', 'role');
            $role->setAttribute('scheme', 'marc:relators');
            $metadata->appendChild($role);

            $fileAs = $dom->createElement('meta', $this->lastNameFirst($author));
            $fileAs->setAttribute('refines', "#{$creatorId}");
            $fileAs->setAttribute('property', 'file-as');
            $metadata->appendChild($fileAs);
        }

        foreach ($this->metadata->getContributors() as $i => $contributor) {
            $contribId = 'contributor-' . ($i + 1);
            $metadata->appendChild($this->dc($dom, 'contributor', $contributor['name'], ['id' => $contribId]));

            $role = $dom->createElement('meta', $contributor['role']);
            $role->setAttribute('refines', "#{$contribId}");
            $role->setAttribute('property', 'role');
            $role->setAttribute('scheme', 'marc:relators');
            $metadata->appendChild($role);
        }

        $publisher = $this->metadata->getPublisher();
        if ($publisher !== null && $publisher !== '') {
            $metadata->appendChild($this->dc($dom, 'publisher', $publisher));
        }

        $description = $this->metadata->getDescription();
        if ($description !== null && $description !== '') {
            $metadata->appendChild($this->dc($dom, 'description', $description));
        }

        $rights = $this->metadata->getRights();
        if ($rights !== null && $rights !== '') {
            $metadata->appendChild($this->dc($dom, 'rights', $rights));
        }

        $isbn = $this->metadata->getIsbn();
        if ($isbn !== null && $isbn !== '') {
            $metadata->appendChild($this->dc($dom, 'identifier', 'urn:isbn:' . $isbn, ['id' => 'isbn']));
        }

        foreach ($this->metadata->getSubjects() as $subject) {
            $metadata->appendChild($this->dc($dom, 'subject', $subject));
        }

        $series = $this->metadata->getSeries();
        if ($series !== null && $series !== '') {
            $collection = $dom->createElement('meta', $this->escapeText($series));
            $collection->setAttribute('id', 'series-id');
            $collection->setAttribute('property', 'belongs-to-collection');
            $metadata->appendChild($collection);

            $collectionType = $dom->createElement('meta', 'series');
            $collectionType->setAttribute('refines', '#series-id');
            $collectionType->setAttribute('property', 'collection-type');
            $metadata->appendChild($collectionType);

            $position = $this->metadata->getSeriesPosition();
            if ($position !== null) {
                $groupPos = $dom->createElement('meta', (string) $position);
                $groupPos->setAttribute('refines', '#series-id');
                $groupPos->setAttribute('property', 'group-position');
                $metadata->appendChild($groupPos);
            }
        }

        if ($this->pageCount > 0) {
            $pageCount = $dom->createElement('meta', (string) $this->pageCount);
            $pageCount->setAttribute('property', 'schema:numberOfPages');
            $metadata->appendChild($pageCount);
        }

        // dcterms:modified — required by EPUB 3.3 §3.4.3
        $modified = $dom->createElement(
            'meta',
            $this->metadata->getModified()->setTimezone(new \DateTimeZone('UTC'))->format('Y-m-d\TH:i:s\Z')
        );
        $modified->setAttribute('property', 'dcterms:modified');
        $metadata->appendChild($modified);

        // Legacy <meta name="cover" content="cover-image"/> — kept for
        // compatibility with EPUB 2 readers and older Apple Books versions
        // that look for this even in EPUB 3 packages.
        if ($this->assetManager->getCoverImageEntry() !== null) {
            $coverMeta = $dom->createElement('meta');
            $coverMeta->setAttribute('name', 'cover');
            $coverMeta->setAttribute('content', 'cover-image');
            $metadata->appendChild($coverMeta);
        }

        return $metadata;
    }

    /**
     * Create a dc:* element by NAME (not by namespace URI) so libxml does NOT
     * redeclare xmlns:dc on each child. The prefix's namespace is inherited
     * from the package root.
     *
     * @param array<string, string> $attrs
     */
    private function dc(\DOMDocument $dom, string $localName, string $value, array $attrs = []): \DOMElement
    {
        $el = $dom->createElement('dc:' . $localName, $this->escapeText($value));
        foreach ($attrs as $name => $attrValue) {
            $el->setAttribute($name, $attrValue);
        }
        return $el;
    }

    private function buildManifestElement(\DOMDocument $dom): \DOMElement
    {
        $manifest = $dom->createElement('manifest');

        $manifest->appendChild($this->item($dom, 'nav', 'nav.xhtml', 'application/xhtml+xml', 'nav'));
        $manifest->appendChild($this->item($dom, 'css', 'css/stylesheet.css', 'text/css'));

        if ($this->hasNcx) {
            $manifest->appendChild($this->item($dom, 'ncx', 'toc.ncx', 'application/x-dtbncx+xml'));
        }

        $coverEntry = $this->assetManager->getCoverImageEntry();
        if ($coverEntry !== null) {
            $manifest->appendChild($this->item(
                $dom,
                'cover-image',
                "images/{$coverEntry['filename']}",
                $coverEntry['mediaType'],
                'cover-image',
            ));
        }

        if ($this->hasCoverPage) {
            $manifest->appendChild($this->item($dom, 'cover', 'chapters/cover.xhtml', 'application/xhtml+xml'));
        }

        foreach ($this->chapters as $chapter) {
            $manifest->appendChild($this->item(
                $dom,
                $chapter->manifestId,
                "chapters/{$chapter->filename}",
                'application/xhtml+xml',
            ));
        }

        foreach ($this->assetManager->getImages() as $image) {
            if ($image['id'] === 'cover-image') {
                continue;
            }
            $manifest->appendChild($this->item(
                $dom,
                $image['id'],
                "images/{$image['filename']}",
                $image['mediaType'],
            ));
        }

        foreach ($this->assetManager->getFonts() as $font) {
            $manifest->appendChild($this->item(
                $dom,
                $font['id'],
                "fonts/{$font['filename']}",
                $font['mediaType'],
            ));
        }

        return $manifest;
    }

    private function item(
        \DOMDocument $dom,
        string $id,
        string $href,
        string $mediaType,
        ?string $properties = null,
    ): \DOMElement {
        $item = $dom->createElement('item');
        $item->setAttribute('id', $id);
        $item->setAttribute('href', $href);
        $item->setAttribute('media-type', $mediaType);
        if ($properties !== null) {
            $item->setAttribute('properties', $properties);
        }
        return $item;
    }

    private function buildSpineElement(\DOMDocument $dom): \DOMElement
    {
        $spine = $dom->createElement('spine');
        $spine->setAttribute('page-progression-direction', $this->metadata->getDirection());
        if ($this->hasNcx) {
            $spine->setAttribute('toc', 'ncx');
        }

        if ($this->hasCoverPage) {
            // Cover is non-linear so Apple Books / iBooks shows it as the cover
            // artwork only, not as the first reading-flow page.
            $itemref = $dom->createElement('itemref');
            $itemref->setAttribute('idref', 'cover');
            $itemref->setAttribute('linear', 'no');
            $spine->appendChild($itemref);
        }

        foreach ($this->chapters as $chapter) {
            $itemref = $dom->createElement('itemref');
            $itemref->setAttribute('idref', $chapter->manifestId);
            $itemref->setAttribute('linear', 'yes');
            $spine->appendChild($itemref);
        }

        return $spine;
    }

    /**
     * Legacy EPUB 2 <guide> block. Superseded by EPUB 3's landmarks nav, but
     * older readers (Kindle apps, Adobe Digital Editions pre-v4) still look
     * for it to power "go to cover" / "go to TOC" buttons.
     */
    private function buildGuideElement(\DOMDocument $dom): ?\DOMElement
    {
        $references = [];

        if ($this->hasCoverPage) {
            $cover = $dom->createElement('reference');
            $cover->setAttribute('type', 'cover');
            $cover->setAttribute('title', 'Cover');
            $cover->setAttribute('href', 'chapters/cover.xhtml');
            $references[] = $cover;
        }

        $toc = $dom->createElement('reference');
        $toc->setAttribute('type', 'toc');
        $toc->setAttribute('title', 'Table of Contents');
        $toc->setAttribute('href', 'nav.xhtml');
        $references[] = $toc;

        if ($this->chapters !== []) {
            $bodymatter = $dom->createElement('reference');
            $bodymatter->setAttribute('type', 'text');
            $bodymatter->setAttribute('title', 'Beginning');
            $bodymatter->setAttribute('href', "chapters/{$this->chapters[0]->filename}");
            $references[] = $bodymatter;
        }

        if ($references === []) {
            return null;
        }

        $guide = $dom->createElement('guide');
        foreach ($references as $ref) {
            $guide->appendChild($ref);
        }
        return $guide;
    }

    private function escapeText(string $text): string
    {
        return $text;
    }

    private function lastNameFirst(string $name): string
    {
        $parts = preg_split('/\s+/', trim($name)) ?: [];
        if (count($parts) < 2) {
            return $name;
        }
        $last = array_pop($parts);
        return $last . ', ' . implode(' ', $parts);
    }
}
