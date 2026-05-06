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

    /**
     * Copies the EPUB to any writable stream resource (file handle,
     * php://output, a socket, …) in fixed-size chunks. Returns the
     * number of bytes written. Useful for sending the EPUB through a
     * framework Response that wants a stream callback rather than a
     * file path or full string body.
     */
    public function streamTo($resource, int $chunkSize = 8192): int
    {
        if (!is_resource($resource)) {
            throw new \InvalidArgumentException('streamTo() requires a writable stream resource.');
        }
        if ($chunkSize < 1) {
            throw new \InvalidArgumentException('chunkSize must be at least 1.');
        }
        if (!file_exists($this->path)) {
            throw new \RuntimeException("EPUB file not found at: {$this->path}");
        }

        $in = fopen($this->path, 'rb');
        if ($in === false) {
            throw new \RuntimeException("Failed to open EPUB for reading: {$this->path}");
        }

        $written = 0;
        try {
            while (!feof($in)) {
                $chunk = fread($in, $chunkSize);
                if ($chunk === false) {
                    throw new \RuntimeException("Failed to read EPUB chunk from: {$this->path}");
                }
                if ($chunk === '') {
                    break;
                }
                $bytes = fwrite($resource, $chunk);
                if ($bytes === false || $bytes !== strlen($chunk)) {
                    throw new \RuntimeException('Failed to write EPUB chunk to destination stream.');
                }
                $written += $bytes;
            }
        } finally {
            fclose($in);
        }
        return $written;
    }

    /**
     * Yields the EPUB body as a sequence of byte chunks. Drop-in for
     * frameworks that consume an iterable producer — Symfony's
     * StreamedResponse (yielded from the callback), Laravel's
     * Response::stream(), ReactPHP's ThroughStream, etc.
     *
     * @return \Generator<int, string, mixed, void>
     */
    public function chunks(int $chunkSize = 8192): \Generator
    {
        if ($chunkSize < 1) {
            throw new \InvalidArgumentException('chunkSize must be at least 1.');
        }
        if (!file_exists($this->path)) {
            throw new \RuntimeException("EPUB file not found at: {$this->path}");
        }

        $in = fopen($this->path, 'rb');
        if ($in === false) {
            throw new \RuntimeException("Failed to open EPUB for reading: {$this->path}");
        }

        try {
            while (!feof($in)) {
                $chunk = fread($in, $chunkSize);
                if ($chunk === false || $chunk === '') {
                    break;
                }
                yield $chunk;
            }
        } finally {
            fclose($in);
        }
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
