<?php

declare(strict_types=1);

namespace Shopper\Upgrade\Console;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Shopper\Core\Models\Contracts\Product;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Process\Process;

use function Laravel\Prompts\confirm;
use function Laravel\Prompts\info;
use function Laravel\Prompts\note;
use function Laravel\Prompts\warning;

#[AsCommand('shopper:upgrade')]
final class UpgradeCommand extends Command
{
    private const array CARRIER_PACKAGES = [
        'ups' => 'Shopper\\Ups\\UpsDriver',
        'fedex' => 'Shopper\\FedEx\\FedExDriver',
        'usps' => 'Shopper\\Usps\\UspsDriver',
    ];

    protected $signature = 'shopper:upgrade
        {--path=app : Comma-separated paths for Rector to process}
        {--force : Run every step without confirmation}';

    protected $description = 'Run the full 2.x to 3.x upgrade: migrations, code renames and data migrations';

    public function handle(): int
    {
        warning('This will run database migrations, rewrite application code with Rector, migrate permissions and reconcile stock.');
        note('Make sure your work is committed to git and your database is backed up before continuing.');

        if (! $this->option('force')) {
            if ($this->workingTreeIsDirty() && ! confirm('Your git working tree has uncommitted changes. Continue anyway?', default: false)) {
                warning('Upgrade cancelled. Commit or stash your changes first.');

                return self::SUCCESS;
            }

            if (! confirm('Run the 2.x to 3.x upgrade now?', default: false)) {
                warning('Upgrade cancelled.');

                return self::SUCCESS;
            }
        }

        info('Step 1/6: Running database migrations');
        $this->call('migrate', ['--force' => true]);

        info('Step 2/6: Renaming classes with Rector');
        $this->runRector();

        info('Step 3/6: Migrating permissions to 3.x');
        $this->call('shopper:upgrade:permissions', ['--force' => true]);

        info('Step 4/6: Reconciling the stock snapshot against the inventory ledger');
        $this->call('shopper:stock:reconcile', ['--fix' => true]);

        info('Step 5/6: Linking storage and panel assets');
        $this->call('shopper:link', ['--force' => true]);

        info('Step 6/6: Moving the files of virtual products to the private disk');
        $filesExitCode = $this->call('shopper:files:secure');

        $this->printNextSteps();

        if ($filesExitCode !== self::SUCCESS) {
            warning('Some files of virtual products may still be public. Fix the errors listed in step 6, then run `php artisan shopper:files:secure` again as the web server user.');
        }

        return $filesExitCode;
    }

    private function runRector(): void
    {
        $path = (string) $this->option('path');

        $hasTarget = collect(explode(',', $path))
            ->map(fn (string $segment): string => mb_trim($segment))
            ->filter()
            ->contains(fn (string $segment): bool => is_dir(base_path($segment)));

        if (! $hasTarget) {
            warning("None of the paths [{$path}] exist — skipping Rector. Run `shopper:upgrade:rector --path=...` manually.");

            return;
        }

        $this->call('shopper:upgrade:rector', ['--path' => $path]);
    }

    private function workingTreeIsDirty(): bool
    {
        $process = new Process(['git', 'status', '--porcelain'], base_path());
        $process->run();

        if (! $process->isSuccessful()) {
            return false;
        }

        return mb_trim($process->getOutput()) !== '';
    }

    /**
     * @return array<int, string>
     */
    private function missingCarrierPackages(): array
    {
        $missing = [];

        foreach (self::CARRIER_PACKAGES as $code => $driver) {
            if (class_exists($driver)) {
                continue;
            }

            $enabled = config("shopper.shipping.drivers.{$code}.enabled")
                ?? env('SHIPPING_'.mb_strtoupper($code).'_ENABLED');

            if ((bool) $enabled) {
                $missing[] = "shopper/{$code}";
            }
        }

        return $missing;
    }

    private function printNextSteps(): void
    {
        info('Automated upgrade steps complete.');

        $missingCarriers = $this->missingCarrierPackages();

        if ($missingCarriers !== []) {
            warning('These carriers are enabled in your config but their driver no longer ships with shopper/shipping: '.implode(', ', $missingCarriers));
            note('Install them to keep their rates and tracking working:'."\n".'  composer require '.implode(' ', $missingCarriers));
        }

        if ($this->hasAmountsToConvert()) {
            warning('Your store uses HTG or a three-decimal currency (BHD, JOD, KWD, LYD, OMR, TND). Their amounts are now stored in cents (HTG) or thousandths (the others).');
            note('Follow the `shopper-upgrade-money-storage` skill before running `php artisan shopper:upgrade:convert-currency-minor-units --dry-run`.');
        }

        $productsWithoutChannel = $this->productsHiddenByDefaultChannel();

        if ($productsWithoutChannel > 0) {
            warning("{$productsWithoutChannel} products belong to no channel. The Store API now filters requests without a channel header on the default channel, so it no longer lists them.");
            note('Run `php artisan shopper:upgrade:assign-default-channel` to attach them to the default channel.');
        }

        note(
            "Next steps:\n".
            "  1. Review the changes Rector made to your code.\n".
            "  2. Run `php artisan boost:update --discover` to pull the Shopper upgrade skills for the changes that need manual judgment (settings, contracts, product edit, config).\n".
            '  3. Run your test suite and boot the app to confirm everything works.'
        );
    }

    private function productsHiddenByDefaultChannel(): int
    {
        if (AssignDefaultChannel::defaultChannel() === null) {
            return 0;
        }

        return resolve(Product::class)::query()->whereDoesntHave('channels')->count();
    }

    private function hasAmountsToConvert(): bool
    {
        $codes = ['HTG', ...three_decimal_currencies()];

        if (DB::table(shopper_table('settings'))->where('key', ConvertCurrencyMinorUnits::APPLIED)->exists()) {
            return false;
        }

        $currencyIds = DB::table(shopper_table('currencies'))->whereIn('code', $codes)->select('id');

        return in_array(shopper_currency(), $codes, true)
            || DB::table(shopper_table('zones'))->whereIn('currency_id', $currencyIds)->exists()
            || DB::table(shopper_table('prices'))->whereIn('currency_id', $currencyIds)->exists()
            || DB::table(shopper_table('orders'))->whereIn('currency_code', $codes)->exists();
    }
}
