<?php

declare(strict_types=1);

use Illuminate\Http\Request;
use Livewire\Livewire;
use Shopper\Facades\Shopper;
use Shopper\Livewire\Pages\Auth\ForgotPassword;
use Shopper\Notifications\AdminResetPassword;
use Tests\Core\Stubs\User;

pest()->extend(Tests\Admin\TestCase::class);

describe(ForgotPassword::class, function (): void {
    it('can render forgot password component', function (): void {
        Livewire::test(ForgotPassword::class)
            ->assertOk()
            ->assertViewIs('shopper::livewire.pages.auth.forgot-password');
    });

    it('validates email is required', function (): void {
        Livewire::test(ForgotPassword::class)
            ->set('data.email', '')
            ->call('sendResetPasswordLink')
            ->assertHasErrors(['data.email' => 'required']);
    });

    it('validates email format', function (): void {
        Livewire::test(ForgotPassword::class)
            ->set('data.email', 'invalid-email')
            ->call('sendResetPasswordLink')
            ->assertHasErrors(['data.email' => 'email']);
    });

    it('builds the reset link on the application url, not on the request host', function (): void {
        config(['app.url' => 'https://shop.example']);
        $this->app->instance('request', Request::create('http://attacker.test/livewire/update'));
        $user = User::factory()->create();

        expect((new AdminResetPassword('token'))->toMail($user)->actionUrl)
            ->toBe('https://shop.example/'.Shopper::prefix().'/password/reset/token?email='.urlencode($user->email));
    });

    it('keeps the request port and scheme out of the reset link on the admin domain', function (): void {
        config(['app.url' => 'https://shop.example', 'shopper.admin.domain' => 'admin.shop.example']);
        app('router')->getRoutes()->getByName('shopper.password.reset')->domain('admin.shop.example');
        $this->app->instance('request', Request::create('http://admin.shop.example:8443/livewire/update'));
        $user = User::factory()->create();

        expect((new AdminResetPassword('token'))->toMail($user)->actionUrl)
            ->toBe('https://admin.shop.example/'.Shopper::prefix().'/password/reset/token?email='.urlencode($user->email));
    });
})->group('livewire', 'auth');
