<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use Shopper\Facades\Shopper;

pest()->extend(Tests\Admin\PasswordResetDisabledTestCase::class);

describe('Password reset disabled', function (): void {
    it('renders the login page without the forgot password link', function (): void {
        expect(Route::has('shopper.password.request'))->toBeFalse();

        $this->get(Shopper::prefix().'/login')
            ->assertSuccessful()
            ->assertDontSee(__('shopper::pages/auth.login.forgot_password'));
    });
});
