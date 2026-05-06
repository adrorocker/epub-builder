<?php

declare(strict_types=1);

namespace AdroSoftware\EpubBuilder\Book;

use AdroSoftware\EpubBuilder\Contracts\BookMetadataInterface;

final class CoverPageBuilder
{
    /**
     * Build a complete XHTML cover page that shows the cover image and a
     * textual title block (title, authors, publisher, date, description).
     *
     * Rendering the metadata directly into the cover XHTML guarantees readers
     * display it — independent of how the reader presents OPF metadata in its
     * library/info UI. Apple Books in particular hides most OPF fields in the
     * reading view, so a visible title page is the only reliable surface.
     */
    public function build(
        string $coverImageRelativeSrc,
        BookMetadataInterface $metadata,
    ): string {
        $title       = $metadata->getTitle();
        $titleSafe   = $this->escape($title);
        $srcSafe     = $this->escape($coverImageRelativeSrc);
        $altSafe     = $this->escape($title . ' cover');
        $langSafe    = $this->escape($metadata->getLanguage());
        $dirSafe     = $this->escape($metadata->getDirection());

        $authorsBlock      = $this->renderAuthorsBlock($metadata->getAuthors());
        $contributorsBlock = $this->renderContributorsBlock($metadata->getContributors());
        $publisherBlock    = $this->renderLine('publisher', $metadata->getPublisher());
        $dateBlock         = $this->renderLine('date', $metadata->getModified()->format('Y'));
        $rightsBlock       = $this->renderLine('rights', $metadata->getRights());
        $descriptionBlock  = $this->renderDescription($metadata->getDescription());

        return <<<XHTML
        <?xml version="1.0" encoding="UTF-8"?>
        <!DOCTYPE html>
        <html xmlns="http://www.w3.org/1999/xhtml" xmlns:epub="http://www.idpf.org/2007/ops" xml:lang="{$langSafe}" lang="{$langSafe}" dir="{$dirSafe}">
          <head>
            <meta charset="UTF-8"/>
            <title>{$titleSafe}</title>
            <style>
              html, body { margin: 0; padding: 0; }
              body.cover-page { text-align: center; font-family: Georgia, serif; padding: 1em 1.5em 2em; color: #1a1a1a; }
              .cover-page__image { max-width: 100%; max-height: 80vh; height: auto; display: block; margin: 0 auto 1.5em; }
              .cover-page__title { font-size: 2em; font-weight: bold; line-height: 1.2; margin: 0.5em 0 0.4em; }
              .cover-page__authors { font-size: 1.2em; margin: 0.4em 0 0.4em; font-style: italic; }
              .cover-page__contributors { font-size: 1em; margin: 0.2em 0 1em; color: #444; }
              .cover-page__contributors span.role { font-style: italic; color: #666; }
              .cover-page__publisher,
              .cover-page__date,
              .cover-page__rights { font-size: 0.9em; margin: 0.3em 0; color: #555; }
              .cover-page__description { margin: 1.5em auto 0; max-width: 32em; font-size: 0.95em; line-height: 1.5; text-align: left; color: #333; }
            </style>
          </head>
          <body epub:type="cover" class="cover-page">
            <section>
              <img class="cover-page__image" src="{$srcSafe}" alt="{$altSafe}"/>
              <h1 class="cover-page__title">{$titleSafe}</h1>
        {$authorsBlock}{$contributorsBlock}{$publisherBlock}{$dateBlock}{$rightsBlock}{$descriptionBlock}
            </section>
          </body>
        </html>
        XHTML;
    }

    /**
     * @param string[] $authors
     */
    private function renderAuthorsBlock(array $authors): string
    {
        if ($authors === []) {
            return '';
        }
        $names = array_map([$this, 'escape'], $authors);
        $joined = $this->joinNames($names);
        return "      <p class=\"cover-page__authors\">by {$joined}</p>\n";
    }

    /**
     * @param array<int, array{name: string, role: string}> $contributors
     */
    private function renderContributorsBlock(array $contributors): string
    {
        if ($contributors === []) {
            return '';
        }

        $lines = [];
        foreach ($contributors as $contributor) {
            $nameSafe = $this->escape($contributor['name']);
            $roleSafe = $this->escape($this->roleLabel($contributor['role']));
            $lines[] = "<span class=\"role\">{$roleSafe}</span> {$nameSafe}";
        }
        $body = implode('<br/>', $lines);
        return "      <p class=\"cover-page__contributors\">{$body}</p>\n";
    }

    private function roleLabel(string $marcRelator): string
    {
        return match (strtolower($marcRelator)) {
            'trl'   => 'Translated by',
            'edt'   => 'Edited by',
            'ill'   => 'Illustrated by',
            'pht'   => 'Photographs by',
            'aft'   => 'Afterword by',
            'aui'   => 'Introduction by',
            'fwd'   => 'Foreword by',
            'cmp'   => 'Compiled by',
            'nrt'   => 'Narrated by',
            default => 'Contributor:',
        };
    }

    private function renderLine(string $modifier, ?string $value): string
    {
        if ($value === null || trim($value) === '') {
            return '';
        }
        $safe = $this->escape($value);
        return "      <p class=\"cover-page__{$modifier}\">{$safe}</p>\n";
    }

    private function renderDescription(?string $description): string
    {
        if ($description === null || trim($description) === '') {
            return '';
        }
        $safe = $this->escape($description);
        return "      <p class=\"cover-page__description\">{$safe}</p>\n";
    }

    /**
     * @param string[] $names
     */
    private function joinNames(array $names): string
    {
        $count = count($names);
        if ($count === 1) {
            return $names[0];
        }
        if ($count === 2) {
            return $names[0] . ' &amp; ' . $names[1];
        }
        $last = array_pop($names);
        return implode(', ', $names) . ', &amp; ' . $last;
    }

    private function escape(string $text): string
    {
        return htmlspecialchars($text, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }
}
