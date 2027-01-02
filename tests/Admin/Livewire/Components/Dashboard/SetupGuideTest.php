<?php

declare(strict_types=1);

use Livewire\Livewire;
use Shopper\Core\Models\Carrier;
use Shopper\Core\Models\CarrierOption;
use Shopper\Core\Models\Setting;
use Shopper\Core\Models\Zone;
use Shopper\Livewire\Components\Dashboard\SetupGuide;
use Tests\Core\Stubs\User;

pest()->extend(Tests\Admin\TestCase::class);

describe(SetupGuide::class, function (): void {
    it('skips computation when setup_guide_done is already set', function (): void {
        Setting::query()->create([
            'key' => 'setup_guide_done',
            'value' => true,
            'display_name' => 'Setup guide done',
            'locked' => true,
        ]);

        $this->actingAs(User::factory()->create(), config('shopper.auth.guard'));

        Livewire::test(SetupGuide::class)
            ->assertSet('dismissed', true)
            ->assertSet('steps', []);
    });

    it('does not auto-mark complete on mount when user lacks `system.settings`', function (): void {
        $this->actingAs(User::factory()->create(), config('shopper.auth.guard'));

        Livewire::test(SetupGuide::class);

        expect(Setting::query()->where('key', 'setup_guide_done')->exists())->toBeFalse();
    });

    it('rejects `complete()` for users without `system.settings`', function (): void {
        $this->actingAs(User::factory()->create(), config('shopper.auth.guard'));

        Livewire::test(SetupGuide::class)
            ->call('complete')
            ->assertStatus(403);
    });

    it('dispatches `setup-guide-completed` and writes `setup_guide_done`', function (): void {
        $admin = User::factory()->create();
        $admin->assignRole(config('shopper.admin.roles.admin'));

        $this->actingAs($admin, config('shopper.auth.guard'));

        Livewire::test(SetupGuide::class)
            ->call('complete')
            ->assertDispatched('setup-guide-completed')
            ->assertSet('dismissed', true);

        expect(shopper_setting('setup_guide_done'))->toBe(true);
    });

    it('leaves the shipping step open while no enabled zone can ship', function (): void {
        $this->actingAs(User::factory()->create(), config('shopper.auth.guard'));

        $zone = Zone::factory()->create(['is_enabled' => true]);
        $zone->carriers()->attach(Carrier::factory()->create(['is_enabled' => true])->id);
        CarrierOption::factory()->create([
            'carrier_id' => Carrier::factory()->create(['is_enabled' => true])->id,
            'zone_id' => $zone->id,
            'is_enabled' => true,
        ]);

        $steps = Livewire::test(SetupGuide::class)->get('steps');

        expect(collect($steps)->firstWhere('key', 'setup_zones')['completed'])->toBeFalse();
    });

    it('completes the shipping step once a zone carrier has an enabled option in that zone', function (): void {
        $this->actingAs(User::factory()->create(), config('shopper.auth.guard'));

        $zone = Zone::factory()->create(['is_enabled' => true]);
        $carrier = Carrier::factory()->create(['is_enabled' => true]);
        $zone->carriers()->attach($carrier->id);
        CarrierOption::factory()->create(['carrier_id' => $carrier->id, 'zone_id' => $zone->id, 'is_enabled' => true]);

        $steps = Livewire::test(SetupGuide::class)->get('steps');

        expect(collect($steps)->firstWhere('key', 'setup_zones')['completed'])->toBeTrue();
    });

    it('leaves the shipping step open when the only way to ship is disabled', function (string $disabled): void {
        $this->actingAs(User::factory()->create(), config('shopper.auth.guard'));

        $zone = Zone::factory()->create(['is_enabled' => $disabled !== 'zone']);
        $carrier = Carrier::factory()->create(['is_enabled' => $disabled !== 'carrier']);
        $zone->carriers()->attach($carrier->id);
        CarrierOption::factory()->create([
            'carrier_id' => $carrier->id,
            'zone_id' => $zone->id,
            'is_enabled' => $disabled !== 'option',
        ]);

        $steps = Livewire::test(SetupGuide::class)->get('steps');

        expect(collect($steps)->firstWhere('key', 'setup_zones')['completed'])->toBeFalse();
    })->with(['zone', 'carrier', 'option']);

    it('completes the shipping step once a zone has a configured live-rate carrier', function (): void {
        config()->set('shopper.ups', [
            'enabled' => true,
            'sandbox' => true,
            'client_id' => 'client',
            'client_secret' => 'secret',
            'user_id' => 'user',
            'account_number' => 'account',
        ]);
        $this->actingAs(User::factory()->create(), config('shopper.auth.guard'));

        $zone = Zone::factory()->create(['is_enabled' => true]);
        $zone->carriers()->attach(Carrier::factory()->create(['is_enabled' => true, 'driver' => 'ups'])->id);

        $steps = Livewire::test(SetupGuide::class)->get('steps');

        expect(collect($steps)->firstWhere('key', 'setup_zones')['completed'])->toBeTrue();
    });
})->group('dashboard', 'setup-guide');
