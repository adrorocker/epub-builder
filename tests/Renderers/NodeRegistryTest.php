<?php

declare(strict_types=1);

namespace AdroSoftware\EpubBuilder\Tests\Renderers;

use AdroSoftware\EpubBuilder\Contracts\NodeHandlerInterface;
use AdroSoftware\EpubBuilder\Exceptions\RenderException;
use AdroSoftware\EpubBuilder\Renderers\NodeRegistry;
use PHPUnit\Framework\TestCase;

final class NodeRegistryTest extends TestCase
{
    public function testRegisterAndResolve(): void
    {
        $registry = new NodeRegistry();
        $handler = new class implements NodeHandlerInterface {
            public function render(array $node, callable $renderChildren): string
            {
                return 'ok';
            }
        };

        $registry->register('paragraph', $handler);

        self::assertTrue($registry->has('paragraph'));
        self::assertSame($handler, $registry->resolve('paragraph'));
    }

    public function testOverrideReplacesExisting(): void
    {
        $registry = new NodeRegistry();
        $first = new class implements NodeHandlerInterface {
            public function render(array $node, callable $renderChildren): string
            {
                return 'first';
            }
        };
        $second = new class implements NodeHandlerInterface {
            public function render(array $node, callable $renderChildren): string
            {
                return 'second';
            }
        };

        $registry->register('image', $first);
        $registry->override('image', $second);

        self::assertSame($second, $registry->resolve('image'));
    }

    public function testResolveMissingThrowsRenderException(): void
    {
        $registry = new NodeRegistry();

        $this->expectException(RenderException::class);
        $this->expectExceptionMessage('No handler registered for node type "callout"');

        $registry->resolve('callout');
    }
}
