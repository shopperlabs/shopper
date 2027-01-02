<?php

declare(strict_types=1);

use Illuminate\Testing\TestResponse;
use Livewire\Livewire;
use Shopper\Core\Models\Setting;
use Shopper\Facades\Shopper;
use Tests\Core\Stubs\User;

pest()->extend(Tests\Admin\OfficeNetworkTestCase::class);

function slideOverPanelSnapshot(TestResponse $response): ?string
{
    preg_match_all('/wire:snapshot="([^"]+)"/', (string) $response->getContent(), $matches);

    return collect($matches[1])
        ->map(fn (string $snapshot): string => html_entity_decode($snapshot))
        ->first(fn (string $snapshot): bool => json_decode($snapshot, true)['memo']['name'] === 'slide-over-panel');
}

function openCustomersPicker(string $snapshot): TestResponse
{
    return tap(test()->postJson(Livewire::getUpdateUri(), [
        'components' => [[
            'snapshot' => $snapshot,
            'updates' => [],
            'calls' => [['path' => '', 'method' => 'openPanel', 'params' => ['shopper-slide-overs.customers-picker']]],
        ]],
    ], ['X-Livewire' => 'true']), fn () => Livewire::flushState());
}

beforeEach(function (): void {
    Setting::query()->insert([
        ['key' => 'email', 'value' => json_encode('store@example.com'), 'display_name' => 'Email', 'locked' => false],
        ['key' => 'street_address', 'value' => json_encode('Rue de la Joie'), 'display_name' => 'Street address', 'locked' => false],
    ]);

    $this->staff = User::factory()->create();
    $this->staff->givePermissionTo('system.dashboard', 'customers.browse');
});

it('renders the slide-over panel on the panel pages only', function (): void {
    expect(slideOverPanelSnapshot($this->get(Shopper::prefix().'/login')->assertOk()))->toBeNull();

    $this->actingAs(User::factory()->create());

    expect(slideOverPanelSnapshot($this->get(Shopper::prefix().'/forbidden')->assertOk()))->toBeNull();

    $this->actingAs($this->staff);

    expect(slideOverPanelSnapshot($this->get(Shopper::prefix().'/dashboard')->assertOk()))->toBeString();
});

it('refuses to open a panel once the staff lost the dashboard access', function (): void {
    $this->actingAs($this->staff);

    $snapshot = slideOverPanelSnapshot($this->get(Shopper::prefix().'/dashboard')->assertOk());

    openCustomersPicker($snapshot)->assertOk();

    $this->staff->revokePermissionTo('system.dashboard');

    openCustomersPicker($snapshot)->assertForbidden();
});

it('runs the `shopper.routes.middleware` again when a panel opens', function (): void {
    $this->actingAs($this->staff);

    $snapshot = slideOverPanelSnapshot($this->get(Shopper::prefix().'/dashboard')->assertOk());

    $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.7']);

    $this->get(Shopper::prefix().'/dashboard')->assertRedirect(Shopper::prefix().'/forbidden');
    openCustomersPicker($snapshot)->assertForbidden();
});
