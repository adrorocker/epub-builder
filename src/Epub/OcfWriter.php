<?php

declare(strict_types=1);

namespace AdroSoftware\EpubBuilder\Epub;

use AdroSoftware\EpubBuilder\Book\Chapter;
use AdroSoftware\EpubBuilder\Book\LandmarksNav;
use AdroSoftware\EpubBuilder\Book\NcxBuilder;
use AdroSoftware\EpubBuilder\Book\PageListBuilder;
use AdroSoftware\EpubBuilder\Book\PageListNav;
use AdroSoftware\EpubBuilder\Book\TocBuilder;
use AdroSoftware\EpubBuilder\Contracts\BookMetadataInterface;
use AdroSoftware\EpubBuilder\Exceptions\AssetException;

final class OcfWriter
{
    /**
     * @param Chapter[] $chapters
     */
    public function write(
        string $outputPath,
        BookMetadataInterface $metadata,
        array $chapters,
        ?string $coverXhtml,
        PackageBuilder $packageBuilder,
        TocBuilder $tocBuilder,
        AssetManager $assetManager,
        StyleManager $styleManager,
        LandmarksNav $landmarksNav,
        PageListNav $pageListNav,
        PageListBuilder $pageListBuilder,
        XhtmlWrapper $xhtmlWrapper,
        ?NcxBuilder $ncxBuilder = null,
    ): void {
        $dir = dirname($outputPath);
        if (!is_dir($dir) && !mkdir($dir, 0o755, true) && !is_dir($dir)) {
            throw new AssetException("Failed to create output directory: {$dir}");
        }

        if (file_exists($outputPath)) {
            unlink($outputPath);
        }

        $zip = new \ZipArchive();
        if ($zip->open($outputPath, \ZipArchive::CREATE | \ZipArchive::OVERWRITE) !== true) {
            throw new AssetException("Failed to open zip for writing: {$outputPath}");
        }

        // 1. mimetype FIRST, stored uncompressed (EPUB 3.3 §4.3)
        $zip->addFromString('mimetype', 'application/epub+zip');
        $zip->setCompressionName('mimetype', \ZipArchive::CM_STORE);

        // 2. META-INF/container.xml
        $zip->addFromString('META-INF/container.xml', $this->containerXml());

        // 3. OEBPS/content.opf
        $zip->addFromString('OEBPS/content.opf', $packageBuilder->build());

        // 4. OEBPS/nav.xhtml
        $firstFilename = $chapters[0]->filename;
        $hasCover = $coverXhtml !== null;
        $navXhtml = $this->buildNavDocument(
            $metadata,
            $tocBuilder,
            $landmarksNav,
            $pageListNav,
            $pageListBuilder,
            $hasCover,
            $firstFilename,
            $xhtmlWrapper,
        );
        $zip->addFromString('OEBPS/nav.xhtml', $navXhtml);

        // 4b. OEBPS/toc.ncx (legacy EPUB 2 fallback for older readers)
        if ($ncxBuilder !== null) {
            $zip->addFromString('OEBPS/toc.ncx', $ncxBuilder->build($metadata, $tocBuilder));
        }

        // 5. CSS
        $styleManager->writeToZip($zip);

        // 6. Cover XHTML (if any)
        if ($coverXhtml !== null) {
            $zip->addFromString('OEBPS/chapters/cover.xhtml', $coverXhtml);
        }

        // 7. Chapters
        foreach ($chapters as $chapter) {
            $zip->addFromString($chapter->oebpsPath, $chapter->xhtmlDocument);
        }

        // 8. Asset files (images + fonts)
        $assetManager->writeToZip($zip);

        if (!$zip->close()) {
            throw new AssetException("Failed to close zip: {$outputPath}");
        }

        // Reopen to ensure mimetype compression is correctly stored on disk
        // (some PHP/libzip versions only honor setCompressionName at close time).
        $this->ensureMimetypeStored($outputPath);
    }

    private function containerXml(): string
    {
        return <<<'XML'
        <?xml version="1.0" encoding="UTF-8"?>
        <container version="1.0" xmlns="urn:oasis:names:tc:opendocument:xmlns:container">
          <rootfiles>
            <rootfile full-path="OEBPS/content.opf" media-type="application/oebps-package+xml"/>
          </rootfiles>
        </container>
        XML;
    }

    private function buildNavDocument(
        BookMetadataInterface $metadata,
        TocBuilder $tocBuilder,
        LandmarksNav $landmarksNav,
        PageListNav $pageListNav,
        PageListBuilder $pageListBuilder,
        bool $hasCover,
        string $firstChapterFilename,
        XhtmlWrapper $xhtmlWrapper,
    ): string {
        $tocXhtml       = $tocBuilder->toNavXhtml();
        $landmarksXhtml = $landmarksNav->render($hasCover, $firstChapterFilename);
        $pageListXhtml  = $pageListNav->render($pageListBuilder);

        $body = "    {$tocXhtml}\n    {$landmarksXhtml}";
        if ($pageListXhtml !== '') {
            $body .= "\n    {$pageListXhtml}";
        }

        return $xhtmlWrapper->wrap(
            bodyContent: $body,
            title: $metadata->getTitle() . ' - Navigation',
            language: $metadata->getLanguage(),
            direction: $metadata->getDirection(),
            stylesheetPath: 'css/stylesheet.css',
        );
    }

    /**
     * Verifies that the `mimetype` entry exists at index 0 with no compression.
     * If libzip ignored setCompressionName, rewrites the archive so it does.
     */
    private function ensureMimetypeStored(string $outputPath): void
    {
        $zip = new \ZipArchive();
        if ($zip->open($outputPath) !== true) {
            return;
        }

        $isCorrect = false;
        $stat = $zip->statIndex(0);
        if ($stat !== false && $stat['name'] === 'mimetype' && (int) $stat['comp_method'] === \ZipArchive::CM_STORE) {
            $isCorrect = true;
        }
        $zip->close();

        if ($isCorrect) {
            return;
        }

        $this->rewriteWithStoredMimetype($outputPath);
    }

    /**
     * Rebuilds the EPUB ZIP byte-by-byte so that mimetype is the first
     * entry stored uncompressed with no extra field — the layout EPUBCheck
     * and Apple Books require.
     */
    private function rewriteWithStoredMimetype(string $outputPath): void
    {
        $zip = new \ZipArchive();
        if ($zip->open($outputPath) !== true) {
            throw new AssetException("Failed to reopen zip for mimetype rewrite: {$outputPath}");
        }

        $entries = [];
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $name = $zip->getNameIndex($i);
            if ($name === false || $name === 'mimetype') {
                continue;
            }
            $entries[] = ['name' => $name, 'data' => (string) $zip->getFromIndex($i)];
        }
        $zip->close();

        $tmp = $outputPath . '.' . bin2hex(random_bytes(8)) . '.tmp';
        $handle = fopen($tmp, 'wb');
        if ($handle === false) {
            throw new AssetException("Failed to open temp file for zip rewrite: {$tmp}");
        }
        @chmod($tmp, 0o600);

        // Write mimetype as a stored entry manually.
        $mimetype = 'application/epub+zip';
        $crc = crc32($mimetype);
        $size = strlen($mimetype);

        // Local file header: 0x04034b50
        $localHeader = "\x50\x4b\x03\x04";       // signature
        $localHeader .= "\x14\x00";              // version needed (2.0)
        $localHeader .= "\x00\x00";              // general purpose flags
        $localHeader .= "\x00\x00";              // compression method = STORE (0)
        $localHeader .= "\x00\x00\x00\x00";      // mod time + date (zeros)
        $localHeader .= pack('V', $crc);         // crc32
        $localHeader .= pack('V', $size);        // compressed size
        $localHeader .= pack('V', $size);        // uncompressed size
        $localHeader .= pack('v', strlen('mimetype')); // filename length
        $localHeader .= pack('v', 0);            // extra field length = 0
        $localHeader .= 'mimetype';
        fwrite($handle, $localHeader);
        fwrite($handle, $mimetype);

        $localHeaderOffset = strlen($localHeader) + $size; // offset for next header (mimetype CD record uses 0)

        $centralDir = '';
        // Central directory entry for mimetype:
        $cd  = "\x50\x4b\x01\x02";               // signature
        $cd .= "\x14\x00";                       // version made by
        $cd .= "\x14\x00";                       // version needed
        $cd .= "\x00\x00";                       // flags
        $cd .= "\x00\x00";                       // compression = STORE
        $cd .= "\x00\x00\x00\x00";               // mod time + date
        $cd .= pack('V', $crc);
        $cd .= pack('V', $size);
        $cd .= pack('V', $size);
        $cd .= pack('v', strlen('mimetype'));    // filename length
        $cd .= pack('v', 0);                     // extra field length
        $cd .= pack('v', 0);                     // comment length
        $cd .= pack('v', 0);                     // disk number start
        $cd .= pack('v', 0);                     // internal file attrs
        $cd .= pack('V', 0);                     // external file attrs
        $cd .= pack('V', 0);                     // relative offset of local header
        $cd .= 'mimetype';
        $centralDir .= $cd;
        $cdEntries = 1;

        // Now write the rest using ZipArchive into the same temp file.
        // To do so we need to close $handle first, then reopen with ZipArchive in append-binary mode.
        // ZipArchive can't append to an existing flat byte stream, so we instead build all
        // remaining entries into a fresh ZipArchive at a separate path, then splice them in.
        $offsetSoFar = ftell($handle);
        fclose($handle);

        // Write the rest of the entries with ZipArchive into a separate scratch file
        $scratch = $outputPath . '.' . bin2hex(random_bytes(8)) . '.scratch';
        $scratchZip = new \ZipArchive();
        if ($scratchZip->open($scratch, \ZipArchive::CREATE | \ZipArchive::OVERWRITE) !== true) {
            throw new AssetException("Failed to create scratch zip: {$scratch}");
        }
        foreach ($entries as $entry) {
            $scratchZip->addFromString($entry['name'], $entry['data']);
        }
        $scratchZip->close();
        @chmod($scratch, 0o600);

        // Re-read scratch file and append its local headers + bodies to our output,
        // then build a combined central directory.
        $scratchData = (string) file_get_contents($scratch);
        unlink($scratch);

        // Find scratch's End of Central Directory record
        $eocdPos = strrpos($scratchData, "\x50\x4b\x05\x06");
        if ($eocdPos === false) {
            throw new AssetException('Malformed scratch zip (no EOCD).');
        }
        $cdSize   = unpack('V', substr($scratchData, $eocdPos + 12, 4))[1];
        $cdOffset = unpack('V', substr($scratchData, $eocdPos + 16, 4))[1];
        $entryCnt = unpack('v', substr($scratchData, $eocdPos + 10, 2))[1];

        $localHeadersBlock = substr($scratchData, 0, $cdOffset);
        $scratchCentralDir = substr($scratchData, $cdOffset, $cdSize);

        // Append local headers block to our output
        $handle = fopen($tmp, 'ab');
        if ($handle === false) {
            throw new AssetException("Failed to reopen temp file for append: {$tmp}");
        }
        fwrite($handle, $localHeadersBlock);

        // Patch central-directory offsets in scratchCentralDir by adding $offsetSoFar
        $patchedCD = '';
        $pos = 0;
        $scratchCdLen = strlen($scratchCentralDir);
        while ($pos < $scratchCdLen) {
            // Each CD entry: header is 46 bytes, then name+extra+comment
            $sig = substr($scratchCentralDir, $pos, 4);
            if ($sig !== "\x50\x4b\x01\x02") {
                break;
            }
            $fnameLen   = unpack('v', substr($scratchCentralDir, $pos + 28, 2))[1];
            $extraLen   = unpack('v', substr($scratchCentralDir, $pos + 30, 2))[1];
            $commentLen = unpack('v', substr($scratchCentralDir, $pos + 32, 2))[1];
            $entrySize  = 46 + $fnameLen + $extraLen + $commentLen;

            $entryBytes = substr($scratchCentralDir, $pos, $entrySize);
            // Patch local-header offset (bytes 42..45)
            $oldOffset = unpack('V', substr($entryBytes, 42, 4))[1];
            $newOffset = $oldOffset + $offsetSoFar;
            $entryBytes = substr_replace($entryBytes, pack('V', $newOffset), 42, 4);

            $patchedCD .= $entryBytes;
            $pos += $entrySize;
        }

        $combinedCD = $centralDir . $patchedCD;
        $combinedCdOffset = $offsetSoFar + strlen($localHeadersBlock);
        $combinedCdSize   = strlen($combinedCD);
        $combinedCount    = $cdEntries + $entryCnt;

        fwrite($handle, $combinedCD);

        // Write End of Central Directory
        $eocd  = "\x50\x4b\x05\x06";
        $eocd .= "\x00\x00";                          // disk
        $eocd .= "\x00\x00";                          // disk with start of cd
        $eocd .= pack('v', $combinedCount);
        $eocd .= pack('v', $combinedCount);
        $eocd .= pack('V', $combinedCdSize);
        $eocd .= pack('V', $combinedCdOffset);
        $eocd .= "\x00\x00";                          // comment length
        fwrite($handle, $eocd);
        fclose($handle);

        // Atomic replace
        if (!rename($tmp, $outputPath)) {
            throw new AssetException("Failed to rename rewritten zip to {$outputPath}");
        }
    }
}
