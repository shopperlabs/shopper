<?php

declare(strict_types=1);

namespace Shopper\Console;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Shopper\Database\Seeders\AuthTableSeeder;
use Shopper\Models\Role;

use function Laravel\Prompts\error;
use function Laravel\Prompts\info;
use function Laravel\Prompts\password;
use function Laravel\Prompts\text;

final class UserCommand extends Command
{
    protected $signature = 'shopper:user
                            {--email= : The email address of the admin}
                            {--first-name= : The first name of the admin}
                            {--last-name= : The last name of the admin}
                            {--password= : The password of the admin}';

    protected $description = 'Create user with admin role and all permissions.';

    public function handle(): int
    {
        $role = config('shopper.admin.roles.admin');

        if (Role::query()->where('name', $role)->doesntExist()) {
            error("The [{$role}] role does not exist. Run `php artisan db:seed --class=\"".AuthTableSeeder::class.'"` first.');

            return self::FAILURE;
        }

        $userModel = config('auth.providers.users.model');

        $validateEmail = fn (string $value): ?string => match (true) {
            filter_var($value, FILTER_VALIDATE_EMAIL) === false => 'The email address is not valid.',
            $userModel::query()->where('email', $value)->exists() => 'A user with that email already exists.',
            default => null,
        };
        $validatePassword = fn (string $value): ?string => mb_strlen($value) < 6
            ? 'The password must be at least 6 characters.'
            : null;

        foreach (['email' => $validateEmail, 'password' => $validatePassword] as $option => $validate) {
            if (filled($value = $this->option($option)) && ($message = $validate($value)) !== null) {
                error($message);

                return self::FAILURE;
            }
        }

        info('Create Admin User for Shopper administration panel');

        $email = $this->option('email') ?: text(
            label: 'Your Email Address',
            placeholder: 'admin@shopperphp.com',
            required: true,
            validate: $validateEmail,
        );

        $first_name = $this->option('first-name') ?: text(
            label: 'What is your First Name',
            placeholder: 'Shopper',
            required: true,
        );

        $last_name = $this->option('last-name') ?: text(
            label: 'What is your Last Name',
            placeholder: 'User',
            required: true,
        );

        $password = $this->option('password') ?: password(
            label: 'Choose a Password',
            required: true,
            validate: $validatePassword,
            hint: 'Minimum 6 characters.'
        );

        info('Creating admin account...');

        $userData = [
            'email' => $email,
            'first_name' => $first_name,
            'last_name' => $last_name,
            'password' => Hash::make($password),
            'last_login_at' => now()->toDateTimeString(),
            'email_verified_at' => now()->toDateTimeString(),
            'last_login_ip' => request()->getClientIp(),
        ];

        $user = tap((new $userModel)->forceFill($userData))->save(); // @phpstan-ignore-line

        $user->assignRole(config('shopper.admin.roles.admin'));

        info('User created successfully.');

        return self::SUCCESS;
    }
}
