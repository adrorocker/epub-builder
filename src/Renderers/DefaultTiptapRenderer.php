<?php

declare(strict_types=1);

namespace Epub\Builder\Renderers;

use Epub\Builder\Book\PageListBuilder;
use Epub\Builder\Book\TocBuilder;
use Epub\Builder\Contracts\ContentRendererInterface;
use Epub\Builder\Contracts\MarkHandlerInterface;
use Epub\Builder\Contracts\NodeHandlerInterface;
use Epub\Builder\Epub\AssetManager;
use Epub\Builder\Exceptions\RenderException;
use Epub\Builder\Renderers\Marks\BoldMark;
use Epub\Builder\Renderers\Marks\CodeMark;
use Epub\Builder\Renderers\Marks\HighlightMark;
use Epub\Builder\Renderers\Marks\ItalicMark;
use Epub\Builder\Renderers\Marks\LinkMark;
use Epub\Builder\Renderers\Marks\StrikeMark;
use Epub\Builder\Renderers\Marks\SubscriptMark;
use Epub\Builder\Renderers\Marks\SuperscriptMark;
use Epub\Builder\Renderers\Marks\UnderlineMark;
use Epub\Builder\Renderers\Nodes\BlockquoteNode;
use Epub\Builder\Renderers\Nodes\BulletListNode;
use Epub\Builder\Renderers\Nodes\CodeBlockNode;
use Epub\Builder\Renderers\Nodes\DocNode;
use Epub\Builder\Renderers\Nodes\HardBreakNode;
use Epub\Builder\Renderers\Nodes\HeadingNode;
use Epub\Builder\Renderers\Nodes\HorizontalRuleNode;
use Epub\Builder\Renderers\Nodes\ImageNode;
use Epub\Builder\Renderers\Nodes\ListItemNode;
use Epub\Builder\Renderers\Nodes\OrderedListNode;
use Epub\Builder\Renderers\Nodes\PageBreakNode;
use Epub\Builder\Renderers\Nodes\ParagraphNode;
use Epub\Builder\Renderers\Nodes\TableCellNode;
use Epub\Builder\Renderers\Nodes\TableHeaderNode;
use Epub\Builder\Renderers\Nodes\TableNode;
use Epub\Builder\Renderers\Nodes\TableRowNode;
use Epub\Builder\Renderers\Nodes\TextNode;

final class DefaultTiptapRenderer implements ContentRendererInterface
{
    private NodeRegistry $nodeRegistry;
    private MarkRegistry $markRegistry;
    private HeadingNode $headingNode;
    private PageBreakNode $pageBreakNode;

    public function __construct(
        private readonly TocBuilder $tocBuilder,
        private readonly AssetManager $assetManager,
        private readonly PageListBuilder $pageListBuilder,
    ) {
        $this->markRegistry = new MarkRegistry();
        $this->nodeRegistry = new NodeRegistry();
        $this->headingNode = new HeadingNode($this->tocBuilder);
        $this->pageBreakNode = new PageBreakNode($this->pageListBuilder);
        $this->registerDefaults();
    }

    public static function make(
        TocBuilder $tocBuilder,
        AssetManager $assetManager,
        PageListBuilder $pageListBuilder,
    ): static {
        return new static($tocBuilder, $assetManager, $pageListBuilder);
    }

    public function setCurrentChapter(string $chapterId, string $chapterFilename, int $headingLevelOffset = 0): static
    {
        $this->headingNode->setCurrentChapter($chapterId, $chapterFilename, $headingLevelOffset);
        $this->pageBreakNode->setCurrentChapter($chapterFilename);
        return $this;
    }

    public function register(string $nodeType, NodeHandlerInterface $handler): static
    {
        $this->nodeRegistry->register($nodeType, $handler);
        return $this;
    }

    public function override(string $nodeType, NodeHandlerInterface $handler): static
    {
        $this->nodeRegistry->override($nodeType, $handler);
        return $this;
    }

    public function registerMark(string $markType, MarkHandlerInterface $handler): static
    {
        $this->markRegistry->register($markType, $handler);
        return $this;
    }

    public function overrideMark(string $markType, MarkHandlerInterface $handler): static
    {
        $this->markRegistry->override($markType, $handler);
        return $this;
    }

    public function nodeRegistry(): NodeRegistry
    {
        return $this->nodeRegistry;
    }

    public function markRegistry(): MarkRegistry
    {
        return $this->markRegistry;
    }

    public function render(array $tiptapJson): string
    {
        try {
            return $this->renderNode($tiptapJson);
        } catch (RenderException $e) {
            throw $e;
        } catch (\Throwable $e) {
            throw new RenderException("Rendering failed: {$e->getMessage()}", 0, $e);
        }
    }

    /**
     * @param array<string, mixed> $node
     */
    private function renderNode(array $node): string
    {
        $type = (string) ($node['type'] ?? '');
        if ($type === '') {
            return '';
        }

        // Unknown node types are silently skipped: editors (Tiptap-based or otherwise)
        // often emit custom nodes that consumers haven't written handlers for. Dropping
        // them keeps builds resilient. Register a handler via DefaultTiptapRenderer::register()
        // to opt in to rendering a custom node type.
        if (!$this->nodeRegistry->has($type)) {
            return '';
        }

        $handler = $this->nodeRegistry->resolve($type);

        return $handler->render(
            $node,
            /**
             * @param array<int, array<string, mixed>> $children
             */
            fn(array $children): string => implode(
                '',
                array_map(fn(array $child): string => $this->renderNode($child), $children)
            ),
        );
    }

    private function registerDefaults(): void
    {
        $this->nodeRegistry
            ->register('doc',            new DocNode())
            ->register('paragraph',      new ParagraphNode())
            ->register('heading',        $this->headingNode)
            ->register('blockquote',     new BlockquoteNode())
            ->register('codeBlock',      new CodeBlockNode())
            ->register('bulletList',     new BulletListNode())
            ->register('orderedList',    new OrderedListNode())
            ->register('listItem',       new ListItemNode())
            ->register('horizontalRule', new HorizontalRuleNode())
            ->register('hardBreak',      new HardBreakNode())
            ->register('image',          new ImageNode($this->assetManager))
            ->register('table',          new TableNode())
            ->register('tableRow',       new TableRowNode())
            ->register('tableCell',      new TableCellNode())
            ->register('tableHeader',    new TableHeaderNode())
            ->register('text',           new TextNode($this->markRegistry))
            ->register('pageBreak',      $this->pageBreakNode);

        $this->markRegistry
            ->register('bold',        new BoldMark())
            ->register('italic',      new ItalicMark())
            ->register('underline',   new UnderlineMark())
            ->register('strike',      new StrikeMark())
            ->register('code',        new CodeMark())
            ->register('link',        new LinkMark())
            ->register('highlight',   new HighlightMark())
            ->register('subscript',   new SubscriptMark())
            ->register('superscript', new SuperscriptMark());
    }
}
