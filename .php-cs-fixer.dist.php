<?php

declare(strict_types=1);

use PhpCsFixer\Config;
use PhpCsFixer\Finder;
use PhpCsFixer\Runner\Parallel\ParallelConfig;
use PhpCsFixer\Runner\Parallel\ParallelConfigFactory;

$finder = Finder::create()
    ->in([
        __DIR__ . '/app',
        __DIR__ . '/extensions',
        __DIR__ . '/tests',
    ])
    ->name('*.php');

$cacheDir = __DIR__ . '/storage/cache/tools';
if (!is_dir($cacheDir)) {
    mkdir($cacheDir, 0775, true);
}

$parallelConfig = function_exists('proc_open')
    ? ParallelConfigFactory::detect()
    : new ParallelConfig(1, 20);

return (new Config())
    ->setParallelConfig($parallelConfig)
    ->setCacheFile($cacheDir . '/.php-cs-fixer.cache')
    ->setRiskyAllowed(true)
    ->setRules([
        '@PER-CS2.0' => true,
        'declare_strict_types' => true,
        'no_unused_imports' => true,
        'ordered_imports' => ['sort_algorithm' => 'alpha'],
    ])
    ->setFinder($finder);
