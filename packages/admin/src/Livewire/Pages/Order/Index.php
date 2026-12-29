<?php

declare(strict_types=1);

namespace Shopper\Livewire\Pages\Order;

use Filament\Actions\Action;
use Filament\Actions\Concerns\InteractsWithActions;
use Filament\Actions\Contracts\HasActions;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Concerns\HasTabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Concerns\InteractsWithSchemas;
use Filament\Schemas\Contracts\HasSchemas;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ViewColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Livewire\Attributes\Url;
use Mckenziearts\Icons\Untitledui\Enums\Untitledui;
use Shopper\Components\Tables\UserColumn;
use Shopper\Core\Enum\OrderStatus;
use Shopper\Core\Enum\PaymentStatus;
use Shopper\Core\Enum\ShippingStatus;
use Shopper\Core\Models\Contracts\Order;
use Shopper\Core\Models\Contracts\Product;
use Shopper\Core\Models\Contracts\ProductVariant;
use Shopper\Core\Models\Currency;
use Shopper\Core\Models\OrderItem;
use Shopper\Livewire\Pages\AbstractPageComponent;
use Shopper\Models\Contracts\ShopperUser;
use Shopper\Traits\HandlesAuthorizationExceptions;

class Index extends AbstractPageComponent implements HasActions, HasSchemas, HasTable
{
    use HandlesAuthorizationExceptions;
    use HasTabs;
    use InteractsWithActions;
    use InteractsWithSchemas;
    use InteractsWithTable;

    #[Url(as: 'tab', except: 'all')]
    public ?string $activeTab = null;

    public function mount(): void
    {
        $this->authorize('orders.browse');

        $this->loadDefaultActiveTab();
    }

    /**
     * @return array<string, Tab>
     */
    public function getTabs(): array
    {
        return [
            'all' => Tab::make(__('shopper::words.all'))
                ->icon(Untitledui::LayersThree)
                ->badge(fn (): int => $this->tabCounts()['all']),
            'open' => Tab::make(__('shopper::words.open'))
                ->icon(OrderStatus::New->getIcon())
                ->badge(fn (): int => $this->tabCounts()['open'])
                ->badgeColor('success')
                ->query(
                    fn (Builder $query): Builder => $this->unfulfilled($query)
                        ->where('payment_status', '<>', PaymentStatus::Refunded)
                        ->whereNot(fn (Builder $query): Builder => $query->unpaidOnline())
                ),
            'pending_payment' => Tab::make(PaymentStatus::Pending->getLabel())
                ->icon(PaymentStatus::Pending->getIcon())
                ->badge(fn (): int => $this->tabCounts()['pending_payment'])
                ->badgeColor('warning')
                ->query(fn (Builder $query): Builder => $this->unfulfilled($query)->unpaidOnline()),
            'paid' => Tab::make(PaymentStatus::Paid->getLabel())
                ->icon(PaymentStatus::Paid->getIcon())
                ->badge(fn (): int => $this->tabCounts()['paid'])
                ->badgeColor('success')
                ->query(
                    fn (Builder $query): Builder => $query
                        ->where('payment_status', PaymentStatus::Paid)
                ),
            'fulfilled' => Tab::make(__('shopper::words.fulfilled'))
                ->icon(ShippingStatus::Shipped->getIcon())
                ->badge(fn (): int => $this->tabCounts()['fulfilled'])
                ->badgeColor('info')
                ->query(
                    fn (Builder $query): Builder => $query
                        ->whereIn('shipping_status', [ShippingStatus::Shipped, ShippingStatus::PartiallyShipped])
                ),
            'cancelled' => Tab::make(OrderStatus::Cancelled->getLabel())
                ->icon(OrderStatus::Cancelled->getIcon())
                ->badge(fn (): int => $this->tabCounts()['cancelled'])
                ->badgeColor('danger')
                ->query(
                    fn (Builder $query): Builder => $query
                        ->where('status', OrderStatus::Cancelled)
                ),
            'archived' => Tab::make(OrderStatus::Archived->getLabel())
                ->icon(OrderStatus::Archived->getIcon())
                ->badge(fn (): int => $this->tabCounts()['archived'])
                ->badgeColor('gray')
                ->query(
                    fn (Builder $query): Builder => $query
                        ->where('status', OrderStatus::Archived)
                ),
        ];
    }

    /**
     * One cached aggregate for every tab badge, instead of seven live counts
     * (one of them unfiltered) on every page load.
     *
     * @return array{all: int, open: int, pending_payment: int, paid: int, fulfilled: int, cancelled: int, archived: int}
     */
    public function tabCounts(): array
    {
        return Cache::flexible('admin:orders:tabs', [60, 300], function (): array {
            $order = resolve(Order::class);

            $orders = $order::query()
                ->toBase()
                ->leftJoinSub(
                    $order::query()->unpaidOnline()->select('id as unpaid_order_id'),
                    'unpaid_orders',
                    'unpaid_order_id',
                    '=',
                    $order->qualifyColumn('id')
                )
                ->select(['status', 'payment_status', 'shipping_status'])
                ->selectRaw('COUNT(*) as aggregate, COUNT(unpaid_order_id) as unpaid')
                ->groupBy('status', 'payment_status', 'shipping_status')
                ->get();

            $sum = fn (callable $matches, string $column = 'aggregate'): int => (int) $orders
                ->filter(fn (object $row): bool => $matches($row))
                ->sum($column);

            $unfulfilled = fn (object $row): bool => in_array($row->status, [OrderStatus::New->value, OrderStatus::Processing->value], true)
                && $row->shipping_status === ShippingStatus::Unfulfilled->value;

            $pendingPayment = $sum($unfulfilled, 'unpaid');

            return [
                'all' => (int) $orders->sum('aggregate'),
                'open' => $sum(fn (object $row): bool => $unfulfilled($row) && $row->payment_status !== PaymentStatus::Refunded->value) - $pendingPayment,
                'pending_payment' => $pendingPayment,
                'paid' => $sum(fn (object $row): bool => $row->payment_status === PaymentStatus::Paid->value),
                'fulfilled' => $sum(fn (object $row): bool => in_array($row->shipping_status, [ShippingStatus::Shipped->value, ShippingStatus::PartiallyShipped->value], true)),
                'cancelled' => $sum(fn (object $row): bool => $row->status === OrderStatus::Cancelled->value),
                'archived' => $sum(fn (object $row): bool => $row->status === OrderStatus::Archived->value),
            ];
        });
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(
                resolve(Order::class)::query()
                    ->with([
                        'customer',
                        'items',
                        'zone',
                        'channel',
                        'items.product',
                        'items.product.media',
                    ])
                    ->latest()
            )
            ->modifyQueryUsing($this->modifyQueryWithActiveTab(...))
            ->columns([
                TextColumn::make('number')
                    ->label('#')
                    ->searchable()
                    ->extraAttributes(['class' => 'uppercase'])
                    ->sortable(),
                TextColumn::make('created_at')
                    ->label(__('shopper::words.date'))
                    ->date()
                    ->sortable()
                    ->toggleable(),
                ViewColumn::make('status')
                    ->label(__('shopper::forms.label.status'))
                    ->view('shopper::livewire.tables.cells.orders.status')
                    ->extraCellAttributes(['class' => 'whitespace-nowrap']),
                TextColumn::make('total')
                    ->label(__('shopper::forms.label.price_amount'))
                    ->state(fn (Order $record): string => shopper_money_format(
                        amount: $record->total(),
                        currency: $record->currency_code
                    )),
                TextColumn::make('id')
                    ->label(__('shopper::words.purchased'))
                    ->formatStateUsing(fn (Order $record): View => view(
                        'shopper::livewire.tables.cells.orders.purchased',
                        ['order' => $record]
                    )),
                UserColumn::make('customer.first_name')
                    ->label(__('shopper::words.customer'))
                    ->user(fn (Order $record) => $record->customer)
                    ->searchable()
                    ->sortable()
                    ->toggleable(),
                TextColumn::make('currency_code')
                    ->label(__('shopper::forms.label.currency'))
                    ->badge()
                    ->color('gray')
                    ->searchable()
                    ->sortable()
                    ->toggleable()
                    ->toggledHiddenByDefault(),
                TextColumn::make('zone.name')
                    ->label(__('shopper::pages/settings/zones.single'))
                    ->searchable()
                    ->sortable()
                    ->toggleable()
                    ->toggledHiddenByDefault(),
                TextColumn::make('channel.name')
                    ->label(__('shopper::pages/settings/channels.single'))
                    ->searchable()
                    ->sortable()
                    ->toggleable()
                    ->toggledHiddenByDefault(),
            ])
            ->recordActions([
                Action::make('view')
                    ->label(__('shopper::words.details'))
                    ->icon(Untitledui::Eye)
                    ->iconButton()
                    ->action(fn (Order $record) => $this->redirectRoute(
                        name: 'shopper.orders.detail',
                        parameters: ['order' => $record],
                        navigate: true
                    )),
            ])
            ->filters([
                Filter::make('number')
                    ->label('#')
                    ->schema([
                        TextInput::make('number')
                            ->label(__('shopper::words.number'))
                            ->placeholder('ORD-XXXXX'),
                    ])
                    ->query(fn (Builder $query, array $data): Builder => $query
                        ->when(
                            $data['number'],
                            fn (Builder $query, string $number): Builder => $query->where('number', 'like', "{$number}%"),
                        )),
                SelectFilter::make('customer_id')
                    ->label(__('shopper::words.customer'))
                    ->searchable()
                    ->options(fn (): array => $this->customers()->limit(10)->get()->pluck('full_name', 'id')->all())
                    ->getSearchResultsUsing(fn (string $search): array => collect(explode(' ', mb_trim($search)))
                        ->reduce(fn (Builder $query, string $word): Builder => $query
                            ->where(fn (Builder $query): Builder => $query
                                ->whereLike('first_name', "%{$word}%")
                                ->orWhereLike('last_name', "%{$word}%")), $this->customers())
                        ->limit(50)
                        ->get()
                        ->pluck('full_name', 'id')
                        ->all())
                    ->getOptionLabelUsing(fn (int|string $value): ?string => $this->customerName($value))
                    ->indicateUsing(function (array $state): ?string {
                        $name = filled($state['value'] ?? null) ? $this->customerName($state['value']) : null;

                        return $name === null ? null : __('shopper::words.customer').': '.$name;
                    }),
                SelectFilter::make('product')
                    ->label(__('shopper::words.product'))
                    ->multiple()
                    ->searchable()
                    ->options(fn (): array => $this->soldProducts()->limit(10)->pluck('name', 'id')->all())
                    ->getSearchResultsUsing(fn (string $search): array => $this->soldProducts()
                        ->where(fn (Builder $query): Builder => $query
                            ->whereLike('name', "%{$search}%")
                            ->orWhereLike('sku', "%{$search}%")
                            ->orWhereHas('variants', fn (Builder $query): Builder => $query->whereLike('sku', "%{$search}%")))
                        ->limit(50)
                        ->pluck('name', 'id')
                        ->all())
                    ->getOptionLabelsUsing(fn (array $values): array => $this->productNames($values))
                    ->query(fn (Builder $query, array $data): Builder => $query->when(
                        $data['values'] ?? null,
                        fn (Builder $query, array $ids): Builder => $query->whereHas(
                            'items',
                            fn (Builder $query): Builder => $this->whereProducts($query, $ids),
                        ),
                    ))
                    ->indicateUsing(function (array $state): ?string {
                        $names = $this->productNames($state['values'] ?? []);

                        return $names === [] ? null : __('shopper::words.product').': '.collect($names)->join(', ', ' & ');
                    }),
                SelectFilter::make('status')
                    ->label(__('shopper::forms.label.status'))
                    ->options(OrderStatus::options())
                    ->multiple(),
                SelectFilter::make('payment_status')
                    ->label(__('shopper::forms.label.payment_status'))
                    ->options(PaymentStatus::options())
                    ->multiple(),
                SelectFilter::make('shipping_status')
                    ->label(__('shopper::forms.label.shipping_status'))
                    ->options(ShippingStatus::options())
                    ->multiple(),
                Filter::make('created_at')
                    ->label(__('shopper::words.date'))
                    ->schema([
                        DatePicker::make('created_from')
                            ->label(__('shopper::words.from'))
                            ->native(false),
                        DatePicker::make('created_until')
                            ->label(__('shopper::words.to'))
                            ->native(false),
                    ])
                    ->columns()
                    ->query(fn (Builder $query, array $data): Builder => $query
                        ->when(
                            $data['created_from'],
                            fn (Builder $query, mixed $date): Builder => $query->whereDate('created_at', '>=', $date),
                        )
                        ->when(
                            $data['created_until'],
                            fn (Builder $query, mixed $date): Builder => $query->whereDate('created_at', '<=', $date),
                        )),
                SelectFilter::make('zone_id')
                    ->label(__('shopper::pages/settings/zones.single'))
                    ->relationship('zone', 'name')
                    ->searchable()
                    ->preload(),
                SelectFilter::make('channel_id')
                    ->label(__('shopper::pages/settings/channels.single'))
                    ->relationship('channel', 'name')
                    ->searchable()
                    ->preload(),
                SelectFilter::make('currency_code')
                    ->label(__('shopper::forms.label.currency'))
                    ->options(fn (): array => Currency::query()
                        ->whereIn('id', shopper_setting('currencies') ?? [])
                        ->pluck('code', 'code')
                        ->all()),
            ])
            ->filtersLayout(FiltersLayout::Modal)
            ->filtersFormColumns(2)
            ->emptyState(view('shopper::livewire.tables.empty-states.orders'));
    }

    public function render(): View
    {
        return view('shopper::livewire.pages.orders.index')
            ->title(__('shopper::pages/orders.menu'));
    }

    /**
     * @param  Builder<\Shopper\Core\Models\Order>  $query
     * @return Builder<\Shopper\Core\Models\Order>
     */
    private function unfulfilled(Builder $query): Builder
    {
        return $query
            ->whereIn('status', [OrderStatus::New, OrderStatus::Processing])
            ->where('shipping_status', ShippingStatus::Unfulfilled);
    }

    /**
     * @return Builder<Model>
     */
    private function customers(): Builder
    {
        /** @var Model $user */
        $user = resolve(config('auth.providers.users.model'));

        return $user::query()->whereHas('orders')->latest('id');
    }

    private function customerName(int|string $id): ?string
    {
        /** @var (Model&ShopperUser)|null $customer */
        $customer = $this->customers()->find($id);

        return $customer?->full_name;
    }

    /**
     * @param  array<int, int|string>  $ids
     * @return array<int|string, string>
     */
    private function productNames(array $ids): array
    {
        if ($ids === []) {
            return [];
        }

        return resolve(Product::class)::query()->withTrashed()->whereKey($ids)->pluck('name', 'id')->all();
    }

    /**
     * @return Builder<covariant Model&Product>
     */
    private function soldProducts(): Builder
    {
        $product = resolve(Product::class);
        $variant = resolve(ProductVariant::class);
        $soldIds = fn (string $type): Builder => OrderItem::query()
            ->select('product_id')
            ->distinct()
            ->where('product_type', $type);

        return $product::query()
            ->withTrashed()
            ->where(fn (Builder $query): Builder => $query
                ->whereIn('id', $soldIds($product->getMorphClass()))
                ->orWhereIn('id', $variant::query()
                    ->select('product_id')
                    ->distinct()
                    ->whereIn('id', $soldIds($variant->getMorphClass()))))
            ->latest('id');
    }

    /**
     * @param  Builder<Model>  $query
     * @param  array<int, int|string>  $ids
     * @return Builder<Model>
     */
    private function whereProducts(Builder $query, array $ids): Builder
    {
        $variant = resolve(ProductVariant::class);
        $variantIds = $variant::query()->whereIn('product_id', $ids)->pluck('id');

        return $query->where(fn (Builder $query): Builder => $query
            ->where(fn (Builder $query): Builder => $query
                ->where('product_type', resolve(Product::class)->getMorphClass())
                ->whereIn('product_id', $ids))
            ->orWhere(fn (Builder $query): Builder => $query
                ->where('product_type', $variant->getMorphClass())
                ->whereIn('product_id', $variantIds)));
    }
}
