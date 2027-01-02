<?php

declare(strict_types=1);

use Rector\Config\RectorConfig;
use Rector\Php74\Rector\Assign\NullCoalescingOperatorRector;
use Rector\TypeDeclaration\Rector\ClassMethod\NarrowObjectReturnTypeRector;

return RectorConfig::configure()
    ->withPaths([
        __DIR__.'/packages',
        __DIR__.'/tests',
    ])
    ->withRules([
        NarrowObjectReturnTypeRector::class,
        NullCoalescingOperatorRector::class,
    ])
    ->withTypeCoverageLevel(8)
    ->withDeadCodeLevel(0)
    ->withCodeQualityLevel(0);
