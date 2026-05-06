<?php

declare(strict_types=1);

namespace AdroSoftware\EpubBuilder\Contracts;

interface ContentRendererInterface
{
    /**
     * Render a Tiptap JSON document array into a valid XHTML body fragment.
     *
     * The returned string must be a well-formed XHTML fragment without an
     * <html> or <body> wrapper — the library wraps it in a full XHTML
     * document automatically.
     *
     * @param  array<string, mixed> $tiptapJson
     * @return string
     */
    public function render(array $tiptapJson): string;
}
