<?php

declare(strict_types=1);

namespace Shopper\Livewire\Pages\Discount;

use Filament\Actions\Action;
use Filament\Actions\Concerns\InteractsWithActions;
use Filament\Actions\Contracts\HasActions;
use Filament\Actions\DeleteBulkAction;
use Filament\Forms\Components\DatePicker;
use Filament\Notifications\Notification;
use Filament\Schemas\Concerns\InteractsWithSchemas;
use Filament\Schemas\Contracts\HasSchemas;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ViewColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Cache;
use Mckenziearts\Icons\Untitledui\Enums\Untitledui;
use Shopper\Actions\Store\DuplicateDiscountAction;
use Shopper\Cart\Discounts\DiscountEligibilityManager;
use Shopper\Core\Enum\DiscountApplyTo;
use Shopper\Core\Enum\DiscountEligibility;
use Shopper\Core\Enum\DiscountStatus;
use Shopper\Core\Enum\DiscountType;
use Shopper\Core\Enum\PromotionSource;
use Shopper\Core\Models\Discount;
use Shopper\Feature;
use Shopper\Livewire\Pages\AbstractPageComponent;
use Shopper\Traits\HandlesAuthorizationExceptions;
use Shopper\Traits\HasAuthenticated;

class Index extends AbstractPageComponent implements HasActions, HasSchemas, HasTable
{
    use HandlesAuthorizationExceptions;
    use HasAuthenticated;
    use InteractsWithActions;
    use InteractsWithSchemas;
    use InteractsWithTable;

    public function mount(): void
    {
        $this->authorize('discounts.browse');
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(Discount::with('zone', 'campaign')->latest())
            ->columns([
                TextColumn::make('code')
                    ->label(__('shopper::forms.label.code'))
                    ->badge()
                    ->placeholder('N/A')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('trigger')
                    ->label(__('shopper::pages/discounts.method'))
                    ->badge()
                    ->formatStateUsing(fn (PromotionSource $state): string => match ($state) {
                        PromotionSource::Code => __('shopper::pages/discounts.method_code'),
                        PromotionSource::Automatic => __('shopper::pages/discounts.method_automatic'),
                    })
                    ->color(fn (PromotionSource $state): string => match ($state) {
                        PromotionSource::Code => 'gray',
                        PromotionSource::Automatic => 'info',
                    }),
                TextColumn::make('type')
                    ->label(__('shopper::forms.label.type'))
                    ->formatStateUsing(fn (DiscountType $state): string => $state->getLabel())
                    ->searchable()
                    ->sortable(),
                ViewColumn::make('value')
                    ->label(__('shopper::words.amount'))
                    ->view('shopper::livewire.tables.cells.discounts.amount'),
                TextColumn::make('apply_to')
                    ->label(__('shopper::pages/discounts.applies_to'))
                    ->formatStateUsing(fn (string $state): string => DiscountApplyTo::from($state)->getLabel())
                    ->toggleable()
                    ->toggledHiddenByDefault()
                    ->color('gray')
                    ->badge(),
                TextColumn::make('eligibility')
                    ->label(__('shopper::pages/discounts.customer_eligibility'))
                    ->formatStateUsing(fn (string $state): string => DiscountEligibility::from($state)->getLabel())
                    ->toggleable()
                    ->toggledHiddenByDefault()
                    ->color('gray')
                    ->badge(),
                TextColumn::make('status')
                    ->label(__('shopper::forms.label.status'))
                    ->badge()
                    ->icon(fn (DiscountStatus $state): string => $state->getIcon())
                    ->color(fn (DiscountStatus $state): string => $state->getColor())
                    ->formatStateUsing(fn (DiscountStatus $state): string => $state->getLabel()),
                ViewColumn::make('start_at')
                    ->label(__('shopper::words.date'))
                    ->toggleable()
                    ->view('shopper::livewire.tables.cells.date-range', [
                        'startColumn' => 'start_at',
                        'endColumn' => 'end_at',
                    ]),
                TextColumn::make('usage_limit')
                    ->label(__('shopper::pages/discounts.usage_limits'))
                    ->alignRight()
                    ->toggleable()
                    ->sortable(),
                TextColumn::make('total_use')
                    ->label(__('shopper::pages/discounts.total_use'))
                    ->alignRight()
                    ->sortable(),
                TextColumn::make('zone.name')
                    ->label(__('shopper::pages/settings/zones.single'))
                    ->searchable()
                    ->sortable()
                    ->toggleable()
                    ->toggledHiddenByDefault(),
                TextColumn::make('campaign.name')
                    ->label(__('shopper::pages/discounts.campaign'))
                    ->visible(Feature::enabled('campaign'))
                    ->placeholder('—')
                    ->toggleable()
                    ->url(fn (Discount $record): ?string => $record->campaign_id !== null
                        ? route('shopper.campaigns.edit', $record->campaign_id)
                        : null),
            ])
            ->recordActions([
                Action::make('edit')
                    ->label(__('shopper::forms.actions.edit'))
                    ->icon(Untitledui::Edit03)
                    ->iconButton()
                    ->url(fn (Discount $record): string => route('shopper.discounts.edit', $record))
                    ->authorize('discounts.edit')
                    ->visible($this->getUser()->can('discounts.edit')),
                Action::make('duplicate')
                    ->label(__('shopper::pages/discounts.actions.duplicate'))
                    ->icon(Untitledui::Copy03)
                    ->iconButton()
                    ->color('gray')
                    ->requiresConfirmation()
                    ->modalHeading(__('shopper::pages/discounts.actions.duplicate_confirm_heading'))
                    ->modalDescription(__('shopper::pages/discounts.actions.duplicate_confirm_description'))
                    ->action(function (Discount $record): void {
                        $this->authorize('discounts.create');

                        $lock = Cache::lock(
                            "discount:duplicate:{$record->id}:".$this->getUser()->getKey(),
                            seconds: 5,
                        );

                        if (! $lock->get()) {
                            Notification::make()
                                ->title(__('shopper::pages/discounts.actions.duplicate_in_progress'))
                                ->warning()
                                ->send();

                            return;
                        }

                        try {
                            $clone = resolve(DuplicateDiscountAction::class)($record);
                        } finally {
                            $lock->release();
                        }

                        Notification::make()
                            ->title(__('shopper::pages/discounts.actions.duplicate_success', ['code' => $clone->code]))
                            ->success()
                            ->send();

                        $this->redirectRoute('shopper.discounts.edit', ['record' => $clone->id], navigate: true);
                    })
                    ->authorize('discounts.create')
                    ->visible($this->getUser()->can('discounts.create')),
                Action::make('delete')
                    ->label(__('shopper::forms.actions.delete'))
                    ->icon(Untitledui::Trash03)
                    ->iconButton()
                    ->modalIcon(Untitledui::Trash03)
                    ->color('danger')
                    ->requiresConfirmation()
                    ->action(fn (Discount $record) => $record->delete())
                    ->authorize('discounts.delete')
                    ->visible($this->getUser()->can('discounts.delete')),
            ])
            ->groupedBulkActions([
                DeleteBulkAction::make()
                    ->label(__('shopper::forms.actions.delete'))
                    ->icon(Untitledui::Trash03)
                    ->requiresConfirmation()
                    ->action(function (Collection $records): void {
                        $records->each->delete();

                        Notification::make()
                            ->title(
                                __('shopper::notifications.delete', [
                                    'item' => __('shopper::pages/discounts.single'),
                                ])
                            )
                            ->success()
                            ->send();
                    })
                    ->authorize('discounts.delete')
                    ->visible($this->getUser()->can('discounts.delete'))
                    ->deselectRecordsAfterCompletion(),
            ])
            ->filters([
                TernaryFilter::make('is_active')
                    ->label(__('shopper::words.is_enabled')),
                SelectFilter::make('status')
                    ->label(__('shopper::forms.label.status'))
                    ->options(Arr::except(DiscountStatus::options(), DiscountStatus::Draft->value))
                    ->query(fn (Builder $query, array $data): Builder => $query->when(
                        $data['value'],
                        fn (Builder $query, string $status): Builder => $query->whereStatus(DiscountStatus::from($status)),
                    )),
                SelectFilter::make('trigger')
                    ->label(__('shopper::pages/discounts.method'))
                    ->options([
                        PromotionSource::Code->value => __('shopper::pages/discounts.method_code'),
                        PromotionSource::Automatic->value => __('shopper::pages/discounts.method_automatic'),
                    ]),
                SelectFilter::make('campaign_id')
                    ->label(__('shopper::pages/discounts.campaign'))
                    ->visible(Feature::enabled('campaign'))
                    ->relationship('campaign', 'name'),
                SelectFilter::make('apply_to')
                    ->options(DiscountApplyTo::options()),
                SelectFilter::make('eligibility')
                    ->options(resolve(DiscountEligibilityManager::class)->options()),
                SelectFilter::make('zone_id')
                    ->label(__('shopper::pages/settings/zones.single'))
                    ->relationship('zone', 'name')
                    ->multiple(),
                Filter::make('start_at')
                    ->label(__('shopper::pages/discounts.start_date'))
                    ->schema([
                        DatePicker::make('start_at_from')
                            ->native(false),
                        DatePicker::make('start_at_until')
                            ->native(false),
                    ])
                    ->query(fn (Builder $query, array $data): Builder => $query
                        ->when(
                            $data['start_at_from'],
                            fn (Builder $query, mixed $date): Builder => $query->whereDate('start_at', '>=', $date),
                        )
                        ->when(
                            $data['start_at_until'],
                            fn (Builder $query, mixed $date): Builder => $query->whereDate('start_at', '<=', $date),
                        )),
            ])
            ->filtersFormColumns(2)
            ->emptyState(view('shopper::livewire.tables.empty-states.discounts'));
    }

    public function render(): View
    {
        return view('shopper::livewire.pages.discounts.index')
            ->title(__('shopper::pages/discounts.menu'));
    }
}
