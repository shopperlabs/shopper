<?php

declare(strict_types=1);

use Shopper\Core\Models\Address;
use Shopper\Models\Permission;
use Shopper\Models\Role;
use Tests\Core\Stubs\User;

pest()->extend(Tests\Core\TestCase::class);

describe(User::class, function (): void {
    it('deletes user addresses and roles when user is deleted', function (): void {
        $user = User::factory()->create();
        $role = Role::query()->create(['name' => 'test-role']);
        $user->roles()->attach($role);

        Address::factory()->count(2)->create(['user_id' => $user->id]);

        $addressIds = $user->addresses->pluck('id')->toArray();

        $user->delete();

        expect(Address::query()->whereIn('id', $addressIds)->exists())->toBeFalse()
            ->and($user->roles()->count())->toBe(0);
    });

    it('checks if user is admin', function (): void {
        $user = User::factory()->create();
        $adminRole = Role::query()->firstOrCreate(['name' => config('shopper.admin.roles.admin')]);

        $user->assignRole($adminRole);

        expect($user->isAdmin())->toBeTrue();
    });

    it('checks if user is not admin', function (): void {
        $user = User::factory()->create();

        expect($user->isAdmin())->toBeFalse();
    });

    it('checks if user is manager', function (): void {
        $user = User::factory()->create();
        $managerRole = Role::query()->firstOrCreate(['name' => config('shopper.admin.roles.manager')]);

        $user->assignRole($managerRole);

        expect($user->isManager())->toBeTrue();
    });

    it('checks if user is not manager', function (): void {
        $user = User::factory()->create();

        expect($user->isManager())->toBeFalse();
    });

    it('grants dashboard access to admin, manager, and holders of the `system.dashboard` permission', function (): void {
        $admin = User::factory()->create();
        $admin->assignRole(Role::query()->firstOrCreate(['name' => config('shopper.admin.roles.admin')]));

        $manager = User::factory()->create();
        $manager->assignRole(Role::query()->firstOrCreate(['name' => config('shopper.admin.roles.manager')]));

        $staff = User::factory()->create();
        Permission::query()->firstOrCreate(['name' => 'system.dashboard']);
        $staff->givePermissionTo('system.dashboard');

        expect($admin->canAccessDashboard())->toBeTrue()
            ->and($manager->canAccessDashboard())->toBeTrue()
            ->and($staff->canAccessDashboard())->toBeTrue();
    });

    it('denies dashboard access to customers without the `system.dashboard` permission', function (): void {
        $customer = User::factory()->create();
        $customer->assignRole(Role::query()->firstOrCreate(['name' => config('shopper.admin.roles.user')]));

        expect($customer->canAccessDashboard())->toBeFalse();
    });

    it('checks if user email is verified', function (): void {
        $verifiedUser = User::factory()->create(['email_verified_at' => now()]);
        $unverifiedUser = User::factory()->create(['email_verified_at' => null]);

        expect($verifiedUser->isVerified())->toBeTrue()
            ->and($unverifiedUser->isVerified())->toBeFalse();
    });

    it('scopes customers correctly', function (): void {
        $customerRole = Role::query()->firstOrCreate(['name' => config('shopper.admin.roles.user')]);
        $adminRole = Role::query()->firstOrCreate(['name' => config('shopper.admin.roles.admin')]);
        $managerRole = Role::query()->firstOrCreate(['name' => config('shopper.admin.roles.manager')]);

        $customers = User::factory()->count(3)->create();
        $customers->each(fn ($user) => $user->assignRole($customerRole));

        User::factory()->count(2)->create();

        $admin = User::factory()->create();
        $admin->assignRole($adminRole);

        $manager = User::factory()->create();
        $manager->assignRole($managerRole);

        $buyingAdmin = User::factory()->create();
        $buyingAdmin->assignRole($adminRole);
        $buyingAdmin->assignRole($customerRole);

        $member = User::factory()->create();
        $member->assignRole(Role::query()->create(['name' => 'order-manager']));

        $buyingMember = User::factory()->create();
        $buyingMember->assignRole(Role::query()->firstOrCreate(['name' => 'order-manager']));
        $buyingMember->assignRole($customerRole);

        expect(User::customers()->count())->toBe(5)
            ->and(User::customers()->whereKey($admin->id)->exists())->toBeFalse()
            ->and(User::customers()->whereKey($buyingAdmin->id)->exists())->toBeFalse()
            ->and(User::customers()->whereKey($member->id)->exists())->toBeFalse()
            ->and(User::customers()->whereKey($buyingMember->id)->exists())->toBeFalse();
    });

    it('scopes administrators correctly', function (): void {
        $adminRole = Role::query()->firstOrCreate(['name' => config('shopper.admin.roles.admin')]);
        $managerRole = Role::query()->firstOrCreate(['name' => config('shopper.admin.roles.manager')]);

        $admins = User::factory()->count(2)->create();
        $admins->each(fn ($user) => $user->assignRole($adminRole));

        $manager = User::factory()->create();
        $manager->assignRole($managerRole);

        User::factory()->count(3)->create();

        expect(User::administrators()->count())->toBe(3);
    });

    it('has full name accessor', function (): void {
        $user = User::factory()->create([
            'first_name' => 'John',
            'last_name' => 'Doe',
        ]);

        expect($user->full_name)->toBe('John Doe');
    });

    it('has orders relationship', function (): void {
        $user = User::factory()->create();

        expect($user->orders())->toBeInstanceOf(Illuminate\Database\Eloquent\Relations\HasMany::class);
    });

    it('has addresses relationship', function (): void {
        $user = User::factory()->create();
        Address::factory()->count(3)->create(['user_id' => $user->id]);

        expect($user->addresses()->count())->toBe(3);
    });
})->group('user', 'models');
