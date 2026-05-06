<?php

declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

use AdroSoftware\EpubBuilder\EpubBuilder;
use AdroSoftware\EpubBuilder\Examples\UnsplashImageHandler;
use AdroSoftware\EpubBuilder\Renderers\DefaultTiptapRenderer;

$poem = json_decode((string) file_get_contents(__DIR__ . '/Fixtures/poem-1.json'), true);

$coverPath = __DIR__ . '/Fixtures/cover.jpg';

$out = __DIR__ . '/../build/sample-poems.epub';
@mkdir(dirname($out), 0o755, true);

$builder = EpubBuilder::create();

// Register the example custom node handler so the `unsplashImage` Tiptap node
// in poem-1.json is rendered (instead of being silently skipped). The handler
// downloads the remote Unsplash image into the EPUB and emits a credited <figure>.
$renderer = $builder->getRenderer();
if ($renderer instanceof DefaultTiptapRenderer) {
    $renderer->register('unsplashImage', new UnsplashImageHandler($builder->assetManager()));
}

$output = $builder
    ->setMetadata(fn($m) => $m
        ->title('Selected Poems')
        ->author('Robert Frost')
        ->author('Jane Doe')
        ->language('en')
        ->publisher('Sample Press')
        ->description('A sample poetry collection assembled by the EPUB builder.')
        ->rights('Public domain')
        ->coverImage($coverPath)
    )
    ->addChapter('The Road Not Taken', $poem)
    ->addChapter('Stopping by Woods', $poem)
    ->addChapter('Fire and Ice', $poem)
    ->build($out);

echo "Built: " . $output->getPath() . " (" . $output->getSize() . " bytes)\n";
