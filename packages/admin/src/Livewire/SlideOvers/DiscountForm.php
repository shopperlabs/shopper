<?php

declare(strict_types=1);

namespace Shopper\Livewire\SlideOvers;

use Carbon\CarbonInterface;
use Filament\Actions\Action;
use Filament\Actions\Concerns\InteractsWithActions;
use Filament\Actions\Contracts\HasActions;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\KeyValue;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Concerns\InteractsWithSchemas;
use Filament\Schemas\Contracts\HasSchemas;
use Filament\Schemas\Schema;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;
use Laravelcm\LivewireSlideOvers\SlideOverComponent;
use Livewire\Attributes\Locked;
use Shopper\Actions\Store\SaveAndDispatchDiscountAction;
use Shopper\Components\Separator;
use Shopper\Contracts\SlideOverForm;
use Shopper\Core\Enum\DiscountApplyTo;
use Shopper\Core\Enum\DiscountCondition;
use Shopper\Core\Enum\DiscountEligibility;
use Shopper\Core\Enum\DiscountRequirement;
use Shopper\Core\Enum\DiscountType;
use Shopper\Core\Models\Contracts\Product;
use Shopper\Core\Models\Discount;
use Shopper\Core\Models\Zone;
use Shopper\Traits\HandlesAuthorizationExceptions;
use Shopper\Traits\InteractsWithSlideOverForm;

/**
 * @property-read Schema $form
 */
class DiscountForm extends SlideOverComponent implements HasActions, HasSchemas, SlideOverForm
{
    use HandlesAuthorizationExceptions;
    use InteractsWithActions;
    use InteractsWithSchemas;
    use InteractsWithSlideOverForm;

    #[Locked]
    public Discount $discount;

    public string $action = 'store';

    public ?string $title = null;

    public ?string $description = null;

    /**
     * @var array<string, mixed>|null
     */
    public ?array $data = [];

    public static function panelMaxWidth(): string
    {
        return '3xl';
    }

    public function mount(?int $discountId = null): void
    {
        $user = shopper()->auth()->user();

        abort_unless($user->can('add_discounts') || $user->can('edit_discounts'), 403);

        $this->discount = $discountId
            ? Discount::query()->find($discountId)
            : new Discount;

        $this->title = $this->discount->id
            ? $this->discount->code
            : __('shopper::forms.actions.add_label', ['label' => __('shopper::pages/discounts.single')]);
        $this->description = __('shopper::pages/discounts.description');

        $products = collect();
        $customers = collect();

        if ($discountId) {
            $items = $this->discount->items()->with('discountable')->get();

            $customers = $items->where('condition', DiscountCondition::Eligibility)
                ->map(fn ($item) => $item->discountable)
                ->filter();

            $products = $items->where('condition', DiscountCondition::ApplyTo)
                ->map(fn ($item) => $item->discountable)
                ->filter();
        }

        $this->form->fill(array_merge(
            $this->discount->toArray(),
            ['usage_number' => $this->discount->usage_limit !== null],
            ['customers' => $customers->pluck('id')->all()],
            ['products' => $products->pluck('id')->all()],
        ));
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Group::make()
                    ->schema([
                        TextEntry::make('general')
                            ->label(__('shopper::words.general')),
                        Select::make('zone_id')
                            ->label(__('shopper::pages/settings/zones.single'))
                            ->relationship('zone', 'name')
                            ->native(false)
                            ->hint(__('shopper::forms.label.optional'))
                            ->live(),
                        Radio::make('type')
                            ->label(__('shopper::forms.label.type'))
                            ->inline()
                            ->inlineLabel(false)
                            ->options(DiscountType::options())
                            ->required()
                            ->live(),
                        Grid::make()
                            ->schema([
                                TextInput::make('code')
                                    ->label(__('shopper::forms.label.code'))
                                    ->placeholder('CMR_SUMMER_900')
                                    ->helperText(__('shopper::pages/discounts.name_helptext'))
                                    ->hintAction(
                                        Action::make(__('shopper::words.generate'))
                                            ->color('info')
                                            ->action(function (Set $set): void {
                                                $set('code', mb_substr(mb_strtoupper(uniqid(Str::random(10))), 0, 10));
                                            }),
                                    )
                                    ->unique(table: Discount::class, column: 'code', ignoreRecord: true)
                                    ->required(),
                                TextInput::make('value')
                                    ->label(
                                        fn (Get $get): ?string => match ($get('type')) {
                                            DiscountType::Percentage->value => __('shopper::pages/discounts.percentage'),
                                            DiscountType::FixedAmount->value => __('shopper::pages/discounts.fixed_amount'),
                                            default => null
                                        }
                                    )
                                    ->suffix(
                                        fn (Get $get): ?string => match ($get('type')) {
                                            DiscountType::Percentage->value => '%',
                                            DiscountType::FixedAmount->value => $get('zone_id')
                                                ? Zone::query()->find($get('zone_id'))->currency_code
                                                : shopper_currency(),
                                            default => null
                                        }
                                    )
                                    ->afterStateHydrated(function (TextInput $component, $state): void {
                                        if ($this->discount->exists && $this->discount->type === DiscountType::FixedAmount && $state) {
                                            $currency = $this->discount->zone?->currency_code ?? shopper_currency(); // @phpstan-ignore nullsafe.neverNull
                                            $component->state(
                                                is_no_division_currency($currency) ? $state : $state / 100
                                            );
                                        }
                                    })
                                    ->dehydrateStateUsing(function (Get $get, $state) {
                                        if ($get('type') !== DiscountType::FixedAmount->value) {
                                            return (int) $state;
                                        }

                                        $currency = $get('zone_id')
                                            ? Zone::query()->find($get('zone_id'))->currency_code
                                            : shopper_currency();

                                        return is_no_division_currency($currency) ? (int) $state : (int) round((float) $state * 100);
                                    })
                                    ->numeric()
                                    ->minValue(fn (Get $get): float => $get('type') === DiscountType::Percentage->value ? 1 : 0.01)
                                    ->maxValue(
                                        fn (Get $get): ?int => $get('type') === DiscountType::Percentage->value ? 100 : null
                                    )
                                    ->required(),
                            ]),
                        Toggle::make('is_active')
                            ->label(__('shopper::forms.label.visibility'))
                            ->helperText(__('shopper::words.set_visibility', ['name' => __('shopper::pages/discounts.single')])),
                    ]),
                Separator::make(),
                Group::make()
                    ->schema([
                        TextEntry::make('configuration')
                            ->label(__('shopper::words.configuration'))
                            ->state(new HtmlString(Blade::render(<<<'Blade'
                                <p class="text-sm text-gray-500 dark:text-gray-400">
                                    {{ __('shopper::pages/discounts.configuration_description') }}
                                </p>
                            Blade))),
                        Toggle::make('usage_number')
                            ->label(__('shopper::pages/discounts.usage_label'))
                            ->helperText(__('shopper::pages/discounts.usage_label_description'))
                            ->live(),
                        TextInput::make('usage_limit')
                            ->label(__('shopper::pages/discounts.usage_value'))
                            ->placeholder('10')
                            ->integer()
                            ->numeric()
                            ->required(fn (Get $get): bool => $get('usage_number'))
                            ->visible(
                                fn (Get $get): bool => $get('usage_number') || $this->discount->usage_limit !== null
                            ),
                        Toggle::make('usage_limit_per_user')
                            ->label(__('shopper::pages/discounts.limit_one_per_user')),
                        TextEntry::make('dates')
                            ->label(__('shopper::pages/discounts.active_dates'))
                            ->state(new HtmlString(Blade::render(<<<'Blade'
                                <p class="text-sm leading-6 text-gray-500 dark:text-gray-400">
                                    {{ __('shopper::pages/discounts.active_dates_description') }}
                                </p>
                            Blade))),
                        Grid::make()
                            ->schema([
                                DateTimePicker::make('start_at')
                                    ->label(__('shopper::pages/discounts.start_date'))
                                    ->required()
                                    ->minDate(fn (): ?CarbonInterface => $this->discount->exists ? null : today())
                                    ->native(false),
                                DateTimePicker::make('end_at')
                                    ->label(__('shopper::pages/discounts.end_date'))
                                    ->afterOrEqual('start_at')
                                    ->native(false),
                            ]),
                    ]),
                Separator::make(),
                Group::make()
                    ->schema([
                        TextEntry::make('conditions')
                            ->label(__('shopper::words.conditions'))
                            ->state(new HtmlString(Blade::render(<<<'Blade'
                                <p class="text-sm leading-6 text-gray-500 dark:text-gray-400">
                                    {{ __('shopper::pages/discounts.condition_description') }}
                                </p>
                            Blade))),
                        Radio::make('apply_to')
                            ->label(__('shopper::pages/discounts.applies_to'))
                            ->options(DiscountApplyTo::options())
                            ->inline()
                            ->required()
                            ->live(),
                        Select::make('products')
                            ->label(__('shopper::pages/discounts.select_products'))
                            ->getSearchResultsUsing(
                                fn (string $search): array => resolve(Product::class)::query()
                                    ->scopes('publish')
                                    ->where('name', 'like', "%{$search}%")
                                    ->limit(10)
                                    ->pluck('name', 'id')
                                    ->all()
                            )
                            ->getOptionLabelsUsing(
                                fn (array $values): array => resolve(Product::class)::query()
                                    ->whereIn('id', $values)
                                    ->pluck('name', 'id')
                                    ->all()
                            )
                            ->multiple()
                            ->searchable()
                            ->optionsLimit(10)
                            ->minItems(1)
                            ->required(
                                fn (Get $get): bool => $get('apply_to') === DiscountApplyTo::Products->value
                            )
                            ->visible(
                                fn (Get $get): bool => $get('apply_to') === DiscountApplyTo::Products->value
                            ),
                        Radio::make('eligibility')
                            ->label(__('shopper::pages/discounts.customer_eligibility'))
                            ->inline()
                            ->options(DiscountEligibility::options())
                            ->required()
                            ->live(),
                        Select::make('customers')
                            ->label(__('shopper::pages/discounts.select_customers'))
                            ->getSearchResultsUsing(
                                fn (string $search): array => config('auth.providers.users.model')::query()
                                    ->scopes('customers')
                                    ->where(fn ($q) => $q
                                        ->where('first_name', 'like', "%{$search}%")
                                        ->orWhere('last_name', 'like', "%{$search}%")
                                        ->orWhere('email', 'like', "%{$search}%"))
                                    ->limit(10)
                                    ->get()
                                    ->pluck('full_name', 'id')
                                    ->all()
                            )
                            ->getOptionLabelsUsing(
                                fn (array $values): array => config('auth.providers.users.model')::query()
                                    ->scopes('customers')
                                    ->whereIn('id', $values)
                                    ->get()
                                    ->pluck('full_name', 'id')
                                    ->all()
                            )
                            ->multiple()
                            ->searchable()
                            ->optionsLimit(10)
                            ->minItems(1)
                            ->required(
                                fn (Get $get): bool => $get('eligibility') === DiscountEligibility::Customers->value
                            )
                            ->visible(
                                fn (Get $get): bool => $get('eligibility') === DiscountEligibility::Customers->value
                            ),
                        Radio::make('min_required')
                            ->label(__('shopper::pages/discounts.min_requirement'))
                            ->inline()
                            ->inlineLabel(false)
                            ->options(DiscountRequirement::options())
                            ->required()
                            ->live(),
                        TextInput::make('min_required_value')
                            ->hiddenLabel()
                            ->numeric()
                            ->minValue(0)
                            ->suffix(
                                fn (Get $get): ?string => match ($get('min_required')) {
                                    DiscountRequirement::Price->value => $get('zone_id')
                                        ? Zone::query()->find($get('zone_id'))->currency_code
                                        : shopper_currency(),
                                    default => null
                                }
                            )
                            ->afterStateHydrated(function (TextInput $component, $state): void {
                                if ($this->discount->exists && $this->discount->min_required === DiscountRequirement::Price->value && $state) {
                                    $currency = $this->discount->zone?->currency_code ?? shopper_currency(); // @phpstan-ignore nullsafe.neverNull
                                    $component->state(
                                        is_no_division_currency($currency) ? $state : (string) ((int) $state / 100)
                                    );
                                }
                            })
                            ->dehydrateStateUsing(function (Get $get, $state) {
                                if ($get('min_required') !== DiscountRequirement::Price->value) {
                                    return $state;
                                }

                                $currency = $get('zone_id')
                                    ? Zone::query()->find($get('zone_id'))->currency_code
                                    : shopper_currency();

                                return is_no_division_currency($currency) ? (string) (int) $state : (string) ((int) round((float) $state * 100));
                            })
                            ->required(
                                fn (Get $get): bool => $get('min_required') !== DiscountRequirement::None->value
                            )
                            ->visible(function (Get $get): bool {
                                if ($get('min_required')) {
                                    return $get('min_required') !== DiscountRequirement::None->value;
                                }

                                return false;
                            }),
                    ]),
                Separator::make(),
                Group::make()
                    ->schema([
                        KeyValue::make('metadata')->reorderable(),
                    ]),
            ])
            ->statePath('data')
            ->model($this->discount);
    }

    public function store(): void
    {
        $this->authorize($this->discount->id ? 'edit_discounts' : 'add_discounts');

        $data = $this->form->getState();
        $discountFormValues = Arr::except($data, ['products', 'customers', 'usage_number']);

        $this->discount = app()->call(SaveAndDispatchDiscountAction::class, [
            'values' => $discountFormValues,
            'discountId' => $this->discount->id ?? null,
            'productsIds' => data_get($data, 'products', []),
            'customersIds' => data_get($data, 'customers', []),
        ]);

        Notification::make()
            ->title(__('shopper::pages/discounts.save', ['code' => $this->discount->code]))
            ->success()
            ->send();

        $this->redirectRoute(
            name: 'shopper.discounts.index',
            navigate: true,
        );
    }
}
