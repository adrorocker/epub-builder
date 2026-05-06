<?php

declare(strict_types=1);

namespace AdroSoftware\EpubBuilder\Book;

use AdroSoftware\EpubBuilder\Contracts\BookMetadataInterface;

final class BookMetadata implements BookMetadataInterface
{
    private string $title = '';
    private string $language = 'en';
    private string $identifier;
    private \DateTimeImmutable $modified;
    /** @var string[] */
    private array $authors = [];
    private ?string $publisher = null;
    private ?string $description = null;
    private ?string $isbn = null;
    private ?string $rights = null;
    private ?string $coverImagePath = null;
    private string $direction = 'ltr';
    private ?string $series = null;
    private ?int $seriesPosition = null;
    /** @var string[] */
    private array $subjects = [];
    /** @var array<int, array{name: string, role: string}> */
    private array $contributors = [];

    public function __construct()
    {
        $this->identifier = self::generateUrn();
        $this->modified = new \DateTimeImmutable('now', new \DateTimeZone('UTC'));
    }

    public function title(string $title): static
    {
        $this->title = $title;
        return $this;
    }

    public function language(string $language): static
    {
        $this->language = $language;
        return $this;
    }

    public function identifier(string $identifier): static
    {
        $this->identifier = $identifier;
        return $this;
    }

    public function author(string $author): static
    {
        $this->authors[] = $author;
        return $this;
    }

    public function publisher(string $publisher): static
    {
        $this->publisher = $publisher;
        return $this;
    }

    public function description(string $description): static
    {
        $this->description = $description;
        return $this;
    }

    public function isbn(string $isbn): static
    {
        $this->isbn = $isbn;
        return $this;
    }

    public function rights(string $rights): static
    {
        $this->rights = $rights;
        return $this;
    }

    public function coverImage(string $path): static
    {
        $this->coverImagePath = $path;
        return $this;
    }

    public function direction(string $direction): static
    {
        $direction = strtolower($direction);
        $this->direction = ($direction === 'rtl') ? 'rtl' : 'ltr';
        return $this;
    }

    public function series(string $series, ?int $position = null): static
    {
        $this->series = $series;
        $this->seriesPosition = $position;
        return $this;
    }

    public function modified(\DateTimeImmutable $dt): static
    {
        $this->modified = $dt;
        return $this;
    }

    public function subject(string $tag): static
    {
        $this->subjects[] = $tag;
        return $this;
    }

    /**
     * Add a contributor (translator, editor, illustrator, etc.).
     *
     * $role is a MARC relator code. Common values:
     *  - 'trl' translator
     *  - 'edt' editor
     *  - 'ill' illustrator
     *  - 'pht' photographer
     *  - 'aft' afterword author
     *  - 'aui' author of introduction
     *  - 'oth' other
     */
    public function contributor(string $name, string $role = 'oth'): static
    {
        $this->contributors[] = ['name' => $name, 'role' => $role];
        return $this;
    }

    // BookMetadataInterface getters

    public function getTitle(): string
    {
        return $this->title;
    }

    public function getLanguage(): string
    {
        return $this->language;
    }

    public function getIdentifier(): string
    {
        return $this->identifier;
    }

    public function getModified(): \DateTimeImmutable
    {
        return $this->modified;
    }

    /** @return string[] */
    public function getAuthors(): array
    {
        return $this->authors;
    }

    public function getPublisher(): ?string
    {
        return $this->publisher;
    }

    public function getDescription(): ?string
    {
        return $this->description;
    }

    public function getIsbn(): ?string
    {
        return $this->isbn;
    }

    public function getRights(): ?string
    {
        return $this->rights;
    }

    public function getCoverImagePath(): ?string
    {
        return $this->coverImagePath;
    }

    public function getDirection(): string
    {
        return $this->direction;
    }

    public function getSeries(): ?string
    {
        return $this->series;
    }

    public function getSeriesPosition(): ?int
    {
        return $this->seriesPosition;
    }

    /** @return string[] */
    public function getSubjects(): array
    {
        return $this->subjects;
    }

    /** @return array<int, array{name: string, role: string}> */
    public function getContributors(): array
    {
        return $this->contributors;
    }

    private static function generateUrn(): string
    {
        $data = random_bytes(16);
        $data[6] = chr((ord($data[6]) & 0x0f) | 0x40);
        $data[8] = chr((ord($data[8]) & 0x3f) | 0x80);
        $hex = bin2hex($data);
        return sprintf(
            'urn:uuid:%s-%s-%s-%s-%s',
            substr($hex, 0, 8),
            substr($hex, 8, 4),
            substr($hex, 12, 4),
            substr($hex, 16, 4),
            substr($hex, 20, 12),
        );
    }
}
