<?php

declare(strict_types=1);

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Route;
use Livewire\Livewire;
use Shopper\Core\Enum\AddressType;
use Shopper\Core\Models\Country;
use Shopper\Livewire\Pages\Customers\Create;
use Shopper\Notifications\CustomerSendCredentials;
use Tests\Core\Stubs\User;

pest()->extend(Tests\Admin\TestCase::class);

beforeEach(function (): void {
    $this->user = User::factory()->create();
    $this->country = Country::query()->where('cca2', 'CM')->firstOrFail();
    $this->user->givePermissionTo('customers.create');
    $this->actingAs($this->user);
});

describe(Create::class, function (): void {
    it('can render customer create component', function (): void {
        Livewire::test(Create::class)
            ->assertOk()
            ->assertViewIs('shopper::livewire.pages.customers.create');
    });

    it('requires customers.create permission', function (): void {
        $unprivileged = User::factory()->create();
        $this->actingAs($unprivileged);

        Livewire::test(Create::class)
            ->assertForbidden();
    });

    it('can create a customer successfully', function (): void {
        Livewire::test(Create::class)
            ->fillForm([
                'first_name' => 'John',
                'last_name' => 'Doe',
                'email' => 'john.doe@example.com',
                'phone_number' => '+12125550123',
                'address' => [
                    'street_address' => '123 Main St',
                    'city' => 'Douala',
                    'postal_code' => '10001',
                    'country_id' => $this->country->id,
                ],
                'opt_in' => true,
                'send_mail' => false,
            ])
            ->call('store')
            ->assertHasNoFormErrors()
            ->assertRedirect(route('shopper.customers.index'));

        /** @var ?User $customer */
        $customer = User::query()->where('email', 'john.doe@example.com')->first();

        expect($customer)->not->toBeNull()
            ->and($customer->full_name)->toBe('John Doe')
            ->and($customer->opt_in)->toBeTrue()
            ->and($customer->email_verified_at)->not->toBeNull();
    });

    it('assigns customer role to newly created customer', function (): void {
        Livewire::test(Create::class)
            ->fillForm([
                'first_name' => 'Jane',
                'last_name' => 'Smith',
                'email' => 'jane.smith@example.com',
                'address' => [
                    'street_address' => '456 Oak Ave',
                    'city' => 'Boston',
                    'postal_code' => '02101',
                    'country_id' => $this->country->id,
                ],
            ])
            ->call('store');

        $customer = User::where('email', 'jane.smith@example.com')->first();

        expect($customer->hasRole(config('shopper.admin.roles.user')))->toBeTrue();
    });

    it('creates customer address with correct type', function (): void {
        Livewire::test(Create::class)
            ->fillForm([
                'first_name' => 'Bob',
                'last_name' => 'Johnson',
                'email' => 'bob.johnson@example.com',
                'address' => [
                    'street_address' => '789 Pine Rd',
                    'city' => 'Chicago',
                    'postal_code' => '60601',
                    'country_id' => $this->country->id,
                ],
            ])
            ->call('store');

        $customer = User::query()->where('email', 'bob.johnson@example.com')->first();
        $address = $customer->addresses()->first();

        expect($address)->not->toBeNull()
            ->and($address->first_name)->toBe('Bob')
            ->and($address->last_name)->toBe('Johnson')
            ->and($address->street_address)->toBe('789 Pine Rd')
            ->and($address->city)->toBe('Chicago')
            ->and($address->postal_code)->toBe('60601')
            ->and($address->country_id)->toBe($this->country->id)
            ->and($address->type)->toBe(AddressType::Shipping);
    });

    it('validates required fields', function (): void {
        Livewire::test(Create::class)
            ->fillForm([
                'first_name' => '',
                'last_name' => '',
                'email' => '',
            ])
            ->call('store')
            ->assertHasFormErrors([
                'first_name' => 'required',
                'last_name' => 'required',
                'email' => 'required',
            ]);
    });

    it('validates email format', function (): void {
        Livewire::test(Create::class)
            ->fillForm(['email' => 'invalid-email'])
            ->call('store')
            ->assertHasFormErrors(['email' => 'email']);
    });

    it('validates unique email', function (): void {
        User::factory()->create(['email' => 'existing@example.com']);

        Livewire::test(Create::class)
            ->fillForm(['email' => 'existing@example.com'])
            ->call('store')
            ->assertHasFormErrors(['email' => 'unique']);
    });

    it('forbids access for users without `customers.create`', function (): void {
        $unauthorized = User::factory()->create();
        $this->actingAs($unauthorized);

        Livewire::test(Create::class)
            ->assertForbidden();
    });

    it('hides the invitation option when the application cannot build a password reset link', function (): void {
        Livewire::test(Create::class)
            ->assertFormFieldHidden('send_mail');
    });

    it('sends an invitation link instead of a password when send_mail is true', function (): void {
        Notification::fake();
        Route::get('/reset-password/{token}', fn (): string => '')->name('password.reset');
        Route::getRoutes()->refreshNameLookups();

        Livewire::test(Create::class)
            ->fillForm([
                'first_name' => 'John',
                'last_name' => 'Doe',
                'email' => 'john.doe@example.com',
                'phone_number' => '+12125550123',
                'address' => [
                    'street_address' => '123 Main St',
                    'city' => 'New York',
                    'postal_code' => '10001',
                    'country_id' => $this->country->id,
                ],
                'send_mail' => true,
            ])
            ->call('store')
            ->assertHasNoFormErrors();

        $customer = User::query()->where('email', 'john.doe@example.com')->firstOrFail();

        Notification::assertSentTo(
            $customer,
            CustomerSendCredentials::class,
            fn (CustomerSendCredentials $notification): bool => Password::tokenExists($customer, $notification->token)
                && $notification->toMail($customer)->actionUrl === url(route('password.reset', ['token' => $notification->token, 'email' => $customer->email], false))
        );
    });

    it('warns that the invitation was not sent when the password broker refuses it', function (): void {
        Notification::fake();
        Route::get('/reset-password/{token}', fn (): string => '')->name('password.reset');
        Route::getRoutes()->refreshNameLookups();
        DB::table(config('auth.passwords.users.table'))->insert([
            'email' => 'john.doe@example.com',
            'token' => Hash::make('previous-token'),
            'created_at' => now(),
        ]);

        Livewire::test(Create::class)
            ->fillForm([
                'first_name' => 'John',
                'last_name' => 'Doe',
                'email' => 'john.doe@example.com',
                'phone_number' => '+12125550123',
                'address' => [
                    'street_address' => '123 Main St',
                    'city' => 'New York',
                    'postal_code' => '10001',
                    'country_id' => $this->country->id,
                ],
                'send_mail' => true,
            ])
            ->call('store')
            ->assertHasNoFormErrors()
            ->assertNotified(__('shopper::pages/customers.invitation_not_sent'));

        Notification::assertNothingSent();
    });

    it('does not send customer credentials notification when send_mail is false', function (): void {
        Notification::fake();

        Livewire::test(Create::class)
            ->fillForm([
                'first_name' => 'Jane',
                'last_name' => 'Smith',
                'email' => 'jane.smith@example.com',
                'phone_number' => '+16175550142',
                'address' => [
                    'street_address' => '456 Oak Ave',
                    'city' => 'Boston',
                    'postal_code' => '02101',
                    'country_id' => $this->country->id,
                ],
                'send_mail' => false,
            ])
            ->call('store');

        Notification::assertNothingSent();
    });
})->group('livewire', 'customers');
