<?php

declare(strict_types=1);

namespace AdroSoftware\EpubBuilder\Epub;

final class XhtmlWrapper
{
    public function wrap(
        string $bodyContent,
        string $title,
        string $language,
        string $direction,
        string $stylesheetPath = '../css/stylesheet.css',
    ): string {
        $titleSafe = htmlspecialchars($title, ENT_XML1 | ENT_QUOTES, 'UTF-8');
        $langSafe  = htmlspecialchars($language, ENT_XML1 | ENT_QUOTES, 'UTF-8');
        $dirSafe   = htmlspecialchars($direction, ENT_XML1 | ENT_QUOTES, 'UTF-8');
        $cssSafe   = htmlspecialchars($stylesheetPath, ENT_XML1 | ENT_QUOTES, 'UTF-8');

        return <<<XHTML
        <?xml version="1.0" encoding="UTF-8"?>
        <!DOCTYPE html>
        <html xmlns="http://www.w3.org/1999/xhtml" xmlns:epub="http://www.idpf.org/2007/ops" xml:lang="{$langSafe}" lang="{$langSafe}" dir="{$dirSafe}">
          <head>
            <meta charset="UTF-8"/>
            <title>{$titleSafe}</title>
            <link rel="stylesheet" type="text/css" href="{$cssSafe}"/>
          </head>
          <body>
        {$bodyContent}
          </body>
        </html>
        XHTML;
    }
}
