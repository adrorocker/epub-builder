<?php

declare(strict_types=1);

namespace AdroSoftware\EpubBuilder\Examples;

use AdroSoftware\EpubBuilder\Contracts\NodeHandlerInterface;
use AdroSoftware\EpubBuilder\Epub\AssetManager;

/**
 * Example custom NodeHandler for the `unsplashImage` Tiptap node produced by the
 * Unsplash editor extension. Demonstrates how to:
 *
 *   1. Implement NodeHandlerInterface for a node type the library doesn't know
 *      about by default.
 *   2. Use the AssetManager to register a remote image so it's downloaded into
 *      the EPUB at build time (instead of left as an external URL the reader
 *      can't resolve offline).
 *   3. Render an EPUB-spec-correct <figure> with a caption that credits the
 *      photographer (Unsplash's attribution requirement).
 *
 * Wire it into the renderer before adding chapters:
 *
 *   $builder->getRenderer()->register(
 *       'unsplashImage',
 *       new UnsplashImageHandler($builder->assetManager()),
 *   );
 */
final class UnsplashImageHandler implements NodeHandlerInterface
{
    public function __construct(private readonly AssetManager $assetManager)
    {
    }

    public function render(array $node, callable $renderChildren): string
    {
        $attrs = $node['attrs'] ?? [];
        $src   = (string) ($attrs['src'] ?? '');
        if ($src === '') {
            return '';
        }

        // Unsplash CDN URLs don't have a file extension in the path (the format
        // lives in the `fm` query parameter, defaulting to jpg). We pass the
        // extension explicitly so AssetManager doesn't have to guess.
        // Remote URL → AssetManager downloads it into OEBPS/images/ at zip-write time.
        $epubSrc = $this->assetManager->addImage($src, $this->detectExtension($src));
        $srcSafe = htmlspecialchars($epubSrc, ENT_XML1 | ENT_QUOTES, 'UTF-8');
        $altSafe = htmlspecialchars((string) ($attrs['alt'] ?? ''), ENT_XML1 | ENT_QUOTES, 'UTF-8');

        $widthAttr = '';
        $width = (string) ($attrs['width'] ?? '');
        if ($width !== '') {
            $widthSafe = htmlspecialchars($width, ENT_XML1 | ENT_QUOTES, 'UTF-8');
            $widthAttr = " style=\"width: {$widthSafe};\"";
        }

        $caption = $this->renderCaption(
            (string) ($attrs['photographerName'] ?? ''),
            (string) ($attrs['photographerUrl'] ?? ''),
        );

        return "<figure>\n  <img src=\"{$srcSafe}\" alt=\"{$altSafe}\"{$widthAttr}/>\n{$caption}</figure>\n";
    }

    private function detectExtension(string $src): string
    {
        $query = parse_url($src, PHP_URL_QUERY);
        if (is_string($query) && $query !== '') {
            parse_str($query, $params);
            if (isset($params['fm']) && is_string($params['fm']) && $params['fm'] !== '') {
                return strtolower($params['fm']);
            }
        }
        return 'jpg';
    }

    private function renderCaption(string $photographerName, string $photographerUrl): string
    {
        if ($photographerName === '') {
            return '';
        }

        $nameSafe = htmlspecialchars($photographerName, ENT_XML1 | ENT_QUOTES, 'UTF-8');
        if ($photographerUrl === '') {
            return "  <figcaption>Photo by {$nameSafe} on Unsplash</figcaption>\n";
        }

        $urlSafe = htmlspecialchars($photographerUrl, ENT_XML1 | ENT_QUOTES, 'UTF-8');
        return "  <figcaption>Photo by <a href=\"{$urlSafe}\">{$nameSafe}</a> on Unsplash</figcaption>\n";
    }
}
