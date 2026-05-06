<?php

declare(strict_types=1);

namespace AdroSoftware\EpubBuilder\Tests\Book;

use AdroSoftware\EpubBuilder\Book\BookMetadata;
use PHPUnit\Framework\TestCase;

final class BookMetadataTest extends TestCase
{
    public function testFluentSettersChain(): void
    {
        $metadata = (new BookMetadata())
            ->title('My Book')
            ->author('Jane')
            ->author('John')
            ->language('es')
            ->direction('rtl')
            ->isbn('978-3-16-148410-0');

        self::assertSame('My Book', $metadata->getTitle());
        self::assertSame(['Jane', 'John'], $metadata->getAuthors());
        self::assertSame('es', $metadata->getLanguage());
        self::assertSame('rtl', $metadata->getDirection());
        self::assertSame('978-3-16-148410-0', $metadata->getIsbn());
    }

    public function testIdentifierDefaultsToUuidV4Urn(): void
    {
        $metadata = new BookMetadata();
        self::assertMatchesRegularExpression(
            '/^urn:uuid:[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/',
            $metadata->getIdentifier()
        );
    }

    public function testDirectionDefaultsToLtr(): void
    {
        self::assertSame('ltr', (new BookMetadata())->getDirection());
    }

    public function testInvalidDirectionFallsBackToLtr(): void
    {
        $metadata = (new BookMetadata())->direction('whatever');
        self::assertSame('ltr', $metadata->getDirection());
    }

    public function testSeriesAndPositionStored(): void
    {
        $metadata = (new BookMetadata())->series('Saga', 3);
        self::assertSame('Saga', $metadata->getSeries());
        self::assertSame(3, $metadata->getSeriesPosition());
    }
}
