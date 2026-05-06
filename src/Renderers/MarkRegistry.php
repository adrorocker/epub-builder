<?php

declare(strict_types=1);

namespace AdroSoftware\EpubBuilder\Renderers;

use AdroSoftware\EpubBuilder\Contracts\MarkHandlerInterface;

final class MarkRegistry
{
    /** @var array<string, MarkHandlerInterface> */
    private array $handlers = [];

    public function register(string $markType, MarkHandlerInterface $handler): static
    {
        $this->handlers[$markType] = $handler;
        return $this;
    }

    public function override(string $markType, MarkHandlerInterface $handler): static
    {
        $this->handlers[$markType] = $handler;
        return $this;
    }

    public function resolve(string $markType): ?MarkHandlerInterface
    {
        return $this->handlers[$markType] ?? null;
    }

    public function has(string $markType): bool
    {
        return isset($this->handlers[$markType]);
    }
}
