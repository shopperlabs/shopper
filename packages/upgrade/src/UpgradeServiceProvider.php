<?php

declare(strict_types=1);

namespace Shopper\Upgrade;

use Shopper\Upgrade\Console\AssignDefaultChannel;
use Shopper\Upgrade\Console\ConvertCurrencyMinorUnits;
use Shopper\Upgrade\Console\FixZeroDecimalCurrency;
use Shopper\Upgrade\Console\MigratePermissions;
use Shopper\Upgrade\Console\RunRector;
use Shopper\Upgrade\Console\UpgradeCommand;
use Spatie\LaravelPackageTools\Package;
use Spatie\LaravelPackageTools\PackageServiceProvider;

final class UpgradeServiceProvider extends PackageServiceProvider
{
    public function configurePackage(Package $package): void
    {
        $package
            ->name('shopper-upgrade')
            ->hasCommands([
                UpgradeCommand::class,
                AssignDefaultChannel::class,
                ConvertCurrencyMinorUnits::class,
                FixZeroDecimalCurrency::class,
                MigratePermissions::class,
                RunRector::class,
            ]);
    }
}
