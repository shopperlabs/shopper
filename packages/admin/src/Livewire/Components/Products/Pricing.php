<?php

declare(strict_types=1);

namespace Shopper\Livewire\Components\Products;

use Filament\Actions\Action;
use Filament\Actions\Concerns\InteractsWithActions;
use Filament\Actions\Contracts\HasActions;
use Filament\Actions\DeleteAction;
use Filament\Schemas\Concerns\InteractsWithSchemas;
use Filament\Schemas\Contracts\HasSchemas;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Model;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;
use Mckenziearts\Icons\Untitledui\Enums\Untitledui;
use Shopper\Core\Models\Contracts\ProductVariant;
use Shopper\Core\Models\Price;
use Shopper\Traits\HandlesAuthorizationExceptions;

class Pricing extends Component implements HasActions, HasSchemas, HasTable
{
    use HandlesAuthorizationExceptions;
    use InteractsWithActions;
    use InteractsWithSchemas;
    use InteractsWithTable;

    #[Locked]
    public Model $model;

    public function table(Table $table): Table
    {
        $ability = $this->model instanceof ProductVariant ? 'edit_product_variants' : 'edit_products';

        return $table
            ->heading(__('shopper::pages/products.pricing.title'))
            ->description(__('shopper::pages/products.pricing.description'))
            ->relationship(fn () => $this->model->prices()) // @phpstan-ignore-line
            ->columns([
                TextColumn::make('currency.name')
                    ->label(__('shopper::forms.label.currency'))
                    ->sortable(),
                TextColumn::make('amount')
                    ->label(__('shopper::forms.label.price'))
                    ->currency(fn ($record) => $record->currencyCode), // @phpstan-ignore method.notFound
                TextColumn::make('compare_amount')
                    ->label(__('shopper::forms.label.compare_price'))
                    ->currency(fn ($record) => $record->currencyCode), // @phpstan-ignore method.notFound
                TextColumn::make('cost_amount')
                    ->label(__('shopper::forms.label.cost_per_item'))
                    ->currency(fn ($record) => $record->currencyCode), // @phpstan-ignore method.notFound
            ])
            ->recordActions([
                Action::make('edit')
                    ->authorize($ability)
                    ->label(__('shopper::forms.actions.edit'))
                    ->icon(Untitledui::Edit03)
                    ->iconButton()
                    ->action(
                        fn (Price $record) => $this->dispatch(
                            'openPanel',
                            component: 'shopper-slide-overs.manage-pricing',
                            arguments: [
                                'modelId' => $this->model->id, // @phpstan-ignore-line
                                'modelType' => get_class($this->model),
                                'currencyId' => $record->currency->id,
                            ]
                        )
                    ),
                DeleteAction::make()
                    ->authorize($ability)
                    ->label(__('shopper::forms.actions.delete'))
                    ->icon(Untitledui::Trash03)
                    ->iconButton(),
            ])
            ->headerActions([
                Action::make('add')
                    ->authorize($ability)
                    ->label(__('shopper::pages/products.pricing.add'))
                    ->color('gray')
                    ->action(
                        fn () => $this->dispatch(
                            'openPanel',
                            component: 'shopper-slide-overs.manage-pricing',
                            arguments: [
                                'modelId' => $this->model->id, // @phpstan-ignore-line
                                'modelType' => get_class($this->model),
                            ]
                        )
                    )
                    ->visible(fn (): bool => $this->model->prices()->count() !== count(shopper_setting('currencies'))), // @phpstan-ignore-line
            ])
            ->emptyStateHeading(__('shopper::pages/products.pricing.empty'))
            ->emptyStateIcon(Untitledui::CoinsStacked02);
    }

    #[On('product.pricing.manage')]
    public function render(): View
    {
        return view('shopper::livewire.components.products.pricing');
    }
}
