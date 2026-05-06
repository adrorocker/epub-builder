<?php

declare(strict_types=1);

namespace AdroSoftware\EpubBuilder\Epub;

use AdroSoftware\EpubBuilder\Exceptions\AssetException;

final class StyleManager
{
    private const MAX_STYLESHEET_BYTES = 5 * 1024 * 1024;

    private ?string $customCssPath = null;
    private string $additionalCss = '';

    public function setCustomStylesheet(string $path): static
    {
        $this->customCssPath = $path;
        return $this;
    }

    public function addCss(string $css): static
    {
        $this->additionalCss .= "\n" . $css;
        return $this;
    }

    public function getCustomStylesheetPath(): ?string
    {
        return $this->customCssPath;
    }

    public function getCss(): string
    {
        $base = $this->defaultCss();
        if ($this->customCssPath !== null) {
            $base = (string) file_get_contents($this->resolveCustomCssPath($this->customCssPath));
        }

        if ($this->additionalCss === '') {
            return $base;
        }
        return $base . "\n" . $this->additionalCss;
    }

    private function resolveCustomCssPath(string $path): string
    {
        if (preg_match('#^[a-z][a-z0-9+.\-]*://#i', $path)) {
            throw new AssetException("Disallowed scheme in stylesheet path: {$path}");
        }

        $real = realpath($path);
        if ($real === false || !is_file($real)) {
            throw new AssetException("Custom stylesheet not found: {$path}");
        }

        $size = filesize($real);
        if ($size !== false && $size > self::MAX_STYLESHEET_BYTES) {
            throw new AssetException(
                "Custom stylesheet exceeds " . self::MAX_STYLESHEET_BYTES . " bytes: {$path}"
            );
        }

        return $real;
    }

    public function writeToZip(\ZipArchive $zip): void
    {
        $zip->addFromString('OEBPS/css/stylesheet.css', $this->getCss());
    }

    private function defaultCss(): string
    {
        return <<<'CSS'
        body {
          font-family: Georgia, serif;
          font-size: 1em;
          line-height: 1.7;
          margin: 1em 2em;
          color: #1a1a1a;
        }
        h1, h2, h3, h4, h5, h6 {
          font-family: "Helvetica Neue", Arial, sans-serif;
          line-height: 1.3;
          margin-top: 1.5em;
          margin-bottom: 0.5em;
        }
        h1 { font-size: 2em; }
        h2 { font-size: 1.6em; }
        h3 { font-size: 1.3em; }
        h4 { font-size: 1.1em; }
        p { margin: 0.6em 0; text-indent: 0; }
        blockquote {
          margin: 1em 2em;
          padding: 0.5em 1em;
          border-left: 3px solid #ccc;
          font-style: italic;
          color: #555;
        }
        pre {
          font-family: "Courier New", monospace;
          font-size: 0.85em;
          background: #f4f4f4;
          padding: 1em;
          overflow-x: auto;
          white-space: pre-wrap;
          border-radius: 4px;
        }
        code {
          font-family: "Courier New", monospace;
          font-size: 0.9em;
          background: #f4f4f4;
          padding: 0.1em 0.3em;
          border-radius: 2px;
        }
        pre code { background: none; padding: 0; }
        img { max-width: 100%; height: auto; display: block; margin: 1em auto; }
        figure { margin: 1.5em 0; text-align: center; }
        figcaption { font-size: 0.85em; color: #666; margin-top: 0.3em; }
        table { width: 100%; border-collapse: collapse; margin: 1em 0; font-size: 0.9em; }
        th, td { border: 1px solid #ddd; padding: 0.5em 0.75em; text-align: left; }
        th { background: #f0f0f0; font-weight: bold; }
        ul, ol { margin: 0.8em 0; padding-left: 2em; }
        li { margin: 0.3em 0; }
        a { color: #0055aa; text-decoration: underline; }
        mark { background: #fff3cd; }
        hr { border: none; border-top: 1px solid #ddd; margin: 2em 0; }
        CSS;
    }
}
