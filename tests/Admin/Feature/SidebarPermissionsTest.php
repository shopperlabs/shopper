<?php

declare(strict_types=1);

use Shopper\Core\Models\Setting;
use Shopper\Models\Permission;
use Tests\Core\Stubs\User;

uses(Tests\Admin\TestCase::class);

beforeEach(function (): void {
    // The panel redirects to the store setup while these are missing.
    foreach (['email' => 'shop@example.com', 'street_address' => '1 Main Street'] as $key => $value) {
        Setting::query()->updateOrCreate(['key' => $key], ['display_name' => $key, 'value' => $value]);
    }
});

it('links a section only to who has the permission its page asks for', function (string $permission, string $route): void {
    $user = User::factory()->create();
    $user->givePermissionTo(['system.dashboard', 'products.browse']);
    $this->actingAs($user, config('shopper.auth.guard'));
    $link = 'href="'.route($route).'"';

    $this->get(route('shopper.products.index'))->assertOk()->assertDontSee($link, escape: false);

    $user->givePermissionTo($permission);

    $this->get(route('shopper.products.index'))->assertOk()->assertSee($link, escape: false);
})->with([
    'attributes' => ['attributes.browse', 'shopper.attributes.index'],
    'tags' => ['tags.browse', 'shopper.tags.index'],
    'reviews' => ['reviews.browse', 'shopper.reviews.index'],
]);

it('keeps the panel working when a permission was never generated', function (): void {
    Permission::query()->whereIn('name', ['attributes.browse', 'tags.browse', 'reviews.browse'])->delete();

    $user = User::factory()->create();
    $user->givePermissionTo(['system.dashboard', 'products.browse']);
    $this->actingAs($user, config('shopper.auth.guard'));

    $this->get(route('shopper.products.index'))
        ->assertOk()
        ->assertDontSee('href="'.route('shopper.tags.index').'"', escape: false);
});
