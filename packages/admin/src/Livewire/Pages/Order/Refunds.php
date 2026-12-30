<?php

declare(strict_types=1);

namespace Shopper\Livewire\Pages\Order;

use Filament\Actions\Concerns\InteractsWithActions;
use Filament\Actions\Contracts\HasActions;
use Filament\Forms\Components\DatePicker;
use Filament\Schemas\Concerns\InteractsWithSchemas;
use Filament\Schemas\Contracts\HasSchemas;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Shopper\Core\Enum\OrderRefundStatus;
use Shopper\Core\Models\OrderRefund;
use Shopper\Livewire\Pages\AbstractPageComponent;
use Shopper\Payment\Enum\RefundReason;
use Shopper\Traits\HandlesAuthorizationExceptions;

class Refunds extends AbstractPageComponent implements HasActions, HasSchemas, HasTable
{
    use HandlesAuthorizationExceptions;
    use InteractsWithActions;
    use InteractsWithSchemas;
    use InteractsWithTable;

    public function mount(): void
    {
        $this->authorize('orders.browse');
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(
                OrderRefund::query()
                    ->whereHas('order')
                    ->with('order.customer')
            )
            ->recordUrl(fn (OrderRefund $record): string => route('shopper.orders.detail', $record->order))
            ->columns([
                TextColumn::make('order.number')
                    ->label(__('shopper::pages/orders.order_number'))
                    ->extraAttributes(['class' => 'uppercase'])
                    ->searchable(),
                TextColumn::make('order.customer.full_name')
                    ->label(__('shopper::words.customer'))
                    ->default(__('shopper::pages/orders.abandoned_carts.guest')),
                TextColumn::make('amount')
                    ->label(__('shopper::words.amount'))
                    ->formatStateUsing(fn (OrderRefund $record): string => shopper_money_format($record->amount, $record->currency)),
                TextColumn::make('reason')
                    ->label(__('shopper::pages/orders.refund.reason'))
                    ->formatStateUsing(fn (string $state): string => RefundReason::tryFrom($state) !== null
                        ? __('shopper::pages/orders.refund.reasons.'.$state)
                        : $state)
                    ->placeholder('—'),
                TextColumn::make('status')
                    ->label(__('shopper::forms.label.status'))
                    ->badge()
                    ->formatStateUsing(fn (OrderRefundStatus $state): string => $state->getLabel())
                    ->color(fn (OrderRefundStatus $state): string => match ($state) {
                        OrderRefundStatus::Refunded, OrderRefundStatus::Partial_Refund => 'success',
                        OrderRefundStatus::Rejected => 'danger',
                        OrderRefundStatus::Cancelled => 'gray',
                        default => 'warning',
                    }),
                TextColumn::make('created_at')
                    ->label(__('shopper::words.date'))
                    ->dateTime()
                    ->sortable(),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                SelectFilter::make('status')
                    ->label(__('shopper::forms.label.status'))
                    ->options(OrderRefundStatus::options())
                    ->multiple(),
                Filter::make('created_at')
                    ->label(__('shopper::words.date'))
                    ->schema([
                        DatePicker::make('from')
                            ->label(__('shopper::words.from')),
                        DatePicker::make('to')
                            ->label(__('shopper::words.to')),
                    ])
                    ->query(fn (Builder $query, array $data): Builder => $query
                        ->when($data['from'], fn (Builder $query, string $date): Builder => $query->whereDate('created_at', '>=', $date))
                        ->when($data['to'], fn (Builder $query, string $date): Builder => $query->whereDate('created_at', '<=', $date))),
            ])
            ->emptyState(view('shopper::livewire.tables.empty-states.refunds'));
    }

    public function render(): View
    {
        return view('shopper::livewire.pages.orders.refunds')
            ->title(__('shopper::pages/orders.refunds.title'));
    }
}
