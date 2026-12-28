<?php

declare(strict_types=1);

namespace Shopper;

use Closure;
use Filament\Forms\Components\Field;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\SpatieMediaLibraryFileUpload;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\ImageEntry;
use Filament\Notifications\Livewire\DatabaseNotifications;
use Filament\Resources\Concerns\HasTabs;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\View as SchemaView;
use Filament\Support\Colors\Color;
use Filament\Support\Facades\FilamentColor;
use Filament\Support\Facades\FilamentView;
use Filament\Tables\Columns\Column;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\View\TablesRenderHook;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\Events\Login;
use Illuminate\Contracts\Debug\ExceptionHandler;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\ComponentAttributeBag;
use Laravel\Passkeys\Passkeys;
use Livewire\Livewire;
use PragmaRX\Google2FA\Google2FA;
use Shopper\Concerns\TwoFactorAuthenticationProvider;
use Shopper\Contracts\LoginResponse as LoginResponseContract;
use Shopper\Contracts\TwoFactorAuthenticationProvider as TwoFactorAuthenticationProviderContract;
use Shopper\Core\Enum\DiscountEligibility;
use Shopper\Core\Events\Orders\OrderCreated;
use Shopper\Core\Events\Products\ProductStockLow;
use Shopper\Core\Traits\HasRegisterConfigAndMigrationFiles;
use Shopper\Discounts\DiscountEligibilityFieldRegistry;
use Shopper\Facades\Shopper;
use Shopper\Http\Middleware\Authenticate;
use Shopper\Http\Middleware\Dashboard;
use Shopper\Http\Middleware\DispatchShopper;
use Shopper\Http\Middleware\SetLocale;
use Shopper\Http\Responses\LoginResponse;
use Shopper\Listeners\EnsureCustomerRole;
use Shopper\Listeners\Notifications\SendLowStockNotification;
use Shopper\Livewire\Components;
use Shopper\Livewire\Pages;
use Shopper\Navigation\Product\ProductSectionManager;
use Shopper\Navigation\Setting\SettingManager;
use Shopper\Providers\ComponentsServiceProvider;
use Shopper\Providers\SidebarServiceProvider;
use Shopper\Theme\ThemeManager;
use Shopper\Traits\LoadComponents;
use Spatie\LaravelPackageTools\Package;
use Spatie\LaravelPackageTools\PackageServiceProvider;
use Symfony\Component\HttpKernel\Exception\HttpException;
use TailwindMerge\Contracts\TailwindMergeContract;
use TailwindMerge\TailwindMerge;

final class ShopperServiceProvider extends PackageServiceProvider
{
    use HasRegisterConfigAndMigrationFiles;
    use LoadComponents;

    /** @var string[] */
    protected array $configFiles = [
        'addons',
        'admin',
        'auth',
        'features',
        'media',
        'models',
        'routes',
        'settings',
        'themes',
    ];

    protected string $root = __DIR__.'/..';

    public function configurePackage(Package $package): void
    {
        $package
            ->name('shopper')
            ->hasTranslations()
            ->hasViewComponents('shopper')
            ->hasRoute('web')
            ->hasCommands([
                Console\ComponentPublishCommand::class,
                Console\InstallCommand::class,
                Console\KitExportCommand::class,
                Console\KitInitCommand::class,
                Console\KitInstallCommand::class,
                Console\PublishCommand::class,
                Console\SecureProductFilesCommand::class,
                Console\MakePageCommand::class,
                Console\MakeShopperPageCommand::class,
                Console\SymlinkCommand::class,
                Console\UserCommand::class,
            ]);
    }

    public function packageBooted(): void
    {
        $this->bootLivewireComponents();
        $this->bootAddons();
        $this->registerCustomFilamentItems();
        $this->registerErrorPages();

        if (! ComponentAttributeBag::hasMacro('twMerge')) {
            ComponentAttributeBag::macro('twMerge', function (...$classes): ComponentAttributeBag {
                /** @var ComponentAttributeBag $this */
                $this->offsetSet('class', resolve(TailwindMergeContract::class)->merge($classes, $this->get('class', '')));

                return $this;
            });
        }

        Shopper::serving(function (): void {
            Shopper::setServingStatus();
        });
    }

    public function packageRegistered(): void
    {
        $this->app->booting(function (): void {
            if (config('shopper.auth.passkeys_enabled')) {
                Passkeys::ignoreRoutes();
            }
        });

        $this->app['config']->set('livewire-slide-over.include_js', false);
        $this->app['config']->set('sidebar.breadcrumbs.view', 'shopper::components.breadcrumbs');

        $this->registerConfigFiles();
        $this->registerDatabase();

        $this->app->singleton(
            TwoFactorAuthenticationProviderContract::class,
            fn ($app): TwoFactorAuthenticationProvider => new TwoFactorAuthenticationProvider($app->make(Google2FA::class))
        );

        $this->app->bind(LoginResponseContract::class, LoginResponse::class);

        $this->app->singletonIf(
            TailwindMergeContract::class,
            fn ($app): TailwindMergeContract => TailwindMerge::factory()->withCache($app['cache']->store())->make()
        );

        $this->app->register(SidebarServiceProvider::class);
        $this->app->register(ComponentsServiceProvider::class);

        $this->app['events']->listen(OrderCreated::class, EnsureCustomerRole::class);
        $this->app['events']->listen(ProductStockLow::class, SendLowStockNotification::class);
        $this->app['events']->listen(Login::class, function (Login $event): void {
            if ($event->guard === config('shopper.auth.guard')) {
                session()->forget('shopper.auth.user');
            }
        });

        if (config('shopper.admin.notifications.database.enabled')) {
            $this->app->register(EventServiceProvider::class);
        }

        $this->app->scoped('shopper', fn (): ShopperPanel => new ShopperPanel);

        $this->app->singleton(SettingManager::class, fn (): SettingManager => (new SettingManager)->register(
            config('shopper.settings.items', [])
        ));

        $this->app->singleton(ProductSectionManager::class, fn (): ProductSectionManager => (new ProductSectionManager)->register(
            config('shopper.components.product.sections', [])
        ));

        $this->app->singleton(ThemeManager::class, fn (): ThemeManager => (new ThemeManager)->registerMany(
            config('shopper.themes.registered', [])
        ));

        $this->registerDiscountEligibilityFields();

        $this->loadViewsFrom($this->root.'/resources/views', 'shopper');
    }

    protected function registerDiscountEligibilityFields(): void
    {
        $this->app->singleton(DiscountEligibilityFieldRegistry::class, function (): DiscountEligibilityFieldRegistry {
            $registry = new DiscountEligibilityFieldRegistry;

            $registry->register(
                DiscountEligibility::Customers->value,
                'customers',
                fn (): Component => SchemaView::make('shopper::livewire.pages.discounts.partials.items-list')
                    ->viewData(['type' => 'customers'])
                    ->visible(fn (Get $get): bool => $get('eligibility') === DiscountEligibility::Customers->value),
                fn (array $ids): array => resolve(config('auth.providers.users.model'))->newQuery()
                    ->scopes('customers')
                    ->whereIn('id', $ids)
                    ->pluck('id')
                    ->map(fn ($id): int => (int) $id)
                    ->all(),
            );

            return $registry;
        });
    }

    protected function registerErrorPages(): void
    {
        $this->callAfterResolving(
            ExceptionHandler::class,
            function (ExceptionHandler $handler): void {
                $handler->renderable(function (HttpException $e, Request $request): mixed {
                    if ($e->getStatusCode() === 403 && $this->isShopperRequest($request) && ! $request->is('*/forbidden')) {
                        return new RedirectResponse(route('shopper.forbidden'));
                    }

                    return null;
                });

                $handler->renderable(function (AuthorizationException $e, Request $request): mixed {
                    if ($this->isShopperRequest($request) && ! $request->is('*/forbidden')) {
                        return new RedirectResponse(route('shopper.forbidden'));
                    }

                    return null;
                });
            }
        );
    }

    protected function bootAddons(): void
    {
        $panel = app('shopper');
        $manager = $panel->addonManager();

        $manager->boot($panel);

        foreach ($manager->getSidebars() as $sidebarClass) {
            $this->app['events']->listen(Sidebar\SidebarBuilder::class, $sidebarClass);
        }

        foreach ($manager->getLivewireComponents() as $alias => $component) {
            Livewire::component("shopper-{$alias}", $component);
        }

        foreach ($manager->getViewNamespaces() as $namespace => $path) {
            $this->loadViewsFrom($path, $namespace);
        }

        $settingItems = $manager->getSettingItems();

        if ($settingItems !== []) {
            app(SettingManager::class)->register($settingItems);
        }

        $productSections = $manager->getProductSections();

        if ($productSections !== []) {
            app(ProductSectionManager::class)->register($productSections);
        }
    }

    protected function bootLivewireComponents(): void
    {
        Livewire::addPersistentMiddleware([
            Authenticate::class,
            Dashboard::class,
            DispatchShopper::class,
            SetLocale::class,
        ]);

        $this->app->booted(fn () => Livewire::addPersistentMiddleware(
            collect($this->app['router']->resolveMiddleware(config('shopper.routes.middleware', [])))
                ->filter(fn (mixed $middleware): bool => is_string($middleware))
                ->map(fn (string $middleware): string => Str::before($middleware, ':'))
                ->all()
        ));

        foreach (array_merge(
            $this->getLivewireComponents(),
            $this->loadLivewireComponents('account'),
            $this->loadLivewireComponents('dashboard'),
            $this->loadLivewireComponents('setting'),
        ) as $alias => $component) {
            Livewire::component("shopper-{$alias}", $component);
        }
    }

    /**
     * @return string[]
     */
    protected function getLivewireComponents(): array
    {
        return [
            'auth.login' => Pages\Auth\Login::class,
            'auth.password' => Pages\Auth\ForgotPassword::class,
            'auth.password-reset' => Pages\Auth\ResetPassword::class,
            'session-expired' => Components\SessionExpired::class,
            'setup-guide' => Components\Dashboard\SetupGuide::class,
            'dashboard.stat-cards' => Components\Dashboard\StatCards::class,
            'dashboard.revenue-chart' => Components\Dashboard\RevenueChart::class,
            'dashboard.recent-orders' => Components\Dashboard\RecentOrders::class,
            'dashboard.top-selling-products' => Components\Dashboard\TopSellingProducts::class,
            'initialize' => Pages\Initialization::class,
            'initialize-wizard' => Components\Initialization\InitializationWizard::class,
        ];
    }

    protected function registerCustomFilamentItems(): void
    {
        FilamentView::spa();

        FilamentView::registerRenderHook(
            TablesRenderHook::TOOLBAR_REORDER_TRIGGER_BEFORE,
            function (): ?View {
                $component = Livewire::current();

                if (! $component instanceof Pages\AbstractPageComponent || ! in_array(HasTabs::class, class_uses_recursive($component), true)) {
                    return null;
                }

                return view('shopper::includes._table-tabs', ['livewire' => $component]);
            },
        );

        if (config('shopper.admin.notifications.database.enabled')) {
            DatabaseNotifications::trigger('shopper::components.notifications.database-notifications-trigger');
            DatabaseNotifications::pollingInterval(config('shopper.admin.notifications.database.polling_interval'));
            DatabaseNotifications::authGuard(config('shopper.auth.guard'));
        }

        FilamentColor::register([
            'primary' => config('shopper.admin.primary_color'),
            'teal' => Color::Teal,
            'green' => Color::Green,
            'sky' => Color::Sky,
            'indigo' => Color::Indigo,
            'info' => Color::Cyan,
            'danger' => Color::Red,
            'purple' => Color::Purple,
            'violet' => Color::Violet,
            'rose' => Color::Rose,
            'pink' => Color::Pink,
            'mauve' => Color::Mauve,
            'olive' => Color::Olive,
            'orange' => Color::Orange,
        ]);

        Field::configureUsing(
            fn (Field $field): Field => $field
                ->uniqueValidationIgnoresRecordByDefault(false)
        );

        TextColumn::macro('currency', function (string|Closure|null $currency = null): TextColumn {
            /*** @var TextColumn $this */
            // @phpstan-ignore-next-line
            $this->formatStateUsing(static function (Column $column, ?int $state) use ($currency): ?string {
                if (blank($state)) {
                    return null;
                }

                if (blank($currency)) {
                    $currency = shopper_currency();
                }

                return shopper_money_format(
                    amount: $state,
                    currency: mb_strtoupper($column->evaluate($currency)),
                );
            });

            return $this; // @phpstan-ignore-line
        });

        TextInput::macro('currencyMask', function ($thousandSeparator = ',', $decimalSeparator = '.', $precision = 2): TextInput {
            $this->view = 'shopper::components.filament.forms.currency-mask'; // @phpstan-ignore-line
            $this->viewData(compact('thousandSeparator', 'decimalSeparator', 'precision')); // @phpstan-ignore-line

            return $this; // @phpstan-ignore-line
        });

        SpatieMediaLibraryFileUpload::configureUsing(
            fn (SpatieMediaLibraryFileUpload $spatieFileUpload): SpatieMediaLibraryFileUpload => $spatieFileUpload
                ->visibility('public')
        );

        FileUpload::configureUsing(
            fn (FileUpload $fileUpload): FileUpload => $fileUpload->visibility('public')
        );

        ImageColumn::configureUsing(
            fn (ImageColumn $imageColumn): ImageColumn => $imageColumn->visibility('public')
        );

        ImageEntry::configureUsing(
            fn (ImageEntry $imageEntry): ImageEntry => $imageEntry->visibility('public')
        );
    }

    private function isShopperRequest(Request $request): bool
    {
        $prefix = shopper()->prefix();

        return $request->is($prefix) || $request->is($prefix.'/*');
    }
}
