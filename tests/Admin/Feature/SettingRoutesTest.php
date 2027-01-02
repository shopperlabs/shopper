<?php

declare(strict_types=1);

use Illuminate\Routing\Route;
use Illuminate\Support\Facades\Route as Router;

pest()->extend(Tests\Admin\TestCase::class);

it('registers no settings route without a page component', function (): void {
    $empty = collect(Router::getRoutes()->getRoutesByName())
        ->filter(fn (Route $route, string $name): bool => str_starts_with($name, 'shopper.settings.'))
        ->filter(fn (Route $route): bool => blank($route->getAction('livewire_component')))
        ->keys();

    expect(Router::has('shopper.settings.shop'))->toBeTrue()
        ->and($empty->all())->toBe([]);
});
