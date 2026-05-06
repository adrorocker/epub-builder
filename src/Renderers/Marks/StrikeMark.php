<?php

declare(strict_types=1);

namespace Epub\Builder\Renderers\Marks;

use Epub\Builder\Contracts\MarkHandlerInterface;

final class StrikeMark implements MarkHandlerInterface
{
    public function render(string $content, array $mark): string
    {
        return "<s>{$content}</s>";
    }
}
