<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Event;
use Livewire\Livewire;
use PragmaRX\Google2FA\Google2FA;
use Shopper\Facades\Shopper;
use Shopper\Livewire\Pages\Auth\Login;
use Tests\Core\Stubs\User;

pest()->extend(Tests\Admin\TestCase::class);

beforeEach(function (): void {
    config()->set('shopper.auth.2fa_enabled', true);

    $google2fa = app(Google2FA::class);
    $this->secret = $google2fa->generateSecretKey();

    $this->user = User::factory()->create([
        'store_two_factor_secret' => encrypt($this->secret),
        'store_two_factor_recovery_codes' => encrypt(json_encode([
            'recovery-code-1',
            'recovery-code-2',
        ])),
    ]);
});

describe('Login Two-Factor Authentication', function (): void {
    it('shows two factor challenge when user has 2fa enabled', function (): void {
        Livewire::test(Login::class)
            ->set('data.email', $this->user->email)
            ->set('data.password', 'password')
            ->call('authenticate')
            ->assertSet('challengedUserId', fn ($value): bool => $value !== null)
            ->assertNotDispatched('redirect')
            ->assertNoRedirect();

        $this->assertGuest(config('shopper.auth.guard'));
    });

    it('authenticates user with valid two factor code', function (): void {
        $google2fa = app(Google2FA::class);
        $validCode = $google2fa->getCurrentOtp($this->secret);

        $component = Livewire::test(Login::class)
            ->set('data.email', $this->user->email)
            ->set('data.password', 'password')
            ->call('authenticate');

        $component
            ->set('twoFactorData.code', $validCode)
            ->call('authenticate')
            ->assertRedirect(route('shopper.dashboard'));

        $this->assertAuthenticatedAs($this->user, config('shopper.auth.guard'));
    });

    it('rejects authentication with invalid two factor code', function (): void {
        $component = Livewire::test(Login::class)
            ->set('data.email', $this->user->email)
            ->set('data.password', 'password')
            ->call('authenticate');

        $component
            ->set('twoFactorData.code', 'invalid-code')
            ->call('authenticate')
            ->assertHasErrors(['twoFactorData.code']);

        $this->assertGuest(config('shopper.auth.guard'));
    });

    it('rejects a two factor code that was already used', function (): void {
        $code = app(Google2FA::class)->getCurrentOtp($this->secret);

        Livewire::test(Login::class)
            ->set('data.email', $this->user->email)
            ->set('data.password', 'password')
            ->call('authenticate')
            ->set('twoFactorData.code', $code)
            ->call('authenticate')
            ->assertRedirect(route('shopper.dashboard'));

        Shopper::auth()->logout();
        $this->travel(60)->seconds();

        Livewire::test(Login::class)
            ->set('data.email', $this->user->email)
            ->set('data.password', 'password')
            ->call('authenticate')
            ->set('twoFactorData.code', $code)
            ->call('authenticate')
            ->assertHasErrors(['twoFactorData.code']);

        $this->assertGuest(config('shopper.auth.guard'));
    });

    it('refuses a recovery code while another sign in is consuming one', function (): void {
        $lock = Cache::lock('shopper.2fa.recovery.'.$this->user->getKey(), 10);
        $lock->get();

        Livewire::test(Login::class)
            ->set('data.email', $this->user->email)
            ->set('data.password', 'password')
            ->call('authenticate')
            ->set('useRecoveryCode', true)
            ->set('twoFactorData.recovery_code', 'recovery-code-1')
            ->call('authenticate')
            ->assertHasErrors(['twoFactorData.recovery_code']);

        $lock->release();

        $this->assertGuest(config('shopper.auth.guard'));
        expect(json_decode(decrypt($this->user->fresh()->store_two_factor_recovery_codes), true))
            ->toContain('recovery-code-1');
    });

    it('accepts a valid two factor code when the cache store keeps nothing', function (): void {
        config()->set('cache.stores.null', ['driver' => 'null']);
        config()->set('cache.default', 'null');

        Livewire::test(Login::class)
            ->set('data.email', $this->user->email)
            ->set('data.password', 'password')
            ->call('authenticate')
            ->set('twoFactorData.code', app(Google2FA::class)->getCurrentOtp($this->secret))
            ->call('authenticate')
            ->assertRedirect(route('shopper.dashboard'));
    });

    it('rejects a recovery code consumed after the user was loaded', function (): void {
        $component = Livewire::test(Login::class)
            ->set('data.email', $this->user->email)
            ->set('data.password', 'password')
            ->call('authenticate')
            ->set('useRecoveryCode', true)
            ->set('twoFactorData.recovery_code', 'recovery-code-1');

        $userId = $this->user->getKey();
        $retrievals = 0;
        $lockedOnReload = false;

        Event::listen('eloquent.retrieved: '.User::class, function () use ($userId, &$retrievals, &$lockedOnReload): void {
            $retrievals++;

            if ($retrievals === 1) {
                User::query()->whereKey($userId)->update([
                    'store_two_factor_recovery_codes' => encrypt(json_encode(['recovery-code-2'])),
                ]);
            }

            if ($retrievals === 2) {
                $lockedOnReload = ! Cache::lock('shopper.2fa.recovery.'.$userId)->get();
            }
        });

        $component
            ->call('authenticate')
            ->assertHasErrors(['twoFactorData.recovery_code']);

        expect($lockedOnReload)->toBeTrue();
        $this->assertGuest(config('shopper.auth.guard'));
    });

    it('signs out a two factor user whose session was opened outside the panel login', function (): void {
        Shopper::auth()->login($this->user);

        $this->get(route('shopper.forbidden'))->assertRedirect(route('shopper.login'));

        $this->assertGuest(config('shopper.auth.guard'));
    });

    it('keeps the remember token of a two factor user signed out of the panel', function (): void {
        $this->user->forceFill(['remember_token' => 'remember-token'])->save();

        Shopper::auth()->login($this->user);

        $this->get(route('shopper.forbidden'))->assertRedirect(route('shopper.login'));

        expect($this->user->fresh()->getRememberToken())->toBe('remember-token');
    });

    it('signs out a two factor user signed in again after a logout that kept the session', function (): void {
        Livewire::test(Login::class)
            ->set('data.email', $this->user->email)
            ->set('data.password', 'password')
            ->call('authenticate')
            ->set('twoFactorData.code', app(Google2FA::class)->getCurrentOtp($this->secret))
            ->call('authenticate')
            ->assertRedirect(route('shopper.dashboard'));

        Shopper::auth()->logout();
        Shopper::auth()->login($this->user);

        $this->get(route('shopper.forbidden'))->assertRedirect(route('shopper.login'));
    });

    it('keeps a user without two factor signed in when the session was opened outside the panel login', function (): void {
        Shopper::auth()->login(User::factory()->create());

        $this->get(route('shopper.forbidden'))->assertOk();
    });

    it('keeps a two factor user signed in when two factor is turned off', function (): void {
        config()->set('shopper.auth.2fa_enabled', false);

        Shopper::auth()->login($this->user);

        $this->get(route('shopper.forbidden'))->assertOk();
    });

    it('signs out a two factor user who replaced the panel user of the session', function (): void {
        Livewire::test(Login::class)
            ->set('data.email', User::factory()->create()->email)
            ->set('data.password', 'password')
            ->call('authenticate')
            ->assertRedirect(route('shopper.dashboard'));

        Shopper::auth()->login($this->user);

        $this->get(route('shopper.forbidden'))->assertRedirect(route('shopper.login'));
    });

    it('keeps the panel session opened through the two factor challenge', function (): void {
        Livewire::test(Login::class)
            ->set('data.email', $this->user->email)
            ->set('data.password', 'password')
            ->call('authenticate')
            ->set('twoFactorData.code', app(Google2FA::class)->getCurrentOtp($this->secret))
            ->call('authenticate')
            ->assertRedirect(route('shopper.dashboard'));

        $this->get(route('shopper.forbidden'))->assertOk();
    });

    it('authenticates user with valid recovery code', function (): void {
        $component = Livewire::test(Login::class)
            ->set('data.email', $this->user->email)
            ->set('data.password', 'password')
            ->call('authenticate');

        $component
            ->set('useRecoveryCode', true)
            ->set('twoFactorData.recovery_code', 'recovery-code-1')
            ->call('authenticate')
            ->assertRedirect(route('shopper.dashboard'));

        $this->assertAuthenticatedAs($this->user, config('shopper.auth.guard'));
    });

    it('rejects authentication with invalid recovery code', function (): void {
        $component = Livewire::test(Login::class)
            ->set('data.email', $this->user->email)
            ->set('data.password', 'password')
            ->call('authenticate');

        $component
            ->set('useRecoveryCode', true)
            ->set('twoFactorData.recovery_code', 'invalid-recovery-code')
            ->call('authenticate')
            ->assertHasErrors(['twoFactorData.recovery_code']);

        $this->assertGuest(config('shopper.auth.guard'));
    });

    it('consumes recovery code after successful use', function (): void {
        $component = Livewire::test(Login::class)
            ->set('data.email', $this->user->email)
            ->set('data.password', 'password')
            ->call('authenticate');

        $component
            ->set('useRecoveryCode', true)
            ->set('twoFactorData.recovery_code', 'recovery-code-1')
            ->call('authenticate');

        $recoveryCodes = json_decode(decrypt($this->user->fresh()->store_two_factor_recovery_codes), true);

        expect($recoveryCodes)->not->toContain('recovery-code-1');
    });

    it('resets challenge state when calling resetChallenge', function (): void {
        $component = Livewire::test(Login::class)
            ->set('data.email', $this->user->email)
            ->set('data.password', 'password')
            ->call('authenticate');

        $component
            ->assertSet('challengedUserId', fn ($value): bool => $value !== null)
            ->call('resetChallenge')
            ->assertSet('challengedUserId', null)
            ->assertSet('useRecoveryCode', false);
    });

    it('does not challenge when 2fa is disabled in config', function (): void {
        config()->set('shopper.auth.2fa_enabled', false);

        Livewire::test(Login::class)
            ->set('data.email', $this->user->email)
            ->set('data.password', 'password')
            ->call('authenticate')
            ->assertSet('challengedUserId', null)
            ->assertRedirect(route('shopper.dashboard'));

        $this->assertAuthenticatedAs($this->user, config('shopper.auth.guard'));
    });

    it('does not challenge user without two factor secret', function (): void {
        $userWithout2fa = User::factory()->create([
            'store_two_factor_secret' => null,
            'store_two_factor_recovery_codes' => null,
        ]);

        Livewire::test(Login::class)
            ->set('data.email', $userWithout2fa->email)
            ->set('data.password', 'password')
            ->call('authenticate')
            ->assertSet('challengedUserId', null)
            ->assertRedirect(route('shopper.dashboard'));

        $this->assertAuthenticatedAs($userWithout2fa, config('shopper.auth.guard'));
    });

    it('re-validates credentials on two factor submission', function (): void {
        $component = Livewire::test(Login::class)
            ->set('data.email', $this->user->email)
            ->set('data.password', 'password')
            ->call('authenticate');

        $component
            ->set('data.password', 'wrong-password')
            ->set('twoFactorData.code', '123456')
            ->call('authenticate')
            ->assertHasErrors(['data.email']);

        $this->assertGuest(config('shopper.auth.guard'));
    });

    it('remembers user when remember flag is set with two factor', function (): void {
        $google2fa = app(Google2FA::class);
        $validCode = $google2fa->getCurrentOtp($this->secret);

        $component = Livewire::test(Login::class)
            ->set('data.email', $this->user->email)
            ->set('data.password', 'password')
            ->set('data.remember', true)
            ->call('authenticate');

        $component
            ->set('twoFactorData.code', $validCode)
            ->call('authenticate')
            ->assertRedirect(route('shopper.dashboard'));

        $this->assertAuthenticatedAs($this->user, config('shopper.auth.guard'));
    });
})->group('two-factor', 'authenticate');
