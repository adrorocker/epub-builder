<?php

declare(strict_types=1);

namespace AdroSoftware\EpubBuilder\Epub;

use AdroSoftware\EpubBuilder\Book\Chapter;
use AdroSoftware\EpubBuilder\Contracts\BookMetadataInterface;
use AdroSoftware\EpubBuilder\Exceptions\ConformanceException;

final class ConformanceValidator
{
    /**
     * @param Chapter[] $chapters
     */
    public function validate(
        BookMetadataInterface $metadata,
        array $chapters,
        ?StyleManager $styleManager = null,
    ): void {
        if (trim($metadata->getTitle()) === '') {
            throw new ConformanceException('Book title must not be empty.');
        }

        $language = trim($metadata->getLanguage());
        if ($language === '' || strlen($language) < 2) {
            throw new ConformanceException(
                'Book language must be a valid BCP 47 tag (at minimum a 2-character language code).'
            );
        }

        if (trim($metadata->getIdentifier()) === '') {
            throw new ConformanceException('Book identifier must not be empty.');
        }

        if (count($chapters) === 0) {
            throw new ConformanceException('At least one chapter is required.');
        }

        foreach ($chapters as $i => $chapter) {
            if (trim($chapter->title) === '') {
                throw new ConformanceException(sprintf('Chapter #%d has an empty title.', $i + 1));
            }
        }

        $cover = $metadata->getCoverImagePath();
        if ($cover !== null && $cover !== '' && !$this->isRemote($cover) && !is_file($cover)) {
            throw new ConformanceException("Cover image not found: {$cover}");
        }

        if ($styleManager !== null) {
            $css = $styleManager->getCustomStylesheetPath();
            if ($css !== null && !is_file($css)) {
                throw new ConformanceException("Custom stylesheet not found: {$css}");
            }
        }
    }

    private function isRemote(string $path): bool
    {
        return str_starts_with($path, 'http://') || str_starts_with($path, 'https://');
    }
}
