<?php

declare(strict_types=1);

namespace Epub\Builder\Renderers;

use Epub\Builder\Contracts\NodeHandlerInterface;
use Epub\Builder\Exceptions\RenderException;

final class NodeRegistry
{
    /** @var array<string, NodeHandlerInterface> */
    private array $handlers = [];

    public function register(string $nodeType, NodeHandlerInterface $handler): static
    {
        $this->handlers[$nodeType] = $handler;
        return $this;
    }

    public function override(string $nodeType, NodeHandlerInterface $handler): static
    {
        $this->handlers[$nodeType] = $handler;
        return $this;
    }

    public function resolve(string $nodeType): NodeHandlerInterface
    {
        if (!isset($this->handlers[$nodeType])) {
            throw new RenderException(
                "No handler registered for node type \"{$nodeType}\". Register one via NodeRegistry::register()."
            );
        }
        return $this->handlers[$nodeType];
    }

    public function has(string $nodeType): bool
    {
        return isset($this->handlers[$nodeType]);
    }
}
