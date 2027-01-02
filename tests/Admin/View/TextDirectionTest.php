<?php

declare(strict_types=1);

use Laravelcm\LivewireSlideOvers\Position;

pest()->extend(Tests\Admin\TestCase::class);

it('renders the panel in the reading direction of the locale', function (string $locale, string $direction, Position $slideOvers): void {
    config()->set('shopper.admin.locales.ar', ['label' => 'Arabic', 'flag' => 'sa']);

    $this->withSession(['shopper_locale' => $locale])
        ->get(route('shopper.login'))
        ->assertOk()
        ->assertSee('dir="'.$direction.'"', escape: false);

    expect(config('livewire-slide-over.position'))->toBe($slideOvers);
})->with([
    'left to right' => ['en', 'ltr', Position::Right],
    'right to left' => ['ar', 'rtl', Position::Left],
])->group('view');
