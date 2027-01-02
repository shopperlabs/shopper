<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Password;
use Livewire\Livewire;
use Shopper\Facades\Shopper;
use Shopper\Livewire\Pages\Auth\ResetPassword;
use Tests\Core\Stubs\User;

pest()->extend(Tests\Admin\TestCase::class);

describe(ResetPassword::class, function (): void {
    it('can render reset password component', function (): void {
        Livewire::test(ResetPassword::class)
            ->assertOk()
            ->assertViewIs('shopper::livewire.pages.auth.reset-password');
    });

    it('mounts with token and email from request', function (): void {
        $component = Livewire::withQueryParams(['email' => 'test@example.com'])
            ->test(ResetPassword::class, ['token' => 'test-token']);

        expect($component->get('data.email'))->toBe('test@example.com')
            ->and($component->get('token'))->toBe('test-token');
    });

    it('validates required fields', function (): void {
        Livewire::test(ResetPassword::class, ['token' => null])
            ->set('data.email', '')
            ->set('data.password', '')
            ->call('resetPassword')
            ->assertHasErrors(['data.email', 'data.password']);
    });

    it('validates email format', function (): void {
        Livewire::test(ResetPassword::class, ['token' => 'test-token'])
            ->set('data.email', 'invalid-email')
            ->set('data.password', 'Password123!')
            ->call('resetPassword')
            ->assertHasErrors(['data.email' => 'email']);
    });

    it('keeps the session it opens once the user turns on two factor', function (): void {
        config()->set('shopper.auth.2fa_enabled', true);

        $user = User::factory()->create();

        Livewire::test(ResetPassword::class, ['token' => Password::broker()->createToken($user)])
            ->set('data.email', $user->email)
            ->set('data.password', 'NewPassword123!')
            ->set('data.password_confirmation', 'NewPassword123!')
            ->call('resetPassword')
            ->assertRedirect(route('shopper.login'));

        Shopper::auth()->user()->forceFill(['store_two_factor_secret' => encrypt('secret')])->save();

        $this->get(route('shopper.forbidden'))->assertOk();
    });
})->group('livewire', 'auth');
