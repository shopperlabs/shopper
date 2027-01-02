<?php

declare(strict_types=1);

use Illuminate\Support\Facades\DB;
use Tests\Core\Stubs\User;

pest()->extend(Tests\Upgrade\TestCase::class);

function permissionsTable(): string
{
    return config('permission.table_names.permissions', 'permissions');
}

function seedLegacyPermission(string $name, string $group, string $guard = 'web'): void
{
    DB::table(permissionsTable())->insert([
        'name' => $name,
        'guard_name' => $guard,
        'group_name' => $group,
        'can_be_removed' => false,
        'created_at' => now(),
        'updated_at' => now(),
    ]);
}

beforeEach(function (): void {
    DB::table(permissionsTable())->delete();
});

describe('shopper:upgrade:permissions', function (): void {
    it('renames underscore permissions to dot notation and regroups them', function (): void {
        seedLegacyPermission('browse_brands', 'brands');
        seedLegacyPermission('add_products', 'products');
        seedLegacyPermission('edit_product_variants', 'products');
        seedLegacyPermission('access_setting', 'system');

        $this->artisan('shopper:upgrade:permissions', ['--force' => true])
            ->assertSuccessful();

        expect(DB::table(permissionsTable())->where('name', 'brands.browse')->value('group_name'))->toBe('catalog')
            ->and(DB::table(permissionsTable())->where('name', 'products.create')->exists())->toBeTrue()
            ->and(DB::table(permissionsTable())->where('name', 'products.variants.edit')->value('group_name'))->toBe('products')
            ->and(DB::table(permissionsTable())->where('name', 'system.settings')->value('group_name'))->toBe('system')
            ->and(DB::table(permissionsTable())->where('name', 'browse_brands')->exists())->toBeFalse();
    });

    it('keeps the staff access under the new names without a manual cache reset', function (): void {
        seedLegacyPermission('read_orders', 'orders');

        $role = config('permission.models.role')::query()->create(['name' => 'staff', 'guard_name' => 'web']);
        $role->givePermissionTo('read_orders');

        $staff = User::factory()->create();
        $staff->assignRole($role);

        expect($staff->can('read_orders'))->toBeTrue();

        $this->artisan('shopper:upgrade:permissions', ['--force' => true])
            ->assertSuccessful();

        expect($staff->fresh()->can('orders.read'))->toBeTrue();
    });

    it('adds the campaign permissions to the roles that manage discounts', function (): void {
        seedLegacyPermission('browse_discounts', 'discounts');
        seedLegacyPermission('add_discounts', 'discounts');
        seedLegacyPermission('read_orders', 'orders');

        $marketing = config('permission.models.role')::query()->create(['name' => 'marketing', 'guard_name' => 'web']);
        $marketing->givePermissionTo('browse_discounts', 'add_discounts');

        $support = config('permission.models.role')::query()->create(['name' => 'support', 'guard_name' => 'web']);
        $support->givePermissionTo('read_orders');

        $marketer = User::factory()->create();
        $marketer->assignRole($marketing);

        $agent = User::factory()->create();
        $agent->assignRole($support);

        $this->artisan('shopper:upgrade:permissions', ['--force' => true])
            ->assertSuccessful();

        expect(DB::table(permissionsTable())->where('name', 'like', 'campaigns.%')->where('group_name', 'sales')->count())->toBe(5)
            ->and($marketer->fresh()->hasPermissionTo('campaigns.browse'))->toBeTrue()
            ->and($marketer->fresh()->hasPermissionTo('campaigns.create'))->toBeTrue()
            ->and($marketer->fresh()->hasPermissionTo('campaigns.delete'))->toBeFalse()
            ->and($agent->fresh()->hasPermissionTo('campaigns.browse'))->toBeFalse();
    });

    it('adds the campaign permissions under the discount guard of a store already migrated', function (): void {
        seedLegacyPermission('discounts.browse', 'sales', 'admin');

        $marketing = config('permission.models.role')::query()->create(['name' => 'marketing', 'guard_name' => 'admin']);
        $marketing->givePermissionTo('discounts.browse');

        DB::table(shopper_table('settings'))->insert([
            'key' => 'permissions_dot_notation_applied',
            'value' => json_encode(now()->toIso8601String()),
        ]);

        $this->artisan('shopper:upgrade:permissions', ['--force' => true])
            ->assertSuccessful();

        expect($marketing->fresh()->hasPermissionTo('campaigns.browse'))->toBeTrue()
            ->and(DB::table(permissionsTable())->where('name', 'campaigns.edit')->value('guard_name'))->toBe('web');
    });

    it('adds the campaign permissions without `--force` once the renames are done', function (): void {
        seedLegacyPermission('discounts.browse', 'sales');
        seedLegacyPermission('browse_brands', 'brands');

        DB::table(shopper_table('settings'))->insert([
            'key' => 'permissions_dot_notation_applied',
            'value' => json_encode(now()->toIso8601String()),
        ]);

        $this->artisan('shopper:upgrade:permissions')
            ->expectsConfirmation('Migrate these permissions to 3.x?', 'yes')
            ->assertSuccessful();

        expect(DB::table(permissionsTable())->where('name', 'like', 'campaigns.%')->count())->toBe(5)
            ->and(DB::table(permissionsTable())->where('name', 'browse_brands')->exists())->toBeTrue();
    });

    it('does not modify data with `--dry-run`', function (): void {
        seedLegacyPermission('browse_orders', 'orders');

        $this->artisan('shopper:upgrade:permissions', ['--dry-run' => true])
            ->expectsOutputToContain('campaigns.browse')
            ->assertSuccessful();

        expect(DB::table(permissionsTable())->where('name', 'browse_orders')->exists())->toBeTrue()
            ->and(DB::table(permissionsTable())->where('name', 'orders.browse')->exists())->toBeFalse()
            ->and(DB::table(permissionsTable())->where('name', 'campaigns.browse')->exists())->toBeFalse();
    });

    it('skips when no underscore permissions exist', function (): void {
        seedLegacyPermission('orders.browse', 'sales');

        foreach (['browse', 'read', 'edit', 'create', 'delete'] as $action) {
            seedLegacyPermission("campaigns.{$action}", 'sales');
        }

        $this->artisan('shopper:upgrade:permissions', ['--force' => true])
            ->expectsOutputToContain('Nothing to migrate')
            ->assertSuccessful();

        expect(DB::table(permissionsTable())->where('name', 'orders.browse')->value('group_name'))->toBe('sales')
            ->and(DB::table(shopper_table('settings'))->where('key', 'permissions_dot_notation_applied')->exists())->toBeFalse();
    });

    it('does not run twice without `--force`', function (): void {
        seedLegacyPermission('browse_brands', 'brands');

        $this->artisan('shopper:upgrade:permissions', ['--force' => true])->assertSuccessful();

        seedLegacyPermission('add_brands', 'brands');

        $this->artisan('shopper:upgrade:permissions')->assertSuccessful();

        expect(DB::table(permissionsTable())->where('name', 'add_brands')->exists())->toBeTrue()
            ->and(DB::table(permissionsTable())->where('name', 'brands.create')->exists())->toBeFalse();
    });

    it('skips a rename when the dot-notation name already exists', function (): void {
        seedLegacyPermission('browse_brands', 'brands');
        seedLegacyPermission('brands.browse', 'catalog');

        $this->artisan('shopper:upgrade:permissions', ['--force' => true])
            ->assertSuccessful();

        expect(DB::table(permissionsTable())->where('name', 'browse_brands')->exists())->toBeTrue()
            ->and(DB::table(permissionsTable())->where('name', 'brands.browse')->count())->toBe(1);
    });

    it('cancels when user refuses confirmation', function (): void {
        seedLegacyPermission('browse_brands', 'brands');

        $this->artisan('shopper:upgrade:permissions')
            ->expectsConfirmation('Migrate these permissions to 3.x?', 'no')
            ->assertSuccessful();

        expect(DB::table(permissionsTable())->where('name', 'browse_brands')->exists())->toBeTrue()
            ->and(DB::table(permissionsTable())->where('name', 'brands.browse')->exists())->toBeFalse();
    });
})
    ->group('upgrade');
