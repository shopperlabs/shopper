<?php

declare(strict_types=1);

namespace Shopper\Livewire\Pages\Product;

use Filament\Actions\Concerns\InteractsWithActions;
use Filament\Actions\Contracts\HasActions;
use Filament\Schemas\Concerns\InteractsWithSchemas;
use Filament\Schemas\Contracts\HasSchemas;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ViewColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Lazy;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Mckenziearts\Icons\Untitledui\Enums\Untitledui;
use Shopper\Components\Tables\UserColumn;
use Shopper\Core\Models\Contracts\Order;
use Shopper\Core\Models\Contracts\Product;
use Shopper\Core\Models\Contracts\ProductVariant;
use Shopper\Core\Models\OrderItem;
use Shopper\Traits\HandlesAuthorizationExceptions;

#[Lazy]
#[Layout('shopper::components.layouts.product')]
class Orders extends Component implements HasActions, HasSchemas, HasTable
{
    use HandlesAuthorizationExceptions;
    use InteractsWithActions;
    use InteractsWithSchemas;
    use InteractsWithTable;

    /** @var Model&Product */
    #[Locked]
    public Product $product;

    public function mount(): void
    {
        $this->authorize('orders.browse');
    }

    public function placeholder(): View
    {
        return view('shopper::components.skeleton.products.section');
    }

    public function table(Table $table): Table
    {
        return $table
            ->heading(__('shopper::pages/products.orders.title'))
            ->description(fn (): string => __('shopper::pages/products.orders.description', ['number' => $this->unitsSold()]))
            ->query(
                fn (): Builder => resolve(Order::class)::query()
                    ->whereHas('items', $this->ofThisProduct(...))
                    ->with(['customer', 'items' => $this->ofThisProduct(...)])
            )
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('number')
                    ->label('#')
                    ->searchable()
                    ->extraAttributes(['class' => 'uppercase']),
                TextColumn::make('created_at')
                    ->label(__('shopper::words.date'))
                    ->date()
                    ->sortable(),
                ViewColumn::make('status')
                    ->label(__('shopper::forms.label.status'))
                    ->view('shopper::livewire.tables.cells.orders.status')
                    ->extraCellAttributes(['class' => 'whitespace-nowrap']),
                UserColumn::make('customer.first_name')
                    ->label(__('shopper::words.customer'))
                    ->user(fn (Order $record) => $record->customer)
                    ->toggleable(),
                TextColumn::make('quantity')
                    ->label(__('shopper::forms.label.quantity'))
                    ->state(fn (Order $record): int => (int) $record->items->sum('quantity')),
                TextColumn::make('total')
                    ->label(__('shopper::forms.label.price_amount'))
                    ->state(fn (Order $record): string => shopper_money_format(
                        amount: (int) $record->items->sum('total'),
                        currency: $record->currency_code
                    )),
            ])
            ->recordUrl(
                fn (Order $record): ?string => shopper()->auth()->user()?->can('orders.read')
                    ? route('shopper.orders.detail', $record)
                    : null
            )
            ->emptyStateHeading(__('shopper::pages/products.orders.empty'))
            ->emptyStateIcon(Untitledui::ShoppingBag03);
    }

    public function render(): View
    {
        return view('shopper::livewire.pages.products.orders')
            ->title($this->product->name.' ~ '.__('shopper::pages/products.orders.title'));
    }

    private function unitsSold(): int
    {
        return (int) OrderItem::query()
            ->where($this->ofThisProduct(...))
            ->whereHas('order', fn (Builder $query): Builder => $query->whereNull('cancelled_at'))
            ->sum('quantity');
    }

    /**
     * An order line points to the variant that was bought, or to the product itself when it has none.
     */
    private function ofThisProduct(Builder|Relation $query): void
    {
        $query->where(fn (Builder $query): Builder => $query
            ->where(fn (Builder $query): Builder => $query
                ->where('product_type', $this->product->getMorphClass())
                ->where('product_id', $this->product->getKey()))
            ->orWhere(fn (Builder $query): Builder => $query
                ->where('product_type', resolve(ProductVariant::class)->getMorphClass())
                ->whereIn('product_id', $this->product->variants()->reorder()->select('id'))));
    }
}
