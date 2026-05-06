<?php

declare(strict_types=1);

namespace AdroSoftware\EpubBuilder\Tests\Renderers\Nodes;

use AdroSoftware\EpubBuilder\Renderers\Nodes\TableCellNode;
use AdroSoftware\EpubBuilder\Renderers\Nodes\TableHeaderNode;
use AdroSoftware\EpubBuilder\Renderers\Nodes\TableNode;
use PHPUnit\Framework\TestCase;

final class TableNodeTest extends TestCase
{
    public function testTableWrapsTbody(): void
    {
        $table = new TableNode();
        $output = $table->render(
            ['type' => 'table', 'content' => []],
            fn(array $children): string => "<tr><td>x</td></tr>\n"
        );

        self::assertStringContainsString('<table>', $output);
        self::assertStringContainsString('<tbody>', $output);
        self::assertStringContainsString('</tbody>', $output);
    }

    public function testCellColspanRendered(): void
    {
        $cell = new TableCellNode();
        $output = $cell->render(
            ['type' => 'tableCell', 'attrs' => ['colspan' => 3], 'content' => []],
            fn(array $children): string => 'inner'
        );

        self::assertStringContainsString('<td colspan="3">inner</td>', $output);
    }

    public function testHeaderRowspanRendered(): void
    {
        $th = new TableHeaderNode();
        $output = $th->render(
            ['type' => 'tableHeader', 'attrs' => ['rowspan' => 2], 'content' => []],
            fn(array $children): string => 'inner'
        );

        self::assertStringContainsString('<th rowspan="2">inner</th>', $output);
    }
}
