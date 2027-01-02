<?php

declare(strict_types=1);

namespace Shopper\Livewire\Pages\Settings\Locations;

use Filament\Actions\Action;
use Filament\Actions\Concerns\InteractsWithActions;
use Filament\Actions\Contracts\HasActions;
use Filament\Notifications\Notification;
use Filament\Schemas\Concerns\InteractsWithSchemas;
use Filament\Schemas\Contracts\HasSchemas;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Mckenziearts\Icons\Untitledui\Enums\Untitledui;
use Shopper\Core\Models\Contracts\Inventory;
use Shopper\Core\Models\StockLevel;
use Shopper\Livewire\Concerns\WithSettingsBreadcrumbs;
use Shopper\Sidebar\Breadcrumbs\Breadcrumb;
use Shopper\Traits\HandlesAuthorizationExceptions;

#[Layout('shopper::components.layouts.setting')]
class Index extends Component implements HasActions, HasSchemas
{
    use HandlesAuthorizationExceptions;
    use InteractsWithActions;
    use InteractsWithSchemas;
    use WithSettingsBreadcrumbs;

    /**
     * @return Breadcrumb[]
     */
    public function settingsPageBreadcrumbs(): array
    {
        return [
            new Breadcrumb(text: __('shopper::pages/settings/global.location.menu')),
        ];
    }

    public function mount(): void
    {
        $this->authorize('inventories.browse');
    }

    public function removeAction(): Action
    {
        return Action::make('remove')
            ->iconButton()
            ->icon(Untitledui::Trash03)
            ->color('danger')
            ->requiresConfirmation()
            ->modalDescription(fn (array $arguments): string => __('shopper::pages/settings/global.location.remove_stock', [
                'count' => (int) StockLevel::query()->where('inventory_id', $arguments['id'])->sum('quantity'),
            ]))
            ->action(function (array $arguments): void {
                resolve(Inventory::class)::query()->find($arguments['id'])?->delete();

                Notification::make()
                    ->title(__('shopper::notifications.delete', ['item' => __('shopper::pages/settings/global.location.single')]))
                    ->success()
                    ->send();

                $this->dispatch('$refresh');
            })
            ->authorize('inventories.delete')
            ->visible(shopper()->auth()->user()->can('inventories.delete'));
    }

    public function render(): View
    {
        return view('shopper::livewire.pages.settings.locations.index', [
            'inventories' => resolve(Inventory::class)::query()
                ->with('country')
                ->get(),
        ])->title(__('shopper::pages/settings/global.location.menu'));
    }
}
