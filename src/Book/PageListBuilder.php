<?php

declare(strict_types=1);

namespace AdroSoftware\EpubBuilder\Book;

final class PageListBuilder
{
    /**
     * @var array<int, array{label: string, anchorId: string, chapterFilename: string}>
     */
    private array $entries = [];

    private int $autoCounter = 0;

    /**
     * Register a page entry pointing at a marker that will be (or already is)
     * embedded in the chapter body. Returns the marker's anchor id.
     */
    public function register(string $label, string $chapterFilename, ?string $anchorId = null): string
    {
        $anchorId ??= 'page-' . ($this->autoCounter + 1);
        $this->entries[] = [
            'label'           => $label,
            'anchorId'        => $anchorId,
            'chapterFilename' => $chapterFilename,
        ];
        $this->autoCounter++;
        return $anchorId;
    }

    /**
     * Allocate the next auto-incremented page number for one-page-per-chapter mode.
     * Returns ['label' => string, 'anchorId' => string] for the chapter to inject as a marker.
     *
     * @return array{label: string, anchorId: string}
     */
    public function nextChapterPage(string $chapterFilename, ?string $title = null): array
    {
        $number = $this->autoCounter + 1;
        $label = $title ?? (string) $number;
        $anchorId = 'page-' . $number;
        $this->entries[] = [
            'label'           => $label,
            'anchorId'        => $anchorId,
            'chapterFilename' => $chapterFilename,
        ];
        $this->autoCounter++;
        return ['label' => $label, 'anchorId' => $anchorId];
    }

    /**
     * @return array<int, array{label: string, anchorId: string, chapterFilename: string}>
     */
    public function getEntries(): array
    {
        return $this->entries;
    }

    public function isEmpty(): bool
    {
        return $this->entries === [];
    }

    public function count(): int
    {
        return count($this->entries);
    }

    public function reset(): void
    {
        $this->entries = [];
        $this->autoCounter = 0;
    }
}
