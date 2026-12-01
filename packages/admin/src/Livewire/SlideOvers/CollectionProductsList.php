<?php

declare(strict_types=1);

namespace Shopper\Livewire\SlideOvers;

use Filament\Actions\BulkAction;
use Filament\Actions\Concerns\InteractsWithActions;
use Filament\Actions\Contracts\HasActions;
use Filament\Notifications\Notification;
use Filament\Schemas\Concerns\InteractsWithSchemas;
use Filament\Schemas\Contracts\HasSchemas;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ViewColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Laravelcm\LivewireSlideOvers\SlideOverComponent;
use Livewire\Attributes\Locked;
use Mckenziearts\Icons\Untitledui\Enums\Untitledui;
use Shopper\Core\Enum\ProductType;
use Shopper\Core\Models\Contracts\Collection;
use Shopper\Core\Models\Contracts\Product;
use Shopper\Traits\HandlesAuthorizationExceptions;

class CollectionProductsList extends SlideOverComponent implements HasActions, HasSchemas, HasTable
{
    use HandlesAuthorizationExceptions;
    use InteractsWithActions;
    use InteractsWithSchemas;
    use InteractsWithTable;

    public Collection $collection;

    /** @var array<int> */
    #[Locked]
    public array $exceptProductIds = [];

    public static function panelMaxWidth(): string
    {
        return '3xl';
    }

    /**
     * @param  array<int>  $exceptProductIds
     */
    public function mount(?Collection $collection = null, array $exceptProductIds = []): void
    {
        $this->authorize('collections.edit');

        $this->collection = $collection;
        $this->exceptProductIds = $exceptProductIds;
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(
                resolve(Product::class)::query()
                    ->scopes('publish')
                    ->with('media')
                    ->when(
                        $this->exceptProductIds,
                        fn (Builder $query) => $query->whereNotIn('id', $this->exceptProductIds)
                    )
            )
            ->columns([
                ImageColumn::make('thumbnail')
                    ->label(__('shopper::forms.label.thumbnail'))
                    ->getStateUsing(fn (Product $record): string => $record->getThumbnailUrl())
                    ->circular(),
                TextColumn::make('name')
                    ->label(__('shopper::forms.label.name'))
                    ->searchable(),
                TextColumn::make('type')
                    ->label(__('shopper::forms.label.type'))
                    ->icon(fn (ProductType $state): string => $state->getIcon())
                    ->color(fn (ProductType $state): string => $state->getColor())
                    ->formatStateUsing(fn (ProductType $state): string => $state->getLabel())
                    ->badge(),
                TextColumn::make('sku')
                    ->label(__('shopper::forms.label.sku')),
                ViewColumn::make('stock')
                    ->label(__('shopper::layout.tables.stock'))
                    ->view('shopper::livewire.tables.cells.products.stock')
                    ->toggleable()
                    ->toggledHiddenByDefault(),
            ])
            ->searchable()
            ->selectable()
            ->toolbarActions([
                BulkAction::make('add')
                    ->authorize('collections.edit')
                    ->label(__('shopper::pages/collections.modal.action'))
                    ->icon(Untitledui::Plus)
                    ->action(function (EloquentCollection $records): void {
                        /** @var array<int> $currentProducts */
                        $currentProducts = $this->collection->products()->pluck('id')->toArray();

                        $this->collection->products()->sync(
                            array_merge($records->pluck('id')->toArray(), $currentProducts)
                        );

                        $this->dispatch('collection.add.product');

                        Notification::make()
                            ->title(__('shopper::pages/collections.modal.success_message'))
                            ->success()
                            ->send();

                        $this->closePanel();
                    }),
            ])
            ->emptyStateIcon(Untitledui::BookOpen)
            ->emptyStateHeading(__('shopper::pages/products.related.modal.no_results'));
    }

    public function render(): View
    {
        return view('shopper::livewire.slide-overs.collection-products-list');
    }
}
