<?php

declare(strict_types=1);

use Rector\Config\RectorConfig;
use Rector\Php81\Rector\Property\ReadOnlyPropertyRector;
use Rector\Php82\Rector\Class_\ReadOnlyClassRector;
use Rector\TypeDeclaration\Rector\ClassMethod\NarrowObjectReturnTypeRector;

return RectorConfig::configure()
    ->withPaths([
        __DIR__.'/packages',
        __DIR__.'/tests',
    ])
    ->withRules([
        NarrowObjectReturnTypeRector::class,
        ReadOnlyPropertyRector::class,
        ReadOnlyClassRector::class,
    ])
    ->withTypeCoverageLevel(8)
    ->withDeadCodeLevel(0)
    ->withCodeQualityLevel(0);
