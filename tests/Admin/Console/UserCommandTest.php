<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Hash;
use Shopper\Models\Role;
use Tests\Core\Stubs\User;

pest()->extend(Tests\Admin\TestCase::class);

it('fails without creating a user when the administrator role is missing', function (): void {
    Role::query()->where('name', config('shopper.admin.roles.admin'))->delete();

    $users = User::query()->count();

    $this->artisan('shopper:user')->assertFailed();

    expect(User::query()->count())->toBe($users);
})->group('admin', 'console');

it('creates an administrator from options without prompting', function (): void {
    $this->artisan('shopper:user', [
        '--email' => 'ops@shopperphp.com',
        '--first-name' => 'Ada',
        '--last-name' => 'Ops',
        '--password' => 'secret-password',
        '--no-interaction' => true,
    ])->assertSuccessful();

    $user = User::query()->where('email', 'ops@shopperphp.com')->firstOrFail();

    expect($user->first_name)->toBe('Ada')
        ->and($user->last_name)->toBe('Ops')
        ->and(Hash::check('secret-password', $user->password))->toBeTrue()
        ->and($user->hasRole(config('shopper.admin.roles.admin')))->toBeTrue();
})->group('admin', 'console');

it('refuses an email option that belongs to an existing user', function (): void {
    User::factory()->create(['email' => 'ops@shopperphp.com']);

    $this->artisan('shopper:user', [
        '--email' => 'ops@shopperphp.com',
        '--first-name' => 'Ada',
        '--last-name' => 'Ops',
        '--password' => 'secret-password',
        '--no-interaction' => true,
    ])
        ->expectsOutputToContain('A user with that email already exists.')
        ->assertFailed();

    expect(User::query()->where('email', 'ops@shopperphp.com')->count())->toBe(1);
})->group('admin', 'console');

it('refuses an email option that is not an email address', function (): void {
    $this->artisan('shopper:user', [
        '--email' => 'ops.shopperphp.com',
        '--first-name' => 'Ada',
        '--last-name' => 'Ops',
        '--password' => 'secret-password',
        '--no-interaction' => true,
    ])
        ->expectsOutputToContain('The email address is not valid.')
        ->assertFailed();

    expect(User::query()->where('email', 'ops.shopperphp.com')->exists())->toBeFalse();
})->group('admin', 'console');

it('refuses a password option shorter than 6 characters', function (): void {
    $this->artisan('shopper:user', [
        '--email' => 'ops@shopperphp.com',
        '--first-name' => 'Ada',
        '--last-name' => 'Ops',
        '--password' => 'short',
        '--no-interaction' => true,
    ])
        ->expectsOutputToContain('The password must be at least 6 characters.')
        ->assertFailed();

    expect(User::query()->where('email', 'ops@shopperphp.com')->exists())->toBeFalse();
})->group('admin', 'console');

it('prompts for every value no option gives', function (): void {
    $this->artisan('shopper:user', ['--email' => 'ops@shopperphp.com'])
        ->expectsQuestion('What is your First Name', 'Ada')
        ->expectsQuestion('What is your Last Name', 'Ops')
        ->expectsQuestion('Choose a Password', 'secret-password')
        ->assertSuccessful();

    expect(User::query()->where('email', 'ops@shopperphp.com')->value('first_name'))->toBe('Ada');
})->group('admin', 'console');
