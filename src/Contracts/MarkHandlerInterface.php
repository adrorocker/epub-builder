<?php

declare(strict_types=1);

namespace AdroSoftware\EpubBuilder\Contracts;

interface MarkHandlerInterface
{
    /**
     * Wrap $content in the appropriate XHTML tag(s) for this mark.
     *
     * @param  string               $content The already-escaped text content
     * @param  array<string, mixed> $mark    The full mark array including attrs
     * @return string
     */
    public function render(string $content, array $mark): string;
}
