<?php

declare(strict_types=1);

namespace AdroSoftware\EpubBuilder\Renderers\Marks;

use AdroSoftware\EpubBuilder\Contracts\MarkHandlerInterface;

final class StrikeMark implements MarkHandlerInterface
{
    public function render(string $content, array $mark): string
    {
        return "<s>{$content}</s>";
    }
}
