<?php

declare(strict_types=1);

namespace AdroSoftware\EpubBuilder\Tests\Epub;

use AdroSoftware\EpubBuilder\Book\BookMetadata;
use AdroSoftware\EpubBuilder\Book\Chapter;
use AdroSoftware\EpubBuilder\Epub\ConformanceValidator;
use AdroSoftware\EpubBuilder\Exceptions\ConformanceException;
use PHPUnit\Framework\TestCase;

final class ConformanceValidatorTest extends TestCase
{
    public function testValidMetadataAndChapterPasses(): void
    {
        $metadata = (new BookMetadata())->title('Book')->author('A');
        $chapters = [new Chapter('Intro', 1)];

        (new ConformanceValidator())->validate($metadata, $chapters);

        $this->expectNotToPerformAssertions();
    }

    public function testEmptyTitleThrows(): void
    {
        $metadata = new BookMetadata();
        $chapters = [new Chapter('Intro', 1)];

        $this->expectException(ConformanceException::class);
        $this->expectExceptionMessage('title');

        (new ConformanceValidator())->validate($metadata, $chapters);
    }

    public function testEmptyLanguageThrows(): void
    {
        $metadata = (new BookMetadata())->title('Book')->language('');
        $chapters = [new Chapter('Intro', 1)];

        $this->expectException(ConformanceException::class);

        (new ConformanceValidator())->validate($metadata, $chapters);
    }

    public function testZeroChaptersThrows(): void
    {
        $metadata = (new BookMetadata())->title('Book');

        $this->expectException(ConformanceException::class);
        $this->expectExceptionMessage('chapter');

        (new ConformanceValidator())->validate($metadata, []);
    }

    public function testMissingCoverImageThrows(): void
    {
        $metadata = (new BookMetadata())->title('Book')->coverImage('/no/such/file.jpg');
        $chapters = [new Chapter('Intro', 1)];

        $this->expectException(ConformanceException::class);
        $this->expectExceptionMessage('Cover image not found');

        (new ConformanceValidator())->validate($metadata, $chapters);
    }
}
