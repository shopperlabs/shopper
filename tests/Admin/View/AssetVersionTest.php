<?php

declare(strict_types=1);

pest()->extend(Tests\Admin\TestCase::class);

it('versions the panel assets by their content', function (string $file): void {
    $version = hash_file('xxh128', __DIR__.'/../../../packages/admin/dist/'.$file);

    $this->get(route('shopper.login'))
        ->assertOk()
        ->assertSee(route('shopper.asset', ['id' => $version, 'file' => $file]), escape: false);
})->with(['shopper.css', 'shopper.js'])->group('view');
