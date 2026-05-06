<?php

declare(strict_types=1);

namespace AdroSoftware\EpubBuilder\Epub;

use AdroSoftware\EpubBuilder\Exceptions\AssetException;

final class AssetManager
{
    private const IMAGE_MEDIA_TYPES = [
        'jpg'  => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'png'  => 'image/png',
        'gif'  => 'image/gif',
        'webp' => 'image/webp',
        'svg'  => 'image/svg+xml',
    ];

    private const FONT_MEDIA_TYPES = [
        'woff2' => 'font/woff2',
        'woff'  => 'font/woff',
        'ttf'   => 'font/ttf',
        'otf'   => 'font/otf',
    ];

    /**
     * @var array<string, array{
     *   id: string,
     *   filename: string,
     *   epubPath: string,
     *   localPath: string,
     *   mediaType: string,
     *   remote: bool
     * }>
     */
    private array $images = [];

    /**
     * @var array<string, array{
     *   id: string,
     *   filename: string,
     *   epubPath: string,
     *   localPath: string,
     *   mediaType: string,
     *   remote: bool
     * }>
     */
    private array $fonts = [];

    /**
     * Returns the image src path relative to OEBPS/chapters/ (e.g. "../images/img-abc.png").
     *
     * Pass $extensionHint when the URL has no file extension in the path (e.g. CDN URLs
     * like Unsplash where the format lives in a query parameter). The hint is one of:
     * jpg, jpeg, png, gif, webp, svg.
     */
    public function addImage(string $src, ?string $extensionHint = null): string
    {
        if (isset($this->images[$src])) {
            return $this->relativeImagePath($this->images[$src]['filename']);
        }

        $remote = $this->isRemote($src);
        $extension = strtolower($extensionHint ?? $this->extractExtension($src));

        if ($extension === '' || !isset(self::IMAGE_MEDIA_TYPES[$extension])) {
            throw new AssetException("Unsupported or missing image extension for src \"{$src}\".");
        }

        $localPath = $remote ? $src : $this->canonicalLocalPath($src, 'image');

        $hash = substr(hash('sha256', $src), 0, 16);
        $filename = "img-{$hash}.{$extension}";
        $id = "img-{$hash}";

        $this->images[$src] = [
            'id'        => $id,
            'filename'  => $filename,
            'epubPath'  => "OEBPS/images/{$filename}",
            'localPath' => $localPath,
            'mediaType' => self::IMAGE_MEDIA_TYPES[$extension],
            'remote'    => $remote,
        ];

        return $this->relativeImagePath($filename);
    }

    /**
     * Register the cover image under a fixed slot. Returns the relative
     * src for use inside cover.xhtml ("../images/cover.{ext}").
     */
    public function setCoverImage(string $src): string
    {
        $remote = $this->isRemote($src);
        $extension = strtolower($this->extractExtension($src));

        if ($extension === '' || !isset(self::IMAGE_MEDIA_TYPES[$extension])) {
            throw new AssetException("Unsupported or missing image extension for cover src \"{$src}\".");
        }

        $localPath = $remote ? $src : $this->canonicalLocalPath($src, 'cover image');

        $filename = "cover.{$extension}";
        $this->images[$src] = [
            'id'        => 'cover-image',
            'filename'  => $filename,
            'epubPath'  => "OEBPS/images/{$filename}",
            'localPath' => $localPath,
            'mediaType' => self::IMAGE_MEDIA_TYPES[$extension],
            'remote'    => $remote,
        ];

        return "../images/{$filename}";
    }

    public function addFont(string $localPath): string
    {
        if (isset($this->fonts[$localPath])) {
            return "../fonts/{$this->fonts[$localPath]['filename']}";
        }

        $resolved = $this->canonicalLocalPath($localPath, 'font');

        $extension = strtolower($this->extractExtension($localPath));
        if ($extension === '' || !isset(self::FONT_MEDIA_TYPES[$extension])) {
            throw new AssetException("Unsupported font extension: {$localPath}");
        }

        $hash = substr(hash('sha256', $localPath), 0, 16);
        $filename = "font-{$hash}.{$extension}";
        $id = "font-{$hash}";

        $this->fonts[$localPath] = [
            'id'        => $id,
            'filename'  => $filename,
            'epubPath'  => "OEBPS/fonts/{$filename}",
            'localPath' => $resolved,
            'mediaType' => self::FONT_MEDIA_TYPES[$extension],
            'remote'    => false,
        ];

        return "../fonts/{$filename}";
    }

    /**
     * @return array<int, array{id: string, filename: string, epubPath: string, mediaType: string}>
     */
    public function getImages(): array
    {
        return array_values(array_map(
            fn(array $entry): array => [
                'id'        => $entry['id'],
                'filename'  => $entry['filename'],
                'epubPath'  => $entry['epubPath'],
                'mediaType' => $entry['mediaType'],
            ],
            $this->images
        ));
    }

    /**
     * @return array<int, array{id: string, filename: string, epubPath: string, mediaType: string}>
     */
    public function getFonts(): array
    {
        return array_values(array_map(
            fn(array $entry): array => [
                'id'        => $entry['id'],
                'filename'  => $entry['filename'],
                'epubPath'  => $entry['epubPath'],
                'mediaType' => $entry['mediaType'],
            ],
            $this->fonts
        ));
    }

    /**
     * @return array{id: string, filename: string, epubPath: string, mediaType: string}|null
     */
    public function getCoverImageEntry(): ?array
    {
        foreach ($this->images as $entry) {
            if ($entry['id'] === 'cover-image') {
                return [
                    'id'        => $entry['id'],
                    'filename'  => $entry['filename'],
                    'epubPath'  => $entry['epubPath'],
                    'mediaType' => $entry['mediaType'],
                ];
            }
        }
        return null;
    }

    public function writeToZip(\ZipArchive $zip): void
    {
        foreach ($this->images as $entry) {
            $this->writeAsset($zip, $entry);
        }
        foreach ($this->fonts as $entry) {
            $this->writeAsset($zip, $entry);
        }
    }

    /**
     * @param array{epubPath: string, localPath: string, remote: bool} $entry
     */
    private function writeAsset(\ZipArchive $zip, array $entry): void
    {
        if ($entry['remote']) {
            $contents = $this->fetchRemote($entry['localPath']);
            $zip->addFromString($entry['epubPath'], $contents);
        } else {
            if (!$zip->addFile($entry['localPath'], $entry['epubPath'])) {
                throw new AssetException("Failed to add asset to zip: {$entry['localPath']}");
            }
        }
    }

    private function isRemote(string $src): bool
    {
        return str_starts_with($src, 'http://') || str_starts_with($src, 'https://');
    }

    /**
     * Resolves a caller-supplied local file path to its canonical form
     * and rejects PHP stream wrappers other than plain filesystem paths
     * (phar://, php://, data://, expect://, …) which are not legitimate
     * sources for embedded EPUB assets and would otherwise expand the
     * attack surface for whatever ingests user-controlled paths.
     */
    private function canonicalLocalPath(string $path, string $kind): string
    {
        if (preg_match('#^[a-z][a-z0-9+.\-]*://#i', $path)) {
            throw new AssetException("Disallowed scheme in {$kind} path: {$path}");
        }

        $real = realpath($path);
        if ($real === false || !is_file($real)) {
            throw new AssetException(ucfirst($kind) . " file not found: {$path}");
        }

        return $real;
    }

    /**
     * Fetches a remote asset with SSRF guards: scheme allowlist, refusal of
     * literal loopback / private / reserved IPs, a best-effort hostname
     * resolution check, and a hard request timeout. This is defense in
     * depth — callers should still vet untrusted URLs before passing them
     * in (DNS rebinding can defeat any pre-fetch resolution check).
     */
    private function fetchRemote(string $url): string
    {
        $parts = parse_url($url);
        if ($parts === false || !isset($parts['scheme'], $parts['host'])) {
            throw new AssetException("Invalid remote asset URL: {$url}");
        }

        $scheme = strtolower($parts['scheme']);
        if ($scheme !== 'https' && $scheme !== 'http') {
            throw new AssetException("Disallowed scheme for remote asset: {$url}");
        }

        $host = $parts['host'];
        $candidates = $this->resolveHostIps($host);
        foreach ($candidates as $ip) {
            if ($this->isBlockedIp($ip)) {
                throw new AssetException("Refusing to fetch from non-public address: {$url}");
            }
        }

        $context = stream_context_create([
            'http'  => ['timeout' => 10, 'follow_location' => 0, 'max_redirects' => 0],
            'https' => ['timeout' => 10, 'follow_location' => 0, 'max_redirects' => 0],
        ]);

        $contents = @file_get_contents($url, false, $context);
        if ($contents === false) {
            $err = error_get_last()['message'] ?? 'unknown error';
            throw new AssetException("Failed to download remote asset: {$url} ({$err})");
        }
        return $contents;
    }

    /**
     * @return string[]
     */
    private function resolveHostIps(string $host): array
    {
        if (filter_var($host, FILTER_VALIDATE_IP)) {
            return [$host];
        }
        $ips = @gethostbynamel($host);
        return is_array($ips) ? $ips : [];
    }

    private function isBlockedIp(string $ip): bool
    {
        // FILTER_FLAG_NO_PRIV_RANGE rejects RFC1918 + ULA; FILTER_FLAG_NO_RES_RANGE
        // rejects loopback, link-local, multicast, broadcast and other reserved
        // ranges. filter_var returns false when the IP fails these — meaning
        // the address is in a blocked range.
        return !filter_var(
            $ip,
            FILTER_VALIDATE_IP,
            FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE
        );
    }

    private function extractExtension(string $src): string
    {
        $path = parse_url($src, PHP_URL_PATH);
        if (!is_string($path)) {
            $path = $src;
        }
        return pathinfo($path, PATHINFO_EXTENSION);
    }

    private function relativeImagePath(string $filename): string
    {
        return "../images/{$filename}";
    }
}
