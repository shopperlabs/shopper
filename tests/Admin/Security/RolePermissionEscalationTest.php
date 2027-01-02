<?php

declare(strict_types=1);

use Livewire\Livewire;
use Shopper\Livewire\Components\Settings\Team\Permissions as RolePermissions;
use Shopper\Livewire\Pages\Settings\Team\RolePermission;
use Shopper\Livewire\SlideOvers\CreateTeamMember;
use Shopper\Models\Permission;
use Shopper\Models\Role;
use Tests\Core\Stubs\User;

pest()->extend(Tests\Admin\TestCase::class);

beforeEach(function (): void {
    $this->administratorRole = Role::query()
        ->where('name', config('shopper.admin.roles.admin'))
        ->firstOrFail();

    $this->managerRole = Role::query()
        ->where('name', config('shopper.admin.roles.manager'))
        ->firstOrFail();

    $this->managerRole->givePermissionTo(['system.users', 'system.settings']);

    $this->staff = User::factory()->create();
    $this->staff->assignRole($this->managerRole);
});

it('denies granting a permission the acting user does not hold', function (): void {
    $this->actingAs($this->staff);

    Livewire::test(RolePermissions::class, ['role' => $this->managerRole])
        ->call('togglePermission', Permission::query()->where('name', 'customers.delete')->firstOrFail()->id);

    expect($this->managerRole->fresh()->hasPermissionTo('customers.delete'))->toBeFalse();
});

it('allows granting a permission the acting user already holds', function (): void {
    $this->managerRole->givePermissionTo('orders.edit');

    $target = Role::create([
        'name' => 'support',
        'display_name' => 'Support',
        'can_be_removed' => true,
    ]);

    $this->actingAs($this->staff);

    Livewire::test(RolePermissions::class, ['role' => $target])
        ->call('togglePermission', Permission::query()->where('name', 'orders.edit')->firstOrFail()->id);

    expect($target->fresh()->hasPermissionTo('orders.edit'))->toBeTrue();
});

it('denies a non administrator any write on the administrator role', function (): void {
    $this->actingAs($this->staff);

    Livewire::test(RolePermission::class, ['role' => $this->administratorRole])
        ->set('data.display_name', 'Hijacked')
        ->call('save');

    expect($this->administratorRole->fresh()->display_name)->not->toBe('Hijacked');
});

it('denies permission creation to a non administrator', function (): void {
    $this->actingAs($this->staff);

    Livewire::test(RolePermission::class, ['role' => $this->managerRole])
        ->assertActionHidden('createPermission')
        ->assertActionHidden('generatePermissions');
});

it('refuses to delete a permission the panel depends on', function (): void {
    $this->asAdmin();

    $permission = Permission::query()->where('name', 'system.settings')->firstOrFail();

    Livewire::test(RolePermissions::class, ['role' => $this->managerRole])
        ->call('removePermission', $permission->id);

    expect(Permission::query()->whereKey($permission->id)->exists())->toBeTrue();
});

it('denies a non administrator assigning the administrator role to a new member', function (): void {
    $this->actingAs($this->staff);

    Livewire::test(CreateTeamMember::class)
        ->fillForm([
            'email' => 'intruder@example.com',
            'password' => 'password12345678',
            'first_name' => 'Intruder',
            'last_name' => 'Doe',
            'roles' => [$this->administratorRole->id],
            'send_mail' => false,
        ])
        ->call('store');

    expect(User::query()->where('email', 'intruder@example.com')->exists())->toBeFalse();
});

it('denies a non administrator assigning a role with a permission they do not hold', function (): void {
    $support = Role::create([
        'name' => 'support',
        'display_name' => 'Support',
        'can_be_removed' => true,
    ]);
    $support->givePermissionTo('customers.delete');

    $this->actingAs($this->staff);

    Livewire::test(CreateTeamMember::class)
        ->fillForm([
            'email' => 'intruder@example.com',
            'password' => 'password12345678',
            'first_name' => 'Intruder',
            'last_name' => 'Doe',
            'roles' => [$support->id],
            'send_mail' => false,
        ])
        ->call('store')
        ->assertHasFormErrors(['roles.0' => 'in']);

    expect(User::query()->where('email', 'intruder@example.com')->exists())->toBeFalse();
});

it('allows assigning a role whose permissions the acting user holds', function (): void {
    $support = Role::create([
        'name' => 'support',
        'display_name' => 'Support',
        'can_be_removed' => true,
    ]);
    $support->givePermissionTo('system.users');

    $this->actingAs($this->staff);

    Livewire::test(CreateTeamMember::class)
        ->fillForm([
            'email' => 'support@example.com',
            'password' => 'password12345678',
            'first_name' => 'Support',
            'last_name' => 'Doe',
            'roles' => [$support->id],
            'send_mail' => false,
        ])
        ->call('store')
        ->assertHasNoFormErrors();

    expect(User::query()->where('email', 'support@example.com')->firstOrFail()->hasRole('support'))->toBeTrue();
});

it('allows an administrator to assign the administrator role and any other role', function (): void {
    $support = Role::create([
        'name' => 'support',
        'display_name' => 'Support',
        'can_be_removed' => true,
    ]);
    $support->givePermissionTo('orders.delete');

    $this->asAdmin();

    Livewire::test(CreateTeamMember::class)
        ->fillForm([
            'email' => 'new-admin@example.com',
            'password' => 'password12345678',
            'first_name' => 'New',
            'last_name' => 'Admin',
            'roles' => [$this->administratorRole->id, $support->id],
            'send_mail' => false,
        ])
        ->call('store')
        ->assertHasNoFormErrors();

    $member = User::query()->where('email', 'new-admin@example.com')->firstOrFail();

    expect($member->hasRole($this->administratorRole->name))->toBeTrue()
        ->and($member->hasRole('support'))->toBeTrue();
});

it('refuses any permission change on the customer role, even from an administrator', function (): void {
    $this->asAdmin();

    $customerRole = Role::query()
        ->where('name', config('shopper.admin.roles.user'))
        ->firstOrFail();

    Livewire::test(RolePermissions::class, ['role' => $customerRole])
        ->call('togglePermission', Permission::query()->where('name', 'system.dashboard')->firstOrFail()->id);

    expect($customerRole->fresh()->permissions)->toBeEmpty();
});

it('keeps the name of a system role', function (): void {
    $this->asAdmin();

    Livewire::test(RolePermission::class, ['role' => $this->administratorRole])
        ->set('data.name', 'renamed')
        ->call('save');

    expect($this->administratorRole->fresh()->name)->toBe(config('shopper.admin.roles.admin'));
});
