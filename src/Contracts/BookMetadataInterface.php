<?php

declare(strict_types=1);

namespace AdroSoftware\EpubBuilder\Contracts;

interface BookMetadataInterface
{
    public function getTitle(): string;

    public function getLanguage(): string;

    public function getIdentifier(): string;

    public function getModified(): \DateTimeImmutable;

    /** @return string[] */
    public function getAuthors(): array;

    public function getPublisher(): ?string;

    public function getDescription(): ?string;

    public function getIsbn(): ?string;

    public function getRights(): ?string;

    public function getCoverImagePath(): ?string;

    /** Either 'ltr' or 'rtl' */
    public function getDirection(): string;

    public function getSeries(): ?string;

    public function getSeriesPosition(): ?int;

    /**
     * Genre / category tags emitted as <dc:subject> elements. Used by reading
     * apps (Apple Books, Google Play Books, calibre) for categorization.
     *
     * @return string[]
     */
    public function getSubjects(): array;

    /**
     * Contributors (translators, editors, illustrators, etc). Each entry has a
     * `name` and a `role` (a MARC relator code: trl, edt, ill, oth, ...).
     *
     * @return array<int, array{name: string, role: string}>
     */
    public function getContributors(): array;
}
