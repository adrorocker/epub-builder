<?php

declare(strict_types=1);

namespace AdroSoftware\EpubBuilder\Book;

final class Chapter
{
    public readonly string $id;
    public readonly string $manifestId;
    public readonly string $filename;
    public readonly string $oebpsPath;

    public string $xhtmlBody = '';
    public string $xhtmlDocument = '';

    public function __construct(
        public readonly string $title,
        int $index,
    ) {
        $this->id = sprintf('chapter-%03d', $index);
        $this->manifestId = $this->id;
        $this->filename = $this->id . '.xhtml';
        $this->oebpsPath = "OEBPS/chapters/{$this->filename}";
    }
}
