<?php

declare(strict_types=1);

namespace AdroSoftware\EpubBuilder\Renderers\Marks;

use AdroSoftware\EpubBuilder\Contracts\MarkHandlerInterface;

final class BoldMark implements MarkHandlerInterface
{
    public function render(string $content, array $mark): string
    {
        return "<strong>{$content}</strong>";
    }
}
