<?php

declare(strict_types=1);

namespace AdroSoftware\EpubBuilder\Output;

final class EpubOutput
{
    public function __construct(private readonly string $path)
    {
    }

    public function getPath(): string
    {
        return $this->path;
    }

    /**
     * Stream the file as a download HTTP response. Calls exit() — never returns.
     */
    public function download(string $filename = 'book.epub'): never
    {
        if (!file_exists($this->path)) {
            throw new \RuntimeException("EPUB file not found at: {$this->path}");
        }

        $safeFilename = basename($filename);

        header('Content-Type: application/epub+zip');
        header('Content-Disposition: attachment; filename="' . $safeFilename . '"');
        header('Content-Length: ' . (string) filesize($this->path));
        header('Cache-Control: no-cache');

        readfile($this->path);
        exit;
    }

    public function getContents(): string
    {
        if (!file_exists($this->path)) {
            throw new \RuntimeException("EPUB file not found at: {$this->path}");
        }
        return (string) file_get_contents($this->path);
    }

    public function getSize(): int
    {
        if (!file_exists($this->path)) {
            throw new \RuntimeException("EPUB file not found at: {$this->path}");
        }
        return (int) filesize($this->path);
    }

    public function delete(): void
    {
        if (file_exists($this->path)) {
            unlink($this->path);
        }
    }
}
