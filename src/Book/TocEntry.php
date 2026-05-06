<?php

declare(strict_types=1);

namespace AdroSoftware\EpubBuilder\Book;

final class TocEntry
{
    /** @var TocEntry[] */
    public array $children = [];

    /**
     * @param string $id Empty string means the entry links to the chapter file with no fragment.
     */
    public function __construct(
        public readonly int $level,
        public readonly string $id,
        public readonly string $title,
        public readonly string $chapterId,
        public readonly string $chapterFilename,
    ) {
    }
}
